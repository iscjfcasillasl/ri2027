@php
    $user = $user ?? (auth('web')->user() ?? auth('api')->user());
    $rbacSidebarService = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $rawRole = $rbacSidebarService->estaEnModoSimulacion()
        ? $rbacSidebarService->obtenerRolEfectivo($user)
        : strtoupper((string) ($user?->codigo_rol ?? ''));

    // Perfiles exactos requeridos
    $esSuperAdmin = in_array($rawRole, ['SUPER_ADMIN', 'ADM'], true);
    $esDirectorItnn = in_array($rawRole, ['DIR_ITNN'], true) || ($esSuperAdmin && request('vista') === 'itnn');
    $esDirectorEms = in_array($rawRole, ['DIR_EMS', 'DIR_PLANT', 'DIRECTOR_EMS'], true);
    $esCoordinadorEms = in_array($rawRole, ['COORD_EMS', 'COORD_PLANT', 'COORDINADOR'], true);
    $esEvaluador = in_array($rawRole, ['DOC_EVAL', 'EVALUADOR'], true);
    $esDocenteEms = in_array($rawRole, ['DOC_EMS', 'DOCENTE', 'DOCENTE_EMS'], true);
    $esOrientador = in_array($rawRole, ['DOC_ORIENT', 'ORIENTADOR', 'ORIENTADOR_EMS'], true);
    $esAlumno = in_array($rawRole, ['ALUM', 'ALUMNO', 'STUDENT'], true);
    $esVinculacion = in_array($rawRole, ['DPTO_VINC', 'GEST_VINC', 'VINCULACION'], true);
    $esPlaneacion = in_array($rawRole, ['DPTO_PLAN', 'PLANEACION'], true);
    $esDesarrolloAcad = in_array($rawRole, ['DPTO_ACAD', 'DESARROLLO_ACADEMICO'], true);
    $esSubdireccionAcad = in_array($rawRole, ['SUB_ACAD', 'SUBDIRECCION_ACADEMICA'], true);
    $esComiteCb = in_array($rawRole, ['COMITE_CB'], true);
    $esSubdireccionPlanAdm = in_array($rawRole, ['SUB_ADM', 'SUB_PLAN'], true);
    $esDeptoItnn = in_array($rawRole, ['DPTO_PPP', 'DPTO_DEP', 'DPTO_ESC', 'DPTO_ING', 'DPTO_FIN', 'DPTO_RH', 'DPTO_MAT'], true);
    $esPersonalItnn = $esVinculacion || $esPlaneacion || $esDesarrolloAcad || $esSubdireccionAcad || $esComiteCb || $esSubdireccionPlanAdm || $esDeptoItnn;
    $enSandboxSidebar = (bool) session('es_sesion_sandbox', false)
        || ($user && str_starts_with(strtoupper((string) $user->curp), 'DEMO'));

    // Generar menú contextual según el perfil
    $menuEstructura = [];

    // 1. DASHBOARD GENERAL (Todos)
    $menuEstructura[] = [
        'id' => 'dashboard',
        'titulo' => 'Dashboard',
        'icono' => 'home',
        'modulo' => 'dashboard',
        'categoria' => 'PRINCIPAL',
        'submenus' => []
    ];

    // 2. SECCIÃ“N ESPECÃFICA PARA DIRECTOR DE PLANTEL EMS
    if ($esDirectorEms || $esCoordinadorEms) {
        $submenusPlantel = [
            ['id' => 'mis-alumnos', 'titulo' => 'Alumnos', 'modulo' => 'estudiantes', 'icono' => 'users'],
            ['id' => 'diagnostico-situacional-plantel', 'titulo' => 'Diagnóstico', 'modulo' => 'estado-situacional', 'icono' => 'presentation-chart-bar'],
            ['id' => 'resultados-alumnos', 'titulo' => 'Resultados', 'modulo' => 'resultados', 'icono' => 'chart-bar'],
            ['id' => 'iq-vocacional-alumnos', 'titulo' => 'Perfil Vocacional', 'modulo' => 'psicometrico-vocacional', 'icono' => 'sparkles'],
            ['id' => 'orientador-ems', 'titulo' => 'Orientación', 'modulo' => 'orientador', 'icono' => 'rocket-launch'],
            ['id' => 'reprogramaciones-ems', 'titulo' => 'Horarios y Contingencias', 'modulo' => 'reprogramaciones', 'icono' => 'clock'],
            ['id' => 'docentes-evaluadores', 'titulo' => 'Mi Personal', 'modulo' => 'docentes-plantel', 'icono' => 'user-group'],
            ['id' => 'reconocimientos-plantel-ems', 'titulo' => 'Reconocimientos', 'modulo' => 'reconocimientos-plantel', 'icono' => 'trophy'],
        ];
        if ($enSandboxSidebar) {
            $submenusPlantel[] = ['id' => 'sbx-banco-reactivos', 'titulo' => 'Banco de Reactivos', 'modulo' => 'banco-reactivos', 'icono' => 'archive-box'];
        }
        $menuEstructura[] = [
            'id' => 'mi-plantel-ems',
            'titulo' => $esDirectorEms ? 'Mi Escuela' : 'Coordinación',
            'icono' => 'building-library',
            'categoria' => 'MI ESCUELA',
            'submenus' => $submenusPlantel
        ];
    }

    if ($esDocenteEms) {
        $menuEstructura[] = [
            'id' => 'docencia-ems',
            'titulo' => 'Mis Preguntas',
            'icono' => 'light-bulb',
            'categoria' => 'DOCENCIA',
            'submenus' => [
                ['id' => 'doc-banco-reactivos', 'titulo' => 'Banco de Preguntas', 'modulo' => 'banco-reactivos', 'icono' => 'archive-box'],
                ['id' => 'doc-reactivos-criticos', 'titulo' => 'Preguntas Difíciles', 'modulo' => 'reactivos-criticos', 'icono' => 'exclamation-triangle'],
                ['id' => 'doc-reporte-pedagogico', 'titulo' => 'Reporte Pedagógico', 'modulo' => 'reporte-pedagogico', 'icono' => 'document-chart-bar'],
            ]
        ];
    }

    if ($esOrientador) {
        $menuEstructura[] = [
            'id' => 'orientacion-vocacional-ems',
            'titulo' => 'Orientación',
            'icono' => 'rocket-launch',
            'categoria' => 'ORIENTACIÓN Y TRAYECTORIA',
            'submenus' => [
                ['id' => 'ori-panel', 'titulo' => 'Acompañamiento', 'modulo' => 'orientador', 'icono' => 'user-group'],
                ['id' => 'ori-diagnostico', 'titulo' => 'Perfil Vocacional', 'modulo' => 'psicometrico-vocacional', 'icono' => 'sparkles'],
                ['id' => 'ori-egresados', 'titulo' => 'Egresados', 'modulo' => 'egresados', 'icono' => 'arrow-trending-up'],
            ]
        ];
    }

    // 3. SECCIÃ“N ESPECÃFICA PARA ALUMNOS SUSTENTANTES (EVALUACIONES SEPARADAS Y RECONOCIMIENTO)
    // Si el usuario no es super-admin, bloquear rigurosamente cualquier módulo de tipos-usuario o usuarios (PLA-101)
    // Filtro diferido al cierre del menú para cubrir todos los bloques
    if ($esAlumno) {
        $menuEstructura[] = [
            'id' => 'mi-participacion',
            'titulo' => 'Mi Participación',
            'icono' => 'clipboard-document-list',
            'categoria' => 'CONCURSO Y EVALUACIÓN',
            'submenus' => [
                ['id' => 'mi-perfil-alumno', 'titulo' => 'Mis Datos', 'modulo' => 'perfil', 'icono' => 'user'],
                ['id' => 'mi-mision-instinto', 'titulo' => 'Misión Instinto', 'modulo' => 'mision-instinto', 'icono' => 'rocket-launch'],
                ['id' => 'mi-pase-oficial', 'titulo' => 'Mi Pase Oficial', 'modulo' => 'mi-pase', 'icono' => 'check-badge'],
                ['id' => 'mi-test-vocacional', 'titulo' => 'Test Vocacional', 'modulo' => 'test-vocacional', 'icono' => 'sparkles'],
                ['id' => 'mi-test-iq', 'titulo' => 'Test de Razonamiento', 'modulo' => 'test-iq', 'icono' => 'light-bulb'],
                ['id' => 'mi-sala-examen', 'titulo' => 'Mi Examen', 'modulo' => 'aplicacion-fase1', 'icono' => 'play-circle'],
                ['id' => 'mis-resultados', 'titulo' => 'Mis Resultados', 'modulo' => 'resultados', 'icono' => 'chart-bar'],
                ['id' => 'mi-reconocimiento', 'titulo' => 'Mi Reconocimiento', 'modulo' => 'reconocimiento', 'icono' => 'trophy'],
            ]
        ];
    }

    // 4. SECCIÃ“N ESPECÃFICA PARA EVALUADORES
    if ($esEvaluador) {
        $menuEstructura[] = [
            'id' => 'evaluacion-jurado',
            'titulo' => 'Evaluación',
            'icono' => 'clipboard-document-check',
            'categoria' => 'EVALUACIÓN Y JURADO',
            'submenus' => [
                ['id' => 'eval-examenes', 'titulo' => 'Exámenes por Calificar', 'modulo' => 'examenes', 'icono' => 'archive-box'],
                ['id' => 'eval-reactivos', 'titulo' => 'Preguntas Asignadas', 'modulo' => 'banco-reactivos', 'icono' => 'light-bulb'],
            ]
        ];
    }

    // 5. SECCIÃ“N ESPECÃFICA PARA PERSONAL ITNN: VINCULACIÃ“N
    if ($esVinculacion) {
        $menuEstructura[] = [
            'id' => 'gestion-vinculacion',
            'titulo' => 'Vinculación',
            'icono' => 'clipboard-document-list',
            'categoria' => 'VINCULACIÓN INSTITUCIONAL',
            'submenus' => [
                ['id' => 'directorio-ems', 'titulo' => 'Escuelas', 'modulo' => 'planteles', 'icono' => 'building-library'],
                ['id' => 'diagnostico-planteles', 'titulo' => 'Diagnóstico por Escuela', 'modulo' => 'estado-situacional', 'icono' => 'presentation-chart-bar'],
                ['id' => 'afiliacion-planteles', 'titulo' => 'Afiliación', 'modulo' => 'planteles', 'tab' => 'afiliacion', 'icono' => 'check-badge'],
                ['id' => 'cobertura-convenios', 'titulo' => 'Cobertura y Convenios', 'modulo' => 'participacion', 'icono' => 'chart-bar'],
                ['id' => 'vinc-publicaciones', 'titulo' => 'Publicaciones y Mensajería', 'modulo' => 'publicaciones', 'icono' => 'megaphone'],
                ['id' => 'boletines-directores', 'titulo' => 'Boletines', 'modulo' => 'comunicados', 'icono' => 'document-check'],
            ]
        ];
    }

    // 6. SECCIÃ“N ESPECÃFICA PARA PERSONAL ITNN: PLANEACIÃ“N
    if ($esPlaneacion) {
        $menuEstructura[] = [
            'id' => 'gestion-planeacion',
            'titulo' => 'Indicadores y Cobertura',
            'icono' => 'presentation-chart-bar',
            'categoria' => 'PLANEACIÓN Y MÉTRICAS',
            'submenus' => [
                ['id' => 'rep-participacion', 'titulo' => 'Participación', 'modulo' => 'participacion', 'icono' => 'chart-bar'],
                ['id' => 'rep-conversion', 'titulo' => 'Áreas Vocacionales', 'modulo' => 'conversion', 'icono' => 'arrow-trending-up'],
                ['id' => 'rep-subsistemas', 'titulo' => 'Por Subsistema', 'modulo' => 'subsistemas', 'icono' => 'table-cells'],
            ]
        ];
    }

    // 7. SECCIÃ“N ESPECÃFICA PARA PERSONAL ITNN: DESARROLLO ACADÃ‰MICO
    if ($esDesarrolloAcad) {
        $menuEstructura[] = [
            'id' => 'desarrollo-academico',
            'titulo' => 'Calidad de Preguntas',
            'icono' => 'beaker',
            'categoria' => 'DESARROLLO ACADÉMICO',
            'submenus' => [
                ['id' => 'reactivos-criticos-dept', 'titulo' => 'Preguntas Difíciles', 'modulo' => 'reactivos-criticos', 'icono' => 'exclamation-triangle'],
                ['id' => 'pedagogico-dept', 'titulo' => 'Reporte Pedagógico', 'modulo' => 'reporte-pedagogico', 'icono' => 'document-chart-bar'],
                ['id' => 'psicometria-dept', 'titulo' => 'Perfil Vocacional', 'modulo' => 'psicometrico-vocacional', 'icono' => 'sparkles'],
            ]
        ];
    }

    // 8. SECCIÃ“N ESPECÃFICA PARA PERSONAL ITNN: SUBDIRECCIÃ“N ACADÃ‰MICA
    if ($esSubdireccionAcad) {
        $menuEstructura[] = [
            'id' => 'subdireccion-academica',
            'titulo' => 'Dictamen',
            'icono' => 'clipboard-document-check',
            'categoria' => 'SUBDIRECCIÓN ACADÉMICA',
            'submenus' => [
                ['id' => 'sub-fases', 'titulo' => 'Convocatorias', 'modulo' => 'fases-convocatoria', 'icono' => 'adjustments-horizontal'],
                ['id' => 'sub-comites', 'titulo' => 'Comités de Evaluación', 'modulo' => 'comites-evaluacion', 'icono' => 'user-group'],
                ['id' => 'sub-reprogramaciones', 'titulo' => 'Contingencias', 'modulo' => 'reprogramaciones', 'icono' => 'clock'],
                ['id' => 'sub-rubricas', 'titulo' => 'Rúbricas', 'modulo' => 'rubricas-dictamenes', 'icono' => 'scale'],
                ['id' => 'sub-orientador', 'titulo' => 'Orientación', 'modulo' => 'orientador', 'icono' => 'rocket-launch'],
                ['id' => 'sub-egresados', 'titulo' => 'Egresados', 'modulo' => 'egresados', 'icono' => 'arrow-trending-up'],
                ['id' => 'sub-rankings', 'titulo' => 'Cuadro de Honor', 'modulo' => 'rankings', 'icono' => 'trophy'],
                ['id' => 'sub-dictamen', 'titulo' => 'Aprobar Resultados', 'modulo' => 'finalistas', 'icono' => 'check-badge'],
                ['id' => 'sub-publicaciones', 'titulo' => 'Publicaciones y Mensajería', 'modulo' => 'publicaciones', 'icono' => 'megaphone'],
            ]
        ];

        $menuEstructura[] = [
            'id' => 'administracion',
            'titulo' => 'Ajustes',
            'icono' => 'cog-6-tooth',
            'categoria' => 'ADMINISTRACIÓN DEL SISTEMA',
            'submenus' => [
                ['id' => 'plantillas-documentos', 'titulo' => 'Plantillas Oficiales', 'modulo' => 'plantillas-documentos', 'icono' => 'document-check'],
            ]
        ];
    }

    // 8B. COMITÉ DE CIENCIAS BÁSICAS Y JURADO ITNN (SPEC-035)
    if ($esComiteCb) {
        $menuEstructura[] = [
            'id' => 'comite-cb-evaluacion',
            'titulo' => 'Comité y Jurado',
            'icono' => 'user-group',
            'categoria' => 'COMITÉ DE CIENCIAS BÁSICAS',
            'submenus' => [
                ['id' => 'cb-comites', 'titulo' => 'Comités de Evaluación', 'modulo' => 'comites-evaluacion', 'icono' => 'user-group'],
                ['id' => 'cb-reactivos', 'titulo' => 'Banco de Preguntas', 'modulo' => 'banco-reactivos', 'icono' => 'archive-box'],
                ['id' => 'cb-criticos', 'titulo' => 'Preguntas Difíciles', 'modulo' => 'reactivos-criticos', 'icono' => 'exclamation-triangle'],
                ['id' => 'cb-rubricas', 'titulo' => 'Rúbricas y Dictamen', 'modulo' => 'rubricas-dictamenes', 'icono' => 'scale'],
                ['id' => 'cb-resultados', 'titulo' => 'Resultados', 'modulo' => 'resultados', 'icono' => 'chart-bar'],
                ['id' => 'cb-publicaciones', 'titulo' => 'Publicaciones', 'modulo' => 'publicaciones', 'icono' => 'megaphone'],
            ]
        ];
    }

    // 8C. SUBDIRECCIONES ADMINISTRATIVA / PLANEACIÓN Y DEPARTAMENTOS ITNN (SPEC-035)
    if ($esSubdireccionPlanAdm || $esDeptoItnn) {
        $subDepto = [
            ['id' => 'dpto-participacion', 'titulo' => 'Participación', 'modulo' => 'participacion', 'icono' => 'chart-bar'],
            ['id' => 'dpto-reportes', 'titulo' => 'Reportes', 'modulo' => 'reportes', 'icono' => 'document-chart-bar'],
            ['id' => 'dpto-estado', 'titulo' => 'Estado por Escuela', 'modulo' => 'estado-situacional', 'icono' => 'table-cells'],
            ['id' => 'dpto-publicaciones', 'titulo' => 'Publicaciones', 'modulo' => 'publicaciones', 'icono' => 'megaphone'],
        ];
        if (in_array($rawRole, ['SUB_PLAN', 'DPTO_PPP'], true)) {
            $subDepto[] = ['id' => 'dpto-subsistemas', 'titulo' => 'Subsistemas', 'modulo' => 'subsistemas', 'icono' => 'building-library'];
            $subDepto[] = ['id' => 'dpto-conversion', 'titulo' => 'Áreas Vocacionales', 'modulo' => 'conversion', 'icono' => 'arrow-trending-up'];
        }
        if ($rawRole === 'DPTO_ESC') {
            $subDepto[] = ['id' => 'dpto-estudiantes', 'titulo' => 'Alumnos', 'modulo' => 'estudiantes', 'icono' => 'users'];
            $subDepto[] = ['id' => 'dpto-plantillas', 'titulo' => 'Plantillas Oficiales', 'modulo' => 'plantillas-documentos', 'icono' => 'document-check'];
        }
        if ($rawRole === 'DPTO_ING') {
            $subDepto[] = ['id' => 'dpto-comites', 'titulo' => 'Comités de Evaluación', 'modulo' => 'comites-evaluacion', 'icono' => 'user-group'];
            $subDepto[] = ['id' => 'dpto-resultados', 'titulo' => 'Resultados', 'modulo' => 'resultados', 'icono' => 'trophy'];
        }
        $menuEstructura[] = [
            'id' => 'gestion-area-itnn',
            'titulo' => 'Mi Área ITNN',
            'icono' => 'building-library',
            'categoria' => 'GESTIÓN DEPARTAMENTAL ITNN',
            'submenus' => $subDepto,
        ];
    }

    // 9. MÓDULOS INSTITUCIONALES PARA SUPER ADMIN Y DIRECTOR ITNN
    if ($esSuperAdmin || $esDirectorItnn) {
        $menuEstructura[] = [
            'id' => 'registro',
            'titulo' => 'Padrón',
            'icono' => 'clipboard-document-list',
            'categoria' => 'PADRÓN INSTITUCIONAL',
            'submenus' => [
                ['id' => 'planteles', 'titulo' => 'Escuelas', 'modulo' => 'planteles', 'icono' => 'building-library'],
                ['id' => 'coordinadores', 'titulo' => 'Coordinadores', 'modulo' => 'coordinadores', 'icono' => 'user-group'],
                ['id' => 'estudiantes', 'titulo' => 'Alumnos', 'modulo' => 'estudiantes', 'icono' => 'users'],
            ]
        ];

        $menuEstructura[] = [
            'id' => 'examenes',
            'titulo' => 'Exámenes',
            'icono' => 'clipboard-document-check',
            'categoria' => 'GESTIÓN ACADÉMICA',
            'submenus' => [
                ['id' => 'fases-convocatoria', 'titulo' => 'Convocatorias', 'modulo' => 'fases-convocatoria', 'icono' => 'adjustments-horizontal'],
                ['id' => 'comites-evaluacion', 'titulo' => 'Comités de Evaluación', 'modulo' => 'comites-evaluacion', 'icono' => 'user-group'],
                ['id' => 'horarios', 'titulo' => 'Horarios y Ejes', 'modulo' => 'horarios', 'icono' => 'clock'],
                ['id' => 'reprogramaciones', 'titulo' => 'Contingencias', 'modulo' => 'reprogramaciones', 'icono' => 'document-check'],
                ['id' => 'aplicacion-fase1', 'titulo' => 'Examen en Vivo', 'modulo' => 'aplicacion-fase1', 'icono' => 'play-circle'],
            ]
        ];

        $menuEstructura[] = [
            'id' => 'resultados',
            'titulo' => 'Resultados',
            'icono' => 'document-chart-bar',
            'categoria' => 'GESTIÓN ACADÉMICA',
            'submenus' => [
                ['id' => 'resultados-fase1', 'titulo' => 'Exámenes', 'modulo' => 'resultados', 'icono' => 'chart-bar'],
                ['id' => 'iq-vocacional', 'titulo' => 'Perfil Vocacional', 'modulo' => 'psicometrico-vocacional', 'icono' => 'sparkles'],
                ['id' => 'rubricas-dictamenes', 'titulo' => 'Rúbricas', 'modulo' => 'rubricas-dictamenes', 'icono' => 'scale'],
                ['id' => 'finalistas', 'titulo' => 'Finalistas', 'modulo' => 'finalistas', 'icono' => 'check-badge'],
                ['id' => 'rankings', 'titulo' => 'Rankings', 'modulo' => 'rankings', 'icono' => 'trophy'],
            ]
        ];

        $menuEstructura[] = [
            'id' => 'reactivos',
            'titulo' => 'Preguntas',
            'icono' => 'light-bulb',
            'categoria' => 'GESTIÓN ACADÉMICA',
            'submenus' => [
                ['id' => 'banco-reactivos', 'titulo' => 'Banco de Preguntas', 'modulo' => 'banco-reactivos', 'icono' => 'archive-box'],
                ['id' => 'reactivos-criticos', 'titulo' => 'Preguntas Difíciles', 'modulo' => 'reactivos-criticos', 'icono' => 'exclamation-triangle'],
                ['id' => 'reporte-pedagogico', 'titulo' => 'Reporte Pedagógico', 'modulo' => 'reporte-pedagogico', 'icono' => 'beaker'],
            ]
        ];

        $menuEstructura[] = [
            'id' => 'reportes',
            'titulo' => 'Métricas',
            'icono' => 'presentation-chart-bar',
            'categoria' => 'REPORTES Y ANALÃTICA',
            'submenus' => [
                ['id' => 'estado-situacional-itnn', 'titulo' => 'Estado por Escuela', 'modulo' => 'estado-situacional', 'icono' => 'table-cells'],
                ['id' => 'participacion', 'titulo' => 'Participación', 'modulo' => 'participacion', 'icono' => 'arrow-trending-up'],
                ['id' => 'conversion', 'titulo' => 'Áreas Vocacionales', 'modulo' => 'conversion', 'icono' => 'rocket-launch'],
                ['id' => 'subsistemas', 'titulo' => 'Subsistemas', 'modulo' => 'subsistemas', 'icono' => 'building-library'],
                ['id' => 'orientador-itnn', 'titulo' => 'Orientación', 'modulo' => 'orientador', 'icono' => 'user'],
                ['id' => 'egresados-itnn', 'titulo' => 'Egresados', 'modulo' => 'egresados', 'icono' => 'lifebuoy'],
            ]
        ];

        $submenusAdmin = [];
        // Restricción estricta por Rol (PLA-101): Roles, Permisos y Perfiles de Usuario exclusivos para super-admin
        if ($esSuperAdmin) {
            $submenusAdmin[] = ['id' => 'tipos-usuario', 'titulo' => 'Roles y Permisos', 'modulo' => 'tipos-usuario', 'icono' => 'shield-check'];
            $submenusAdmin[] = ['id' => 'usuarios', 'titulo' => 'Usuarios', 'modulo' => 'usuarios', 'icono' => 'key'];
        }
        $submenusAdmin[] = ['id' => 'perfil-institucional', 'titulo' => 'Perfil Institucional', 'modulo' => 'perfil-institucional', 'icono' => 'home'];
        $submenusAdmin[] = ['id' => 'plantillas-documentos', 'titulo' => 'Plantillas Oficiales', 'modulo' => 'plantillas-documentos', 'icono' => 'document-check'];
        $submenusAdmin[] = ['id' => 'publicaciones', 'titulo' => 'Publicaciones y Mensajería', 'modulo' => 'publicaciones', 'icono' => 'megaphone'];
        $submenusAdmin[] = ['id' => 'auditoria', 'titulo' => 'Bitácora', 'modulo' => 'auditoria', 'icono' => 'shield-exclamation'];

        $menuEstructura[] = [
            'id' => 'administracion',
            'titulo' => 'Ajustes',
            'icono' => 'cog-6-tooth',
            'categoria' => 'ADMINISTRACIÓN DEL SISTEMA',
            'submenus' => $submenusAdmin
        ];
    }

    // 10. Apartado de Tipos de Usuario eliminado para roles no super-admin (PLA-101)

    // 11. CONVOCATORIA Y SOPORTE (Comunes a Todos)
    $menuEstructura[] = [
        'id' => 'convocatoria',
        'titulo' => 'Convocatoria',
        'icono' => 'academic-cap',
        'categoria' => 'INFORMACIÓN Y SOPORTE',
        'submenus' => [
            ['id' => 'bases-oficiales', 'titulo' => 'Bases', 'modulo' => 'bases-oficiales', 'icono' => 'document-text'],
            ['id' => 'cronograma', 'titulo' => 'Cronograma', 'modulo' => 'cronograma', 'icono' => 'calendar'],
            ['id' => 'comunicados', 'titulo' => 'Comunicados', 'modulo' => 'comunicados', 'icono' => 'megaphone'],
        ]
    ];

    $menuEstructura[] = [
        'id' => 'soporte',
        'titulo' => 'Ayuda',
        'icono' => 'lifebuoy',
        'modulo' => 'soporte',
        'categoria' => 'INFORMACIÓN Y SOPORTE',
        'submenus' => []
    ];

    // BLINDAJE RBAC ESTRICTO POST-CONSTRUCCIÓN (PLA-101 / PLA-123)
    if (!$esSuperAdmin) {
        $menuEstructura = array_values(array_filter($menuEstructura, function ($item) {
            $id = strtolower((string) ($item['id'] ?? ''));
            $mod = strtolower((string) ($item['modulo'] ?? ''));
            return !str_contains($id, 'tipos-usuario') && $mod !== 'tipos-usuario' && $mod !== 'roles' && $mod !== 'usuarios';
        }));
    }
    if ($esAlumno) {
        $menuEstructura = array_values(array_filter($menuEstructura, function ($item) {
            $cat = strtoupper((string) ($item['categoria'] ?? ''));
            $id = strtolower((string) ($item['id'] ?? ''));
            $mod = strtolower((string) ($item['modulo'] ?? ''));
            return $cat !== 'ADMINISTRACIÓN DEL SISTEMA'
                && !str_contains($id, 'administracion')
                && !str_contains($id, 'tipos-usuario')
                && $mod !== 'tipos-usuario'
                && $mod !== 'roles'
                && $mod !== 'usuarios';
        }));
    }
@endphp

<!-- =========================================================================
     BARRA LATERAL / SIDEBAR COLAPSABLE CON BOTÓN FLOTANTE SUPERIOR
     Inicia por debajo del Header Institucional (top-16 / 4rem)
     ========================================================================= -->
<aside id="sidebar"
    class="sidebar-institucional fixed left-0 top-16 bottom-0 z-40 flex flex-col select-none"
    aria-label="Menú principal de navegación">
    <!-- =====================================================================
         BOTÓN FLOTANTE SUPERIOR DE COLAPSO (Alineado en el borde derecho, top-4)
         Totalmente esférico (aspect-ratio 1:1), protegido contra deformaciones.
         ===================================================================== -->
    <button type="button" id="sidebarCenterToggle" data-sidebar-toggle="colapso" aria-controls="sidebar"
        aria-expanded="true" aria-label="Colapsar o expandir menú lateral" title="Colapsar menú"
        class="sidebar-floating-toggle absolute top-1/2 -translate-y-1/2 -right-3.5 z-50 size-7 sm:size-8 flex items-center justify-center rounded-full bg-[var(--ri-accent)] hover:brightness-110 text-white shadow-lg border-2 border-white dark:border-slate-800 transition-all duration-200 hover:scale-105 focus:outline-none focus:ring-2 focus:ring-[var(--ri-gold)] cursor-pointer shrink-0">
        <!-- Ãcono cuando estÃ¡ Expandido (Flecha hacia la izquierda) -->
        <svg id="toggleChevronLeft" class="size-3.5 sm:size-4 transition-transform duration-200 shrink-0" fill="none" stroke="currentColor"
            stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
        </svg>

        <!-- Ãcono cuando estÃ¡ Colapsado (Flecha hacia la derecha) -->
        <svg id="toggleChevronRight" class="size-3.5 sm:size-4 hidden transition-transform duration-200 shrink-0" fill="none"
            stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
        </svg>
    </button>

    <!-- Lista de Navegación con Categorías, Acordeones y Tooltips -->
    <nav class="sidebar-nav-container flex-1 overflow-y-auto overflow-x-hidden py-4 px-2.5 space-y-1.5 custom-scrollbar"
        id="sidebarNavList" role="menubar">
        @php
            $categoriaActual = null;
        @endphp

        @foreach($menuEstructura as $item)
            @php
                $tieneSubmenu = !empty($item['submenus']);
                $itemModulo = $item['modulo'] ?? $item['id'];
                $categoriaItem = $item['categoria'] ?? 'MENÚ';
                $esNuevaCategoria = ($categoriaItem !== $categoriaActual);
                if ($esNuevaCategoria) {
                    $categoriaActual = $categoriaItem;
                }
            @endphp

            @if($esNuevaCategoria)
                @if(!$loop->first)
                    <!-- Separador Estructural entre Grupos Lógicos de Menú (División visual nítida) -->
                    <div class="sidebar-category-divider my-2.5 mx-3 border-t border-[var(--ri-sidebar-divider)] opacity-60" role="separator" aria-hidden="true"></div>
                @endif
                <!-- Encabezado Semántico de Categoría -->
                <div class="sidebar-category-header pt-2 pb-1 px-3 select-none" data-categoria="{{ $categoriaItem }}">
                    <h3 class="sidebar-text-expand text-[10.5px] font-black uppercase tracking-[0.16em] text-[var(--ri-sidebar-category)] font-heading m-0 p-0 leading-normal">
                        {{ $categoriaItem }}
                    </h3>
                    <!-- Indicador compacto cuando el sidebar está colapsado -->
                    <div class="sidebar-category-collapsed hidden w-6 mx-auto my-1.5 h-0.5 rounded-full bg-[var(--ri-sidebar-icon)]"></div>
                </div>
            @endif

            <div class="nav-group-item relative" id="group-{{ $item['id'] }}">
                @if($tieneSubmenu)
                    <!-- Elemento Padre con Submenú (Comportamiento Acordeón) -->
                    <button type="button"
                        class="nav-link-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[14px] font-bold group relative cursor-pointer"
                        data-accordion-toggle="{{ $item['id'] }}" aria-expanded="false"
                        aria-controls="submenu-{{ $item['id'] }}" id="btn-parent-{{ $item['id'] }}"
                        data-module="{{ $item['id'] }}" title="{{ $item['titulo'] }}">
                        <div class="flex min-w-0 items-center gap-3.5 overflow-hidden">
                            <!-- Heroicon Principal del Módulo (Escala 24px) -->
                            <span
                                class="nav-icon-wrapper shrink-0 w-6 h-6 flex items-center justify-center">
                                @include('partials.heroicons.' . $item['icono'], ['solid' => false])
                            </span>
                            <span class="nav-label-text sidebar-text-expand min-w-0 truncate">{{ $item['titulo'] }}</span>
                        </div>

                        <!-- Chevron del Acordeón -->
                        <svg class="chevron-accordion sidebar-text-expand w-4 h-4 transition-transform duration-200 shrink-0"
                            fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>

                        <!-- Tooltip en Modo Colapsado -->
                        <div class="sidebar-tooltip hidden fixed left-18 ml-2 px-3 py-1.5 rounded-lg bg-[var(--ri-marino-950)] text-white border border-white/10 text-xs font-semibold shadow-2xl z-[70] whitespace-nowrap pointer-events-none"
                            role="tooltip" aria-hidden="true">
                            <span>{{ $item['titulo'] }}</span>
                            <span class="text-[10px] text-[var(--ri-gold)] block">Ver opciones</span>
                        </div>
                    </button>

                    <!-- Contenedor del Submenú (Hijos con Guía Jerárquica y Diferenciación Visual) -->
                    <div id="submenu-{{ $item['id'] }}"
                        class="submenu-accordion hidden ml-4 pl-3.5 my-1.5 space-y-1.5 border-l-2 transition-all duration-200" role="region"
                        aria-labelledby="btn-parent-{{ $item['id'] }}">
                        @foreach($item['submenus'] as $sub)
                            @if(!empty($sub['solo_admin']) && !($esSuperAdmin ?? false))
                                @continue
                            @endif
                            <a href="{{ !empty($sub['url']) ? $sub['url'] : ('#' . ($sub['modulo'] ?? '')) }}"
                                @if(empty($sub['url'])) data-nav-modulo="{{ $sub['modulo'] ?? '' }}" data-nav-parent="{{ $item['id'] }}" @if(!empty($sub['tab'])) data-nav-tab="{{ $sub['tab'] }}" @endif @endif
                                class="submenu-item flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-semibold border-l-2 border-transparent group/sub"
                                id="subnav-{{ $sub['id'] ?? ($sub['modulo'] ?? '') }}" data-modulo="{{ $sub['modulo'] ?? '' }}" data-parent="{{ $item['id'] }}"
                                title="{{ $sub['titulo'] }}">
                                <!-- Heroicon Descriptivo del Submenú (Escala 20px) -->
                                <span
                                    class="nav-subicon-wrapper shrink-0 w-5 h-5 flex items-center justify-center">
                                    @include('partials.heroicons.' . ($sub['icono'] ?? 'chevron-right'), ['solid' => false])
                                </span>
                                <span class="submenu-label min-w-0 truncate">{{ $sub['titulo'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <!-- Elemento Directo sin Submenú -->
                    <a href="#{{ $itemModulo }}"
                        data-nav-modulo="{{ $itemModulo }}" data-nav-parent="{{ $item['id'] }}"
                        class="nav-link-btn w-full flex items-center gap-3.5 px-3.5 py-2.5 rounded-xl text-[14px] font-bold group relative cursor-pointer"
                        id="nav-{{ $itemModulo }}" data-modulo="{{ $itemModulo }}" title="{{ $item['titulo'] }}">
                        <!-- Heroicon Directo (Escala 24px) -->
                        <span
                            class="nav-icon-wrapper shrink-0 w-6 h-6 flex items-center justify-center">
                            @include('partials.heroicons.' . $item['icono'], ['solid' => false])
                        </span>
                        <span class="nav-label-text sidebar-text-expand min-w-0 truncate">{{ $item['titulo'] }}</span>

                        <!-- Tooltip en Modo Colapsado -->
                        <div class="sidebar-tooltip hidden fixed left-18 ml-2 px-3 py-1.5 rounded-lg bg-[var(--ri-marino-950)] text-white border border-white/10 text-xs font-semibold shadow-2xl z-[70] whitespace-nowrap pointer-events-none"
                            role="tooltip" aria-hidden="true">
                            <span>{{ $item['titulo'] }}</span>
                        </div>
                    </a>
                @endif
            </div>
        @endforeach
    </nav>
</aside>

<!-- Panel Overlay para Móviles -->
<div id="sidebarMobileOverlay"
    class="fixed inset-0 bg-[var(--ri-overlay)] z-40 hidden backdrop-blur-xs transition-opacity duration-300"
    data-sidebar-mobile-toggle="1" aria-hidden="true"></div>