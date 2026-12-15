<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\SandboxGuardService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de Aislamiento Estricto para Sesiones Sandbox / Simulador (/simulador).
 * Permite la operación completa vinculada a datos Demo, bloqueando modificaciones a
 * configuraciones oficiales, registros de producción y cualquier cambio de contraseña.
 */
class BloquearEscrituraSandboxMiddleware
{
    public function __construct(
        private readonly SandboxGuardService $sandboxGuard
    ) {}

    /**
     * Rutas mutantes permitidas en modo Sandbox/Demo (Allowlist operativo acotado en controladores).
     *
     * @var list<string>
     */
    private const RUTAS_MUTANTES_PERMITIDAS = [
        'sandbox/*',
        'simulador/*',
        'logout',
        'api/logout',
        'usuario/preferencias',
        'usuario/avatar/subir',
        'usuario/avatar/eliminar',
        'usuario/perfil/actualizar-datos',
        'usuario/estudiante/actualizar-datos',
        'dashboard/examen/*',
        'dashboard/banco-reactivos/*',
        'dashboard/banco-reactivos/distribuir-equitativamente',
        'dashboard/fases/generar-examenes-pendientes',
        'dashboard/alumnos/registrar',
        'dashboard/alumnos/importar-csv',
        'dashboard/examen/ensamblar',
        'institucional/alumnos/validar',
        'institucional/alumnos/*/actualizar',
        'dashboard/planteles-ems/docentes/*',
        'dashboard/coordinadores/*',
        'institucional/reprogramaciones/*',
        'institucional/evaluar-sustentante',
        'estudiante/psicometrico/*',
        'estudiante/documento/enviar-correo',
        'mision-instinto/*',
        'api/mision-instinto/*',
        'api/telemetria',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->sandboxGuard->esSandboxActivo($request)) {
            return $next($request);
        }

        if ($request->isMethod('GET') || $request->isMethod('HEAD') || $request->isMethod('OPTIONS')) {
            return $next($request);
        }

        // Prohibición absoluta de cambio, recuperación o reseteo de contraseñas en Sandbox
        if ($this->sandboxGuard->solicitaCambioContrasena($request)) {
            $mensajePwd = 'Operación prohibida en Entorno Sandbox: está estrictamente prohibido modificar o restablecer contraseñas.';
            if ($request->expectsJson() || $request->is('api/*') || $request->ajax()) {
                return $this->sandboxGuard->respuestaBloqueoContrasena($mensajePwd);
            }

            abort(403, $mensajePwd);
        }

        // En modo Sandbox/Demo, verificar contra allowlist operativo estricto
        foreach (self::RUTAS_MUTANTES_PERMITIDAS as $patron) {
            if ($request->is($patron)) {
                return $next($request);
            }
        }

        $mensaje = 'Acción bloqueada en Modo Sandbox: el entorno de demostración está aislado y no puede modificar registros reales ni configuraciones oficiales.';
        if ($request->expectsJson() || $request->is('api/*') || $request->ajax()) {
            return $this->sandboxGuard->respuestaAislamiento($mensaje);
        }

        abort(403, $mensaje);
    }
}

