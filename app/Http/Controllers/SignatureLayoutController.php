<?php

namespace App\Http\Controllers;

use App\Services\DocumentRenderer;
use App\Support\Audit;
use App\Support\SignatureLayout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Papan letak tanda tangan dan stempel untuk surat resmi (Admin, izin manage_document_templates). */
class SignatureLayoutController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $layouts = $request->validate(['layouts' => ['required', 'array'], 'layouts.*' => ['array']])['layouts'];
        $saved = SignatureLayout::save($layouts);
        Audit::log('signature_layout.updated', 'app_setting', null, null, ['jenis' => implode(',', array_keys($layouts))]);

        return response()->json(['success' => true, 'message' => __('asic-studio.saved'), 'data' => $saved]);
    }

    /** Rancangan sementara (10 menit). plain = tanpa gambar, dengan penanda letak, untuk alas papan. */
    public function draft(Request $request): JsonResponse
    {
        $data = $request->validate(['jenis' => ['required', Rule::in(SignatureLayout::DOCUMENTS)], 'layout' => ['required', 'array'], 'plain' => ['boolean']]);
        $token = (string) Str::uuid();
        Cache::put("signature-draft:$token", ['jenis' => $data['jenis'], 'layout' => SignatureLayout::clean($data['layout']), 'plain' => $request->boolean('plain')], now()->addMinutes(10));

        return response()->json(['success' => true, 'data' => ['url' => route('api.signature-layout.preview', $token)]]);
    }

    public function preview(string $token, DocumentRenderer $renderer): HttpResponse
    {
        $draft = Cache::get("signature-draft:$token");
        abort_unless(is_array($draft), Response::HTTP_NOT_FOUND);
        $numbers = ['LOA' => '001/CP/4th ASIC/2027', 'Penolakan' => '001/4th ASIC/2027', 'Invoice' => '001/INV/4th ASIC/2027', 'Receipt' => '001/CP/4th ASIC/2027'];
        $pdf = $renderer->render($draft['jenis'], ['signature_layout' => $draft['layout'], 'studio' => $draft['plain']] + DocumentTemplateController::sampleContext($numbers[$draft['jenis']]));

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="document-preview.pdf"', 'Cache-Control' => 'no-store']);
    }

    /** Gambar tanda tangan/stempel penanda tangan dokumen itu (Ketua atau Bendahara). */
    public function asset(string $jenis, string $source, DocumentRenderer $renderer): HttpResponse
    {
        abort_unless(in_array($jenis, SignatureLayout::DOCUMENTS, true), Response::HTTP_NOT_FOUND);
        $uri = $renderer->signer($jenis)[$source === 'signature' ? 'ttd' : 'stempel'] ?? null;
        abort_if($uri === null, Response::HTTP_NOT_FOUND);

        return response((string) base64_decode(Str::after($uri, 'base64,'), true), 200, [
            'Content-Type' => Str::between($uri, 'data:', ';'), 'Cache-Control' => 'private, max-age=60', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
        ]);
    }
}
