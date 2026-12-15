<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rechaza tokens JWT explícitamente revocados tras cierre de sesión (/logout o /api/logout).
 */
class VerificarJwtNoRevocadoMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if (! empty($bearer) && Cache::has('jwt:revoked:' . hash('sha256', $bearer))) {
            return response()->json([
                'message' => 'El token de sesión fue destruido al cerrar sesión. Inicia sesión nuevamente.',
            ], 401);
        }

        return $next($request);
    }
}

