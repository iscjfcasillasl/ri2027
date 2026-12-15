<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware global de cabeceras de seguridad HTTP y CSP Enforced con Nonce (PLA-144 / PLA-147).
 * - Genera un nonce criptográfico único por petición HTTP y lo propaga a Vite y Blade.
 * - Aplica Content-Security-Policy ENFORCED en todas las respuestas (sin depender solo de Report-Only).
 * - En rutas de autenticación sin scripts inline (/login, /recuperar-contrasena, /restablecer-contrasena),
 *   aplica script-src estricto basado en nonce + script-src-attr 'none' (cero 'unsafe-inline' / 'unsafe-eval').
 */
class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);
        Vite::useCspNonce($nonce);
        View::share('cspNonce', $nonce);

        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), payment=(), camera=(self)');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (! $response->headers->has('Content-Security-Policy')) {
            $directivasBase = [
                "default-src 'self'",
                "base-uri 'self'",
                "form-action 'self' https://accounts.google.com",
                "object-src 'none'",
                "frame-src 'self' blob:",
                "frame-ancestors 'self'",
                "img-src 'self' data: blob: https://*.googleusercontent.com",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net",
                "font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net",
                "connect-src 'self' https://accounts.google.com",
            ];

            $esRutaAuthEstricta = $request->is('login', 'recuperar-contrasena', 'restablecer-contrasena', 'restablecer-contrasena/*');

            if ($esRutaAuthEstricta) {
                $cspEstricta = implode('; ', array_merge($directivasBase, [
                    "script-src 'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
                    "script-src-attr 'none'",
                ])) . ';';
                $response->headers->set('Content-Security-Policy', $cspEstricta);
            } else {
                // CSP Enforced estructural global (bloquea orígenes externos no autorizados, object-src, clickjacking y form hijacking)
                $cspEnforced = implode('; ', array_merge($directivasBase, [
                    "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
                ])) . ';';
                $response->headers->set('Content-Security-Policy', $cspEnforced);

                // Telemetría estricta sin unsafe-inline para auditar cualquier regresión en handlers residuales
                if (! $response->headers->has('Content-Security-Policy-Report-Only')) {
                    $cspReportOnly = implode('; ', array_merge($directivasBase, [
                        "script-src 'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
                        "script-src-attr 'none'",
                    ])) . ';';
                    $response->headers->set('Content-Security-Policy-Report-Only', $cspReportOnly);
                }
            }
        }

        return $response;
    }
}
