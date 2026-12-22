<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Requests\StorePaperRequest;
use App\Models\Registration;
use App\Models\Role;
use App\Services\PaperFamily;
use App\Services\SeminarRegistrar;
use App\Services\StaffNotifier;
use App\Support\PermissionMatrix;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Abstrak ke-2 dan ke-3 seorang peserta (K-20). */
class PaperController extends Controller
{
    use ApiResponses;

    #[OA\Post(
        path: '/api/registrations/{id_registration}/papers',
        summary: 'Kirim abstrak tambahan (maksimal tiga abstrak per peserta)',
        description: 'Membuat registrasi baru di bawah registrasi utama. Abstrak yang ditolak tidak dihitung. Bila diterima, biaya registrasinya 50% (biaya publikasi tetap penuh).',
        tags: ['Abstrak'],
        security: [['sanctumAuth' => []]],
        parameters: [new OA\Parameter(name: 'id_registration', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 201, description: 'Abstrak tambahan terkirim'),
            new OA\Response(response: 403, description: 'Bukan pemilik registrasi'),
            new OA\Response(response: 409, description: 'Batas tiga abstrak tercapai atau pendaftaran sudah ditutup'),
            new OA\Response(response: 422, description: 'Validasi gagal'),
        ]
    )]
    public function store(StorePaperRequest $request, int $id_registration, PaperFamily $papers): JsonResponse
    {
        $registration = Registration::with('participant')->findOrFail($id_registration);
        $user = $request->user();
        if ($registration->participant?->id_user !== $user->id_user && ! app(PermissionMatrix::class)->allows($user, 'manage_registrations')) {
            return $this->fail(__('asic-api.messages.anda_tidak_memiliki_hak_akses_untuk_mengunggah_abs'), Response::HTTP_FORBIDDEN);
        }

        $data = $request->validated();
        if ($data['metode_presentasi'] === 'Poster' && SeminarRegistrar::posterNeedsOnsite('Poster Presenter', $registration->attendance_mode)) {
            throw ValidationException::withMessages(['metode_presentasi' => __('asic-api.messages.poster_onsite_only')]);
        }

        $path = $request->file('file_abstrak')->store('abstracts', 'local');
        try {
            $result = $papers->add($registration, $data, $path);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        if (isset($result['error'])) {
            Storage::disk('local')->delete($path);

            return $this->fail(__('asic-api.papers.'.$result['error'], ['max' => PaperFamily::MAX_PAPERS]), Response::HTTP_CONFLICT);
        }

        $abstract = $result['abstract'];
        app(StaffNotifier::class)->notifyRole(
            Role::ROLE_TIM_ABSTRAK, 'abstract_submitted',
            StaffNotifier::url('portal.reviewer.abstracts.show', ['id' => $abstract->id_abstract]),
            ['title' => Str::limit((string) $abstract->judul_abstrak, 90), 'scope' => $abstract->scope ?: '-'],
        );

        return $this->ok(__('asic-api.papers.sent'), ['id_registration' => $result['registration']->id_registration, 'id_abstract' => $abstract->id_abstract], Response::HTTP_CREATED);
    }
}
