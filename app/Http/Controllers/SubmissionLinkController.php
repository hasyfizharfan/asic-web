<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\SubmissionLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tautan pengiriman makalah lengkap (prosiding dan jurnal), dikelola lewat Konten Website. */
class SubmissionLinkController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => SubmissionLinks::all()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'Prosiding' => ['nullable', 'url:https', 'max:500'],
            'Jurnal' => ['nullable', 'url:https', 'max:500'],
        ], ['url' => __('asic-content.submission.invalid')]);
        SubmissionLinks::save($data);
        Audit::log('submission_links.updated', 'app_setting', null);

        return response()->json(['success' => true, 'message' => __('asic-api.settings.saved'), 'data' => SubmissionLinks::all()]);
    }
}
