<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impide que el navegador almacene en caché vistas autenticadas, formularios de acceso
 * o recursos sensibles para que el botón "Atrás" no exponga sesiones ya cerradas.
 */
class NoCacheAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $esRutaSensible = Auth::guard('web')->check()
            || $request->is('dashboard*', 'login', 'logout', 'examen*', 'simulador*', 'sandbox*', 'admin*');

        if ($esRutaSensible && method_exists($response, 'headers')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT');
        }

        return $response;
    }
}

