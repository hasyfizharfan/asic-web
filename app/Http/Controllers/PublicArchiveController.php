<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\ArchiveService;
use App\Services\PublicContent;
use App\Support\InfoContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

/** KF-29: arsip publik edisi seminar berstatus Arsip (tanpa data pribadi). */
class PublicArchiveController extends Controller
{
    public function __construct(private readonly ArchiveService $archive, private readonly PublicContent $content) {}

    /** Publikasi edisi sebelumnya (Konten > Publikasi ASIC sebelumnya), dikelompokkan per nama edisi. */
    private function publications(): Collection
    {
        return $this->content->blocks($this->content->activeEvent(), ['past_publication'])->toBase()
            ->groupBy(fn ($b) => trim(Str::before((string) $b->judul_id, ':')));
    }

    private function filters(Request $request): array
    {
        $request->validate(['q' => ['sometimes', 'nullable', 'string', 'max:100'], 'year' => ['sometimes', 'nullable', 'integer', 'min:2000', 'max:2100'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:50']]);

        return [$request->filled('q') ? $request->string('q')->toString() : null, $request->filled('year') ? $request->integer('year') : null];
    }

    #[OA\Get(path: '/api/public/archive', summary: 'Daftar edisi seminar terarsip', tags: ['Publik'],
        parameters: [new OA\Parameter(name: 'q', in: 'query', required: false, schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'year', in: 'query', required: false, schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Daftar edisi')])]
    public function index(Request $request): JsonResponse
    {
        [$q, $year] = $this->filters($request);
        $page = $this->archive->paginate($q, $year, $request->integer('per_page', 12));

        return response()->json(['success' => true,
            'data' => collect($page->items())->map(fn (Event $e) => ['id_event' => $e->id_event, 'nama_event' => $e->nama_event, 'tema' => $e->tema, 'tanggal_mulai' => $e->tanggal_mulai, 'tanggal_selesai' => $e->tanggal_selesai, 'lokasi' => $e->lokasi, 'jumlah_peserta' => $this->archive->stats($e)['registrations']])->all(),
            'pagination' => ['total' => $page->total(), 'current_page' => $page->currentPage(), 'last_page' => $page->lastPage()]]);
    }

    #[OA\Get(path: '/api/public/archive/{id_event}', summary: 'Detail edisi terarsip', tags: ['Publik'],
        parameters: [new OA\Parameter(name: 'id_event', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'Detail'), new OA\Response(response: 404, description: 'Bukan edisi terarsip')])]
    public function show(int $id_event): JsonResponse
    {
        $event = Event::where('status_event', 'Arsip')->findOrFail($id_event);

        return response()->json(['success' => true, 'data' => $this->archive->detail($event)]);
    }

    public function page(Request $request): View
    {
        [$q, $year] = $this->filters($request);

        $events = $this->archive->paginate($q, $year);
        $covers = collect($events->items())->mapWithKeys(fn (Event $e) => [$e->nama_event => ($p = $this->content->photos($e)->first()) ? Storage::disk('public')->url($p->file_path) : null])->filter()->all();

        return view('public.info.archive', ['events' => $events, 'years' => $this->archive->years(), 'q' => $q, 'year' => $year, 'covers' => $covers, 'publications' => $this->publications()]);
    }

    public function detailPage(int $id_event): View
    {
        $event = Event::where('status_event', 'Arsip')->find($id_event);
        abort_unless($event, Response::HTTP_NOT_FOUND);

        return view('public.info.archive-detail', [
            'detail' => $this->archive->detail($event),
            'publications' => $this->publications()->get($event->nama_event, collect()),
            'curated' => isset(InfoContent::PAST_SPEAKERS[$event->nama_event]),
        ]);
    }
}
