<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Rbac\RbacAutorizacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RbacGestionController extends Controller
{
    public function __construct(
        protected RbacAutorizacionService $rbacService
    ) {}

    /**
     * Resuelve el usuario autenticado exclusivamente por guard web o JWT.
     */
    protected function resolverUsuario(Request $request): ?User
    {
        if (Auth::guard('web')->check()) {
            return Auth::guard('web')->user();
        }

        try {
            if ($jwtUser = auth('api')->user()) {
                return $jwtUser;
            }
        } catch (\Throwable) {}

        return null;
    }

    /**
     * POST /api/rbac/roles
     * Crea un rol personalizado en la entidad única `cat_roles` con `es_sistema = 0`.
     */
    public function crearRol(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'codigo_rol'    => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_]+$/'],
            'nombre'        => ['required', 'string', 'max:50'],
            'descripcion'   => ['required', 'string', 'max:255'],
            'codigo_ambito' => ['nullable', 'string', 'max:20'],
            'jerarquia'     => ['nullable', 'integer', 'min:1', 'max:99'],
        ], [
            'codigo_rol.regex' => 'El código de rol debe contener únicamente letras mayúsculas, números y guiones bajos (ej. ROL_DOCENTE_APOYO).',
        ]);

        $res = $this->rbacService->crearRolPersonalizado(
            $actor,
            $validated['codigo_rol'],
            $validated['nombre'],
            $validated['descripcion'],
            $validated['codigo_ambito'] ?? 'GLOBAL',
            (int) ($validated['jerarquia'] ?? 40)
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * POST /api/rbac/roles/{codigo_rol}/permisos
     * Asigna un conjunto granular de permisos a un rol.
     */
    public function guardarPermisos(Request $request, string $codigo_rol): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'permisos' => ['nullable', 'array'],
            'permisos.*' => ['string', 'max:60'],
        ]);

        $permisos = $validated['permisos'] ?? [];

        $res = $this->rbacService->guardarPermisosRol($actor, $codigo_rol, $permisos);

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * DELETE /api/rbac/roles/{codigo_rol}
     * Elimina (desactiva) un rol personalizado protegiendo los roles del sistema.
     */
    public function eliminarRol(Request $request, string $codigo_rol): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $res = $this->rbacService->eliminarRolPersonalizado($actor, $codigo_rol);

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * GET /api/rbac/roles/{codigo_rol}/permisos
     * Retorna los permisos activos actualmente asignados a un rol.
     */
    public function obtenerPermisosRol(Request $request, string $codigo_rol): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rolActor = $rbac->obtenerRolEfectivo($actor);
        if (!in_array($rolActor, ['ADM', 'SUPER_ADMIN', 'DIR_ITNN', 'SUB_ACAD'], true) && !$rbac->tienePermiso($actor, 'rbac.gestionar')) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado a la configuración RBAC.'], 403);
        }

        try {
            $permisos = DB::table('vw_rbac_rol_permisos')
                ->where('codigo_rol', strtoupper(trim($codigo_rol)))
                ->where('activo', 1)
                ->pluck('codigo_permiso')
                ->toArray();

            return response()->json([
                'success' => true,
                'codigo_rol' => $codigo_rol,
                'permisos' => $permisos,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al consultar permisos del rol.',
            ], 500);
        }
    }

    /**
     * POST /api/rbac/usuarios/asignar-rol
     * Asigna un rol (estándar o personalizado) a un usuario individual.
     */
    public function asignarRolUsuario(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'codigo_rol'    => ['required', 'string', 'max:20'],
            'es_principal'  => ['nullable', 'boolean'],
        ]);

        $res = $this->rbacService->asignarRolUsuario(
            $actor,
            $validated['curp_objetivo'],
            $validated['codigo_rol'],
            (bool) ($validated['es_principal'] ?? false)
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * POST /api/rbac/usuarios/revocar-rol
     * Revoca un rol asignado a un usuario individual.
     */
    public function revocarRolUsuario(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'codigo_rol'    => ['required', 'string', 'max:20'],
        ]);

        $res = $this->rbacService->revocarRolUsuario(
            $actor,
            $validated['curp_objetivo'],
            $validated['codigo_rol']
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * GET /api/rbac/perfiles o /dashboard/rbac/perfiles
     * Lista los perfiles configurados en el sistema (PLA-101).
     */
    public function listarPerfiles(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rolActor = $rbac->obtenerRolEfectivo($actor);
        if (!in_array($rolActor, ['ADM', 'SUPER_ADMIN', 'DIR_ITNN', 'SUB_ACAD'], true) && !$rbac->tienePermiso($actor, 'rbac.gestionar')) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado a perfiles RBAC.'], 403);
        }

        $perfiles = $this->rbacService->obtenerPerfilesGestion();

        return response()->json([
            'success'  => true,
            'perfiles' => $perfiles,
        ]);
    }

    /**
     * POST /api/rbac/perfiles o /dashboard/rbac/perfiles
     * Crea un nuevo perfil agrupador de roles (PLA-101).
     */
    public function crearPerfil(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'codigo_perfil' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_]+$/'],
            'nombre'        => ['required', 'string', 'max:80'],
            'descripcion'   => ['required', 'string', 'max:255'],
            'roles'         => ['nullable', 'array'],
            'roles.*'       => ['string', 'max:20'],
        ], [
            'codigo_perfil.regex' => 'El código de perfil debe contener únicamente mayúsculas, números y guiones bajos (ej. PERFIL_DOCENTE_APOYO).',
        ]);

        $res = $this->rbacService->crearPerfil(
            $actor,
            $validated['codigo_perfil'],
            $validated['nombre'],
            $validated['descripcion'],
            $validated['roles'] ?? []
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * POST /api/rbac/usuarios/asignar-perfil o /dashboard/rbac/usuarios/asignar-perfil
     * Asigna un perfil institucional a un usuario (M:N) (PLA-101).
     */
    public function asignarPerfilUsuario(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'codigo_perfil' => ['required', 'string', 'max:30'],
            'es_principal'  => ['nullable', 'boolean'],
        ]);

        $res = $this->rbacService->asignarPerfilAUsuario(
            $actor,
            $validated['curp_objetivo'],
            $validated['codigo_perfil'],
            (bool) ($validated['es_principal'] ?? false)
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * POST /api/rbac/usuarios/revocar-perfil o /dashboard/rbac/usuarios/revocar-perfil
     * Revoca un perfil institucional de un usuario (PLA-101).
     */
    public function revocarPerfilUsuario(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'codigo_perfil' => ['required', 'string', 'max:30'],
        ]);

        $res = $this->rbacService->revocarPerfilAUsuario(
            $actor,
            $validated['curp_objetivo'],
            $validated['codigo_perfil']
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * POST /dashboard/rbac/usuarios/asignar-plantel
     * Asigna o reasigna un plantel institucional a un usuario (PLA-104).
     */
    public function asignarPlantelUsuario(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'clave_plantel' => ['required', 'string', 'max:30'],
            'es_principal'  => ['nullable', 'boolean'],
        ]);

        $res = $this->rbacService->asignarPlantelAUsuario(
            $actor,
            $validated['curp_objetivo'],
            $validated['clave_plantel'],
            (bool) ($validated['es_principal'] ?? true)
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * GET /dashboard/rbac/usuarios/buscar
     * Búsqueda y paginación servidor de usuarios reales con roles, plantel y ejes (PLA-124).
     */
    public function buscarUsuarios(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rolActor = $this->rbacService->obtenerRolEfectivo($actor);
        $esGlobal = $this->rbacService->esUsuarioRealSuperAdmin($actor)
            || in_array($rolActor, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true)
            || $this->rbacService->tienePermiso($actor, 'rbac.gestionar');
        $esDirectorEms = in_array($rolActor, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS'], true);

        if (!$esGlobal && !$esDirectorEms) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado a la gestión de usuarios.'], 403);
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }
        $page = max(1, (int) $request->input('page', 1));
        $busqueda = trim((string) $request->input('q', ''));
        $rolFiltro = strtoupper(trim((string) $request->input('rol', '')));
        $plantelFiltro = strtoupper(trim((string) $request->input('clave_plantel', '')));

        try {
            $query = DB::table('vw_usuarios_roles_asignacion')
                ->whereRaw("UPPER(COALESCE(curp, '')) NOT LIKE 'DEMO%'");

            if (!$esGlobal && $esDirectorEms) {
                $plantelPropio = strtoupper(trim((string) ($actor->clave_plantel_asignada ?? '')));
                if ($plantelPropio === '') {
                    return response()->json([
                        'success' => true,
                        'data' => [],
                        'meta' => ['total' => 0, 'per_page' => $perPage, 'current_page' => 1, 'last_page' => 1],
                    ]);
                }
                $query->where('clave_plantel', $plantelPropio)
                    ->where('codigo_rol_principal', '<>', 'ALUM');
            } elseif ($plantelFiltro !== '') {
                $query->where('clave_plantel', $plantelFiltro);
            }

            if ($rolFiltro !== '') {
                $query->where(static function ($q) use ($rolFiltro): void {
                    $q->where('codigo_rol_principal', $rolFiltro)
                        ->orWhere('roles_asignados_detalle', 'like', "%{$rolFiltro}:%");
                });
            }

            $activoFiltro = (string) $request->input('activo', '');
            if ($activoFiltro === '1' || $activoFiltro === '0') {
                $query->where('activo', (int) $activoFiltro);
            }

            if ($busqueda !== '') {
                $like = '%' . $busqueda . '%';
                $query->where(static function ($q) use ($like): void {
                    $q->where('curp', 'like', $like)
                        ->orWhere('nombre_completo', 'like', $like)
                        ->orWhere('correo_acceso', 'like', $like)
                        ->orWhere('clave_plantel', 'like', $like)
                        ->orWhere('nombre_plantel', 'like', $like)
                        ->orWhere('nombre_rol_principal', 'like', $like);
                });
            }

            $total = (int) $query->count();
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min($page, $lastPage);

            $filas = $query
                ->orderByDesc('jerarquia')
                ->orderBy('nombre_completo')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get();

            return response()->json([
                'success' => true,
                'data' => $filas,
                'meta' => [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => $page,
                    'last_page' => $lastPage,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al consultar el padrón de usuarios.',
            ], 500);
        }
    }

    /**
     * POST /dashboard/rbac/usuarios/actualizar
     * Edita titular/responsable, apellidos, correo, teléfono, contraseña o plantel (respeta bloqueo de pares).
     */
    public function actualizarUsuario(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'curp_objetivo'    => ['required', 'string', 'size:18'],
            'nombre'           => ['required', 'string', 'max:100'],
            'primer_apellido'  => ['required', 'string', 'max:80'],
            'segundo_apellido' => ['nullable', 'string', 'max:80'],
            'correo_acceso'    => ['required', 'email', 'max:150'],
            'telefono'         => ['nullable', 'string', 'max:20'],
            'contrasena'       => ['nullable', 'string', 'min:8', 'max:100'],
            'clave_plantel'    => ['nullable', 'string', 'max:30'],
        ]);

        $res = $this->rbacService->actualizarUsuario($actor, $validated['curp_objetivo'], $validated);

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * POST /dashboard/rbac/usuarios/estado
     * Activa o desactiva una cuenta respetando jerarquía y regla de pares.
     */
    public function alternarEstadoUsuario(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'activo'        => ['required', 'boolean'],
        ]);

        $res = $this->rbacService->alternarEstadoUsuario(
            $actor,
            $validated['curp_objetivo'],
            $validated['activo'] ? 1 : 0
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * POST /dashboard/rbac/usuarios/ejes
     * Sincroniza ejes temáticos en `usuario_ejes` para un usuario.
     */
    public function sincronizarEjesUsuario(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'ejes'          => ['nullable', 'array'],
            'ejes.*'        => ['string', 'max:20'],
        ]);

        $res = $this->rbacService->sincronizarEjesUsuario(
            $actor,
            $validated['curp_objetivo'],
            $validated['ejes'] ?? []
        );

        $rolesActivos = $this->rbacService->obtenerRolesActivosUsuario((string) $validated['curp_objetivo']);
        $res['permite_ejes'] = $this->rbacService->puedeGestionarEjesTematicos($rolesActivos);

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * PUT /dashboard/rbac/roles/{codigo_rol}
     * Edita nombre, descripción, ámbito, jerarquía y estado de un rol existente.
     */
    public function actualizarRol(Request $request, string $codigo_rol): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'nombre'        => ['required', 'string', 'max:50'],
            'descripcion'   => ['required', 'string', 'max:255'],
            'codigo_ambito' => ['nullable', 'string', 'max:20'],
            'jerarquia'     => ['nullable', 'integer', 'min:1', 'max:100'],
            'activo'        => ['nullable', 'boolean'],
        ]);

        $res = $this->rbacService->actualizarRol(
            $actor,
            $codigo_rol,
            $validated['nombre'],
            $validated['descripcion'],
            $validated['codigo_ambito'] ?? 'GLOBAL',
            (int) ($validated['jerarquia'] ?? 40),
            (bool) ($validated['activo'] ?? true) ? 1 : 0
        );

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * GET /dashboard/rbac/permisos
     * Lista todos los permisos en filas desde `vw_cat_roles_permisos_filas`.
     */
    public function listarPermisosFilas(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rolActor = $this->rbacService->obtenerRolEfectivo($actor);
        if (
            !$this->rbacService->esUsuarioRealSuperAdmin($actor)
            && !in_array($rolActor, ['ADM', 'SUPER_ADMIN', 'DIR_ITNN', 'SUB_ACAD'], true)
            && !$this->rbacService->tienePermiso($actor, 'rbac.gestionar')
        ) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado al catálogo de permisos.'], 403);
        }

        $filas = $this->rbacService->obtenerPermisosCatalogoFilas(
            (string) $request->input('q', ''),
            (string) $request->input('modulo', '')
        );

        return response()->json([
            'success' => true,
            'permisos' => $filas,
        ]);
    }

    /**
     * POST /dashboard/rbac/permisos
     * Crea o personaliza un permiso en `cat_permisos` desde la vista en filas.
     */
    public function guardarPermisoCatalogo(Request $request): JsonResponse
    {
        $actor = $this->resolverUsuario($request);
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'codigo_permiso' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_.]+$/'],
            'nombre'         => ['required', 'string', 'max:100'],
            'modulo'         => ['required', 'string', 'max:50'],
            'codigo_ambito'  => ['nullable', 'string', 'max:20'],
            'descripcion'    => ['nullable', 'string', 'max:255'],
            'activo'         => ['nullable', 'boolean'],
        ], [
            'codigo_permiso.regex' => 'El código del permiso debe usar minúsculas, números, guion bajo y puntos (ej. rbac.editar_mismo_nivel).',
        ]);

        $res = $this->rbacService->guardarPermisoCatalogo(
            $actor,
            $validated['codigo_permiso'],
            $validated['nombre'],
            $validated['modulo'],
            $validated['codigo_ambito'] ?? 'GLOBAL',
            (string) ($validated['descripcion'] ?? ''),
            (bool) ($validated['activo'] ?? true) ? 1 : 0
        );

        return response()->json($res, $res['status'] ?? 200);
    }
}
