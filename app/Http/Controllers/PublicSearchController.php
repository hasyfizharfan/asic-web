<?php

namespace App\Http\Controllers;

use App\Services\InfoSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pencarian halaman informasi publik. JSON dipakai untuk saran saat mengetik. */
class PublicSearchController extends Controller
{
    public function __invoke(Request $request, InfoSearch $search): View|JsonResponse
    {
        $q = trim((string) $request->string('q')->limit(80, ''));
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $search->find($q, 6)]);
        }

        return view('public.info.search', ['q' => $q, 'results' => $search->find($q)]);
    }
}
