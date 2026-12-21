<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDigitalSignatureRequest;
use App\Models\DigitalSignature;
use App\Models\Role;
use App\Support\Audit;
use App\Support\CertificateLayout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class DigitalSignatureController extends Controller
{
    /** Peran yang tanda tangannya tercetak di surat resmi. */
    private const LETTER_ROLES = ['chair' => Role::ROLE_ADMIN, 'treasurer' => Role::ROLE_BENDAHARA];

    /**
     * Menampilkan daftar tanda tangan dan stempel digital per peran.
     */
    #[OA\Get(
        path: '/api/digital-signatures',
        summary: 'Daftar Tanda Tangan dan Stempel Digital Peran',
        description: 'Mendapatkan daftar seluruh tanda tangan digital dan stempel kepanitiaan berdasarkan role.',
        tags: ['Tanda Tangan Digital'],
        security: [['sanctumAuth' => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Daftar tanda tangan digital berhasil dimuat',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                    ]
                )
            ),
        ]
    )]
    public function index(): JsonResponse
    {
        $signatures = DigitalSignature::with('role')->get();
        $signatures->each(function (DigitalSignature $signature): void {
            $signature->privateFilePath('file_ttd');
            $signature->privateFilePath('file_stempel');
        });

        return response()->json([
            'success' => true,
            'data' => $signatures,
            'cards' => self::cards(),
        ], Response::HTTP_OK);
    }

    /**
     * Menampilkan tanda tangan & stempel untuk suatu peran (Role).
     */
    #[OA\Get(
        path: '/api/digital-signatures/role/{id_role}',
        summary: 'Tanda Tangan dan Stempel Digital Berdasarkan Role',
        description: 'Mendapatkan berkas tanda tangan dan stempel untuk peran kepanitiaan tertentu.',
        tags: ['Tanda Tangan Digital'],
        security: [['sanctumAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id_role',
                in: 'path',
                required: true,
                description: 'ID Peran (Role)',
                schema: new OA\Schema(type: 'integer', example: 3)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Berkas tanda tangan digital peran ditemukan',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'data', type: 'object'),
                        new OA\Property(property: 'ttd_url', type: 'string'),
                        new OA\Property(property: 'stempel_url', type: 'string', nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Berkas belum diunggah untuk peran ini'),
        ]
    )]
    public function showByRole(int $id_role): JsonResponse
    {
        $signature = DigitalSignature::with('role')
            ->where('id_role', $id_role)
            ->latest('tanggal_upload')
            ->first();

        if (! $signature) {
            return response()->json([
                'success' => false,
                'message' => __('asic-api.messages.berkas_tanda_tangan_digital_dan_stempel_untuk_pera'),
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'data' => $signature,
            'ttd_url' => $signature->ttd_url,
            'stempel_url' => $signature->stempel_url,
        ], Response::HTTP_OK);
    }

    #[OA\Get(
        path: '/api/digital-signatures/role/{id_role}/files/{file_type}',
        summary: 'Sajikan Berkas Tanda Tangan atau Stempel',
        description: 'Menyajikan gambar privat bagi pengguna yang memiliki izin melihat tanda tangan digital.',
        tags: ['Tanda Tangan Digital'],
        security: [['sanctumAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id_role', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'file_type', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['ttd', 'stempel'])),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Gambar tanda tangan atau stempel'),
            new OA\Response(response: 404, description: 'Berkas tidak ditemukan'),
            new OA\Response(response: 403, description: 'Akses ditolak'),
        ]
    )]
    public function file(int $id_role, string $file_type): Response
    {
        abort_unless(in_array($file_type, ['ttd', 'stempel'], true), Response::HTTP_NOT_FOUND);

        $signature = DigitalSignature::where('id_role', $id_role)
            ->latest('tanggal_upload')
            ->firstOrFail();
        $attribute = $file_type === 'ttd' ? 'file_ttd' : 'file_stempel';
        $path = $signature->privateFilePath($attribute);
        abort_unless($path, Response::HTTP_NOT_FOUND);

        $disk = Storage::disk('local');

        return $disk->response($path, basename($path), [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Mengunggah atau memperbarui tanda tangan dan stempel digital berbasis peran (Poin 6).
     */
    #[OA\Post(
        path: '/api/digital-signatures',
        summary: 'Unggah / Perbarui Tanda Tangan dan Stempel Digital Peran',
        description: 'Menyimpan berkas transparan tanda tangan digital dan stempel kepanitiaan (Khusus pemilik peran atau Admin).',
        tags: ['Tanda Tangan Digital'],
        security: [['sanctumAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['id_role', 'file_ttd'],
                    properties: [
                        new OA\Property(property: 'id_role', type: 'integer', example: 3),
                        new OA\Property(property: 'file_ttd', type: 'string', format: 'binary'),
                        new OA\Property(property: 'file_stempel', type: 'string', format: 'binary'),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Tanda tangan dan stempel digital berhasil disimpan',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string'),
                        new OA\Property(property: 'data', type: 'object'),
                        new OA\Property(property: 'ttd_url', type: 'string'),
                        new OA\Property(property: 'stempel_url', type: 'string', nullable: true),
                    ]
                )
            ),
            new OA\Response(response: 403, description: 'Akses ditolak (bukan pemilik peran atau Admin)'),
        ]
    )]
    public function store(StoreDigitalSignatureRequest $request): JsonResponse
    {
        $targetRoleId = $request->integer('id_role');

        $targetRole = Role::findOrFail($targetRoleId);

        // Selain Admin, pengguna hanya boleh mengunggah tanda tangan untuk perannya sendiri
        // (mis. Bendahara untuk invoice & receipt). Mencegah peran lain mengganti tanda tangan Ketua.
        $actor = $request->user();
        if ($actor?->role?->nama_role !== Role::ROLE_ADMIN && $actor?->id_role !== $targetRole->id_role) {
            return response()->json([
                'success' => false,
                'message' => __('asic-api.messages.anda_hanya_dapat_mengunggah_tanda_tangan_untuk_per'),
            ], Response::HTTP_FORBIDDEN);
        }

        $ttdFile = $request->file('file_ttd');
        $ttdPath = $ttdFile->store('signatures/ttd', 'local');

        $stempelPath = null;
        if ($request->hasFile('file_stempel')) {
            $stempelFile = $request->file('file_stempel');
            $stempelPath = $stempelFile->store('signatures/stempel', 'local');
        }

        $existing = DigitalSignature::where('id_role', $targetRoleId)->first();
        $old = $existing ? [$existing->file_ttd, $stempelPath ? $existing->file_stempel : null] : [];
        $existing?->privateFilePath('file_stempel');

        $signature = DigitalSignature::updateOrCreate(
            ['id_role' => $targetRoleId],
            [
                'file_ttd' => $ttdPath,
                'file_stempel' => $stempelPath ?? ($existing?->file_stempel),
                'tanggal_upload' => now(),
            ]
        );
        $this->deleteUnused($old);

        return response()->json([
            'success' => true,
            'message' => "Tanda tangan dan stempel digital untuk peran '{$targetRole->nama_role}' berhasil disimpan.",
            'data' => $signature,
            'ttd_url' => $signature->ttd_url,
            'stempel_url' => $signature->stempel_url,
        ], Response::HTTP_OK);
    }

    /** Gambar berdasarkan baris tanda tangan (juga untuk penanda tangan tanpa peran). */
    public function signerFile(int $id, string $file_type): Response
    {
        $path = DigitalSignature::findOrFail($id)->privateFilePath($file_type === 'ttd' ? 'file_ttd' : 'file_stempel');
        abort_unless($path, Response::HTTP_NOT_FOUND);
        $disk = Storage::disk('local');

        return $disk->response($path, basename($path), ['Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'"]);
    }

    /** Tambah ($id kosong) atau ubah penanda tangan. Khusus Admin; peran lain hanya boleh mengubah miliknya. */
    public function saveSigner(Request $request, ?int $id = null): JsonResponse
    {
        $signature = $id ? DigitalSignature::findOrFail($id) : new DigitalSignature;
        $actor = $request->user();
        abort_unless($actor?->role?->nama_role === Role::ROLE_ADMIN || ($signature->id_role && $actor?->id_role === $signature->id_role), Response::HTTP_FORBIDDEN);
        $data = $request->validate([
            'nama' => [$signature->id_role ? 'nullable' : 'required', 'string', 'max:150'], 'jabatan' => ['nullable', 'string', 'max:150'],
            'file_ttd' => [$id ? 'nullable' : 'required', 'file', 'mimes:png,jpg,jpeg', 'max:2048'], 'file_stempel' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
        ], [], ['nama' => __('asic-admin.signatures_page.name'), 'file_ttd' => __('asic-admin.signatures_page.signature'), 'file_stempel' => __('asic-admin.signatures_page.stamp')]);

        $old = [];
        foreach (['file_ttd' => 'signatures/ttd', 'file_stempel' => 'signatures/stempel'] as $field => $folder) {
            if ($request->hasFile($field)) {
                $old[] = $signature->{$field};
                $signature->{$field} = $request->file($field)->store($folder, 'local');
            }
        }
        if (! $signature->id_role) {
            $signature->fill(['nama' => strip_tags($data['nama']), 'jabatan' => strip_tags((string) ($data['jabatan'] ?? '')) ?: null]);
        }
        $signature->tanggal_upload = now();
        $signature->save();
        $this->deleteUnused($old);
        Audit::log('digital_signature.saved', 'digital_signature', $signature->id_signature);

        return response()->json(['success' => true, 'message' => __('asic-admin.signatures_page.saved'), 'cards' => self::cards()], $id ? Response::HTTP_OK : Response::HTTP_CREATED);
    }

    /** Hapus penanda tangan tambahan. Milik Ketua dan Bendahara dipakai di surat resmi, jadi hanya bisa diganti. */
    public function destroy(Request $request, int $id): JsonResponse
    {
        abort_unless($request->user()?->role?->nama_role === Role::ROLE_ADMIN, Response::HTTP_FORBIDDEN);
        $signature = DigitalSignature::with('role')->findOrFail($id);
        if (in_array($signature->role?->nama_role, self::LETTER_ROLES, true) || CertificateLayout::uses($id)) {
            return response()->json(['success' => false, 'message' => __('asic-admin.signatures_page.in_use')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $files = [$signature->file_ttd, $signature->file_stempel];
        $signature->delete();
        $this->deleteUnused($files);
        Audit::log('digital_signature.deleted', 'digital_signature', $id);

        return response()->json(['success' => true, 'message' => __('asic-admin.signatures_page.deleted'), 'cards' => self::cards()]);
    }

    /**
     * Daftar untuk halaman Tanda tangan digital: Ketua dan Bendahara selalu ada, lalu penanda tangan lain.
     *
     * @return list<array<string, mixed>>
     */
    public static function cards(): array
    {
        $rows = DigitalSignature::with('role')->orderBy('id_signature')->get();
        $file = fn (?DigitalSignature $s, string $type) => $s?->{$type === 'ttd' ? 'file_ttd' : 'file_stempel'} ? route('api.digital-signatures.signer-files', ['id' => $s->id_signature, 'file_type' => $type]).'?v='.$s->tanggal_upload?->timestamp : null;
        $card = fn (?DigitalSignature $s, ?Role $role) => [
            'key' => $s ? 's'.$s->id_signature : 'r'.$role?->id_role, 'id' => $s?->id_signature, 'id_role' => $role?->id_role,
            'name' => ($s ?? (new DigitalSignature)->setRelation('role', $role))->signer_name, 'title' => ($s ?? (new DigitalSignature)->setRelation('role', $role))->signer_title,
            'letters' => array_search($role?->nama_role, self::LETTER_ROLES, true) ?: null, 'signature' => $file($s, 'ttd'), 'stamp' => $file($s, 'stempel'),
        ];
        $letters = Role::whereIn('nama_role', self::LETTER_ROLES)->get()->sortBy(fn (Role $r) => array_search($r->nama_role, array_values(self::LETTER_ROLES), true));

        return [
            ...$letters->map(fn (Role $role) => $card($rows->firstWhere('id_role', $role->id_role), $role))->values()->all(),
            ...$rows->reject(fn (DigitalSignature $s) => $s->id_role && $letters->contains('id_role', $s->id_role))->map(fn (DigitalSignature $s) => $card($s, $s->role))->values()->all(),
        ];
    }

    /** Berkas lama dihapus hanya bila tidak dipakai baris lain (Ketua dan Bendahara bisa memakai stempel yang sama). */
    private function deleteUnused(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            if (! DigitalSignature::where('file_ttd', $path)->orWhere('file_stempel', $path)->exists()) {
                Storage::disk('local')->delete($path);
                Storage::disk('public')->delete($path);
            }
        }
    }
}
