<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\IssuedDocument;
use App\Models\Registration;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sertifikat terbit serentak pada waktu rilis event, bukan saat masing-masing peserta memenuhi syarat.
 * Setelah rilis, yang baru memenuhi syarat (mis. presentasinya terlambat ditandai) menyusul pada putaran berikutnya.
 */
class CertificateReleaser
{
    /** Gagal beruntun berarti templatnya bermasalah: berhenti dan coba lagi pada putaran berikutnya. */
    private const MAX_FAILURES = 3;

    public function __construct(private CertificateEligibility $eligibility, private DocumentService $documents) {}

    /** Terbitkan semua sertifikat yang waktunya sudah tiba. Dipanggil tiap menit (certificates:release). */
    public function releaseDue(int $maxSeconds = 240): int
    {
        $stop = microtime(true) + $maxSeconds;
        $issued = 0;
        foreach (Event::whereIn('status_event', ['Aktif', 'Selesai'])->get()->filter(fn (Event $e) => $e->certificatesReleased()) as $event) {
            $failures = 0;
            foreach ($this->ready($event)->pluck('id_registration') as $id) {
                if (microtime(true) >= $stop || $failures >= self::MAX_FAILURES) {
                    break;
                }
                try {
                    $issued += $this->issue(Registration::findOrFail($id)) ? 1 : 0;
                    $failures = 0;
                } catch (Throwable $e) {
                    $failures++;
                    Log::error('certificate.release_failed', ['id_registration' => $id, 'error' => $e->getMessage()]);
                }
            }
        }

        return $issued;
    }

    /** Terbitkan satu sertifikat; null bila syarat belum lengkap. Dokumen yang sudah ada dikembalikan apa adanya. */
    public function issue(Registration $registration): ?IssuedDocument
    {
        if (! $this->eligibility->evaluate($registration)['eligible']) {
            return null;
        }
        $document = $this->documents->issue($registration, 'Sertifikat', ['certificate_lang' => 'en']);
        if ($document->wasRecentlyCreated) {
            Audit::log('certificate.issued', 'issued_document', $document->id_document, null, ['id_registration' => $registration->id_registration]);
        }

        return $document;
    }

    /** Memenuhi syarat dan belum punya sertifikat. */
    public function ready(Event $event): Builder
    {
        return $this->attended($event)->where(fn (Builder $q) => $q->where('participation_type', 'Listener')->orWhereExists(self::presented(...)));
    }

    /**
     * Presenter yang hadir tetapi presentasinya belum ditandai: tidak akan mendapat sertifikat sampai ditandai.
     *
     * @return list<array{id_registration: int, id_attendance: int, name: string, title: string}>
     */
    public function unmarked(Event $event): array
    {
        $rows = $this->attended($event)->where('participation_type', '!=', 'Listener')->whereNotExists(self::presented(...))
            ->with(['participant', 'abstractSubmission'])->orderBy('id_registration')->get();
        $attendance = Attendance::whereIn('id_registration', $rows->pluck('id_registration'))->where('status_kehadiran', 'Hadir')->orderByDesc('id_attendance')->pluck('id_attendance', 'id_registration');

        return $rows->map(fn (Registration $r) => [
            'id_registration' => $r->id_registration, 'id_attendance' => (int) $attendance[$r->id_registration],
            'name' => $r->participant?->full_name ?: '-', 'title' => (string) $r->abstractSubmission?->judul_abstrak,
        ])->values()->all();
    }

    public function issuedCount(Event $event): int
    {
        return IssuedDocument::where('jenis_dokumen', 'Sertifikat')->whereHas('registration', fn ($q) => $q->where('id_event', $event->id_event))->count();
    }

    private function attended(Event $event): Builder
    {
        $min = max(1, (int) config('asic.certificate.min_attendance_sessions', 1));

        return Registration::query()->where('id_event', $event->id_event)->where('registration_status', 'Terdaftar')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('issued_document')->whereColumn('issued_document.id_registration', 'registration.id_registration')->where('jenis_dokumen', 'Sertifikat'))
            ->where(fn ($q) => $q->from('attendance')->selectRaw('count(*)')->whereColumn('attendance.id_registration', 'registration.id_registration')->where('status_kehadiran', 'Hadir'), '>=', $min);
    }

    private static function presented($query): void
    {
        $query->select(DB::raw(1))->from('attendance')->whereColumn('attendance.id_registration', 'registration.id_registration')
            ->where('status_kehadiran', 'Hadir')->where('status_presentasi', 'Sudah');
    }
}
