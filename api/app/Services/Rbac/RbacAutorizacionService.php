<?php

declare(strict_types=1);

namespace App\Services\Rbac;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Servicio Central de Autorización RBAC de 3 Niveles (Roles, Permisos y Ámbitos de Datos)
 * y Protección de Usuarios Canónicos Institucionales ITNN.
 *
 * Cumple 100% con la arquitectura 5NF y el mandato Zero-Trust SP-Only / View-Only:
 * - Lecturas exclusivas mediante vistas `vw_rbac_*`.
 * - Escrituras exclusivas mediante procedimientos almacenados `sp_rbac_*`.
 */
class RbacAutorizacionService
{
    /**
     * Equivalencias entre códigos históricos de base de datos y códigos canónicos del Prompt Maestro.
     *
     * @var array<string, string>
     */
    public const MAPA_ROLES_CANONICOS = [
        'ADM' => 'SUPER_ADMIN',
        'SUPER_ADMIN' => 'SUPER_ADMIN',
        'DIR_ITNN' => 'DIR_ITNN',
        'DIRECTOR_ITNN' => 'DIR_ITNN',
        'SUB_ACAD' => 'SUB_ACAD',
        'SUBDIRECCION_ACADEMICA' => 'SUB_ACAD',
        'SUB_ADM' => 'SUB_ADM',
        'SUB_PLAN' => 'SUB_PLAN',
        'DPTO_VINC' => 'DPTO_VINC',
        'VINCULACION' => 'DPTO_VINC',
        'DPTO_PLAN' => 'DPTO_PLAN',
        'PLANEACION' => 'DPTO_PLAN',
        'DPTO_ACAD' => 'DPTO_ACAD',
        'DESARROLLO_ACADEMICO' => 'DPTO_ACAD',
        'DPTO_PPP' => 'DPTO_PPP',
        'DPTO_DEP' => 'DPTO_DEP',
        'DPTO_ESC' => 'DPTO_ESC',
        'COMITE_CB' => 'COMITE_CB',
        'DPTO_ING' => 'DPTO_ING',
        'DPTO_FIN' => 'DPTO_FIN',
        'DPTO_RH' => 'DPTO_RH',
        'DPTO_MAT' => 'DPTO_MAT',
        'DIR_EMS' => 'DIR_EMS',
        'DIR_PLANT' => 'DIR_EMS',
        'DIRECTOR_EMS' => 'DIR_EMS',
        'COORD' => 'COORD_EMS',
        'COORD_EMS' => 'COORD_EMS',
        'COORD_PLANT' => 'COORD_EMS',
        'COORDINADOR' => 'COORD_EMS',
        'DOC_EVAL' => 'DOC_EVAL',
        'EVALUADOR' => 'DOC_EVAL',
        'DOCENTE_EVALUADOR' => 'DOC_EVAL',
        'DOC_EMS' => 'DOC_EMS',
        'DOCENTE' => 'DOC_EMS',
        'DOC_ORIENT' => 'DOC_ORIENT',
        'ORIENTADOR' => 'DOC_ORIENT',
        'DOC_ASESOR' => 'DOC_ASESOR',
        'ASESOR' => 'DOC_ASESOR',
        'ALUM' => 'ALUM',
        'ALUMNO' => 'ALUM',
        'STUDENT' => 'ALUM',
    ];

    /**
     * Roles con facultad académica de elaboración, análisis o dictamen sobre ejes temáticos.
     *
     * @var array<int, string>
     */
    public const ROLES_CON_EJES_ACADEMICOS = ['DOC_EVAL', 'DOC_EMS'];

    /**
     * Roles operativos de plantel sin facultad académica sobre ejes temáticos.
     *
     * @var array<int, string>
     */
    public const ROLES_SIN_FACULTAD_EJES = ['DOC_ASESOR', 'DOC_ORIENT', 'COORD_EMS'];

    /**
     * Normaliza cualquier variante de rol a su código oficial de los 9 perfiles.
     */
    public function normalizarRolCanonico(?string $codigoRol): string
    {
        $limpio = strtoupper(trim((string) $codigoRol));

        return self::MAPA_ROLES_CANONICOS[$limpio] ?? ($limpio !== '' ? $limpio : 'ALUM');
    }

    /**
     * Determina si al menos uno de los roles proporcionados tiene facultad para gestionar ejes temáticos.
     *
     * @param array<int, string> $codigosRol
     */
    public function puedeGestionarEjesTematicos(array $codigosRol): bool
    {
        foreach ($codigosRol as $codigoRol) {
            $canonico = $this->normalizarRolCanonico((string) $codigoRol);
            if (in_array($canonico, self::ROLES_CON_EJES_ACADEMICOS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determina si el usuario autenticado puede analizar, elaborar o dictaminar reactivos del Banco.
     */
    public function puedeAnalizarBancoReactivos(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $rolEfectivo = $this->obtenerRolEfectivo($user);
        $rolesEvaluables = $this->estaEnModoSimulacion()
            ? [$rolEfectivo]
            : array_values(array_unique(array_merge(
                [$rolEfectivo],
                $this->obtenerRolesActivosUsuario((string) $user->curp)
            )));

        if (
            ($this->esUsuarioRealSuperAdmin($user) && !$this->estaEnModoSimulacion())
            || array_intersect($rolesEvaluables, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD', 'COMITE_CB', 'DOC_EVAL', 'DOC_EMS']) !== []
        ) {
            return true;
        }

        if (
            array_intersect($rolesEvaluables, ['DIR_EMS', 'COORD_EMS']) !== []
            && app(\App\Services\SandboxGuardService::class)->esSandboxActivo(null, $user)
        ) {
            return true;
        }

        return false;
    }

    /**
     * Obtiene los roles activos canónicos asignados a una persona por CURP.
     *
     * @return array<int, string>
     */
    public function obtenerRolesActivosUsuario(string $curp): array
    {
        $curpNorm = strtoupper(trim($curp));
        if ($curpNorm === '') {
            return [];
        }

        $roles = [];
        try {
            $roles = DB::table('vw_rbac_usuario_roles')
                ->where('curp', $curpNorm)
                ->where('activo', 1)
                ->pluck('codigo_rol')
                ->all();
        } catch (\Throwable) {
            $roles = [];
        }

        if ($roles === []) {
            try {
                $rolCuenta = DB::table('vw_cuentas_acceso_identidad')
                    ->where('curp', $curpNorm)
                    ->value('codigo_rol');
                if ($rolCuenta) {
                    $roles = [(string) $rolCuenta];
                }
            } catch (\Throwable) {
            }
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($r): string => $this->normalizarRolCanonico((string) $r),
            $roles
        ))));
    }

    /**
     * Devuelve el nombre institucional legible de un rol sin exponer códigos internos.
     */
    public function obtenerNombreLegibleRol(string $codigoRol): string
    {
        $canon = $this->normalizarRolCanonico($codigoRol);

        try {
            $nombreDb = DB::table('vw_rbac_roles_gestion')
                ->where('codigo_rol', $canon)
                ->value('nombre');
            if ($nombreDb && trim((string) $nombreDb) !== '') {
                return trim((string) $nombreDb);
            }
        } catch (\Throwable) {
        }

        return match ($canon) {
            'SUPER_ADMIN' => 'Administrador General',
            'DIR_ITNN' => 'Dirección del ITNN',
            'SUB_ACAD' => 'Subdirección Académica',
            'DPTO_ACAD' => 'Desarrollo Académico',
            'COMITE_CB' => 'Comité de Ciencias Básicas',
            'DIR_EMS' => 'Director(a) de Plantel EMS',
            'COORD_EMS' => 'Coordinador(a) EMS',
            'DOC_EVAL' => 'Docente Evaluador',
            'DOC_EMS' => 'Docente de Plantel',
            'DOC_ORIENT' => 'Orientador(a) Vocacional',
            'DOC_ASESOR' => 'Asesor(a) STEM',
            'ALUM' => 'Estudiante Sustentante',
            default => 'Perfil Institucional',
        };
    }

    /**
     * Determina si el usuario real tiene privilegios de Super Administrador (incluso si está simulando otro rol).
     */
    public function esUsuarioRealSuperAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $rolPrimario = strtoupper((string) $user->getRawOriginal('codigo_rol'));
        if (in_array($rolPrimario, ['ADM', 'SUPER_ADMIN'], true)) {
            return true;
        }

        try {
            return DB::table('vw_rbac_usuario_roles')
                ->where('curp', $user->curp)
                ->whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Indica si la sesión actual opera bajo el Modo Simulación Aislado (Solo Lectura).
     */
    public function estaEnModoSimulacion(): bool
    {
        try {
            return (bool) session('rbac_modo_simulacion_readonly', false)
                && !empty(session('rbac_rol_simulado'));
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Obtiene el rol efectivo considerando el Modo Simulación o el perfil activo seleccionado.
     */
    public function obtenerRolEfectivo(?User $user): string
    {
        if ($this->estaEnModoSimulacion()) {
            return $this->normalizarRolCanonico((string) session('rbac_rol_simulado'));
        }

        if (!$user) {
            return 'INVITADO';
        }

        $rolSesionActivo = null;
        try {
            $rolSesionActivo = session('rbac_perfil_activo');
        } catch (\Throwable $e) {
            $rolSesionActivo = null;
        }

        $rolBase = $rolSesionActivo ?: ($user->getAttribute('rol_activo') ?: $user->codigo_rol);

        return $this->normalizarRolCanonico((string) $rolBase);
    }

    /**
     * Obtiene el ámbito de acceso (Data Scope) correspondiente al rol efectivo actual.
     * Valores posibles: GLOBAL, INSTITUTION, SCHOOL, AXIS, OWN, AGGREGATE.
     */
    public function obtenerAmbitoEfectivo(?User $user, ?string $rolForzado = null): string
    {
        $rol = $rolForzado ? $this->normalizarRolCanonico($rolForzado) : $this->obtenerRolEfectivo($user);

        return match ($rol) {
            'SUPER_ADMIN', 'ADM' => 'GLOBAL',
            'DIR_ITNN', 'SUB_ACAD', 'SUB_ADM', 'SUB_PLAN', 'DPTO_VINC', 'DPTO_ACAD', 'DPTO_PPP', 'DPTO_DEP', 'DPTO_ESC', 'COMITE_CB', 'DPTO_ING', 'DPTO_FIN', 'DPTO_RH', 'DPTO_MAT' => 'INSTITUTION',
            'DPTO_PLAN' => 'AGGREGATE',
            'DIR_EMS', 'DIR_PLANT', 'COORD', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'ORIENTADOR', 'DOC_EMS', 'DOCENTE', 'DOC_ASESOR' => 'SCHOOL',
            'DOC_EVAL' => 'AXIS',
            default => 'OWN',
        };
    }

    /**
     * Obtiene la clave de plantel asignada al usuario (o simulada en modo demostración).
     */
    public function obtenerPlantelAutorizado(?User $user): ?string
    {
        if ($this->estaEnModoSimulacion()) {
            $plantelSimulado = session('rbac_plantel_simulado');
            if (!empty($plantelSimulado)) {
                return (string) $plantelSimulado;
            }
        }

        if (!$user) {
            return null;
        }

        try {
            $asignacion = DB::table('vw_rbac_usuario_planteles')
                ->where('curp', $user->curp)
                ->orderByDesc('es_principal')
                ->first();

            if ($asignacion && !empty($asignacion->clave_plantel)) {
                return (string) $asignacion->clave_plantel;
            }
        } catch (\Throwable $e) {
            // Fallback a propiedad calculada del modelo User
        }

        return $user->clave_plantel_asignada;
    }

    /**
     * Obtiene la lista de códigos de ejes de conocimiento asignados al usuario (ej. ['MAT', 'FIS']).
     *
     * @return array<int, string>
     */
    public function obtenerEjesAutorizados(?User $user): array
    {
        if ($this->estaEnModoSimulacion()) {
            $ejesSimulados = session('rbac_ejes_simulados');
            if (is_array($ejesSimulados) && $ejesSimulados !== []) {
                return array_values(array_unique(array_map('strtoupper', $ejesSimulados)));
            }
            return ['MAT', 'FIS'];
        }

        if (!$user) {
            return [];
        }

        try {
            $filas = DB::table('vw_rbac_usuario_ejes')
                ->where('curp', $user->curp)
                ->pluck('codigo_eje')
                ->all();

            if ($filas !== []) {
                return array_values(array_unique(array_map('strtoupper', $filas)));
            }
        } catch (\Throwable $e) {
            // Fallback seguro
        }

        return [];
    }

    /**
     * Devuelve los códigos de permisos efectivos para el usuario o rol activo.
     *
     * @return array<int, string>
     */
    public function obtenerPermisosEfectivos(?User $user, ?string $rolForzado = null): array
    {
        $rolEfectivo = $rolForzado
            ? $this->normalizarRolCanonico($rolForzado)
            : $this->obtenerRolEfectivo($user);

        $codigosRol = $rolEfectivo === 'SUPER_ADMIN' ? ['SUPER_ADMIN', 'ADM'] : [$rolEfectivo];

        try {
            $permisos = DB::table('vw_rbac_rol_permisos')
                ->whereIn('codigo_rol', $codigosRol)
                ->pluck('codigo_permiso')
                ->all();

            if ($permisos !== []) {
                return array_values(array_unique($permisos));
            }
        } catch (\Throwable $e) {
            // Fallback estático en caso de que la vista aún no esté migrada
        }

        return [];
    }

    /**
     * Devuelve los privilegios efectivos agrupados por dominio institucional legible en español,
     * sin exponer códigos técnicos internos en la interfaz de usuario.
     *
     * @return array<string, list<array{nombre: string, descripcion: string, ambito: string}>>
     */
    public function obtenerPrivilegiosLegiblesAgrupados(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $rolEfectivo = $this->obtenerRolEfectivo($user);
        $esSuper = in_array($rolEfectivo, ['SUPER_ADMIN', 'ADM'], true);

        $etiquetasModulo = [
            'PUBLICACIONES' => 'Publicaciones, Combos y Mensajería Institucional',
            'RECONOCIMIENTOS' => 'Motor Documental, Estudio Visual v3.4 y Libro Maestro',
            'RBAC' => 'Gobernanza de Roles, Usuarios y Seguridad',
            'CONVOCATORIA' => 'Gestión de Convocatorias, Fases y Cronograma',
            'PLANTELES' => 'Padrón de Escuelas EMS y Coordinadores',
            'REACTIVOS' => 'Banco de Preguntas y Evaluación Colegiada',
            'EXAMENES' => 'Aplicación de Exámenes y Ventanas por Eje',
            'RESULTADOS' => 'Resultados, Rankings y Dictámenes Oficiales',
            'ORIENTACION' => 'Psicometría, Orientación Vocacional y Misión Instinto',
            'AUDITORIA' => 'Bitácora Forense y Trazabilidad Institucional',
        ];

        $etiquetasAmbito = [
            'GLOBAL' => 'Alcance Global en Plataforma',
            'INSTITUTION' => 'Sede Institucional ITNN',
            'AGGREGATE' => 'Analítica Agregada',
            'SCHOOL' => 'Ámbito de Plantel EMS',
            'AXIS' => 'Por Eje de Conocimiento',
            'OWN' => 'Titularidad Personal',
        ];

        try {
            if ($esSuper) {
                $filas = DB::table('vw_rbac_permisos')
                    ->where('activo', 1)
                    ->orderBy('modulo')
                    ->orderBy('nombre')
                    ->get();
            } else {
                $codigos = $this->obtenerPermisosEfectivos($user, $rolEfectivo);
                if ($codigos === []) {
                    return [];
                }
                $filas = DB::table('vw_rbac_permisos')
                    ->where('activo', 1)
                    ->whereIn('codigo_permiso', $codigos)
                    ->orderBy('modulo')
                    ->orderBy('nombre')
                    ->get();
            }

            $agrupados = [];
            foreach ($filas as $f) {
                $claveMod = strtoupper(trim((string) ($f->modulo ?? 'GENERAL')));
                $tituloGrupo = $etiquetasModulo[$claveMod] ?? ('Módulo de ' . ucfirst(strtolower($claveMod)));
                $codAmb = strtoupper(trim((string) ($f->codigo_ambito ?? 'GLOBAL')));
                $agrupados[$tituloGrupo][] = [
                    'nombre' => (string) ($f->nombre ?? 'Facultad institucional'),
                    'descripcion' => (string) ($f->descripcion ?? ''),
                    'ambito' => $etiquetasAmbito[$codAmb] ?? 'Institucional',
                ];
            }

            // Priorizar visualmente Publicaciones y Reconocimientos al inicio cuando existan
            $prioritarios = [
                'Publicaciones, Combos y Mensajería Institucional',
                'Motor Documental, Estudio Visual v3.4 y Libro Maestro',
                'Gobernanza de Roles, Usuarios y Seguridad',
            ];
            $ordenados = [];
            foreach ($prioritarios as $pKey) {
                if (isset($agrupados[$pKey])) {
                    $ordenados[$pKey] = $agrupados[$pKey];
                    unset($agrupados[$pKey]);
                }
            }
            foreach ($agrupados as $k => $v) {
                $ordenados[$k] = $v;
            }

            return $ordenados;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Verifica si el usuario autenticado posee un permiso específico en su contexto actual.
     */
    public function tienePermiso(?User $user, string $codigoPermiso, ?string $rolForzado = null): bool
    {
        if (!$user && !$rolForzado) {
            return false;
        }

        $rolEfectivo = $rolForzado
            ? $this->normalizarRolCanonico($rolForzado)
            : $this->obtenerRolEfectivo($user);

        // Si está en modo simulación y es una acción de escritura/administración crítica, bloquear
        if ($this->estaEnModoSimulacion() && $this->esPermisoDeEscritura($codigoPermiso)) {
            return false;
        }

        // El permiso opt-in de edición entre pares jamás se autootorga por bypass
        if ($codigoPermiso === 'rbac.editar_mismo_nivel') {
            $permisos = $this->obtenerPermisosEfectivos($user, $rolEfectivo);

            return in_array('rbac.editar_mismo_nivel', $permisos, true);
        }

        if (in_array($rolEfectivo, ['SUPER_ADMIN', 'ADM'], true)) {
            return true;
        }

        $permisos = $this->obtenerPermisosEfectivos($user, $rolEfectivo);

        return in_array($codigoPermiso, $permisos, true);
    }

    /**
     * Verifica si el actor posee permiso explícito en BD para editar cuentas de su mismo nivel jerárquico.
     */
    public function tienePermisoMismoNivelDirecto(User $actor): bool
    {
        if ($this->estaEnModoSimulacion()) {
            return false;
        }

        try {
            $roles = DB::table('vw_rbac_usuario_roles')
                ->where('curp', $actor->curp)
                ->pluck('codigo_rol')
                ->all();

            if ($roles === []) {
                $roles = [(string) $actor->codigo_rol];
            }

            return DB::table('vw_rbac_rol_permisos')
                ->whereIn('codigo_rol', $roles)
                ->where('codigo_permiso', 'rbac.editar_mismo_nivel')
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Identifica si un código de permiso implica mutación/escritura sobre el sistema.
     */
    public function esPermisoDeEscritura(string $codigoPermiso): bool
    {
        if (str_starts_with($codigoPermiso, 'rbac.')) {
            return true;
        }

        foreach (['.manage', '.evaluate', '.approve', '.publish', '.issue', '.review', '.validate', '.editar', '.editar_mismo_nivel', '.create_edit', '.delete', '.disenar', '.emitir', '.rectificar'] as $sufijo) {
            if (str_ends_with($codigoPermiso, $sufijo)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nivel 3 (Data Scope Anti-IDOR): Valida si el usuario puede consultar o actuar sobre un plantel específico.
     */
    public function puedeAccederPlantel(?User $user, string $clavePlantelSolicitada): bool
    {
        if (!$user) {
            return false;
        }

        $ambito = $this->obtenerAmbitoEfectivo($user);
        if (in_array($ambito, ['GLOBAL', 'INSTITUTION', 'AGGREGATE'], true)) {
            return true;
        }

        $plantelPropio = $this->obtenerPlantelAutorizado($user);
        if (!$plantelPropio) {
            return false;
        }

        return strtoupper(trim($plantelPropio)) === strtoupper(trim($clavePlantelSolicitada));
    }

    /**
     * Regla Académica y de Seguridad Obligatoria (Sección 3 Rol 4 y Sección 6 Regla 4):
     * EXCLUSIÓN ESTRICTA POR PLANTEL PARA DOCENTE EVALUADOR (DOC_EVAL).
     *
     * Un evaluador jamás puede evaluar ni calificar a un alumno perteneciente a su propio plantel,
     * incluso cuando tenga asignado el eje de conocimiento correspondiente.
     *
     * @return array{autorizado: bool, motivo: string, clave_plantel_evaluador: ?string, clave_plantel_alumno: ?string}
     */
    public function validarEvaluacionSustentantePorEvaluador(
        ?User $evaluador,
        string $curpAlumno,
        ?string $clavePlantelAlumno = null,
        ?string $codigoEje = null
    ): array {
        if (!$evaluador) {
            return [
                'autorizado' => false,
                'motivo' => 'Usuario no autenticado.',
                'clave_plantel_evaluador' => null,
                'clave_plantel_alumno' => $clavePlantelAlumno,
            ];
        }

        if ($this->estaEnModoSimulacion()) {
            return [
                'autorizado' => false,
                'motivo' => 'Operación bloqueada: No se permite registrar calificaciones durante el Modo Simulación.',
                'clave_plantel_evaluador' => $this->obtenerPlantelAutorizado($evaluador),
                'clave_plantel_alumno' => $clavePlantelAlumno,
            ];
        }

        $rolEfectivo = $this->obtenerRolEfectivo($evaluador);
        if (!in_array($rolEfectivo, ['DOC_EVAL', 'SUPER_ADMIN', 'ADM'], true)) {
            return [
                'autorizado' => false,
                'motivo' => 'El perfil actual no cuenta con el permiso resultados.evaluate para calificar sustentantes.',
                'clave_plantel_evaluador' => $this->obtenerPlantelAutorizado($evaluador),
                'clave_plantel_alumno' => $clavePlantelAlumno,
            ];
        }

        $plantelEvaluador = $this->obtenerPlantelAutorizado($evaluador);

        // Resolver plantel del alumno desde vistas 5NF si no fue proporcionado
        if ($clavePlantelAlumno === null || trim($clavePlantelAlumno) === '') {
            try {
                $filaPlantelAlumno = DB::table('vw_rbac_usuario_planteles')
                    ->where('curp', strtoupper(trim($curpAlumno)))
                    ->orderByDesc('es_principal')
                    ->first();

                $clavePlantelAlumno = $filaPlantelAlumno?->clave_plantel;

                if (!$clavePlantelAlumno) {
                    $filaHist = DB::table('vw_historial_alumnos_plantel_coordinador')
                        ->where('curp_alumno', strtoupper(trim($curpAlumno)))
                        ->where('es_actual', 1)
                        ->first();
                    $clavePlantelAlumno = $filaHist?->clave_plantel;
                }
            } catch (\Throwable $e) {
                // Continuar con validación
            }
        }

        // REGLA INQUEBRANTABLE: Exclusión estricta por plantel
        if (
            $plantelEvaluador !== null
            && $clavePlantelAlumno !== null
            && strtoupper(trim($plantelEvaluador)) === strtoupper(trim($clavePlantelAlumno))
        ) {
            $motivo = sprintf(
                'EXCLUSIÓN ESTRICTA POR PLANTEL: El evaluador (%s) pertenece al mismo plantel (%s) que el sustentante (%s). Calificación bloqueada.',
                $evaluador->curp,
                $plantelEvaluador,
                $curpAlumno
            );

            $this->registrarAuditoria(
                $evaluador,
                'evaluaciones',
                'BLOQUEO_EXCLUSION_PLANTEL',
                $curpAlumno,
                'DENEGADO',
                $motivo
            );

            return [
                'autorizado' => false,
                'motivo' => $motivo,
                'clave_plantel_evaluador' => $plantelEvaluador,
                'clave_plantel_alumno' => $clavePlantelAlumno,
            ];
        }

        // Validar que el eje pertenezca a los ejes asignados al evaluador (excepto SUPER_ADMIN)
        if ($rolEfectivo === 'DOC_EVAL') {
            $ejesAsignados = $this->obtenerEjesAutorizados($evaluador);
            if ($ejesAsignados === []) {
                $motivoSinEjes = sprintf(
                    'ÁMBITO POR EJE: El evaluador (%s) no cuenta con ejes temáticos asignados para dictaminar.',
                    $evaluador->curp
                );

                $this->registrarAuditoria(
                    $evaluador,
                    'evaluaciones',
                    'BLOQUEO_SIN_EJES_ASIGNADOS',
                    $curpAlumno . ($codigoEje !== null ? ':' . $codigoEje : ''),
                    'DENEGADO',
                    $motivoSinEjes
                );

                return [
                    'autorizado' => false,
                    'motivo' => $motivoSinEjes,
                    'clave_plantel_evaluador' => $plantelEvaluador,
                    'clave_plantel_alumno' => $clavePlantelAlumno,
                ];
            }

            if ($codigoEje !== null && trim($codigoEje) !== '' && !in_array(strtoupper(trim($codigoEje)), $ejesAsignados, true)) {
                $motivoEje = sprintf(
                    'ÁMBITO POR EJE: El evaluador (%s) no tiene asignado el eje de conocimiento solicitado.',
                    $evaluador->curp
                );

                $this->registrarAuditoria(
                    $evaluador,
                    'evaluaciones',
                    'BLOQUEO_AMBITO_EJE',
                    $curpAlumno . ':' . $codigoEje,
                    'DENEGADO',
                    $motivoEje
                );

                return [
                    'autorizado' => false,
                    'motivo' => $motivoEje,
                    'clave_plantel_evaluador' => $plantelEvaluador,
                    'clave_plantel_alumno' => $clavePlantelAlumno,
                ];
            }
        }

        return [
            'autorizado' => true,
            'motivo' => 'Sustentante elegible para evaluación conforme a reglas de exclusión por plantel y eje asignado.',
            'clave_plantel_evaluador' => $plantelEvaluador,
            'clave_plantel_alumno' => $clavePlantelAlumno,
        ];
    }

    /**
     * Inicia el Modo Simulación Aislado (Solo Lectura) sin cambiar la identidad real del Super Administrador.
     *
     * @return array<string, mixed>
     */
    public function iniciarSimulacionPerfil(
        User $actor,
        string $codigoRolDestino,
        ?string $clavePlantelSimulado = null,
        ?array $ejesSimulados = null
    ): array {
        if (!$this->esUsuarioRealSuperAdmin($actor)) {
            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'INTENTO_SIMULACION_NO_AUTORIZADO',
                $codigoRolDestino,
                'DENEGADO',
                'Solo el Super Administrador puede activar el Simulador de Perfiles.'
            );

            return [
                'success' => false,
                'status' => 403,
                'message' => 'Acceso denegado: Solo el Super Administrador está autorizado para utilizar el Simulador de Perfiles.',
            ];
        }

        $rolCanonico = $this->normalizarRolCanonico($codigoRolDestino);

        // Si elige volver a SUPER_ADMIN, desactivar modo simulación y restaurar contexto real
        if ($rolCanonico === 'SUPER_ADMIN') {
            return $this->detenerSimulacionPerfil($actor);
        }

        $plantelDefault = $clavePlantelSimulado;
        if (!$plantelDefault && $rolCanonico === 'DIR_EMS') {
            try {
                $directorCanonico = DB::table('vw_rbac_usuarios_canonicos_itnn')
                    ->whereIn('codigo_rol', ['DIR_EMS', 'DIR_PLANT'])
                    ->first();
                $plantelDefault = $directorCanonico?->clave_plantel_asignada ?? '18DTA0001Z';
            } catch (\Throwable $e) {
                $plantelDefault = '18DTA0001Z';
            }
        }

        session([
            'rbac_modo_simulacion_readonly' => true,
            'rbac_rol_simulado' => $rolCanonico,
            'rbac_plantel_simulado' => $plantelDefault,
            'rbac_ejes_simulados' => $ejesSimulados ?? ['MAT', 'FIS'],
            'rbac_simulacion_origin_curp' => $actor->curp,
            'rbac_simulacion_iniciada_en' => now()->toIso8601String(),
        ]);

        $this->registrarAuditoria(
            $actor,
            'seguridad_rbac',
            'INICIO_SIMULACION_PERFIL',
            $rolCanonico,
            'AUTORIZADO',
            "Simulación en modo solo lectura activada para el perfil {$rolCanonico} manteniendo identidad real {$actor->curp}"
        );

        return [
            'success' => true,
            'status' => 200,
            'modo_simulacion' => true,
            'solo_lectura' => true,
            'rol_simulado' => $rolCanonico,
            'ambito_simulado' => $this->obtenerAmbitoEfectivo($actor, $rolCanonico),
            'plantel_simulado' => $plantelDefault,
            'usuario_real' => [
                'curp' => $actor->curp,
                'nombre' => $actor->name,
                'rol_real' => $actor->codigo_rol,
            ],
            'message' => "MODO SIMULACIÓN (SOLO LECTURA) activo como {$rolCanonico}. Su sesión real de Super Administrador se conserva íntegra.",
        ];
    }

    /**
     * Finaliza el Modo Simulación y restaura la vista del perfil real del usuario.
     *
     * @return array<string, mixed>
     */
    public function detenerSimulacionPerfil(?User $actor): array
    {
        $rolPrevio = (string) session('rbac_rol_simulado', 'SUPER_ADMIN');

        session()->forget([
            'rbac_modo_simulacion_readonly',
            'rbac_rol_simulado',
            'rbac_plantel_simulado',
            'rbac_ejes_simulados',
            'rbac_simulacion_origin_curp',
            'rbac_simulacion_iniciada_en',
        ]);

        if ($actor) {
            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'FIN_SIMULACION_PERFIL',
                $rolPrevio,
                'AUTORIZADO',
                'Salida del modo simulación y retorno al perfil real.'
            );
        }

        return [
            'success' => true,
            'status' => 200,
            'modo_simulacion' => false,
            'solo_lectura' => false,
            'rol_simulado' => 'SUPER_ADMIN',
            'rol_activo' => $actor ? $this->normalizarRolCanonico($actor->codigo_rol) : 'SUPER_ADMIN',
            'message' => 'Modo simulación finalizado. Se ha restaurado su perfil real de administración.',
        ];
    }

    /**
     * Cambia el perfil activo real de un usuario que tiene múltiples roles asignados en `usuario_roles`.
     *
     * @return array<string, mixed>
     */
    public function cambiarPerfilActivo(User $user, string $codigoRol): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'No se permite cambiar la titularidad de perfil activo mientras está en Modo Simulación.',
            ];
        }

        try {
            $res = DB::select('CALL sp_rbac_cambiar_perfil_activo(?, ?)', [
                $user->curp,
                strtoupper(trim($codigoRol)),
            ]);

            session(['rbac_perfil_activo' => strtoupper(trim($codigoRol))]);

            $this->registrarAuditoria(
                $user,
                'seguridad_rbac',
                'CAMBIO_PERFIL_ACTIVO',
                strtoupper(trim($codigoRol)),
                'AUTORIZADO',
                'Conmutación de rol activo dentro de los roles asignados al usuario.'
            );

            return [
                'success' => true,
                'status' => 200,
                'perfil' => $res[0] ?? null,
                'rol_activo' => strtoupper(trim($codigoRol)),
                'message' => 'Perfil institucional activo actualizado correctamente.',
            ];
        } catch (\Throwable $e) {
            $this->registrarAuditoria(
                $user,
                'seguridad_rbac',
                'CAMBIO_PERFIL_ACTIVO_FALLIDO',
                strtoupper(trim($codigoRol)),
                'DENEGADO',
                $e->getMessage()
            );

            return [
                'success' => false,
                'status' => 403,
                'message' => 'El usuario no tiene asignado el perfil institucional solicitado.',
            ];
        }
    }

    /**
     * Valida si un rol es elegible como rol operativo de plantel (estrictamente inferior a Director EMS).
     *
     * @return array<string, mixed>
     */
    public function validarRolOperativoPlantel(User $actor, string $codigoRol, bool $forzarLimitePlantel = true): array
    {
        $rolRaw = strtoupper(trim($codigoRol));
        $rolCanonico = $this->normalizarRolCanonico($rolRaw);

        if ($rolRaw === '' || $rolCanonico === 'ALUM') {
            return [
                'success' => false,
                'status' => 422,
                'message' => 'Debes seleccionar un rol operativo de plantel válido.',
            ];
        }

        $candidatos = array_values(array_unique(array_filter([$rolRaw, $rolCanonico])));
        $rolesDb = DB::table('vw_rbac_roles_gestion')
            ->where('activo', 1)
            ->whereIn('codigo_rol', $candidatos)
            ->get();

        $rolInfo = $rolesDb->firstWhere('codigo_rol', $rolCanonico)
            ?? $rolesDb->firstWhere('codigo_rol', $rolRaw)
            ?? $rolesDb->first();

        if (! $rolInfo) {
            return [
                'success' => false,
                'status' => 422,
                'message' => 'El rol solicitado no existe o se encuentra inactivo.',
            ];
        }

        $jerarquiaRol = (int) ($rolInfo->jerarquia ?? 0);
        $ambitoRol = strtoupper(trim((string) ($rolInfo->codigo_ambito ?? '')));

        $esActorGlobal = $this->esUsuarioRealSuperAdmin($actor)
            || in_array($this->obtenerRolEfectivo($actor), ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true);

        if ($forzarLimitePlantel || ! $esActorGlobal) {
            if ($jerarquiaRol >= 60 || ! in_array($ambitoRol, ['SCHOOL', 'AXIS'], true)) {
                return [
                    'success' => false,
                    'status' => 403,
                    'message' => 'Acceso denegado: dentro del plantel solo se permiten roles operativos inferiores a Dirección EMS.',
                ];
            }
        }

        if (! $esActorGlobal) {
            $rolActorEfectivo = $this->obtenerRolEfectivo($actor);
            $jerarquiaActor = (int) (DB::table('vw_rbac_roles_gestion')
                ->where('codigo_rol', $rolActorEfectivo)
                ->value('jerarquia') ?? 0);

            if ($jerarquiaActor > 0 && $jerarquiaRol >= $jerarquiaActor) {
                return [
                    'success' => false,
                    'status' => 403,
                    'message' => 'No puedes asignar un rol igual o superior a tu propia jerarquía.',
                ];
            }
        }

        return [
            'success' => true,
            'codigo_rol' => (string) $rolInfo->codigo_rol,
            'rol_canonico' => $rolCanonico,
            'jerarquia' => $jerarquiaRol,
            'codigo_ambito' => $ambitoRol,
        ];
    }

    /**
     * Asigna un rol a un usuario validando jerarquía, no auto-escalamiento, cero duplicados y protección de usuarios canónicos.
     *
     * @return array<string, mixed>
     */
    public function asignarRolUsuario(User $actor, string $curpObjetivo, string $codigoRol, bool $esPrincipal = false): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        $curpObjNorm = strtoupper(trim($curpObjetivo));
        $rolRaw = strtoupper(trim($codigoRol));
        $rolCanon = $this->normalizarRolCanonico($rolRaw);

        $esActorGlobal = $this->esUsuarioRealSuperAdmin($actor)
            || in_array($this->obtenerRolEfectivo($actor), ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'SUB_ADM', 'SUB_PLAN'], true);

        if (! $esActorGlobal) {
            $validacionPlantel = $this->validarRolOperativoPlantel($actor, $rolRaw, true);
            if (! ($validacionPlantel['success'] ?? false)) {
                $this->registrarAuditoria(
                    $actor,
                    'seguridad_rbac',
                    'ASIGNACION_ROL_BLOQUEADA',
                    "{$curpObjNorm}:{$rolRaw}",
                    'DENEGADO',
                    (string) ($validacionPlantel['message'] ?? 'Rol no permitido para ámbito escolar.')
                );

                return $validacionPlantel;
            }
        }

        try {
            $rolesActivos = DB::table('vw_rbac_usuario_roles')
                ->where('curp', $curpObjNorm)
                ->where('activo', 1)
                ->pluck('codigo_rol')
                ->all();

            foreach ($rolesActivos as $rolExistente) {
                if ($this->normalizarRolCanonico((string) $rolExistente) === $rolCanon) {
                    $this->registrarAuditoria(
                        $actor,
                        'seguridad_rbac',
                        'ASIGNACION_ROL_DUPLICADA',
                        "{$curpObjNorm}:{$rolRaw}",
                        'DENEGADO',
                        'Intento de asignar rol duplicado o equivalente canónico.'
                    );

                    return [
                        'success' => false,
                        'status' => 422,
                        'message' => 'El usuario ya cuenta con este rol asignado de forma activa; no se permiten roles duplicados.',
                    ];
                }
            }

            DB::select('CALL sp_rbac_asignar_rol_usuario(?, ?, ?, ?)', [
                $actor->curp,
                $curpObjNorm,
                $rolRaw,
                $esPrincipal ? 1 : 0,
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'ASIGNACION_ROL_USUARIO',
                "{$curpObjNorm}:{$rolRaw}",
                'AUTORIZADO',
                'Asignación de rol ejecutada vía procedimiento almacenado.'
            );

            $nombreRol = $this->obtenerNombreLegibleRol($rolRaw);

            return [
                'success' => true,
                'status' => 200,
                'message' => "Rol «{$nombreRol}» asignado correctamente al usuario {$curpObjNorm}.",
            ];
        } catch (\Throwable $e) {
            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'ASIGNACION_ROL_BLOQUEADA',
                "{$curpObjNorm}:{$rolRaw}",
                'DENEGADO',
                $e->getMessage()
            );

            $httpStatus = $this->extraerCodigoHttpSql($e->getMessage(), 403);
            if ($httpStatus === 409) {
                $httpStatus = 422;
            }

            return [
                'success' => false,
                'status' => $httpStatus,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Revoca un rol a un usuario respetando la protección absoluta de cuentas canónicas ITNN.
     *
     * @return array<string, mixed>
     */
    public function revocarRolUsuario(User $actor, string $curpObjetivo, string $codigoRol): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            DB::select('CALL sp_rbac_revocar_rol_usuario(?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($curpObjetivo)),
                strtoupper(trim($codigoRol)),
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $curpObjNorm = strtoupper(trim($curpObjetivo));
            $rolesRestantes = $this->obtenerRolesActivosUsuario($curpObjNorm);
            if (!$this->puedeGestionarEjesTematicos($rolesRestantes)) {
                try {
                    $permitirMismoNivel = $this->tienePermisoMismoNivelDirecto($actor) ? 1 : 0;
                    DB::select('CALL sp_rbac_sincronizar_ejes_usuario(?, ?, ?, ?)', [
                        $actor->curp,
                        $curpObjNorm,
                        '',
                        $permitirMismoNivel,
                    ]);
                } catch (\Throwable) {
                }
            }

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'REVOCACION_ROL_USUARIO',
                "{$curpObjetivo}:{$codigoRol}",
                'AUTORIZADO',
                'Revocación de rol ejecutada vía procedimiento almacenado.'
            );

            $nombreRol = $this->obtenerNombreLegibleRol($codigoRol);

            return [
                'success' => true,
                'status' => 200,
                'message' => "Rol «{$nombreRol}» revocado correctamente para el usuario {$curpObjetivo}.",
            ];
        } catch (\Throwable $e) {
            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'REVOCACION_ROL_BLOQUEADA',
                "{$curpObjetivo}:{$codigoRol}",
                'DENEGADO',
                $e->getMessage()
            );

            return [
                'success' => false,
                'status' => $this->extraerCodigoHttpSql($e->getMessage(), 403),
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Crea un nuevo rol personalizado (es_sistema = 0) vía procedimiento almacenado (PLA-097).
     *
     * @return array<string, mixed>
     */
    public function crearRolPersonalizado(User $actor, string $codigoRol, string $nombre, string $descripcion, string $codigoAmbito = 'GLOBAL', int $jerarquia = 40): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            DB::select('CALL sp_rbac_crear_rol_personalizado(?, ?, ?, ?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($codigoRol)),
                trim($nombre),
                trim($descripcion),
                strtoupper(trim($codigoAmbito)),
                $jerarquia,
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'CREACION_ROL_PERSONALIZADO',
                $codigoRol,
                'AUTORIZADO',
                "Rol personalizado {$codigoRol} creado exitosamente."
            );

            return [
                'success' => true,
                'status' => 201,
                'message' => "Rol personalizado {$codigoRol} creado exitosamente.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => 422,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Guarda la asignación granular de permisos para un rol vía procedimiento almacenado (PLA-097).
     *
     * @param array<int, string> $permisos
     * @return array<string, mixed>
     */
    public function guardarPermisosRol(User $actor, string $codigoRol, array $permisos): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            $permisosCsv = implode(',', array_map('trim', $permisos));
            DB::select('CALL sp_rbac_guardar_permisos_rol(?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($codigoRol)),
                $permisosCsv,
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'ACTUALIZACION_PERMISOS_ROL',
                $codigoRol,
                'AUTORIZADO',
                "Permisos actualizados para el rol {$codigoRol}."
            );

            return [
                'success' => true,
                'status' => 200,
                'message' => "Permisos actualizados correctamente para el rol {$codigoRol}.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => 422,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Elimina (desactiva) un rol personalizado vía procedimiento almacenado (PLA-097).
     *
     * @return array<string, mixed>
     */
    public function eliminarRolPersonalizado(User $actor, string $codigoRol): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            DB::select('CALL sp_rbac_eliminar_rol_personalizado(?, ?)', [
                $actor->curp,
                strtoupper(trim($codigoRol)),
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'ELIMINACION_ROL_PERSONALIZADO',
                $codigoRol,
                'AUTORIZADO',
                "Rol personalizado {$codigoRol} eliminado."
            );

            return [
                'success' => true,
                'status' => 200,
                'message' => "Rol personalizado {$codigoRol} eliminado correctamente.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => 422,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Obtiene la matriz de permisos catalogados agrupados por módulo.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function obtenerMatrizPermisosPorModulo(): array
    {
        try {
            return app(\App\Services\CacheInstitucionalService::class)->remember(
                'rbac_matriz_permisos_modulo',
                600,
                static function (): array {
                    $permisos = DB::table('vw_rbac_permisos')
                        ->where('activo', 1)
                        ->orderBy('modulo')
                        ->orderBy('codigo_permiso')
                        ->get();

                    $modulos = [];
                    foreach ($permisos as $p) {
                        $modulos[$p->modulo][] = [
                            'codigo_permiso' => $p->codigo_permiso,
                            'nombre' => $p->nombre,
                            'descripcion' => $p->descripcion,
                            'codigo_ambito' => $p->codigo_ambito,
                        ];
                    }

                    return $modulos;
                },
                [\App\Services\CacheInstitucionalService::NS_RBAC]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Obtiene todos los roles para gestión integral (sistema y personalizados).
     *
     * @return array<int, object>
     */
    public function obtenerRolesGestion(): array
    {
        try {
            return app(\App\Services\CacheInstitucionalService::class)->remember(
                'rbac_roles_gestion_activos',
                600,
                static fn (): array => DB::table('vw_rbac_roles_gestion')
                    ->where('activo', 1)
                    ->orderByDesc('jerarquia')
                    ->get()
                    ->toArray(),
                [\App\Services\CacheInstitucionalService::NS_RBAC]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Obtiene el catálogo de perfiles (Nivel 3 RBAC: Permiso -> Rol -> Perfil).
     *
     * @return array<int, object>
     */
    public function obtenerPerfilesGestion(): array
    {
        try {
            return app(\App\Services\CacheInstitucionalService::class)->remember(
                'rbac_cat_perfiles_activos',
                600,
                static fn (): array => DB::table('vw_cat_perfiles')
                    ->where('activo', 1)
                    ->orderBy('nombre')
                    ->get()
                    ->toArray(),
                [\App\Services\CacheInstitucionalService::NS_RBAC]
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Crea un perfil de usuario institucional (PLA-101).
     *
     * @param array<int, string> $roles
     * @return array<string, mixed>
     */
    public function crearPerfil(User $actor, string $codigoPerfil, string $nombre, string $descripcion, array $roles = []): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            DB::select('CALL sp_rbac_crear_perfil(?, ?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($codigoPerfil)),
                trim($nombre),
                trim($descripcion),
            ]);

            foreach ($roles as $rolCode) {
                if (!empty($rolCode)) {
                    DB::select('CALL sp_rbac_asignar_rol_a_perfil(?, ?, ?)', [
                        $actor->curp,
                        strtoupper(trim($codigoPerfil)),
                        strtoupper(trim($rolCode)),
                    ]);
                }
            }

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'CREACION_PERFIL_USUARIO',
                $codigoPerfil,
                'AUTORIZADO',
                "Perfil {$codigoPerfil} creado con " . count($roles) . " roles asociados."
            );

            return [
                'success' => true,
                'status' => 201,
                'message' => "Perfil {$codigoPerfil} creado exitosamente.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => 422,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Asigna un perfil a un usuario (M:N) (PLA-101).
     *
     * @return array<string, mixed>
     */
    public function asignarPerfilAUsuario(User $actor, string $curpObjetivo, string $codigoPerfil, bool $esPrincipal = false): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            DB::select('CALL sp_rbac_asignar_perfil_usuario(?, ?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($curpObjetivo)),
                strtoupper(trim($codigoPerfil)),
                $esPrincipal ? 1 : 0,
            ]);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'ASIGNACION_PERFIL_USUARIO',
                "{$curpObjetivo}:{$codigoPerfil}",
                'AUTORIZADO',
                "Perfil {$codigoPerfil} asignado a {$curpObjetivo}."
            );

            return [
                'success' => true,
                'status' => 200,
                'message' => "Perfil {$codigoPerfil} asignado correctamente al usuario {$curpObjetivo}.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => 422,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Revoca un perfil a un usuario (PLA-101).
     *
     * @return array<string, mixed>
     */
    public function revocarPerfilAUsuario(User $actor, string $curpObjetivo, string $codigoPerfil): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            DB::select('CALL sp_rbac_revocar_perfil_usuario(?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($curpObjetivo)),
                strtoupper(trim($codigoPerfil)),
            ]);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'REVOCACION_PERFIL_USUARIO',
                "{$curpObjetivo}:{$codigoPerfil}",
                'AUTORIZADO',
                "Perfil {$codigoPerfil} revocado a {$curpObjetivo}."
            );

            return [
                'success' => true,
                'status' => 200,
                'message' => "Perfil {$codigoPerfil} revocado correctamente al usuario {$curpObjetivo}.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => 422,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Obtiene el listado de usuarios para asignación exclusiva de roles.
     *
     * @return array<int, object>
     */
    public function obtenerUsuariosAsignacionRoles(): array
    {
        try {
            return DB::table('vw_usuarios_roles_asignacion')
                ->orderBy('nombre_completo')
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Obtiene el inventario oficial de usuarios canónicos del ITNN protegidos por el sistema.
     *
     * @return array<int, array<string, mixed>>
     */
    public function obtenerUsuariosCanonicosItnn(): array
    {
        try {
            $filas = DB::table('vw_rbac_usuarios_canonicos_itnn')
                ->orderByDesc('jerarquia')
                ->get();

            return $filas->map(fn (object $f): array => [
                'curp' => (string) $f->curp,
                'nombre_titular' => (string) $f->nombre_titular,
                'email' => (string) $f->email,
                'codigo_rol' => (string) $f->codigo_rol,
                'rol_canonico' => $this->normalizarRolCanonico((string) $f->codigo_rol),
                'rol_activo' => (string) $f->rol_activo,
                'nombre_rol' => (string) ($f->nombre_rol ?? $f->codigo_rol),
                'codigo_ambito' => (string) ($f->codigo_ambito ?? $this->obtenerAmbitoEfectivo(null, (string) $f->codigo_rol)),
                'jerarquia' => (int) ($f->jerarquia ?? 10),
                'es_canonico' => (bool) $f->es_canonico,
                'estado_cuenta' => (string) $f->codigo_estado_cuenta,
                'clave_plantel_asignada' => $f->clave_plantel_asignada,
            ])->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Construye el resumen completo del contexto de seguridad RBAC para el usuario actual.
     *
     * @return array<string, mixed>
     */
    public function obtenerResumenContextoUsuario(?User $user): array
    {
        $enSimulacion = $this->estaEnModoSimulacion();
        $rolEfectivo = $this->obtenerRolEfectivo($user);
        $ambitoEfectivo = $this->obtenerAmbitoEfectivo($user, $rolEfectivo);
        $permisosEfectivos = $this->obtenerPermisosEfectivos($user, $rolEfectivo);

        $rolesAsignados = [];
        if ($user) {
            try {
                $rolesAsignados = DB::table('vw_rbac_usuario_roles')
                    ->where('curp', $user->curp)
                    ->orderByDesc('es_principal')
                    ->orderByDesc('jerarquia')
                    ->get()
                    ->map(fn (object $r): array => [
                        'codigo_rol' => (string) $r->codigo_rol,
                        'nombre_rol' => (string) $r->nombre_rol,
                        'codigo_ambito' => (string) $r->codigo_ambito,
                        'es_principal' => (bool) $r->es_principal,
                        'es_canonico' => (bool) $r->rol_es_canonico,
                    ])
                    ->all();
            } catch (\Throwable $e) {
                $rolesAsignados = [];
            }
        }

        return [
            'autenticado' => $user !== null,
            'curp_real' => $user?->curp,
            'nombre_real' => $user?->name,
            'rol_real' => $user?->codigo_rol,
            'es_usuario_canonico_itnn' => (bool) ($user?->getAttribute('es_canonico') ?? false),
            'es_super_admin_real' => $this->esUsuarioRealSuperAdmin($user),
            'en_modo_simulacion' => $enSimulacion,
            'solo_lectura' => $enSimulacion,
            'rol_efectivo' => $rolEfectivo,
            'ambito_efectivo' => $ambitoEfectivo,
            'clave_plantel_autorizada' => $this->obtenerPlantelAutorizado($user),
            'ejes_autorizados' => $this->obtenerEjesAutorizados($user),
            'permisos_efectivos' => $permisosEfectivos,
            'roles_asignados' => $rolesAsignados,
        ];
    }

    /**
     * Registra un evento inmutable en la bitácora de auditoría RBAC vía `sp_rbac_registrar_auditoria`.
     */
    public function registrarAuditoria(
        ?User $actor,
        string $modulo,
        string $accion,
        ?string $recurso = null,
        string $resultado = 'AUTORIZADO',
        ?string $motivo = null
    ): void {
        try {
            $folio = 'RBAC-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
            $req = request();

            DB::statement('CALL sp_rbac_registrar_auditoria(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $folio,
                $actor?->curp,
                $actor?->codigo_rol,
                session('rbac_rol_simulado'),
                substr($modulo, 0, 60),
                substr($accion, 0, 80),
                $recurso ? substr($recurso, 0, 120) : null,
                substr($resultado, 0, 20),
                $motivo ? substr($motivo, 0, 255) : null,
                $req ? substr((string) $req->ip(), 0, 45) : '127.0.0.1',
                $req ? substr((string) $req->userAgent(), 0, 255) : 'CLI/PHPUnit',
            ]);
        } catch (\Throwable $e) {
            // No interrumpir flujo principal si la bitácora falla en entorno aislado
        }
    }

    /**
     * Asigna o reasigna un plantel institucional a un usuario (PLA-104).
     * Invoca el procedimiento almacenado sp_rbac_asignar_plantel_usuario.
     *
     * @return array{success: bool, status: int, message: string, curp?: string, clave_plantel?: string, nombre_plantel?: string, codigo_subsistema?: string}
     */
    public function asignarPlantelAUsuario(User $actor, string $curpObjetivo, string $clavePlantel, bool $esPrincipal = true): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status'  => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        $rolActor = $this->obtenerRolEfectivo($actor);
        $rolesPermitidos = ['SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN'];
        if (!in_array(strtoupper($rolActor), $rolesPermitidos, true)) {
            $this->registrarAuditoria(
                $actor,
                'usuarios-gestion',
                'asignar_plantel',
                "curp:{$curpObjetivo}|plantel:{$clavePlantel}",
                'DENEGADO',
                'Usuario sin privilegios de administración RBAC'
            );

            return [
                'success' => false,
                'status'  => 403,
                'message' => 'Acceso denegado: Se requieren privilegios de administración para asignar planteles.',
            ];
        }

        try {
            $curpObjNormalizada = strtoupper(trim($curpObjetivo));
            $clavePlantelNormalizada = strtoupper(trim($clavePlantel));

            DB::select('CALL sp_rbac_asignar_plantel_usuario(?, ?, ?, ?)', [
                $actor->curp,
                $curpObjNormalizada,
                $clavePlantelNormalizada,
                $esPrincipal ? 1 : 0,
            ]);

            // Obtener metadata del plantel
            $plantelData = DB::table('vw_planteles_medio_superior_detalle')->where('clave_plantel', $clavePlantelNormalizada)->first();
            $nombrePlantel = $plantelData?->nombre ?? ($clavePlantelNormalizada === '18DIT0005W' ? 'Instituto Tecnológico del Norte de Nayarit' : $clavePlantelNormalizada);
            $subsistema = $plantelData?->codigo_subsistema ?? ($clavePlantelNormalizada === '18DIT0005W' ? 'TECNM' : 'GENERAL');

            $this->registrarAuditoria(
                $actor,
                'usuarios-gestion',
                'asignar_plantel',
                "curp:{$curpObjNormalizada}|plantel:{$clavePlantelNormalizada}",
                'AUTORIZADO',
                'Plantel asignado exitosamente'
            );

            return [
                'success'           => true,
                'status'            => 200,
                'message'           => "Plantel {$clavePlantelNormalizada} asignado exitosamente al usuario.",
                'curp'              => $curpObjNormalizada,
                'clave_plantel'     => $clavePlantelNormalizada,
                'nombre_plantel'    => $nombrePlantel,
                'codigo_subsistema' => $subsistema,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status'  => $this->extraerCodigoHttpSql($e->getMessage(), 422),
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Actualiza datos de usuario (incluyendo titular/responsable de departamento y Super Admin) respetando bloqueo entre pares.
     *
     * @param array<string, mixed> $datos
     * @return array<string, mixed>
     */
    public function actualizarUsuario(User $actor, string $curpObjetivo, array $datos): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        $guard = app(\App\Services\SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo(null, $actor);
        if ($enSandbox) {
            if (!empty($datos['contrasena'])) {
                return [
                    'success' => false,
                    'status' => 403,
                    'sandbox_password_locked' => true,
                    'message' => 'En el entorno Sandbox está estrictamente prohibido modificar contraseñas.',
                ];
            }
            if (!$guard->esPersonaSandbox($curpObjetivo)) {
                return [
                    'success' => false,
                    'status' => 403,
                    'sandbox_isolated' => true,
                    'message' => 'Operación bloqueada en Sandbox: solo puedes editar cuentas Demo.',
                ];
            }
        }

        $permitirMismoNivel = $this->tienePermisoMismoNivelDirecto($actor) ? 1 : 0;
        $hashContrasena = !empty($datos['contrasena'])
            ? \Illuminate\Support\Facades\Hash::make((string) $datos['contrasena'])
            : '';

        try {
            $res = DB::select('CALL sp_rbac_actualizar_usuario(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($curpObjetivo)),
                trim((string) ($datos['nombre'] ?? '')),
                trim((string) ($datos['primer_apellido'] ?? '')),
                trim((string) ($datos['segundo_apellido'] ?? '')),
                strtolower(trim((string) ($datos['correo_acceso'] ?? $datos['email'] ?? ''))),
                trim((string) ($datos['telefono'] ?? '')),
                $hashContrasena,
                strtoupper(trim((string) ($datos['clave_plantel'] ?? ''))),
                $permitirMismoNivel,
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'usuarios-gestion',
                'ACTUALIZACION_USUARIO',
                strtoupper(trim($curpObjetivo)),
                'AUTORIZADO',
                'Actualización integral de cuenta ejecutada mediante SP.'
            );

            return [
                'success' => true,
                'status' => 200,
                'usuario' => $res[0] ?? null,
                'message' => 'Datos de usuario actualizados correctamente.',
            ];
        } catch (\Throwable $e) {
            $this->registrarAuditoria(
                $actor,
                'usuarios-gestion',
                'ACTUALIZACION_USUARIO_BLOQUEADA',
                strtoupper(trim($curpObjetivo)),
                'DENEGADO',
                $e->getMessage()
            );

            return [
                'success' => false,
                'status' => $this->extraerCodigoHttpSql($e->getMessage(), 422),
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Activa o desactiva una cuenta validando jerarquía, regla de pares y protección del último Super Admin.
     *
     * @return array<string, mixed>
     */
    public function alternarEstadoUsuario(User $actor, string $curpObjetivo, int $activo): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esSandboxActivo(null, $actor) && !$guard->esPersonaSandbox($curpObjetivo)) {
            return [
                'success' => false,
                'status' => 403,
                'sandbox_isolated' => true,
                'message' => 'Operación bloqueada en Sandbox: solo puedes modificar cuentas Demo.',
            ];
        }

        $permitirMismoNivel = $this->tienePermisoMismoNivelDirecto($actor) ? 1 : 0;

        try {
            DB::select('CALL sp_rbac_alternar_estado_usuario(?, ?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($curpObjetivo)),
                $activo ? 1 : 0,
                $permitirMismoNivel,
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'usuarios-gestion',
                $activo ? 'ACTIVACION_CUENTA' : 'DESACTIVACION_CUENTA',
                strtoupper(trim($curpObjetivo)),
                'AUTORIZADO',
                $activo ? 'Cuenta activada.' : 'Cuenta desactivada.'
            );

            return [
                'success' => true,
                'status' => 200,
                'activo' => (bool) $activo,
                'message' => $activo ? 'Cuenta activada correctamente.' : 'Cuenta desactivada correctamente.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => $this->extraerCodigoHttpSql($e->getMessage(), 403),
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Sincroniza los ejes temáticos asignados a un docente/evaluador/personal mediante `sp_rbac_sincronizar_ejes_usuario`.
     *
     * @param array<int, string> $ejes
     * @return array<string, mixed>
     */
    public function sincronizarEjesUsuario(User $actor, string $curpObjetivo, array $ejes): array
    {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esSandboxActivo(null, $actor) && !$guard->esPersonaSandbox($curpObjetivo)) {
            return [
                'success' => false,
                'status' => 403,
                'sandbox_isolated' => true,
                'message' => 'Operación bloqueada en Sandbox: solo puedes asignar ejes a personal Demo.',
            ];
        }

        $permitirMismoNivel = $this->tienePermisoMismoNivelDirecto($actor) ? 1 : 0;
        $curpNorm = strtoupper(trim($curpObjetivo));
        $limpios = array_values(array_unique(array_filter(array_map(
            static fn ($e): string => strtoupper(trim((string) $e)),
            $ejes
        ), static fn (string $e): bool => $e !== '')));

        $rolesObjetivo = $this->obtenerRolesActivosUsuario($curpNorm);
        $tieneFacultadEjes = $this->puedeGestionarEjesTematicos($rolesObjetivo);

        if (!$tieneFacultadEjes) {
            try {
                DB::select('CALL sp_rbac_sincronizar_ejes_usuario(?, ?, ?, ?)', [
                    $actor->curp,
                    $curpNorm,
                    '',
                    $permitirMismoNivel,
                ]);
                app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);
            } catch (\Throwable $e) {
                return [
                    'success' => false,
                    'status' => $this->extraerCodigoHttpSql($e->getMessage(), 422),
                    'message' => $this->limpiarMensajeSql($e->getMessage()),
                ];
            }

            if ($limpios !== []) {
                return [
                    'success' => false,
                    'status' => 422,
                    'ejes' => [],
                    'message' => 'Los perfiles asignados a este usuario no cuentan con facultad para gestionar ejes temáticos. Solo Docente Evaluador y Docente de Plantel pueden tener ejes asignados.',
                ];
            }

            return [
                'success' => true,
                'status' => 200,
                'ejes' => [],
                'message' => 'Ejes temáticos depurados correctamente.',
            ];
        }

        try {
            $res = DB::select('CALL sp_rbac_sincronizar_ejes_usuario(?, ?, ?, ?)', [
                $actor->curp,
                $curpNorm,
                implode(',', $limpios),
                $permitirMismoNivel,
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'usuarios-gestion',
                'SINCRONIZACION_EJES_USUARIO',
                $curpNorm,
                'AUTORIZADO',
                'Ejes asignados: ' . ($limpios !== [] ? implode(', ', $limpios) : 'Ninguno')
            );

            return [
                'success' => true,
                'status' => 200,
                'ejes' => $res,
                'message' => 'Ejes temáticos actualizados correctamente.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => $this->extraerCodigoHttpSql($e->getMessage(), 422),
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Actualiza metadatos de un rol existente mediante `sp_rbac_actualizar_rol`.
     *
     * @return array<string, mixed>
     */
    public function actualizarRol(
        User $actor,
        string $codigoRol,
        string $nombre,
        string $descripcion,
        string $codigoAmbito = 'GLOBAL',
        int $jerarquia = 40,
        int $activo = 1
    ): array {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            $res = DB::select('CALL sp_rbac_actualizar_rol(?, ?, ?, ?, ?, ?, ?)', [
                $actor->curp,
                strtoupper(trim($codigoRol)),
                trim($nombre),
                trim($descripcion),
                strtoupper(trim($codigoAmbito)),
                $jerarquia,
                $activo ? 1 : 0,
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'ACTUALIZACION_ROL',
                strtoupper(trim($codigoRol)),
                'AUTORIZADO',
                "Metadatos actualizados para {$codigoRol}."
            );

            return [
                'success' => true,
                'status' => 200,
                'rol' => $res[0] ?? null,
                'message' => "Rol {$codigoRol} actualizado correctamente.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => $this->extraerCodigoHttpSql($e->getMessage(), 422),
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Crea o edita un permiso en `cat_permisos` mediante `sp_rbac_guardar_permiso_catalogo`.
     *
     * @return array<string, mixed>
     */
    public function guardarPermisoCatalogo(
        User $actor,
        string $codigoPermiso,
        string $nombre,
        string $modulo = 'general',
        string $codigoAmbito = 'GLOBAL',
        string $descripcion = '',
        int $activo = 1
    ): array {
        if ($this->estaEnModoSimulacion()) {
            return [
                'success' => false,
                'status' => 403,
                'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).',
            ];
        }

        try {
            $res = DB::select('CALL sp_rbac_guardar_permiso_catalogo(?, ?, ?, ?, ?, ?, ?)', [
                $actor->curp,
                strtolower(trim($codigoPermiso)),
                trim($nombre),
                strtolower(trim($modulo)),
                strtoupper(trim($codigoAmbito)),
                trim($descripcion),
                $activo ? 1 : 0,
            ]);

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            $this->registrarAuditoria(
                $actor,
                'seguridad_rbac',
                'GUARDADO_PERMISO_CATALOGO',
                strtolower(trim($codigoPermiso)),
                'AUTORIZADO',
                'Permiso guardado desde interfaz tabular.'
            );

            return [
                'success' => true,
                'status' => 200,
                'permiso' => $res[0] ?? null,
                'message' => "Permiso {$codigoPermiso} guardado correctamente.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'status' => $this->extraerCodigoHttpSql($e->getMessage(), 422),
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ];
        }
    }

    /**
     * Obtiene permisos en formato tabular (filas) desde `vw_cat_roles_permisos_filas`.
     *
     * @return array<int, object>
     */
    public function obtenerPermisosCatalogoFilas(string $busqueda = '', string $modulo = ''): array
    {
        try {
            $query = DB::table('vw_cat_roles_permisos_filas')
                ->orderBy('modulo')
                ->orderBy('codigo_permiso');

            if (trim($modulo) !== '') {
                $query->whereRaw('LOWER(modulo) = ?', [strtolower(trim($modulo))]);
            }

            if (trim($busqueda) !== '') {
                $like = '%' . trim($busqueda) . '%';
                $query->where(static function ($q) use ($like): void {
                    $q->where('codigo_permiso', 'like', $like)
                        ->orWhere('nombre', 'like', $like)
                        ->orWhere('descripcion', 'like', $like);
                });
            }

            return $query->get()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Evalúa en backend si el rol efectivo del usuario autenticado tiene permitido acceder
     * a un módulo SPA específico de `/dashboard/modulo/{modulo}` (Defensa en profundidad PLA-115).
     */
    public function puedeAccederModulo(?User $user, string $modulo): bool
    {
        if (! $user) {
            return false;
        }

        $moduloNorm = strtolower(trim($modulo));
        $rol = $this->obtenerRolEfectivo($user);

        if ($this->esUsuarioRealSuperAdmin($user) && ! $this->estaEnModoSimulacion()) {
            return true;
        }

        if (in_array($rol, ['SUPER_ADMIN', 'ADM'], true)) {
            return true;
        }

        $modulosSuperAdmin = ['tipos-usuario', 'roles', 'usuarios', 'usuarios-gestion'];
        if (in_array($moduloNorm, $modulosSuperAdmin, true)) {
            return false;
        }

        $comunes = ['dashboard', 'perfil', 'convocatoria', 'bases-oficiales', 'cronograma', 'comunicados', 'soporte'];
        if (in_array($moduloNorm, $comunes, true)) {
            return true;
        }

        $mapaRoles = [
            'DIR_ITNN' => [
                'planteles', 'directorio-ems', 'coordinadores', 'estudiantes', 'mis-alumnos', 'registro',
                'horarios', 'examenes', 'simulacros', 'aplicacion-fase1', 'resultados', 'resultados-fase1',
                'psicometrico-vocacional', 'iq-vocacional-alumnos', 'orientador', 'estado-situacional', 'finalistas', 'rankings', 'banco-reactivos',
                'reactivos-criticos', 'reporte-pedagogico', 'participacion', 'conversion', 'subsistemas', 'egresados',
                'reportes', 'metricas-planeacion', 'aprobacion-resultados', 'perfil-institucional', 'configuracion',
                'auditoria', 'fases-convocatoria', 'convocatorias', 'comites-evaluacion', 'plantillas-documentos', 'plantillas', 'firmas-oficiales', 'evaluacion-proyectos', 'rubricas-dictamenes',
                'departamentos-itnn', 'publicaciones', 'plantillas-publicaciones', 'reconocimientos-plantel',
            ],
            'SUB_ACAD' => [
                'coordinadores', 'docentes-plantel', 'rankings', 'finalistas', 'resultados', 'resultados-fase1',
                'aprobacion-resultados', 'fases-convocatoria', 'convocatorias', 'comites-evaluacion', 'plantillas-documentos', 'plantillas', 'firmas-oficiales', 'evaluacion-proyectos', 'rubricas-dictamenes',
                'banco-reactivos', 'eval-reactivos', 'reactivos', 'reactivos-criticos', 'reporte-pedagogico',
                'examenes', 'horarios', 'reprogramaciones', 'ventanas-plantel', 'orientador', 'estado-situacional', 'egresados',
                'departamentos-itnn', 'publicaciones', 'plantillas-publicaciones', 'reconocimientos-plantel',
            ],
            'SUB_ADM' => [
                'departamentos-itnn', 'participacion', 'reportes', 'metricas-planeacion', 'estado-situacional', 'auditoria', 'publicaciones',
            ],
            'SUB_PLAN' => [
                'departamentos-itnn', 'planteles', 'directorio-ems', 'participacion', 'cobertura-convenios', 'cobertura-ems',
                'conversion', 'subsistemas', 'reportes', 'metricas-planeacion', 'resultados', 'rankings', 'estado-situacional', 'egresados', 'publicaciones',
            ],
            'DPTO_VINC' => [
                'departamentos-itnn', 'planteles', 'directorio-ems', 'participacion', 'cobertura-convenios', 'cobertura-ems',
                'reportes', 'metricas-planeacion', 'estudiantes', 'coordinadores', 'orientador', 'estado-situacional', 'egresados',
                'plantillas-documentos', 'publicaciones', 'reconocimientos-plantel',
            ],
            'DPTO_PLAN' => [
                'departamentos-itnn', 'participacion', 'cobertura-convenios', 'cobertura-ems', 'conversion', 'subsistemas',
                'reportes', 'metricas-planeacion', 'resultados', 'rankings', 'orientador', 'estado-situacional', 'egresados', 'publicaciones',
            ],
            'DPTO_ACAD' => [
                'departamentos-itnn', 'comites-evaluacion', 'banco-reactivos', 'eval-reactivos', 'reactivos', 'reactivos-criticos', 'reporte-pedagogico',
                'psicometrico-vocacional', 'iq-vocacional-alumnos', 'orientador', 'estado-situacional', 'ventanas-plantel', 'resultados', 'resultados-fase1',
                'plantillas-documentos', 'plantillas', 'evaluacion-proyectos', 'rubricas-dictamenes', 'egresados', 'publicaciones',
            ],
            'COMITE_CB' => [
                'departamentos-itnn', 'comites-evaluacion', 'banco-reactivos', 'eval-reactivos', 'reactivos', 'reactivos-criticos', 'reporte-pedagogico',
                'examenes', 'resultados', 'resultados-fase1', 'rankings', 'finalistas', 'evaluacion-proyectos', 'rubricas-dictamenes', 'estado-situacional', 'publicaciones',
            ],
            'DPTO_PPP' => ['departamentos-itnn', 'participacion', 'conversion', 'subsistemas', 'reportes', 'metricas-planeacion', 'estado-situacional', 'publicaciones'],
            'DPTO_DEP' => ['departamentos-itnn', 'participacion', 'reportes', 'estado-situacional', 'publicaciones'],
            'DPTO_ESC' => ['departamentos-itnn', 'estudiantes', 'registro', 'resultados', 'resultados-fase1', 'plantillas-documentos', 'plantillas', 'estado-situacional', 'publicaciones', 'reconocimientos-plantel', 'participacion', 'reportes'],
            'DPTO_ING' => ['departamentos-itnn', 'comites-evaluacion', 'resultados', 'rankings', 'finalistas', 'estado-situacional', 'egresados', 'participacion', 'reportes', 'publicaciones'],
            'DPTO_FIN' => ['departamentos-itnn', 'participacion', 'reportes', 'estado-situacional', 'publicaciones'],
            'DPTO_RH' => ['departamentos-itnn', 'participacion', 'reportes', 'estado-situacional', 'publicaciones'],
            'DPTO_MAT' => ['departamentos-itnn', 'participacion', 'reportes', 'estado-situacional', 'publicaciones'],
            'DIR_EMS' => [
                'estudiantes', 'mis-alumnos', 'registro', 'resultados', 'resultados-fase1', 'finalistas', 'rankings',
                'psicometrico-vocacional', 'iq-vocacional-alumnos', 'orientador', 'estado-situacional', 'docentes-plantel', 'coordinadores',
                'planteles', 'directorio-ems', 'horarios', 'examenes', 'simulacros', 'reprogramaciones', 'ventanas-plantel', 'reconocimientos-plantel',
            ],
            'COORD_EMS' => [
                'estudiantes', 'mis-alumnos', 'registro', 'resultados', 'resultados-fase1',
                'psicometrico-vocacional', 'iq-vocacional-alumnos', 'orientador', 'estado-situacional', 'docentes-plantel', 'coordinadores',
                'horarios', 'examenes', 'simulacros', 'reprogramaciones', 'ventanas-plantel', 'reconocimientos-plantel',
            ],
            'DOC_EVAL' => [
                'comites-evaluacion', 'examenes', 'horarios', 'banco-reactivos', 'eval-reactivos', 'reactivos',
                'evaluacion-proyectos', 'rubricas-dictamenes', 'resultados', 'resultados-fase1',
                'reactivos-criticos', 'reporte-pedagogico', 'estado-situacional',
            ],
            'DOC_EMS' => [
                'estudiantes', 'mis-alumnos', 'simulacros', 'resultados', 'resultados-fase1',
                'psicometrico-vocacional', 'estado-situacional', 'banco-reactivos', 'eval-reactivos',
                'reporte-pedagogico', 'reactivos-criticos',
            ],
            'DOC_ORIENT' => [
                'estudiantes', 'mis-alumnos', 'orientador', 'estado-situacional',
                'psicometrico-vocacional', 'resultados', 'resultados-fase1', 'egresados',
            ],
            'DOC_ASESOR' => [
                'estudiantes', 'mis-alumnos', 'simulacros', 'resultados', 'resultados-fase1', 'estado-situacional',
            ],
            'ORIENTADOR' => [
                'estudiantes', 'mis-alumnos', 'orientador', 'estado-situacional',
                'psicometrico-vocacional', 'resultados', 'resultados-fase1', 'egresados',
            ],
            'ALUM' => [
                'mision-instinto', 'mi-pase', 'test-vocacional', 'test-iq', 'aplicacion-fase1',
                'mi-sala-examen', 'simulacros', 'mis-simulacros', 'resultados', 'resultados-fase1',
                'reconocimiento', 'mi-reconocimiento', 'mi-iq-vocacional',
            ],
        ];

        $aliases = [
            'DIR_PLANT' => 'DIR_EMS',
            'DIRECTOR_EMS' => 'DIR_EMS',
            'COORD_PLANT' => 'COORD_EMS',
            'COORD' => 'COORD_EMS',
            'COORDINADOR' => 'COORD_EMS',
            'EVALUADOR' => 'DOC_EVAL',
            'DOCENTE' => 'DOC_EMS',
            'ASESOR' => 'DOC_ASESOR',
            'ALUMNO' => 'ALUM',
            'STUDENT' => 'ALUM',
            'VINCULACION' => 'DPTO_VINC',
            'PLANEACION' => 'DPTO_PLAN',
            'DESARROLLO_ACADEMICO' => 'DPTO_ACAD',
            'SUBDIRECCION_ACADEMICA' => 'SUB_ACAD',
        ];

        $rolCanonic = $aliases[$rol] ?? $rol;

        if (
            in_array($rolCanonic, ['DIR_EMS', 'COORD_EMS'], true)
            && in_array($moduloNorm, ['banco-reactivos', 'eval-reactivos', 'reactivos'], true)
            && app(\App\Services\SandboxGuardService::class)->esSandboxActivo(null, $user)
        ) {
            return true;
        }

        if (isset($mapaRoles[$rolCanonic])) {
            return in_array($moduloNorm, $mapaRoles[$rolCanonic], true);
        }

        // Roles personalizados: negar acceso por defecto salvo permiso explícito en matriz
        if (in_array($moduloNorm, ['auditoria', 'perfil-institucional', 'configuracion', 'fases-convocatoria', 'convocatorias'], true)) {
            return $this->tienePermiso($user, 'convocatoria.configurar');
        }

        return $this->tienePermiso($user, 'modulo.' . $moduloNorm) || $this->tienePermiso($user, 'dashboard.ver');
    }

    private function extraerCodigoHttpSql(string $mensaje, int $default = 422): int
    {
        if (preg_match('/1644\s+\[(403|409|422)\]/i', $mensaje, $matches)) {
            return (int) $matches[1];
        }

        return $default;
    }

    private function limpiarMensajeSql(string $mensaje): string
    {
        if (preg_match('/1644\s+(?:\[(?:403|409|422)\]\s*)?(.+?)(\s+\(Connection:|$)/i', $mensaje, $matches)) {
            return trim($matches[1]);
        }

        return 'Operación denegada por políticas de seguridad institucional RBAC.';
    }
}
