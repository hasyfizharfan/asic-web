<?php

namespace App\Http\Middleware;

use App\Models\UserAccount;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Akun yang dinonaktifkan Admin langsung kehilangan akses, tidak menunggu sesinya habis. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');
        if (! $user instanceof UserAccount || $user->isActive()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        $message = __('asic-api.messages.akun_anda_berstatus_nonaktif_silakan_hubungi_admin');

        return $request->expectsJson() || $request->is('api/*')
            ? response()->json(['success' => false, 'message' => $message], Response::HTTP_UNAUTHORIZED)
            : redirect()->route('login')->with('error', $message);
    }
}
