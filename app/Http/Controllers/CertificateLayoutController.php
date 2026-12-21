<?php

namespace App\Http\Controllers;

use App\Services\DocumentRenderer;
use App\Support\Audit;
use App\Support\CertificateLayout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Papan desain sertifikat (Admin, izin manage_document_templates). */
class CertificateLayoutController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $layout = CertificateLayout::save($this->layout($request));
        Audit::log('certificate_layout.updated', 'app_setting', null);

        return response()->json(['success' => true, 'message' => __('asic-studio.saved'), 'data' => $layout]);
    }

    public function reset(): JsonResponse
    {
        Audit::log('certificate_layout.reset', 'app_setting', null);

        return response()->json(['success' => true, 'data' => CertificateLayout::reset()]);
    }

    /** Unggah gambar latar atau gambar tambahan; disimpan privat dan digambar ulang agar metadatanya hilang. */
    public function upload(Request $request): JsonResponse
    {
        $request->validate(['image' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:8192', 'dimensions:max_width=6000,max_height=6000']]);
        $file = $request->file('image');
        $png = $file->getMimeType() === 'image/png';
        $image = @imagecreatefromstring((string) $file->get());
        abort_unless($image !== false, Response::HTTP_UNPROCESSABLE_ENTITY);
        if (imagesx($image) > 2600) {
            $scaled = imagescale($image, 2600);
            $image = $scaled ?: $image;
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        $png ? imagepng($image, null, 6) : imagejpeg($image, null, 88);
        $name = Str::uuid().($png ? '.png' : '.jpg');
        Storage::disk('local')->put(CertificateLayout::FOLDER.'/'.$name, (string) ob_get_clean());

        return response()->json(['success' => true, 'data' => ['source' => $name, 'url' => route('api.certificate-layout.asset', $name), 'ratio' => imagesx($image) / max(1, imagesy($image))]], Response::HTTP_CREATED);
    }

    public function asset(string $name, DocumentRenderer $renderer): HttpResponse
    {
        abort_unless(in_array($name, CertificateLayout::SOURCES, true) || CertificateLayout::isAsset($name), Response::HTTP_NOT_FOUND);
        $data = CertificateLayout::image($name, $renderer->signer('Sertifikat'));
        abort_if($data === null, Response::HTTP_NOT_FOUND);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($data) ?: 'image/png';

        return response($data, 200, ['Content-Type' => $mime === 'text/xml' || $mime === 'text/plain' ? 'image/svg+xml' : $mime, 'Cache-Control' => 'private, max-age=60', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'"]);
    }

    /** Simpan rancangan sementara (10 menit) lalu kembalikan alamat PDF contohnya. */
    public function draft(Request $request): JsonResponse
    {
        $token = (string) Str::uuid();
        Cache::put("certificate-draft:$token", ['layout' => CertificateLayout::clean($this->layout($request)), 'listener' => $request->boolean('listener')], now()->addMinutes(10));

        return response()->json(['success' => true, 'data' => ['url' => route('api.certificate-layout.preview', $token)]]);
    }

    public function preview(string $token, DocumentRenderer $renderer): HttpResponse
    {
        $draft = Cache::get("certificate-draft:$token");
        abort_unless(is_array($draft), Response::HTTP_NOT_FOUND);
        $context = DocumentTemplateController::sampleContext('001/CERT/4th ASIC/2027');
        if ($draft['listener']) {
            $context = ['participation_type' => 'Listener', 'is_presenter' => false, 'abstract_title' => null] + $context;
        }

        return response($renderer->render('Sertifikat', $context + ['layout' => $draft['layout']]), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="certificate-preview.pdf"', 'Cache-Control' => 'no-store']);
    }

    private function layout(Request $request): array
    {
        return $request->validate(['layout' => ['required', 'array'], 'layout.elements' => ['required', 'array', 'max:60'], 'layout.background' => ['nullable', 'string', 'max:60'], 'layout.paper' => ['nullable', 'string', 'max:9'], 'layout.frame' => ['nullable', 'array']])['layout'];
    }
}
