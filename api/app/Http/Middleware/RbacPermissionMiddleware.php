<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Rbac\RbacAutorizacionService;
use Closure;
use Illuminate\Http\Request;

/**
 * Middleware de Autorización Institucional RBAC de 3 Niveles (Roles, Permisos y Ámbito Anti-IDOR).
 *
 * Uso en rutas:
 *   ->middleware('rbac.permiso:alumnos.view')
 *   ->middleware('rbac.permiso:resultados.view,resultados.approve')
 */
class RbacPermissionMiddleware
{
    public function __construct(
        private readonly RbacAutorizacionService $rbac
    ) {}

    public function handle(Request $request, Closure $next, string ...$permisos)
    {
        $user = auth('api')->user() ?? auth('web')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado. Debe iniciar sesión.',
            ], 401);
        }

        // Protección de Modo Simulación (Solo Lectura): bloquear mutaciones reales
        if (
            $this->rbac->estaEnModoSimulacion()
            && in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && !$request->is('institucional/simular-perfil', 'institucional/detener-simulacion', 'api/rbac/simular-perfil', 'api/rbac/detener-simulacion')
        ) {
            $this->rbac->registrarAuditoria(
                $user,
                'middleware_rbac',
                'BLOQUEO_ESCRITURA_SIMULACION',
                $request->path(),
                'DENEGADO',
                'Intento de escritura bloqueado durante Modo Simulación (Solo Lectura).'
            );

            return response()->json([
                'success' => false,
                'modo_simulacion' => true,
                'solo_lectura' => true,
                'message' => 'Operación bloqueada: El Modo Simulación opera estrictamente en solo lectura para proteger la integridad institucional.',
            ], 403);
        }

        // Nivel 2: Verificar que el usuario cuente con al menos uno de los permisos requeridos
        if ($permisos !== []) {
            $autorizado = false;
            foreach ($permisos as $permiso) {
                foreach (explode('|', $permiso) as $subPermiso) {
                    $codigoPermiso = trim($subPermiso);
                    if ($codigoPermiso !== '' && $this->rbac->tienePermiso($user, $codigoPermiso)) {
                        $autorizado = true;
                        break 2;
                    }
                }
            }

            if (!$autorizado) {
                $this->rbac->registrarAuditoria(
                    $user,
                    'middleware_rbac',
                    'DENEGACION_PERMISO',
                    $request->path() . ' [' . implode(',', $permisos) . ']',
                    'DENEGADO',
                    'El perfil actual no posee el permiso requerido.'
                );

                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permisos para ejecutar esta acción institucional.',
                    'permisos_requeridos' => $permisos,
                ], 403);
            }
        }

        // Nivel 3 (Anti-IDOR): Si la petición intenta forzar un clave_plantel distinto al asignado en ámbito SCHOOL
        $ambito = $this->rbac->obtenerAmbitoEfectivo($user);
        $plantelSolicitado = $request->input('clave_plantel') ?? $request->route('clave_plantel');

        if ($ambito === 'SCHOOL' && is_string($plantelSolicitado) && trim($plantelSolicitado) !== '') {
            if (!$this->rbac->puedeAccederPlantel($user, $plantelSolicitado)) {
                $this->rbac->registrarAuditoria(
                    $user,
                    'middleware_rbac',
                    'BLOQUEO_IDOR_PLANTEL',
                    $plantelSolicitado,
                    'DENEGADO',
                    'Intento de acceso horizontal (IDOR) a registros de otro plantel educativo.'
                );

                return response()->json([
                    'success' => false,
                    'message' => 'Aislamiento institucional: No tiene autorización para consultar ni operar registros de otro plantel.',
                ], 403);
            }
        }

        return $next($request);
    }
}
