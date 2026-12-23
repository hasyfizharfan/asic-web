<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\IssuedDocument;
use App\Models\Participant;
use App\Models\Registration;
use App\Services\CertificateEligibility;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Tahapan peserta untuk stepper dashboard (desain Figma "Participant Portal").
 * Presenter: akun → abstrak → seleksi → LoA & invoice → bayar → verifikasi → registrasi ulang → seminar → sertifikat.
 * Listener tanpa abstrak/seleksi; registrasi ulang hanya untuk peserta luring.
 * Presenter oral punya tahap kirim slide sebelum acara. Mulai hari acara tahap itu tidak menghalangi QR; ajakannya pindah ke kartu terpisah.
 */
class ParticipantJourney
{
    public function __construct(private CertificateEligibility $eligibility) {}

    /**
     * Rute menu yang tahapnya sudah selesai dan tidak bisa diubah lagi (diberi tanda centang di menu).
     *
     * @return list<string>
     */
    public static function doneMenus(?Participant $participant): array
    {
        $papers = $participant ? Registration::with(['abstractSubmission', 'invoice', 'participantFiles'])->where('id_participant', $participant->id_participant)
            ->where('registration_status', 'Terdaftar')->latest('id_registration')->get() : null;
        if (! $registration = $papers?->first()) {
            return [];
        }
        // Dengan beberapa abstrak, tahap baru dicentang bila tidak ada abstrak yang masih menunggu.
        $papers = $papers->where('id_event', $registration->id_event);
        $accepted = $papers->filter(fn (Registration $r) => ! $r->isPresenter() || $r->abstractSubmission?->status_abstrak === 'Diterima');
        $open = $papers->filter(fn (Registration $r) => $r->isPresenter() && ! in_array($r->abstractSubmission?->status_abstrak, ['Diterima', 'Ditolak'], true));

        return array_keys(array_filter([
            'portal.participant.registration' => true,
            'portal.participant.abstract' => $accepted->isNotEmpty() && $open->isEmpty(),
            'portal.participant.full-paper' => ($oral = $accepted->filter(fn (Registration $r) => Slides::applies($r)))->isNotEmpty() && $open->isEmpty() && $oral->every(fn (Registration $r) => Slides::sent($r)),
            'portal.participant.payment.checkout' => $accepted->isNotEmpty() && $accepted->every(fn (Registration $r) => $r->invoice?->status_pembayaran === 'Terverifikasi'),
        ]));
    }

    /**
     * Semua registrasi peserta pada event terbarunya: registrasi utama lalu abstrak tambahan, tanpa yang dibatalkan
     * (kecuali semuanya dibatalkan).
     *
     * @param  Collection<int, Registration>  $registrations  terbaru lebih dulu
     * @return Collection<int, Registration>
     */
    public static function papers(Collection $registrations): Collection
    {
        $latest = $registrations->first();
        $root = $latest?->id_parent ?? $latest?->id_registration;
        $family = $registrations->filter(fn (Registration $r) => ($r->id_parent ?? $r->id_registration) === $root)
            ->sortBy(fn (Registration $r) => [$r->id_parent === null ? 0 : 1, $r->id_registration])->values();
        $active = $family->where('registration_status', 'Terdaftar')->values();

        return $active->isEmpty() ? $family->take(1) : $active;
    }

    /**
     * Abstrak yang dibuka lebih dulu bila peserta tidak memilih: yang butuh tindakan, lalu yang sudah siap hadir, lalu yang menunggu.
     *
     * @param  Collection<int, Registration>  $papers
     */
    public static function focus(Collection $papers, bool $forEvent = false): ?Registration
    {
        return $papers->sortBy(function (Registration $r) use ($forEvent): int {
            $payment = $r->invoice?->status_pembayaran;
            $abstract = $r->abstractSubmission?->status_abstrak;

            return match (true) {
                $forEvent && $payment === 'Terverifikasi' => 0,
                $abstract === 'Ditolak' => 9,
                in_array($payment, ['Menunggu Pembayaran', 'Ditolak'], true) => $r->invoice->abstrak_tambahan ? 2 : 1,
                $abstract === 'Revisi' => 3,
                in_array($payment, ['Kedaluwarsa', 'Kadaluwarsa'], true) => 4,
                $r->isPresenter() && $abstract === null => 5,
                $payment === 'Terverifikasi' => 6,
                default => 7,
            };
        })->first();
    }

    /**
     * @return array{steps: list<array{key: string, state: string}>, current: ?string, cancelled: bool, awaiting_release: bool}
     *                                                                                                                          state: done | current | failed | upcoming
     */
    public function evaluate(Registration $registration): array
    {
        $invoice = $registration->invoice;
        $payment = $invoice?->status_pembayaran;
        $abstract = $registration->abstractSubmission;

        $done = ['account' => true];
        if ($registration->isPresenter()) {
            $done['abstract'] = $abstract !== null;
            $done['selection'] = $abstract?->status_abstrak === 'Diterima';
        } else {
            $done['registration'] = true;
        }
        $done['loa_invoice'] = $invoice !== null;
        $done['payment'] = in_array($payment, ['Menunggu Verifikasi', 'Terverifikasi'], true);
        $done['verification'] = $payment === 'Terverifikasi';
        if (Slides::applies($registration) && (Slides::sent($registration) || ! $registration->event?->tanggal_mulai || Carbon::parse($registration->event->tanggal_mulai)->startOfDay()->isFuture())) {
            $done['slides'] = Slides::sent($registration);
        }
        $attended = Attendance::where('id_registration', $registration->id_registration)->where('status_kehadiran', 'Hadir')->exists();
        if ($registration->isLuring()) {
            // Sudah tercatat hadir di sesi berarti sudah masuk lokasi, walau registrasi ulang tidak dipindai.
            $done['reregistration'] = $registration->root()->reregistered_at !== null || $attended;
        }
        $done['seminar'] = $attended;
        $eligible = $done['verification'] && $this->eligibility->evaluate($registration)['eligible'];
        $released = (bool) $registration->event?->certificatesReleased();
        $done['certificate'] = ($eligible && $released) || IssuedDocument::where('id_registration', $registration->id_registration)->where('jenis_dokumen', 'Sertifikat')->exists();

        $failed = [
            'selection' => $abstract?->status_abstrak === 'Ditolak',
            'payment' => in_array($payment, ['Kedaluwarsa', 'Kadaluwarsa'], true),
        ];

        $steps = [];
        $current = null;
        foreach ($done as $key => $ok) {
            if ($ok) {
                $state = 'done';
            } elseif ($current === null) {
                $current = $key;
                $state = ($failed[$key] ?? false) ? 'failed' : 'current';
            } else {
                $state = 'upcoming';
            }
            $steps[] = ['key' => $key, 'state' => $state];
        }

        return ['steps' => $steps, 'current' => $current, 'cancelled' => $registration->registration_status === 'Dibatalkan', 'awaiting_release' => $current === 'certificate' && $eligible && ! $released];
    }
}
