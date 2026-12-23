<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar (audit QA 18 Nov 2026): cegah halaman dibingkai situs lain (clickjacking),
 * cegah tebakan tipe berkas, batasi Referer, dan hanya izinkan kamera untuk situs ini (pemindai QR).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=(), payment=()',
        ];
        // Hanya untuk halaman: aturan object-src pada berkas PDF bisa mematikan penampil PDF browser.
        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            $headers['Content-Security-Policy'] = "base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'";
        }
        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
