<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AutenticacionSesionUnicaService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarSesionUnica
{
    public function __construct(
        protected AutenticacionSesionUnicaService $sesionService
    ) {}

    /**
     * Valida que el usuario autenticado mantenga la sesión única activa.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('logout', 'api/logout')) {
            return $next($request);
        }

        if (Auth::check()) {
            /** @var User $usuario */
            $usuario = Auth::user();

            if (!$this->sesionService->esSesionActivaValida($usuario)) {
                $this->sesionService->cerrarSesionPorConcurrencia();

                if ($request->expectsJson()) {
                    return response()->json([
                        'mensaje' => 'Tu sesión ha sido finalizada automáticamente debido a que se inició sesión en otra ventana, navegador o equipo.',
                        'sesion_invalida' => true,
                    ], 401);
                }

                return redirect('/')->withErrors([
                    'sesion' => 'Tu sesión ha sido finalizada automáticamente debido a que se inició sesión en otra ventana, navegador o equipo. Si estabas en un examen, tu progreso y respuestas han quedado íntegramente resguardados.',
                ]);
            }
        }

        return $next($request);
    }
}
