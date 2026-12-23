<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Services\PublicContent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Slide presentasi (PPT) yang harus dikirim presenter oral. Poster dicetak dan dibawa sendiri (X-banner), jadi tidak ditagih slide.
 * Dipakai dasbor, menu, notifikasi, dan pengingat harian slides:remind.
 */
class Slides
{
    /** Abstrak ini memakai slide: presenter oral. */
    public static function applies(Registration $registration): bool
    {
        $method = $registration->abstractSubmission?->metode_presentasi;

        return $registration->isPresenter() && ($method ? $method !== 'Poster' : $registration->participation_type !== 'Poster Presenter');
    }

    public static function sent(Registration $registration): bool
    {
        return $registration->participantFiles->contains('jenis_file', 'Presentasi');
    }

    /** Peserta sudah resmi (dibayar), slidenya belum masuk, dan ia belum presentasi. */
    public static function missing(Registration $registration): bool
    {
        $end = $registration->event?->tanggal_selesai ?? $registration->event?->tanggal_mulai;

        return self::applies($registration) && $registration->isConfirmed() && ! self::sent($registration)
            && ($end === null || ! Carbon::parse($end)->endOfDay()->isPast())
            && ! Attendance::where('id_registration', $registration->id_registration)->where('status_presentasi', 'Sudah')->exists();
    }

    /**
     * @param  Collection<int, Registration>  $registrations
     * @return Collection<int, Registration>
     */
    public static function missingFrom(Collection $registrations): Collection
    {
        return $registrations->filter(fn (Registration $r) => self::missing($r))->values();
    }

    /** Batas kirim dari Tanggal penting ("Batas kirim PPT"); bila tidak ada, hari pertama acara. */
    public static function due(?Event $event): ?Carbon
    {
        $date = app(PublicContent::class)->nextDate($event, 'Batas kirim PPT');
        $due = $date?->tanggal_selesai ?? $date?->tanggal_mulai ?? $event?->tanggal_mulai;

        return $due ? Carbon::parse($due) : null;
    }

    /** @return array{title: string, due: string} */
    public static function params(Registration $registration): array
    {
        $due = self::due($registration->event);

        return ['title' => (string) $registration->abstractSubmission?->judul_abstrak, 'due' => $due ? DateRange::english($due) : '-'];
    }
}
