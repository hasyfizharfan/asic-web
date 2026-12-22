<?php

namespace App\Services;

use App\Models\AddOn;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationAddOn;
use App\Models\RegistrationFee;
use App\Models\RegistrationPeriod;
use App\Support\Currency;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Membuat Registrasi Seminar. Dipakai portal peserta (langsung) dan formulir daftar bertahap
 * (pilihan disimpan dulu, registrasi dibuat setelah email diverifikasi).
 */
class SeminarRegistrar
{
    /**
     * Aturan isian registrasi. $prefix dipakai bila isiannya bersarang, mis. "seminar.".
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(string $prefix = '', string $required = 'required'): array
    {
        return [
            $prefix.'id_event' => [$required, 'integer', 'exists:event,id_event'],
            $prefix.'id_period' => [$required, 'integer', 'exists:registration_period,id_period'],
            $prefix.'registration_type' => [$required, 'in:Student,Regular,Committee'],
            $prefix.'attendance_mode' => [$required, 'in:Daring,Luring'],
            $prefix.'participation_type' => [$required, 'in:Oral Presenter,Poster Presenter,Listener'],
            $prefix.'publication_option' => ['nullable', 'in:Prosiding,Jurnal,Tidak'],
            $prefix.'field_trip' => ['nullable', 'boolean'],
            $prefix.'add_ons' => ['nullable', 'array'],
            $prefix.'add_ons.*.id_add_on' => ['required_with:'.$prefix.'add_ons', 'integer', 'distinct', 'exists:add_on,id_add_on'],
            $prefix.'add_ons.*.jumlah' => ['required_with:'.$prefix.'add_ons', 'integer', 'min:1'],
        ];
    }

    /** Poster dipajang dan dinilai di tempat acara, jadi hanya untuk peserta luring (keputusan 21 Des 2026). */
    public static function posterNeedsOnsite(mixed $participationType, mixed $mode): bool
    {
        return $participationType === 'Poster Presenter' && $mode === 'Daring';
    }

    /**
     * Layanan tambahan harus aktif, milik event yang sama, dan sudah bertarif dalam mata uang peserta.
     * Field trip hanya untuk peserta luring.
     *
     * @return array<int, string> indeks add_ons => pesan
     */
    public function addOnProblems(mixed $items, int $idEvent, string $currency, ?string $mode = null): array
    {
        $problems = [];
        foreach (is_array($items) ? $items : [] as $i => $item) {
            $addOn = AddOn::find($item['id_add_on'] ?? null);
            if (! $addOn) {
                continue; // sudah ditangani aturan exists
            }
            if ($addOn->status !== 'Aktif' || (int) $addOn->id_event !== $idEvent) {
                $problems[$i] = __('asic-api.payment.addon_unavailable');
            } elseif ($mode === 'Daring' && $addOn->is_field_trip) {
                $problems[$i] = __('asic-api.payment.addon_onsite_only');
            } elseif ($addOn->priceFor($currency) === null) {
                $problems[$i] = __('asic-api.payment.addon_no_price', ['currency' => $currency]);
            }
        }

        return $problems;
    }

    /** Periode milik event aktif, sedang dibuka, dan kombinasi pilihannya sudah bertarif. */
    public function isOpen(array $data, string $currency): bool
    {
        $period = RegistrationPeriod::with('event')->find($data['id_period'] ?? null);

        return $period
            && (int) $period->id_event === (int) ($data['id_event'] ?? 0)
            && $period->event?->status_event === 'Aktif'
            && $this->periodIsOpen($period)
            && ! self::posterNeedsOnsite($data['participation_type'] ?? null, $data['attendance_mode'] ?? null)
            && RegistrationFee::match([
                'id_event' => $data['id_event'], 'id_period' => $data['id_period'],
                'registration_type' => $data['registration_type'] ?? null, 'attendance_mode' => $data['attendance_mode'] ?? null,
                'tujuan_publikasi' => $data['publication_option'] ?? 'Tidak', 'mata_uang' => $currency,
            ], $data['participation_type'] ?? null) !== null;
    }

    public function periodIsOpen(RegistrationPeriod $period): bool
    {
        $today = Carbon::today();

        return $period->status_periode === 'Aktif'
            && ! $today->lt(Carbon::parse($period->tanggal_mulai))
            && ! $today->gt(Carbon::parse($period->tanggal_selesai));
    }

    public function existing(Participant $participant, int $idEvent): ?Registration
    {
        return Registration::where('id_participant', $participant->id_participant)
            ->where('id_event', $idEvent)->where('registration_status', 'Terdaftar')->orderByRaw('id_parent is not null')->orderBy('id_registration')->first();
    }

    /** @param array<string, mixed> $data isian yang sudah lolos rules() */
    public function create(Participant $participant, array $data): Registration
    {
        return DB::transaction(function () use ($participant, $data) {
            $registration = Registration::create([
                'id_participant' => $participant->id_participant,
                'id_event' => $data['id_event'],
                'id_period' => $data['id_period'],
                'registration_type' => $data['registration_type'],
                'attendance_mode' => $data['attendance_mode'],
                'participation_type' => $data['participation_type'],
                'publication_option' => $data['publication_option'] ?? 'Tidak',
                // Field trip hanya untuk peserta luring; memilih layanan field trip berbayar berarti ikut.
                'field_trip' => $data['attendance_mode'] === 'Luring'
                    ? (AddOn::whereKey(array_column($data['add_ons'] ?? [], 'id_add_on'))->get()->contains(fn (AddOn $a) => $a->is_field_trip) ?: (isset($data['field_trip']) ? (bool) $data['field_trip'] : null))
                    : null,
                'registration_date' => now(),
                'registration_status' => 'Terdaftar',
            ]);

            foreach ($data['add_ons'] ?? [] as $item) {
                if (! $addOn = AddOn::find($item['id_add_on'])) {
                    continue;
                }
                $jumlah = (int) ($item['jumlah'] ?? 1);
                RegistrationAddOn::create([
                    'id_registration' => $registration->id_registration,
                    'id_add_on' => $addOn->id_add_on,
                    'jumlah' => $jumlah,
                    // Harga sesuai mata uang peserta (IDR/USD); validasi sudah memastikan tarifnya ada.
                    'subtotal' => ($addOn->priceFor(Currency::forParticipant($participant)) ?? 0) * $jumlah,
                ]);
            }

            return $registration;
        });
    }

    /**
     * Buat registrasi dari pilihan yang disimpan saat daftar akun. Dipanggil setelah email terverifikasi.
     * null = tidak ada pilihan tersimpan atau tidak bisa dibuat (mis. periode sudah tutup);
     * peserta tetap bisa mengisi sendiri lewat menu Registrasi Seminar.
     */
    public function completePending(?Participant $participant): ?Registration
    {
        if (! $participant) {
            return null;
        }

        try {
            return DB::transaction(function () use ($participant) {
                // Dikunci agar tautan verifikasi yang diklik dua kali tidak membuat dua registrasi.
                $locked = Participant::whereKey($participant->getKey())->lockForUpdate()->first();
                $data = $locked?->pending_registration;
                if (! $data) {
                    return null;
                }
                $locked->forceFill(['pending_registration' => null])->save();

                $currency = Currency::forParticipant($locked);
                if ($this->existing($locked, (int) $data['id_event']) || ! $this->isOpen($data, $currency)) {
                    return null;
                }
                // Layanan yang sudah tidak tersedia dilewati, registrasinya tetap dibuat.
                $data['add_ons'] = array_values(array_diff_key($data['add_ons'] ?? [], $this->addOnProblems($data['add_ons'] ?? [], (int) $data['id_event'], $currency, $data['attendance_mode'])));

                return $this->create($locked, $data);
            });
        } catch (Throwable $e) {
            Log::error('registration.pending_failed', ['id_participant' => $participant->getKey(), 'error' => $e->getMessage()]);

            return null;
        }
    }
}
