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
use Illuminate\Validation\ValidationException;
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

    /** Unggah template jadi (gambar satu halaman; PDF diubah menjadi gambar di browser). Digambar ulang agar metadatanya hilang. */
    public function upload(Request $request): JsonResponse
    {
        $request->validate(['template' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:10240', 'dimensions:min_width=600,min_height=400,max_width=6000,max_height=6000']]);
        $image = @imagecreatefromstring((string) $request->file('template')->get());
        abort_unless($image !== false, Response::HTTP_UNPROCESSABLE_ENTITY);
        $ratio = imagesx($image) / imagesy($image);
        if ($ratio < CertificateLayout::RATIO[0] || $ratio > CertificateLayout::RATIO[1]) {
            throw ValidationException::withMessages(['template' => __('asic-studio.certificate.bad_ratio')]);
        }
        $k = min(1, 2600 / max(imagesx($image), imagesy($image)));
        [$w, $h] = [(int) round(imagesx($image) * $k), (int) round(imagesy($image) * $k)];
        $sheet = imagecreatetruecolor($w, $h);
        imagefill($sheet, 0, 0, imagecolorallocate($sheet, 255, 255, 255));
        imagecopyresampled($sheet, $image, 0, 0, 0, 0, $w, $h, imagesx($image), imagesy($image));
        ob_start();
        imagejpeg($sheet, null, 90);
        $name = Str::uuid().'.jpg';
        Storage::disk('local')->put(CertificateLayout::FOLDER.'/'.$name, (string) ob_get_clean());
        [$width, $height] = CertificateLayout::sheet($w / $h);

        return response()->json(['success' => true, 'data' => ['template' => $name, 'width' => $width, 'height' => $height]], Response::HTTP_CREATED);
    }

    public function asset(string $name): HttpResponse
    {
        $data = CertificateLayout::image($name);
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
        return $request->validate(['layout' => ['required', 'array'], 'layout.elements' => ['present', 'array', 'max:80'], 'layout.template' => ['nullable', 'string', 'max:60']])['layout'];
    }
}
