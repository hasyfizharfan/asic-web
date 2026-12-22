<?php

namespace App\Services;

use App\Models\AbstractSubmission;
use App\Models\Invoice;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationAddOn;
use App\Models\RegistrationFee;
use App\Models\RegistrationPeriod;
use App\Support\Currency;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Aturan "satu peserta sampai tiga abstrak" (K-20 docs/KEPUTUSAN.md):
 * - Abstrak ke-2 dan ke-3 menjadi registrasi sendiri (nomor, LoA, invoice, slide, sertifikat) di bawah registrasi utama.
 * - QR pribadi, registrasi ulang, field trip, dan layanan tambahan tetap satu per orang, di registrasi utama.
 * - Abstrak yang Ditolak dan registrasi yang Dibatalkan tidak dihitung dari batas tiga.
 * - Invoice pertama yang terbit membayar penuh; berikutnya 50% dari biaya registrasi (biaya publikasi tetap penuh).
 */
class PaperFamily
{
    public const MAX_PAPERS = 3;

    public const DISCOUNT_RATE = 0.5;

    /** @return Collection<int, Registration> registrasi satu peserta yang masih terhitung */
    public function counted(Registration $registration): Collection
    {
        return $registration->family()->with('abstractSubmission')->where('registration_status', 'Terdaftar')->orderBy('id_registration')->get()
            ->filter(fn (Registration $r) => $r->isPresenter() && $r->abstractSubmission?->status_abstrak !== 'Ditolak')->values();
    }

    /** Alasan belum bisa menambah abstrak: listener | cancelled | first | limit | closed. null = bisa. */
    public function blocker(Registration $registration): ?string
    {
        if (! $registration->isPresenter()) {
            return 'listener';
        }
        if (! $registration->family()->where('registration_status', 'Terdaftar')->exists()) {
            return 'cancelled';
        }
        $counted = $this->counted($registration);

        return match (true) {
            $counted->contains(fn (Registration $r) => $r->abstractSubmission === null) => 'first',
            $counted->count() >= self::MAX_PAPERS => 'limit',
            $this->openPeriod($registration) === null => 'closed',
            default => null,
        };
    }

    public function openPeriod(Registration $registration): ?RegistrationPeriod
    {
        $registration->loadMissing('event');
        if ($registration->event?->status_event !== 'Aktif') {
            return null;
        }

        return RegistrationPeriod::where('id_event', $registration->id_event)->orderBy('tanggal_mulai')->get()
            ->first(fn (RegistrationPeriod $p) => app(SeminarRegistrar::class)->periodIsOpen($p));
    }

    /**
     * Perkiraan biaya abstrak tambahan per tujuan publikasi yang tarifnya sudah ada (sudah dipotong 50%).
     *
     * @return array<string, array{amount: float, currency: string}>
     */
    public function quotes(Registration $registration): array
    {
        $period = $this->openPeriod($registration);
        $currency = Currency::forRegistration($registration);
        $quotes = [];
        foreach ($period ? ['Tidak', 'Prosiding', 'Jurnal'] : [] as $option) {
            $fee = $this->fee($registration, $period->id_period, $option, $currency);
            $discount = $fee ? $this->discount($fee, $registration->participation_type) : null;
            if ($discount !== null) {
                $quotes[$option] = ['amount' => max(0.0, round((float) $fee->finalAmount() - $discount, 2)), 'currency' => $currency];
            }
        }

        return $quotes;
    }

    /**
     * @param  array<string, mixed>  $data  isian yang sudah divalidasi
     * @return array{error: string}|array{registration: Registration, abstract: AbstractSubmission}
     */
    public function add(Registration $registration, array $data, string $filePath): array
    {
        return DB::transaction(function () use ($registration, $data, $filePath) {
            // Dikunci per peserta supaya dua kiriman bersamaan tidak melewati batas tiga.
            Participant::whereKey($registration->id_participant)->lockForUpdate()->firstOrFail();
            $root = $registration->root()->refresh();
            if ($reason = $this->blocker($root)) {
                return ['error' => $reason];
            }
            $type = $data['metode_presentasi'] === 'Poster' ? 'Poster Presenter' : 'Oral Presenter';
            $period = $this->openPeriod($root);
            $fee = $this->fee($root, $period->id_period, $data['publication_option'], Currency::forRegistration($root), $type);
            if (! $fee || $this->discount($fee, $type) === null) {
                return ['error' => 'no_fee'];
            }

            $paper = Registration::create([
                'id_parent' => $root->id_registration,
                'id_participant' => $root->id_participant, 'id_event' => $root->id_event, 'id_period' => $period->id_period,
                'registration_type' => $root->registration_type, 'attendance_mode' => $root->attendance_mode,
                'participation_type' => $type, 'publication_option' => $data['publication_option'],
                'registration_date' => now(), 'registration_status' => 'Terdaftar',
            ]);
            $abstract = AbstractSubmission::create([
                'id_registration' => $paper->id_registration, 'judul_abstrak' => $data['judul_abstrak'], 'scope' => $data['scope'],
                'metode_presentasi' => $data['metode_presentasi'], 'kata_kunci' => $data['kata_kunci'] ?? null,
                'file_abstrak' => $filePath, 'tanggal_submit' => now(), 'status_abstrak' => 'Diajukan',
            ]);

            return ['registration' => $paper, 'abstract' => $abstract];
        });
    }

    /** Invoice berharga penuh milik peserta ini, selain registrasi yang diperiksa. */
    public function fullInvoice(Registration $registration): ?Invoice
    {
        return Invoice::where('abstrak_tambahan', false)
            ->whereIn('id_registration', $registration->family()->where('registration_status', 'Terdaftar')->select('id_registration'))
            ->where('id_registration', '!=', $registration->id_registration)->orderBy('id_invoice')->first();
    }

    /**
     * Invoice potongan 50% baru boleh dibayar setelah invoice penuh dibayar, supaya peserta tidak
     * membayar yang murah saja lalu membiarkan yang penuh hangus.
     *
     * @param  list<string>  $enough  status invoice penuh yang dianggap cukup
     */
    public function waitsForFull(Invoice $invoice, array $enough = ['Menunggu Verifikasi', 'Terverifikasi']): ?Invoice
    {
        if (! $invoice->abstrak_tambahan || ! $invoice->registration) {
            return null;
        }
        $full = $this->fullInvoice($invoice->registration);

        return $full && ! in_array($full->status_pembayaran, $enough, true) ? $full : null;
    }

    /** Potongan 50% dari bagian registrasi. null = tarif tanpa publikasi belum diisi, jadi bagian registrasinya tidak diketahui. */
    public function discount(RegistrationFee $fee, ?string $participationType): ?float
    {
        $base = $fee->tujuan_publikasi === 'Tidak' ? $fee : RegistrationFee::match([
            'id_event' => $fee->id_event, 'id_period' => $fee->id_period, 'registration_type' => $fee->registration_type,
            'attendance_mode' => $fee->attendance_mode, 'tujuan_publikasi' => 'Tidak', 'mata_uang' => $fee->mata_uang,
        ], $participationType);

        return $base ? round(min((float) $base->finalAmount(), (float) $fee->finalAmount()) * self::DISCOUNT_RATE, 2) : null;
    }

    /**
     * Registrasi utama dibatalkan sementara abstrak lain masih aktif: abstrak tertua yang aktif menjadi registrasi utama,
     * lengkap dengan QR, field trip, dan layanan tambahannya. Orangnya tetap terdaftar satu kali.
     */
    public function promoteIfCancelled(Registration $cancelled): ?Registration
    {
        if ($cancelled->id_parent !== null || $cancelled->registration_status !== 'Dibatalkan') {
            return null;
        }
        $active = $cancelled->extraPapers()->with(['abstractSubmission', 'invoice'])->where('registration_status', 'Terdaftar')->orderBy('id_registration')->get();
        /** @var Registration|null $next */
        $next = $active->first(fn (Registration $r) => $r->abstractSubmission?->status_abstrak !== 'Ditolak') ?? $active->first();
        if (! $next) {
            return null;
        }
        $token = $cancelled->qr_attendance_token;
        $cancelled->forceFill(['qr_attendance_token' => null, 'id_parent' => $next->id_registration])->save();
        $next->forceFill([
            'id_parent' => null, 'qr_attendance_token' => $token, 'field_trip' => $cancelled->field_trip,
            'reregistered_at' => $cancelled->reregistered_at, 'reregistered_by' => $cancelled->reregistered_by,
        ])->save();
        Registration::where('id_parent', $cancelled->id_registration)->update(['id_parent' => $next->id_registration]);
        RegistrationAddOn::where('id_registration', $cancelled->id_registration)->update(['id_registration' => $next->id_registration]);

        return $next->refresh();
    }

    private function fee(Registration $registration, int $idPeriod, string $option, string $currency, ?string $type = null): ?RegistrationFee
    {
        return RegistrationFee::match([
            'id_event' => $registration->id_event, 'id_period' => $idPeriod, 'registration_type' => $registration->registration_type,
            'attendance_mode' => $registration->attendance_mode, 'tujuan_publikasi' => $option, 'mata_uang' => $currency,
        ], $type ?? $registration->participation_type);
    }
}
