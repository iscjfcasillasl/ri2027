<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Rbac\RbacAutorizacionService;
use Closure;
use Illuminate\Http\Request;

/**
 * Middleware para verificar el rol institucional o alias funcional del usuario autenticado.
 * Integrado con el sistema RBAC de 3 niveles y el Modo Simulación de Solo Lectura.
 *
 * Uso en rutas: ->middleware('role:admin') o ->middleware('role:SUPER_ADMIN,DIR_ITNN')
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = auth('api')->user() ?? auth('web')->user();

        if (!$user) {
            return response()->json([
                'message' => 'No autorizado. Debe iniciar sesión.'
            ], 401);
        }

        /** @var RbacAutorizacionService $rbac */
        $rbac = app(RbacAutorizacionService::class);

        // Si el usuario está en Modo Simulación (Solo Lectura), bloquear cualquier escritura real
        if (
            $rbac->estaEnModoSimulacion()
            && in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && !$request->is('institucional/simular-perfil', 'institucional/detener-simulacion', 'api/rbac/simular-perfil', 'api/rbac/detener-simulacion')
        ) {
            $rbac->registrarAuditoria(
                $user,
                'middleware_role',
                'BLOQUEO_ESCRITURA_SIMULACION',
                $request->path(),
                'DENEGADO',
                'Mutación bloqueada durante el Modo Simulación (Solo Lectura).'
            );

            return response()->json([
                'success' => false,
                'modo_simulacion' => true,
                'solo_lectura' => true,
                'message' => 'Operación bloqueada: El Modo Simulación opera en solo lectura para proteger la información institucional.',
            ], 403);
        }

        // Rol efectivo considerando perfil activo o rol simulado
        $rolRaw = strtoupper((string) ($user->codigo_rol ?? $user->role?->codigo_rol ?? ''));
        $rolEfectivo = $rbac->obtenerRolEfectivo($user);
        $rolActual = $rbac->estaEnModoSimulacion() ? $rolEfectivo : $rolRaw;
        $rolCanonico = $rbac->normalizarRolCanonico($rolActual);
        $rolNombre = strtolower((string) ($user->role?->nombre ?? ''));

        $coincide = false;
        foreach ($roles as $r) {
            $rLower = strtolower(trim((string) $r));
            $rUpper = strtoupper(trim((string) $r));

            if ($rolActual === $rUpper || $rolCanonico === $rUpper || $rolNombre === $rLower) {
                $coincide = true;
                break;
            }

            if (($rLower === 'admin' || $rLower === 'super_admin') && in_array($rolCanonico, ['ADM', 'SUPER_ADMIN'], true)) {
                $coincide = true;
                break;
            }

            if ($rLower === 'coordinator' && (in_array($rolActual, ['COORD', 'COORD_EMS', 'DIR_PLANT', 'DIR_EMS', 'ADM', 'SUPER_ADMIN'], true) || in_array($rolCanonico, ['DIR_EMS', 'SUPER_ADMIN'], true))) {
                $coincide = true;
                break;
            }

            if ($rLower === 'evaluator' && (in_array($rolActual, ['DOC_EVAL', 'EVALUADOR', 'ADM', 'SUPER_ADMIN'], true) || in_array($rolCanonico, ['DOC_EVAL', 'SUPER_ADMIN'], true))) {
                $coincide = true;
                break;
            }

            if ($rLower === 'student' && (in_array($rolActual, ['ALUM', 'ALUMNO'], true) || $rolCanonico === 'ALUM')) {
                $coincide = true;
                break;
            }
        }

        if (!$coincide) {
            return response()->json([
                'message' => 'No tienes permisos para acceder a este recurso.'
            ], 403);
        }

        return $next($request);
    }
}
