<div class="modulo-contenido-dinamico" id="contenido-modulo-{{ $modulo }}">
    @php
        $modulosMeta = [
            'dashboard' => ['titulo' => 'Dashboard Institucional', 'subtitulo' => 'Resumen de métricas y actividades en tiempo real', 'icono' => 'home'],
            'convocatoria' => ['titulo' => 'Convocatoria Oficial del Certamen', 'subtitulo' => 'Bases, requisitos y lineamientos de la Olimpiada del Conocimiento ITNN', 'icono' => 'academic-cap'],
            'bases-oficiales' => ['titulo' => 'Bases Oficiales', 'subtitulo' => 'Disposiciones normativas y criterios de elegibilidad', 'icono' => 'document-text'],
            'cronograma' => ['titulo' => 'Cronograma General', 'subtitulo' => 'Fechas clave, fases clasificatorias y ceremonia de clausura', 'icono' => 'calendar'],
            'comunicados' => ['titulo' => 'Comunicados Institucionales', 'subtitulo' => 'Boletines y notificaciones oficiales del Comité Organizador', 'icono' => 'megaphone'],
            'publicaciones' => ['titulo' => 'Publicaciones y Mensajes Oficiales', 'subtitulo' => 'Redacción y envío de comunicados con plantillas institucionales aprobadas', 'icono' => 'megaphone'],
            'plantillas-publicaciones' => ['titulo' => 'Plantillas de Publicaciones y Mensajería', 'subtitulo' => 'Diseño visual reutilizable para avisos, comunicados y correos oficiales', 'icono' => 'sparkles'],
            'reconocimientos-plantel' => ['titulo' => 'Reconocimientos del Plantel EMS', 'subtitulo' => 'Constancias y diplomas oficiales certificados en el Libro Maestro', 'icono' => 'trophy'],
            'registro' => ['titulo' => 'Registro de Participantes', 'subtitulo' => 'Control de aspirantes, folios emitidos y validaciones', 'icono' => 'clipboard-document-list'],
            'planteles' => ['titulo' => 'Gestión de Planteles EMS', 'subtitulo' => 'Directorio de escuelas participantes, subsistemas y autoridades', 'icono' => 'building-library'],
            'coordinadores' => ['titulo' => 'Coordinadores y Docentes', 'subtitulo' => 'Enlaces institucionales acreditados por plantel', 'icono' => 'user-group'],
            'estudiantes' => ['titulo' => 'Padrón de Estudiantes', 'subtitulo' => 'Listado oficial de sustantantes y asignación de ejes', 'icono' => 'users'],
            'examenes' => ['titulo' => 'Exámenes y Evaluaciones', 'subtitulo' => 'Programación de salas virtuales y monitoreo de aplicación', 'icono' => 'clipboard-document-check'],
            'horarios' => ['titulo' => 'Horarios de Aplicación', 'subtitulo' => 'Distribución de turnos y bloques por subsistema', 'icono' => 'clock'],
            'simulacros' => ['titulo' => 'Simulacros de Examen', 'subtitulo' => 'Pruebas de familiarización técnica para sustentantes', 'icono' => 'beaker'],
            'aplicacion-fase1' => ['titulo' => 'Fase 1: Ciencias Básicas', 'subtitulo' => 'Monitoreo de avance y registro de sustentación en vivo', 'icono' => 'play-circle'],
            'resultados' => ['titulo' => 'Resultados Oficiales', 'subtitulo' => 'Dictamen y puntajes validados por el Comité Evaluador', 'icono' => 'chart-bar'],
            'resultados-fase1' => ['titulo' => 'Resultados Fase 1', 'subtitulo' => 'Estadísticas de aciertos y calificaciones por eje temático', 'icono' => 'document-chart-bar'],
            'finalistas' => ['titulo' => 'Cuadro de Finalistas', 'subtitulo' => 'Aspirantes clasificados a la etapa presencial en el ITNN', 'icono' => 'trophy'],
            'rankings' => ['titulo' => 'Rankings Institucionales', 'subtitulo' => 'Posiciones por puntaje, tiempo y subsistema educativo', 'icono' => 'sparkles'],
            'reactivos' => ['titulo' => 'Banco de Reactivos', 'subtitulo' => 'Gestión de reactivos clasificados por eje y subsistema', 'icono' => 'light-bulb'],
            'banco-reactivos' => ['titulo' => 'Catálogo de Reactivos Aprobados', 'subtitulo' => 'Reactivos con autoría y regla estricta de exclusión por plantel', 'icono' => 'archive-box'],
            'reactivos-criticos' => ['titulo' => 'Reactivos Críticos (≥ 75% Error)', 'subtitulo' => 'Auditoría psicométrica de discriminación y dificultad', 'icono' => 'exclamation-triangle'],
            'reporte-pedagogico' => ['titulo' => 'Reporte Pedagógico', 'subtitulo' => 'Análisis de reactivos y retroalimentación académica', 'icono' => 'presentation-chart-line'],
            'firmas-oficiales' => ['titulo' => 'Firmas Oficiales Certificadas', 'subtitulo' => 'Gestión de sellos y firmas autógrafas para documentos oficiales ITNN', 'icono' => 'document-check'],
            'fases-convocatoria' => ['titulo' => 'Fases de la Convocatoria', 'subtitulo' => 'Administración dinámica de aperturas y cierres de etapa', 'icono' => 'calendar'],
            'rubricas-dictamenes' => ['titulo' => 'Rúbricas de Dictamen y Doble Árbitro', 'subtitulo' => 'Evaluación colegiada oficial y dictaminación final', 'icono' => 'scale'],
            'reportes' => ['titulo' => 'Reportes y Analítica', 'subtitulo' => 'Consolidado estadístico institucional exportable', 'icono' => 'presentation-chart-bar'],
            'participacion' => ['titulo' => 'Reporte de Participación', 'subtitulo' => 'Métricas de cobertura por municipio y región', 'icono' => 'chart-pie'],
            'conversion' => ['titulo' => 'Tasa de Conversión', 'subtitulo' => 'Aspirantes pre-registrados vs. sustentantes confirmados', 'icono' => 'arrow-trending-up'],
            'subsistemas' => ['titulo' => 'Análisis por Subsistema', 'subtitulo' => 'Desempeño relativo: DGETI, DGETAyCM, CECyTE, COBAEN', 'icono' => 'table-cells'],
            'administracion' => ['titulo' => 'Administración del Sistema', 'subtitulo' => 'Mantenimiento de catálogos y parámetros de la plataforma', 'icono' => 'cog-6-tooth'],
            'usuarios' => ['titulo' => 'Gestión de Cuentas y Accesos', 'subtitulo' => 'Directorio de usuarios, credenciales seguras y estado de cuenta', 'icono' => 'users'],
            'roles' => ['titulo' => 'Roles y Permisos Institucionales', 'subtitulo' => 'Permisos por Perfil Institucional y Nivel de Autoridad', 'icono' => 'shield-check'],
            'auditoria' => ['titulo' => 'Bitácora de Auditoría', 'subtitulo' => 'Trazabilidad inmutable de eventos y transacciones en el sistema', 'icono' => 'shield-exclamation'],
            'configuracion' => ['titulo' => 'Configuración Institucional', 'subtitulo' => 'Ajustes del periodo, logotipos y parámetros de la sede ITNN', 'icono' => 'adjustments-horizontal'],
            'plantillas-documentos' => ['titulo' => 'Plantillas Oficiales y Constancias', 'subtitulo' => 'Versionado histórico inmutable de reconocimientos, diplomas y oficios', 'icono' => 'document-check'],
            'perfil-institucional' => ['titulo' => 'Perfil Institucional ITNN', 'subtitulo' => 'Identidad oficial, logotipos, directorio y contacto de la sede anfitriona', 'icono' => 'building-library'],
            'perfil' => ['titulo' => 'Mi Perfil Institucional', 'subtitulo' => 'Información de identidad, rol y preferencias de interfaz', 'icono' => 'user-circle'],
            'estado-situacional' => ['titulo' => 'Estado Situacional del Plantel EMS', 'subtitulo' => 'Diagnóstico integral de participación, talento vocacional y aporte pedagógico', 'icono' => 'presentation-chart-bar'],
            'soporte' => ['titulo' => 'Soporte y Mesa de Ayuda', 'subtitulo' => 'Asistencia técnica oficial para participantes y autoridades', 'icono' => 'lifebuoy'],
            'diagnostico' => ['titulo' => 'Diagnóstico de Habilidades', 'subtitulo' => 'Análisis de razonamiento lógico y abstracción espacial', 'icono' => 'light-bulb'],
            'mision-instinto' => ['titulo' => 'Misión Instinto · Aventura Interactiva', 'subtitulo' => 'Evaluación interactiva en 5 etapas con Tekí dentro del panel', 'icono' => 'rocket-launch'],
            'test-vocacional' => ['titulo' => 'Mi Exploración Vocacional', 'subtitulo' => 'Explora tus intereses personales de forma natural y objetiva', 'icono' => 'sparkles'],
            'test-iq' => ['titulo' => 'Mi Test de Razonamiento Lógico', 'subtitulo' => 'Ejercicios breves de lógica, secuencias y patrones visuales', 'icono' => 'light-bulb'],
            'mi-pase' => ['titulo' => 'Mi Pase Oficial', 'subtitulo' => 'Acreditación oficial dentro de tu panel de participante', 'icono' => 'check-badge'],
            'reconocimiento' => ['titulo' => 'Mi Reconocimiento Oficial', 'subtitulo' => 'Constancia oficial con sello digital y validación QR', 'icono' => 'trophy'],
        ];

        $info = $modulosMeta[$modulo] ?? [
            'titulo' => ucwords(str_replace('-', ' ', $modulo)),
            'subtitulo' => 'Módulo de la plataforma Reto Iguana ITNN',
            'icono' => 'folder'
        ];
    @endphp

    @if($modulo === 'dashboard')
        @if(($user?->codigo_rol ?? $rol) === 'ALUM')
            @include('dashboard.modulos.seccion_dashboard_alumno')
        @else
            @include('dashboard.modulos.seccion_dashboard')
        @endif
    @elseif($modulo === 'mision-instinto')
        @include('dashboard.modulos.seccion_mision_instinto')
    @elseif($modulo === 'test-vocacional')
        @include('dashboard.modulos.seccion_test_vocacional')
    @elseif($modulo === 'test-iq')
        @include('dashboard.modulos.seccion_test_iq')
    @elseif($modulo === 'mi-pase')
        @include('dashboard.modulos.seccion_mi_pase')
    @elseif($modulo === 'reconocimiento' || $modulo === 'mi-reconocimiento')
        @include('dashboard.modulos.seccion_reconocimiento_alumno')
    @elseif($modulo === 'perfil-institucional' || $modulo === 'configuracion')
        @include('dashboard.perfil_institucional.formulario')
    @elseif($modulo === 'plantillas-documentos')
        @include('dashboard.modulos.seccion_plantillas_documentos')
    @elseif(in_array($modulo, ['publicaciones', 'editor-publicaciones'], true))
        @include('dashboard.modulos.seccion_publicaciones_combo')
    @elseif($modulo === 'plantillas-publicaciones')
        @include('dashboard.modulos.seccion_plantillas_publicaciones')
    @elseif($modulo === 'reconocimientos-plantel')
        @include('dashboard.modulos.seccion_reconocimientos_plantel')
    @elseif($modulo === 'tipos-usuario' || $modulo === 'roles')
        @if(($user?->codigo_rol ?? $rol) === 'ALUM')
            @include('dashboard.modulos.seccion_dashboard_alumno')
        @else
            @include('dashboard.modulos.seccion_tipos_usuario')
        @endif
    @elseif($modulo === 'reportes')
        @include('dashboard.modulos.seccion_reportes_ejecutivos')
    @elseif(in_array($modulo, ['resultados', 'resultados-fase1', 'rankings', 'finalistas'], true))
        @include('dashboard.modulos.seccion_resultados')
    @elseif(in_array($modulo, ['psicometrico-vocacional', 'mi-iq-vocacional', 'iq-vocacional-alumnos'], true))
        @include('dashboard.modulos.seccion_psicometrico_vocacional')
    @elseif(in_array($modulo, ['estado-situacional', 'situacion-plantel'], true))
        @include('dashboard.modulos.seccion_estado_situacional_plantel')
    @elseif($modulo === 'orientador')
        @include('dashboard.modulos.seccion_orientador')
    @elseif(in_array($modulo, ['reprogramaciones', 'ventanas-plantel'], true))
        @include('dashboard.modulos.seccion_reprogramaciones_y_ventanas')
    @elseif($modulo === 'egresados')
        @include('dashboard.modulos.seccion_egresados')
    @elseif(in_array($modulo, ['docentes-plantel'], true))
        @include('dashboard.modulos.seccion_docentes_plantel')
    @elseif($modulo === 'comites-evaluacion')
        @include('dashboard.modulos.seccion_comites_evaluacion')
    @elseif(in_array($modulo, ['coordinadores'], true))
        @include('dashboard.modulos.seccion_coordinadores')
    @elseif(in_array($modulo, ['estudiantes', 'mis-alumnos', 'registro'], true))
        @include('dashboard.modulos.seccion_alumnos')
    @elseif(in_array($modulo, ['simulacros', 'mis-simulacros'], true))
        @include('dashboard.modulos.seccion_simulacros')
    @elseif(in_array($modulo, ['aplicacion-fase1', 'mi-sala-examen'], true))
        @include('dashboard.modulos.seccion_aplicacion_fase1')
    @elseif(in_array($modulo, ['horarios', 'examenes'], true))
        @include('dashboard.modulos.seccion_horarios')
    @elseif(in_array($modulo, ['banco-reactivos', 'eval-reactivos', 'reactivos'], true))
        @include('dashboard.modulos.seccion_banco_reactivos')
    @elseif(in_array($modulo, ['planteles', 'directorio-ems'], true))
        @include('dashboard.modulos.seccion_directorio_ems')
    @elseif(in_array($modulo, ['participacion', 'cobertura-convenios', 'cobertura-ems', 'rep-participacion'], true))
        @include('dashboard.modulos.seccion_participacion_cobertura')
    @elseif(in_array($modulo, ['conversion', 'rep-conversion'], true))
        @include('dashboard.modulos.seccion_conversion_vocacional')
    @elseif(in_array($modulo, ['subsistemas', 'rep-subsistemas'], true))
        @include('dashboard.modulos.seccion_subsistemas_analisis')
    @elseif(in_array($modulo, ['comunicados', 'boletines-directores'], true))
        @include('dashboard.modulos.seccion_comunicados')
    @elseif(in_array($modulo, ['bases-oficiales', 'convocatoria'], true))
        @include('dashboard.modulos.seccion_bases_oficiales')
    @elseif($modulo === 'cronograma-hitos' || ($modulo === 'cronograma' && !in_array(strtoupper((string) ($user?->codigo_rol ?? $rol)), ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_ITNN'], true)))
        @include('dashboard.modulos.seccion_cronograma_hitos')
    @elseif($modulo === 'cronograma' || $modulo === 'fases-convocatoria')
        @include('dashboard.modulos.seccion_fases_convocatoria')
    @elseif($modulo === 'firmas-oficiales' || $modulo === 'firmas')
        @include('dashboard.modulos.seccion_firmas_oficiales')
    @elseif($modulo === 'rubricas-dictamenes' || $modulo === 'evaluacion-proyectos')
        @include('dashboard.modulos.seccion_rubricas_dictamenes')
    @elseif($modulo === 'usuarios')
        @include('dashboard.modulos.seccion_usuarios_gestion')
    @elseif($modulo === 'auditoria')
        @include('dashboard.modulos.seccion_auditoria_sistema')
    @elseif($modulo === 'soporte')
        @include('dashboard.modulos.seccion_soporte_ayuda')
    @elseif($modulo === 'perfil')
        @include('dashboard.modulos.seccion_perfil')
    @elseif($modulo === 'reporte-pedagogico')
        @include('dashboard.modulos.seccion_reporte_pedagogico')
    @elseif(in_array($modulo, ['metricas-planeacion', 'reactivos-criticos', 'aprobacion-resultados'], true))
        @include('dashboard.modulos.seccion_departamentos_itnn')
    @else
    <div class="space-y-4">
        <!-- Encabezado compacto del módulo -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <span class="ri-section-kicker">Sección: {{ $info['titulo'] }}</span>
                <h2 class="ri-section-title text-lg sm:text-xl">{{ $info['titulo'] }}</h2>
                <p class="ri-help">{{ $info['subtitulo'] }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <span class="ri-badge ri-badge-muted">Rol: {{ $user?->rol_etiqueta ?? $rol }}</span>
                <span class="ri-badge ri-badge-accent">Conexión segura</span>
            </div>
        </div>

        <!-- Estado del módulo -->
        <div class="ri-card p-5">
            <div class="flex items-start gap-3">
                <div class="size-9 rounded-lg bg-[var(--ri-primary-soft)] text-[var(--ri-primary)] flex items-center justify-center shrink-0">
                    <i class="fas fa-bolt"></i>
                </div>
                <div class="flex-1">
                    <h3 class="ri-section-title text-sm">Sección en Proceso de Convocatoria</h3>
                    <p class="ri-help">El contenido se actualiza conforme a las fechas del cronograma oficial de la Olimpiada del Conocimiento Reto Iguana ITNN.</p>
                    <div class="flex flex-wrap items-center gap-2 mt-3">
                        <a href="#dashboard" data-nav-modulo="dashboard" class="ri-btn ri-btn-primary inline-flex items-center gap-1.5">
                            <x-ui.heroicon name="arrow-left" class="w-4 h-4" />
                            <span>Volver al Dashboard</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
