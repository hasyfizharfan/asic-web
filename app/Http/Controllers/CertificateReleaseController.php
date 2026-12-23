<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Models\Event;
use App\Services\CertificateReleaser;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Waktu rilis sertifikat serentak: dilihat dan diatur Sekretariat dan Admin (izin manage_registrations). */
class CertificateReleaseController extends Controller
{
    use ApiResponses;

    public function __construct(private CertificateReleaser $releaser) {}

    public function show(int $id_event): JsonResponse
    {
        return $this->ok('OK', $this->payload(Event::findOrFail($id_event)));
    }

    public function update(Request $request, int $id_event): JsonResponse
    {
        $event = Event::findOrFail($id_event);
        $data = $request->validate(['release_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now']], [
            'release_at.required' => __('asic-documents.release.future'), 'release_at.date_format' => __('asic-documents.release.future'), 'release_at.after' => __('asic-documents.release.future'),
        ]);

        return $this->save($event, Carbon::createFromFormat('Y-m-d\TH:i', $data['release_at'])->startOfMinute(), 'certificate_release.scheduled', 'saved');
    }

    public function now(int $id_event): JsonResponse
    {
        return $this->save(Event::findOrFail($id_event), now(), 'certificate_release.now', 'released_now');
    }

    private function save(Event $event, Carbon $at, string $action, string $message): JsonResponse
    {
        $event->update(['sertifikat_rilis_pada' => $at]);
        Audit::log($action, 'event', $event->id_event, null, ['release_at' => $at->toDateTimeString()]);

        return $this->ok(__('asic-documents.release.'.$message, ['date' => $event->certificateReleaseLabel()]), $this->payload($event));
    }

    /** @return array<string, mixed> */
    private function payload(Event $event): array
    {
        return [
            'release_at' => $event->certificateReleaseAt()?->format('Y-m-d\TH:i'),
            'label' => $event->certificateReleaseLabel(),
            'released' => $event->certificatesReleased(),
            'before_end' => $event->certificateReleaseAt() !== null && $event->tanggal_selesai && $event->certificateReleaseAt()->lte(Carbon::parse($event->tanggal_selesai)->setTime(17, 0)),
            'ready' => $this->releaser->ready($event)->count(),
            'issued' => $this->releaser->issuedCount($event),
            'unmarked' => $this->releaser->unmarked($event),
        ];
    }
}
