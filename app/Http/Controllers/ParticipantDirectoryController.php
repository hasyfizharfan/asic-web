<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Models\UserAccount;
use App\Services\ParticipantDirectory;
use App\Support\Excel\XlsxWriter;
use App\Support\PermissionMatrix;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use ZipArchive;

/** Tabel peserta per peran (layar, data JSON, ekspor Excel) dan unduhan seluruh slide presentasi. */
class ParticipantDirectoryController extends Controller
{
    public function __construct(private readonly ParticipantDirectory $directory) {}

    public function page(Request $request, string $view): View
    {
        $this->authorizeView($request, $view);
        $events = Event::whereIn('status_event', ['Aktif', 'Selesai', 'Arsip'])->orderByRaw("status_event = 'Aktif' desc")->orderByDesc('tanggal_mulai')->get(['id_event', 'nama_event']);

        return view('directory.index', [
            'view' => $view, 'portal' => $view === 'presentations' ? 'secretariat' : $view, 'events' => $events,
            'columns' => ParticipantDirectory::VIEWS[$view][1], 'main' => ParticipantDirectory::VIEWS[$view][3], 'filters' => $this->directory->options($view),
        ]);
    }

    public function data(Request $request, string $view): JsonResponse
    {
        $this->authorizeView($request, $view);
        $f = $this->filters($request);
        $page = $this->directory->paginate($view, $f);

        return response()->json([
            'success' => true, 'data' => $page->items(), 'counts' => $this->directory->counts($view, $f),
            // Tim Abstrak menilai tanpa tahu siapa penulisnya, jadi jumlah orang tidak dikirim.
            'people' => $view === 'reviewer' ? null : $this->directory->people($view, $f),
            'pagination' => ['total' => $page->total(), 'current_page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function export(Request $request, string $view): Response
    {
        $this->authorizeView($request, $view);
        [$heads, $rows] = $this->directory->export($view, $this->filters($request));
        $name = Str::slug(__("asic-directory.views.$view.title"));

        return response((new XlsxWriter)->addSheet('Data', $heads, $rows)->toString(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$name.'-'.now()->format('Ymd-Hi').'.xlsx"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Semua slide yang cocok dengan saringan dalam satu ZIP, dinamai ID_Nama belakang_Institusi. */
    public function slides(Request $request): BinaryFileResponse|RedirectResponse
    {
        $this->authorizeView($request, 'presentations');
        abort_unless(class_exists(ZipArchive::class), Response::HTTP_NOT_IMPLEMENTED);
        $path = tempnam(sys_get_temp_dir(), 'asic-ppt');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $disk = Storage::disk('local');
        $count = 0;
        $this->directory->query('presentations', ['uploaded' => '1'] + $this->filters($request))->chunk(100, function ($chunk) use ($zip, $disk, &$count): void {
            foreach ($chunk as $registration) {
                /** @var Registration $registration */
                $file = $registration->participantFiles->where('jenis_file', 'Presentasi')->sortByDesc('id_file')->first();
                if (! $file || ! $disk->exists($file->file_path)) {
                    continue;
                }
                $name = collect([$registration->id_registration, $registration->participant?->last_name ?: $registration->participant?->first_name, $registration->participant?->institution])
                    ->filter()->map(fn ($part) => trim(preg_replace('/[\\\\\/:*?"<>|]+/', ' ', (string) $part)))->implode('_');
                $folder = config('abstract-scopes.'.$registration->abstractSubmission?->scope, $registration->abstractSubmission?->scope) ?: 'Other';
                $zip->addFile($disk->path($file->file_path), $folder.'/'.$name.'.'.pathinfo((string) $file->nama_file, PATHINFO_EXTENSION));
                $count++;
            }
        });
        $zip->close();
        if ($count === 0) {
            @unlink($path);

            return redirect()->route('portal.secretariat.presentations')->with('error', __('asic-directory.zip_empty'));
        }

        return response()->download($path, 'asic-presentations-'.now()->format('Ymd-Hi').'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        $names = ['payment', 'abstract', 'type', 'mode', 'category', 'currency', 'publication', 'scope', 'method', 'trip', 'presented', 'certificate', 'uploaded', 'sort'];

        return $request->validate(['search' => ['nullable', 'string', 'max:120'], 'id_event' => ['nullable', 'integer'], 'per_page' => ['nullable', 'integer'], 'page' => ['nullable', 'integer', 'min:1']]
            + array_fill_keys($names, ['nullable', 'string', 'max:60']));
    }

    private function authorizeView(Request $request, string $view): void
    {
        abort_unless(isset(ParticipantDirectory::VIEWS[$view]), Response::HTTP_NOT_FOUND);
        $user = $request->user();
        abort_unless($user instanceof UserAccount && app(PermissionMatrix::class)->allows($user, ParticipantDirectory::VIEWS[$view][0], 'view_only'), Response::HTTP_FORBIDDEN);
    }
}
