<div class="seccion-alumnos space-y-4">
    @php
        $esDirectorEms = in_array(strtoupper((string) ($user?->codigo_rol ?? '')), ['DIR_EMS', 'DIR_PLANT'], true);
        $totalAlumnos = count($alumnos);
    @endphp

    <!-- Encabezado limpio, amplio y minimalista (PLA-140) -->
    <div class="space-y-3 pb-3 border-b border-slate-200 dark:border-slate-700">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
            <div>
                <h2 class="text-base sm:text-lg font-black uppercase tracking-wide text-slate-800 dark:text-white">
                    @if($esDirectorEms)
                        Estudiantes de Mi Plantel
                    @else
                        Padrón de Estudiantes Inscritos
                    @endif
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Registro oficial de participantes para Reto Iguana · TecNM Norte de Nayarit.
                </p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="ri-badge ri-badge-primary">{{ $totalAlumnos }} inscritos</span>
                <span class="ri-badge ri-badge-muted">{{ $esDirectorEms ? 'Plantel: ' . ($user?->clave_plantel_asignada ?? 'Asignado') : 'Vista estatal' }}</span>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            @if(in_array(strtoupper((string) ($user?->codigo_rol ?? '')), ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD'], true))
                <button type="button" onclick="abrirModalRegistrarParticipante()" class="ri-btn ri-btn-primary text-xs flex items-center gap-1.5 shadow-xs cursor-pointer">
                    <i class="fas fa-user-plus"></i>
                    <span>Registrar Participante</span>
                </button>
                <button type="button" onclick="abrirModalImportarCsv()" class="ri-btn ri-btn-outline text-xs flex items-center gap-1.5 cursor-pointer">
                    <i class="fas fa-file-csv text-emerald-700 dark:text-emerald-300"></i>
                    <span>Carga Masiva CSV</span>
                </button>
            @endif
            <button
                type="button"
                onclick="consultarDelegacionMisionInstinto('{{ $user?->clave_plantel_asignada ?? '' }}')"
                class="ri-btn ri-btn-outline flex items-center gap-1.5 text-xs cursor-pointer"
                title="Consultar sustentantes acreditados con Pase Oficial de Etapa Inicial">
                <i class="fas fa-id-card text-teal-600 dark:text-teal-300"></i> Pases Misión Instinto
            </button>
        </div>
    </div>

    <!-- Padrón oficial -->
    <div class="ri-card overflow-hidden">
        @if(empty($alumnos))
            <div class="ri-empty">
                <i class="fas fa-circle-info text-2xl"></i>
                <h4 class="ri-empty-title text-sm">Sin alumnos inscritos para este plantel</h4>
                <p class="ri-help">Aún no se registran sustentantes asociados a esta clave de plantel.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="ri-table" id="tablaAlumnosInscritos">
                    <thead>
                        <tr>
                            <th>Folio Inscripción</th>
                            <th>Alumno Sustentante</th>
                            <th>Contacto</th>
                            <th>Plantel Educativo</th>
                            <th class="text-center">Fecha Registro</th>
                            <th class="text-center">Estatus</th>
                            <th class="text-center">Validación Coordinador</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($alumnos as $alum)
                            @php
                                $folioAlum = $alum['folio_inscripcion'] ?? $alum['folio_participante_evento'] ?? '';
                                $estadoCod = $alum['codigo_estado'] ?? $alum['estado_inscripcion'] ?? 'REG';
                                $esValidado = in_array($estadoCod, ['CONF', 'CF'], true);
                                $esObservado = ($estadoCod === 'OB');
                            @endphp
                            <tr id="fila-alumno-{{ $folioAlum }}">
                                <td class="font-mono font-bold ri-text-accent">
                                    {{ $folioAlum ?: 'FOL-INS' }}
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 dark:text-slate-100 leading-tight">
                                        {{ $alum['nombre_completo'] ?? 'Alumno Participante' }}
                                    </div>
                                    <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                                        <span class="text-[10px] text-slate-500 dark:text-slate-400 font-mono">{{ $alum['curp_alumno'] ?? '' }}</span>
                                        @if(!empty($alum['numero_control_ems']))
                                            <span class="ri-badge ri-badge-muted text-[10px] font-mono">No. Control: {{ $alum['numero_control_ems'] }}</span>
                                        @endif
                                        <span class="ri-badge ri-badge-accent text-[10px]">{{ $alum['semestre'] ?? '6' }}° Semestre</span>
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $correoRealAlum = trim((string) ($alum['correo_electronico'] ?? ''));
                                        $correoValidoAlum = $correoRealAlum !== ''
                                            && filter_var($correoRealAlum, FILTER_VALIDATE_EMAIL) !== false
                                            && strtolower($correoRealAlum) !== 'correo@institucion.edu.mx'
                                            && !str_ends_with(strtolower($correoRealAlum), '@sin-correo.local');
                                    @endphp
                                    @if($correoValidoAlum)
                                        <div class="text-slate-700 dark:text-slate-200">{{ $correoRealAlum }}</div>
                                    @else
                                        <span class="ri-badge ri-badge-gold text-[10px]" title="Captura un correo válido antes de validar para poder enviar el enlace de activación">
                                            <i class="fas fa-envelope-circle-check mr-1"></i>Sin correo (requerido)
                                        </span>
                                    @endif
                                    <span class="block text-[10px] text-slate-500 dark:text-slate-400">Tel: {{ $alum['telefono_contacto'] ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    <div class="font-semibold text-slate-700 dark:text-slate-200 truncate max-w-[200px]" title="{{ $alum['nombre_plantel'] ?? '' }}">
                                        {{ $alum['nombre_plantel'] ?? 'Plantel EMS' }}
                                    </div>
                                    <span class="text-[10px] text-slate-500 dark:text-slate-400 font-mono">{{ $alum['clave_plantel'] ?? '' }}</span>
                                </td>
                                <td class="text-center text-slate-500 font-mono">
                                    {{ isset($alum['fecha_inscripcion']) ? date('d/m/Y', strtotime((string)$alum['fecha_inscripcion'])) : '2027' }}
                                </td>
                                <td class="text-center">
                                    @if($esValidado)
                                        <span class="ri-badge ri-badge-accent">✓ Confirmado</span>
                                    @elseif($esObservado)
                                        <span class="ri-badge ri-badge-gold">⚠ Observado</span>
                                    @else
                                        <span class="ri-badge ri-badge-primary">⏳ Pendiente</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <!-- Botón de Edición de Aspirante (PLA-066 / PLA-143) -->
                                        <button
                                            type="button"
                                            onclick="abrirModalEditarAlumno('{{ $folioAlum }}', '{{ addslashes($alum['nombre'] ?? $alum['nombre_completo'] ?? '') }}', '{{ addslashes($alum['primer_apellido'] ?? '') }}', '{{ addslashes($alum['segundo_apellido'] ?? '') }}', '{{ $alum['curp_alumno'] ?? '' }}', '{{ $alum['correo_electronico'] ?? '' }}', '{{ $alum['telefono_contacto'] ?? '' }}', '{{ addslashes($alum['numero_control_ems'] ?? '') }}', '{{ $alum['semestre'] ?? '6' }}', '{{ addslashes($alum['calle'] ?? '') }}', '{{ addslashes($alum['numero_exterior'] ?? '') }}', '{{ addslashes($alum['numero_interior'] ?? '') }}', '{{ $alum['codigo_postal'] ?? '' }}', '{{ $alum['id_asentamiento'] ?? '' }}', '{{ $alum['participa_evento'] ?? '1' }}')"
                                            class="ri-btn ri-btn-secondary"
                                            title="Editar datos del sustentante">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        @if($esValidado)
                                            <span class="ri-badge ri-badge-accent"><i class="fas fa-certificate"></i> Acreditado</span>
                                        @else
                                            <button
                                                type="button"
                                                onclick="ejecutarValidacionCoordinador('{{ $folioAlum }}', 'CONF', '{{ addslashes($correoValidoAlum ? $correoRealAlum : '') }}')"
                                                class="ri-btn ri-btn-primary {{ $correoValidoAlum ? '' : 'opacity-70' }}"
                                                title="{{ $correoValidoAlum ? 'Aprobar y Confirmar Inscripción Formal' : 'Requiere correo electrónico válido para enviar activación y registro' }}">
                                                <i class="fas fa-check"></i> Validar
                                            </button>
                                            <button
                                                type="button"
                                                onclick="ejecutarValidacionCoordinador('{{ $folioAlum }}', 'OB')"
                                                class="ri-btn ri-btn-gold"
                                                title="Observar inscripción por inconsistencia">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        @endif
                                        <button
                                            type="button"
                                            onclick="ensamblarExamenParticipanteBtn('{{ $folioAlum }}')"
                                            class="ri-btn ri-btn-outline text-[11px] cursor-pointer"
                                            title="Generar Examen Cronometrado (Exclusión por Plantel + Aislamiento Subsistema)">
                                            <i class="fas fa-file-signature text-teal-700 dark:text-teal-300"></i> Examen
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pie de Paginación Institucional (PLA-069) -->
            <div class="ri-datagrid-footer" id="footerPaginacionAlumnos">
                <div class="ri-datagrid-per-page">
                    <label for="perPageAlumnos" class="text-xs">Filas por página:</label>
                    <select id="perPageAlumnos" onchange="cambiarFilasPorPaginaAlumnos(this.value)" class="ri-select-per-page">
                        <option value="10" selected>10</option>
                        <option value="20">20</option>
                        <option value="30">30</option>
                    </select>
                </div>
                <div class="ri-datagrid-info" id="infoPaginacionAlumnos">
                    Mostrando <strong>0</strong> a <strong>0</strong> de <strong>0</strong> sustentantes
                </div>
                <div class="ri-datagrid-pagination" id="controlesPaginacionAlumnos">
                    <!-- Botones dinámicos -->
                </div>
            </div>

            <!-- Modal de Edición de Aspirante Sustentante (Estándar Oficial Plantel EMS + Nav-Tab 3 Pasos + SEPOMEX · PLA-151) -->
            <div id="modalEditarAlumnoParticipante" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/70 backdrop-blur-xs hidden" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditarAlumno">
                <div class="ri-modal-shell w-full max-w-4xl max-h-[92vh] overflow-hidden transform transition-all flex flex-col">
                    <div class="ri-modal-header">
                        <div>
                            <h3 id="tituloModalEditarAlumno" class="ri-modal-title">Editar Datos del Alumno Sustentante</h3>
                            <p class="ri-modal-subtitle">Folio de Inscripción: <span id="label_folio_alumno" class="font-mono font-bold text-teal-700 dark:text-teal-300">RI27-XXXX</span> · Datos personales, domicilio y matrícula</p>
                        </div>
                        <button type="button" onclick="cerrarModalEditarAlumno()" aria-label="Cerrar" class="ri-modal-close">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>

                    <!-- Barra Nav-Tab Oficial (PLA-151) -->
                    <div class="ri-modal-tabs px-6 pt-3 pb-0 shrink-0">
                        <ul class="bs-nav-tabs" role="tablist" aria-label="Secciones de edición del alumno">
                            <li class="bs-tab-item">
                                <button type="button" role="tab" aria-selected="true" data-edit-alum-tab="datos" onclick="cambiarTabEditarAlumno('datos')" class="edit-alum-tab-btn bs-tab bs-tab-active whitespace-nowrap">
                                    <i class="fas fa-user-graduate text-xs"></i>
                                    <span>1. Datos del Alumno</span>
                                </button>
                            </li>
                            <li class="bs-tab-item">
                                <button type="button" role="tab" aria-selected="false" data-edit-alum-tab="domicilio" onclick="cambiarTabEditarAlumno('domicilio')" class="edit-alum-tab-btn bs-tab bs-tab-inactive whitespace-nowrap">
                                    <i class="fas fa-location-dot text-xs"></i>
                                    <span>2. Domicilio</span>
                                </button>
                            </li>
                            <li class="bs-tab-item">
                                <button type="button" role="tab" aria-selected="false" data-edit-alum-tab="matricula" onclick="cambiarTabEditarAlumno('matricula')" class="edit-alum-tab-btn bs-tab bs-tab-inactive whitespace-nowrap">
                                    <i class="fas fa-id-badge text-xs"></i>
                                    <span>3. Matrícula y Participación</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <form id="formEditarAlumno" onsubmit="guardarEdicionAlumno(event)" novalidate class="p-6 space-y-4 overflow-y-auto text-xs flex-1">
                        <input type="hidden" id="edit_alumno_folio" name="folio">

                        <!-- TAB 1: DATOS DEL ALUMNO Y CORREO OBLIGATORIO -->
                        <div id="editAlumPanelDatos" class="edit-alum-panel space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="edit_alumno_nombre" class="ri-label block font-semibold mb-1">Nombre(s) <span class="text-red-500">*</span></label>
                                    <input type="text" id="edit_alumno_nombre" required maxlength="100" class="ri-input w-full text-xs font-medium uppercase">
                                </div>
                                <div>
                                    <label for="edit_alumno_primer_apellido" class="ri-label block font-semibold mb-1">Primer Apellido <span class="text-red-500">*</span></label>
                                    <input type="text" id="edit_alumno_primer_apellido" required maxlength="100" class="ri-input w-full text-xs font-medium uppercase">
                                </div>
                                <div>
                                    <label for="edit_alumno_segundo_apellido" class="ri-label block font-semibold mb-1">Segundo Apellido</label>
                                    <input type="text" id="edit_alumno_segundo_apellido" maxlength="100" class="ri-input w-full text-xs font-medium uppercase">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="edit_alumno_curp" class="ri-label block font-semibold mb-1">CURP (18 caracteres) <span class="text-red-500">*</span></label>
                                    <input type="text" id="edit_alumno_curp" maxlength="18" minlength="18" required class="ri-input w-full font-mono text-xs uppercase font-bold tracking-wider">
                                </div>
                                <div>
                                    <label for="edit_alumno_telefono" class="ri-label block font-semibold mb-1">Teléfono Móvil (10 dígitos)</label>
                                    <input type="tel" id="edit_alumno_telefono" maxlength="10" placeholder="3111234567" class="ri-input w-full font-mono text-xs font-medium">
                                </div>
                            </div>
                            <div>
                                <label for="edit_alumno_correo" class="ri-label block font-semibold mb-1">Correo Electrónico Personal <span class="text-red-500">*</span></label>
                                <input type="email" id="edit_alumno_correo" required maxlength="150" placeholder="estudiante@dominio.com" class="ri-input w-full text-xs font-medium">
                                <p class="text-[11px] text-slate-500 mt-1">Obligatorio para validar al alumno: por este medio se envía el enlace de activación de cuenta y su registro oficial.</p>
                            </div>
                        </div>

                        <!-- TAB 2: DOMICILIO (SEPOMEX UNIFICADO + CALLE / NÚMERO / INTERIOR OPCIONAL) -->
                        <div id="editAlumPanelDomicilio" class="edit-alum-panel hidden space-y-4">
                            <x-buscador-domicilio-sepomex
                                prefix="edit_alumno"
                                cp-id="edit_alumno_cp"
                                asentamiento-id="edit_alumno_asentamiento"
                                titulo="Localización de Domicilio Particular" />
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-6">
                                    <label for="edit_alumno_calle" class="ri-label block font-semibold mb-1">Calle</label>
                                    <input type="text" id="edit_alumno_calle" maxlength="150" placeholder="Av. Principal" class="ri-input w-full text-xs uppercase font-medium">
                                </div>
                                <div class="sm:col-span-3">
                                    <label for="edit_alumno_num_ext" class="ri-label block font-semibold mb-1">Número</label>
                                    <input type="text" id="edit_alumno_num_ext" maxlength="20" placeholder="123 o S/N" class="ri-input w-full font-mono text-xs font-medium">
                                </div>
                                <div class="sm:col-span-3">
                                    <label for="edit_alumno_num_int" class="ri-label block font-semibold mb-1">Número interior (opcional)</label>
                                    <input type="text" id="edit_alumno_num_int" maxlength="20" placeholder="Opcional" class="ri-input w-full font-mono text-xs font-medium">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: MATRÍCULA Y PARTICIPACIÓN -->
                        <div id="editAlumPanelMatricula" class="edit-alum-panel hidden space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label for="edit_alumno_numero_control" class="ri-label block font-semibold mb-1">No. Control / Matrícula <span class="text-red-500">*</span></label>
                                    <input type="text" id="edit_alumno_numero_control" required maxlength="30" placeholder="EJ. 21320054" class="ri-input w-full font-mono text-xs uppercase font-bold">
                                </div>
                                <div>
                                    <label for="edit_alumno_semestre" class="ri-label block font-semibold mb-1">Semestre en Curso <span class="text-red-500">*</span></label>
                                    <select id="edit_alumno_semestre" required class="ri-select w-full text-xs font-medium">
                                        <option value="1">1° Semestre</option>
                                        <option value="2">2° Semestre</option>
                                        <option value="3">3° Semestre</option>
                                        <option value="4">4° Semestre</option>
                                        <option value="5">5° Semestre</option>
                                        <option value="6" selected>6° Semestre</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="edit_alumno_participa" class="ri-label block font-semibold mb-1">¿Participa en Certamen? <span class="text-red-500">*</span></label>
                                    <select id="edit_alumno_participa" class="ri-select w-full text-xs font-bold text-teal-800 dark:text-teal-300">
                                        <option value="1">Sí, participa en Olimpiada</option>
                                        <option value="0">No, solo registro escolar</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="ri-modal-footer justify-between px-0 pb-0 pt-4">
                            <button type="button" onclick="cerrarModalEditarAlumno()" class="ri-btn ri-btn-outline text-xs cursor-pointer">
                                Cancelar
                            </button>
                            <div class="flex items-center gap-2">
                                <button type="button" id="btnEditAlumAnterior" onclick="navegarTabEditarAlumno(-1)" class="hidden ri-btn ri-btn-outline text-xs cursor-pointer">
                                    <i class="fas fa-arrow-left mr-1"></i> Anterior
                                </button>
                                <button type="button" id="btnEditAlumSiguiente" onclick="navegarTabEditarAlumno(1)" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                                    Siguiente <i class="fas fa-arrow-right ml-1"></i>
                                </button>
                                <button type="submit" id="btnGuardarAlumno" class="ri-btn ri-btn-primary text-xs flex items-center gap-1.5 shadow-md cursor-pointer">
                                    <i class="fas fa-save"></i> Guardar Cambios
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal de Delegación y Pases Oficiales de Misión Instinto (PLA-109) -->
            <div id="modalDelegacionMisionInstinto" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-xs hidden" role="dialog" aria-modal="true" aria-labelledby="tituloModalDelegacionMision">
                <div class="ri-modal-shell w-full max-w-4xl max-h-[92vh] overflow-hidden transform transition-all flex flex-col">
                    <!-- Cabecera limpia estándar -->
                    <div class="ri-modal-header">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-teal-50 dark:bg-teal-950/60 border border-teal-200 dark:border-teal-800 flex items-center justify-center text-teal-700 dark:text-teal-300 shrink-0">
                                <i class="fas fa-qrcode text-base"></i>
                            </div>
                            <div>
                                <h3 id="tituloModalDelegacionMision" class="ri-modal-title">
                                    Pases Oficiales · Misión Instinto (Etapa Inicial)
                                </h3>
                                <p class="ri-modal-subtitle">Sustentantes acreditados con folio institucional y código QR para la Olimpiada</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="badgeTotalPasesMision" class="px-2.5 py-1 rounded-full text-xs font-mono font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-900 dark:text-amber-300 border border-amber-300 dark:border-amber-700">
                                0 pases emitidos
                            </span>
                            <button type="button" onclick="cerrarModalDelegacionMisionInstinto()" class="ri-modal-close" aria-label="Cerrar modal">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Cuerpo con tabla -->
                    <div class="p-6 flex-1 max-h-[60vh] overflow-y-auto">
                        <table class="ri-table w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 dark:border-slate-700 text-[11px] font-black uppercase text-slate-600 dark:text-slate-300 tracking-wider">
                                    <th class="py-2.5 px-3">Folio Oficial</th>
                                    <th class="py-2.5 px-3">Sustentante / CURP</th>
                                    <th class="py-2.5 px-3">Semestre</th>
                                    <th class="py-2.5 px-3">Fecha Pase</th>
                                    <th class="py-2.5 px-3 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="cuerpoTablaDelegacionMision" data-ri-autolist="gridDelegacionMision" data-ri-empty="Sin pases oficiales registrados.">
                                <tr>
                                    <td colspan="5" class="text-center py-6 text-slate-500 dark:text-slate-400">
                                        <i class="fas fa-spinner fa-spin text-lg text-teal-600 dark:text-teal-300 mb-2"></i>
                                        <p class="text-xs">Consultando pases oficiales...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        @include('partials.ri-datagrid-footer', ['gridId' => 'gridDelegacionMision', 'etiqueta' => 'pases'])
                    </div>

                    <!-- Pie del modal -->
                    <div class="ri-modal-footer justify-between px-6 py-3">
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                            <i class="fas fa-shield-check text-emerald-600 dark:text-emerald-300"></i>
                            Validados institucionalmente con sello digital oficial y código de verificación QR
                        </span>
                        <button type="button" onclick="cerrarModalDelegacionMisionInstinto()" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>

            <!-- Carga modular del asset desacoplado con control de versiones dinámico (PLA-070) -->
            <script src="{{ asset('js/modulos/alumnos.js') }}?v={{ filemtime(public_path('js/modulos/alumnos.js')) }}"></script>
            <script>
                if (window.RetoIguana && window.RetoIguana.Alumnos) {
                    window.RetoIguana.Alumnos.inicializar();
                }
            </script>
        @endif
    </div>

    @php
        $ejesCatAlum = \Illuminate\Support\Facades\DB::table('vw_cat_ejes_conocimiento_activos')
            ->where('codigo_eje', '<>', 'MATEMATICAS')
            ->orderBy('nombre')
            ->get();
        $esActorDemoAlum = str_starts_with(strtoupper((string) ($user?->curp ?? '')), 'DEMO')
            || str_starts_with(strtoupper((string) ($user?->curp ?? '')), 'SBX');
        $plantelesQueryAlum = \Illuminate\Support\Facades\DB::table('vw_planteles_medio_superior_detalle')
            ->orderBy('nombre_plantel');
        if (!$esActorDemoAlum) {
            $plantelesQueryAlum->where('clave_plantel', 'not like', '18DEMO%')
                ->where('clave_plantel', 'not like', 'DEMO%');
        }
        $plantelesCatAlum = $plantelesQueryAlum->limit(150)->get();
        $rolUsuarioAlum = strtoupper((string) ($user?->codigo_rol ?? ''));
        $esUsuarioPlantelAlum = in_array($rolUsuarioAlum, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS'], true);
    @endphp

    <!-- MODAL AMPLIO: REGISTRAR PARTICIPANTE EN NAV-TAB 3 PASOS (DATOS / DOMICILIO / MATRÍCULA · PLA-151) -->
    <div id="modalRegistrarParticipanteAlum" class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-950/70 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="tituloModalRegAlum">
        <div class="ri-modal-shell w-full max-w-5xl overflow-hidden max-h-[94vh] flex flex-col">
            <!-- Encabezado Minimalista estilo Plantel EMS -->
            <div class="ri-modal-header">
                <div>
                    <h3 id="tituloModalRegAlum" class="ri-modal-title">Registrar estudiante participante</h3>
                    <p class="ri-modal-subtitle">Genera el folio oficial de inscripción y enlace de activación por correo.</p>
                </div>
                <button type="button" onclick="cerrarModalRegistrarParticipante()" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <!-- Barra Nav-Tab Oficial (PLA-151) -->
            <div class="ri-modal-tabs px-6 pt-3 pb-0 shrink-0">
                <ul class="bs-nav-tabs" role="tablist" aria-label="Pasos de registro del participante">
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="true" data-reg-alum-tab="datos" onclick="cambiarTabRegistrarAlumno('datos')" class="reg-alum-tab-btn bs-tab bs-tab-active whitespace-nowrap">
                            <i class="fas fa-user-graduate text-xs"></i>
                            <span>1. Datos del Alumno</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="false" data-reg-alum-tab="domicilio" onclick="cambiarTabRegistrarAlumno('domicilio')" class="reg-alum-tab-btn bs-tab bs-tab-inactive whitespace-nowrap">
                            <i class="fas fa-location-dot text-xs"></i>
                            <span>2. Domicilio</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="false" data-reg-alum-tab="matricula" onclick="cambiarTabRegistrarAlumno('matricula')" class="reg-alum-tab-btn bs-tab bs-tab-inactive whitespace-nowrap">
                            <i class="fas fa-id-badge text-xs"></i>
                            <span>3. Matrícula y Plantel</span>
                        </button>
                    </li>
                </ul>
            </div>

            <form id="formRegistrarParticipanteAlum" onsubmit="guardarParticipanteIndividualAlum(event)" novalidate class="p-6 sm:p-7 space-y-5 overflow-y-auto text-xs flex-1">

                <!-- TAB 1: DATOS DEL ALUMNO + CONTACTO OBLIGATORIO + FOTOGRAFÍA SIN FONDO -->
                <div id="regAlumPanelDatos" class="reg-alum-panel space-y-4">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                        <div class="lg:col-span-8 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="alum_reg_curp" class="ri-label block font-semibold mb-1.5">CURP Oficial (18 caracteres) <span class="text-red-500">*</span></label>
                                    <input type="text" id="alum_reg_curp" name="curp" required maxlength="18" minlength="18"
                                           pattern="[A-Za-z]{4}[0-9]{6}[HMhm][A-Za-z]{5}[0-9A-Za-z][0-9]"
                                           placeholder="Ej. ALUM080510HNTABC01"
                                           class="ri-input w-full text-xs font-mono uppercase tracking-wider py-2.5">
                                </div>
                                <div>
                                    <label for="alum_reg_correo" class="ri-label block font-semibold mb-1.5">Correo Electrónico <span class="text-red-500">*</span></label>
                                    <input type="email" id="alum_reg_correo" name="correo" required maxlength="150" placeholder="alumno@plantel.edu.mx" class="ri-input w-full text-xs py-2.5">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label for="alum_reg_nombre" class="ri-label block font-semibold mb-1.5">Nombre(s) <span class="text-red-500">*</span></label>
                                    <input type="text" id="alum_reg_nombre" name="nombre" required maxlength="100" class="ri-input w-full text-xs py-2.5">
                                </div>
                                <div>
                                    <label for="alum_reg_primer_apellido" class="ri-label block font-semibold mb-1.5">Primer Apellido <span class="text-red-500">*</span></label>
                                    <input type="text" id="alum_reg_primer_apellido" name="primer_apellido" required maxlength="100" class="ri-input w-full text-xs py-2.5">
                                </div>
                                <div>
                                    <label for="alum_reg_segundo_apellido" class="ri-label block font-semibold mb-1.5">Segundo Apellido</label>
                                    <input type="text" id="alum_reg_segundo_apellido" name="segundo_apellido" maxlength="100" class="ri-input w-full text-xs py-2.5">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label for="alum_reg_genero" class="ri-label block font-semibold mb-1.5">Género</label>
                                    <select id="alum_reg_genero" name="codigo_genero" class="ri-select w-full text-xs py-2.5">
                                        <option value="">-- Seleccionar --</option>
                                        <option value="M">Masculino</option>
                                        <option value="F">Femenino</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="alum_reg_fecha_nac" class="ri-label block font-semibold mb-1.5">Fecha de Nacimiento</label>
                                    <input type="date" id="alum_reg_fecha_nac" name="fecha_nacimiento" class="ri-input w-full text-xs py-2.5">
                                </div>
                                <div>
                                    <label for="alum_reg_telefono" class="ri-label block font-semibold mb-1.5">Teléfono (10 dígitos)</label>
                                    <input type="tel" id="alum_reg_telefono" name="telefono" maxlength="10" pattern="[0-9]{10}" placeholder="3191234567" class="ri-input w-full text-xs font-mono py-2.5">
                                </div>
                            </div>
                        </div>

                        <!-- Panel de Cámara Web y Procesamiento Sin Fondo -->
                        <div class="lg:col-span-4 p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-black uppercase text-slate-700 dark:text-slate-200">Fotografía (Sin Fondo)</span>
                                <span class="text-[10px] text-teal-600 font-bold">PNG Transparente</span>
                            </div>
                            <div class="w-full h-44 rounded-xl border border-dashed border-slate-300 dark:border-slate-600 flex items-center justify-center overflow-hidden relative bg-slate-50 dark:bg-slate-800">
                                <video id="alumVideoCamara" autoplay playsinline muted class="hidden w-full h-full object-cover"></video>
                                <img id="alumPreviewFoto" alt="Vista previa fotografía sin fondo" class="hidden w-full h-full object-contain">
                                <span id="alumPlaceholderFoto" class="text-[11px] text-slate-500 text-center px-3">Usa la cámara web o carga una fotografía</span>
                            </div>
                            <input type="hidden" id="alumFotoBase64" name="foto_base64" value="">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" onclick="iniciarCamaraEstudiante()" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 cursor-pointer flex-1">
                                    <i class="fas fa-video mr-1"></i> Cámara
                                </button>
                                <button type="button" onclick="capturarFotoEstudiante()" class="ri-btn ri-btn-primary text-[11px] px-2.5 py-1.5 cursor-pointer flex-1">
                                    <i class="fas fa-camera mr-1"></i> Capturar
                                </button>
                                <label class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 cursor-pointer flex-1 text-center">
                                    <i class="fas fa-upload mr-1"></i> Subir
                                    <input type="file" id="alumArchivoFoto" accept="image/*" class="hidden" onchange="cargarFotoArchivoEstudiante(this)">
                                </label>
                            </div>
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-[10px] text-slate-500">
                                    <label for="alumToleranciaFondo">Sensibilidad quitar fondo</label>
                                    <button type="button" onclick="restaurarFotoOriginalEstudiante()" class="text-teal-700 hover:underline font-semibold cursor-pointer bg-transparent border-0 p-0">Ver original</button>
                                </div>
                                <input type="range" id="alumToleranciaFondo" min="15" max="90" value="42" oninput="reprocesarFondoEstudiante()" class="w-full accent-teal-600 cursor-pointer">
                            </div>
                            <p id="alumEstadoCamara" class="text-[10.5px] text-slate-500 leading-snug">Activa la cámara o carga un archivo para procesar la foto sin fondo.</p>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: DOMICILIO (SEPOMEX UNIFICADO + CALLE / NÚMERO / INTERIOR OPCIONAL) -->
                <div id="regAlumPanelDomicilio" class="reg-alum-panel hidden space-y-4">
                    <x-buscador-domicilio-sepomex
                        prefix="alum_reg"
                        cp-id="alum_reg_cp"
                        asentamiento-id="alum_reg_asentamiento"
                        titulo="Localización de Domicilio Particular" />
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <div class="sm:col-span-6">
                            <label for="alum_reg_calle" class="ri-label block font-semibold mb-1.5">Calle</label>
                            <input type="text" id="alum_reg_calle" name="calle" maxlength="150" placeholder="Ej. Av. Juárez" class="ri-input w-full text-xs py-2.5 uppercase">
                        </div>
                        <div class="sm:col-span-3">
                            <label for="alum_reg_num_ext" class="ri-label block font-semibold mb-1.5">Número</label>
                            <input type="text" id="alum_reg_num_ext" name="numero_exterior" maxlength="30" placeholder="Ej. 45 o S/N" class="ri-input w-full text-xs py-2.5 font-mono">
                        </div>
                        <div class="sm:col-span-3">
                            <label for="alum_reg_num_int" class="ri-label block font-semibold mb-1.5">Número interior (opcional)</label>
                            <input type="text" id="alum_reg_num_int" name="numero_interior" maxlength="30" placeholder="Opcional" class="ri-input w-full text-xs py-2.5 font-mono">
                        </div>
                    </div>
                </div>

                <!-- TAB 3: MATRÍCULA, PLANTEL Y EJE TEMÁTICO -->
                <div id="regAlumPanelMatricula" class="reg-alum-panel hidden space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <div class="sm:col-span-4">
                            <label for="alum_reg_num_control" class="ri-label block font-semibold mb-1.5">Número de Control / Matrícula <span class="text-red-500">*</span></label>
                            <input type="text" id="alum_reg_num_control" name="numero_control" required maxlength="50" minlength="3" placeholder="Ej. 2418000123" class="ri-input w-full text-xs font-mono py-2.5 uppercase">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="alum_reg_semestre" class="ri-label block font-semibold mb-1.5">Semestre (1-6) <span class="text-red-500">*</span></label>
                            <input type="number" id="alum_reg_semestre" name="semestre" required min="1" max="6" value="6" class="ri-input w-full text-xs font-mono py-2.5">
                        </div>
                        <div class="sm:col-span-6">
                            <label for="alum_reg_plantel" class="ri-label block font-semibold mb-1.5">Plantel de Procedencia <span class="text-red-500">*</span></label>
                            @if($esUsuarioPlantelAlum && !empty($user?->clave_plantel_asignada))
                                <input type="hidden" id="alum_reg_plantel" name="clave_plantel" value="{{ $user->clave_plantel_asignada }}">
                                <input type="text" value="{{ $user->clave_plantel_asignada }} (Plantel asignado)" disabled class="ri-input w-full text-xs font-mono bg-slate-100 py-2.5">
                            @else
                                <select id="alum_reg_plantel" name="clave_plantel" required class="ri-select w-full text-xs font-semibold py-2.5">
                                    @foreach($plantelesCatAlum as $plA)
                                        <option value="{{ $plA->clave_plantel }}">{{ $plA->clave_plantel }} · {{ $plA->nombre_plantel }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div class="sm:col-span-6">
                            <label for="alum_reg_eje" class="ri-label block font-semibold mb-1.5">Eje / Categoría Principal</label>
                            <select id="alum_reg_eje" name="codigo_eje" class="ri-select w-full text-xs font-semibold py-2.5">
                                <option value="">(Opcional — asignar después)</option>
                                @foreach($ejesCatAlum as $eCat)
                                    <option value="{{ $eCat->codigo_eje }}">{{ $eCat->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div id="resultadoRegIndividualAlum" class="hidden p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs space-y-1"></div>

                <div class="ri-modal-footer justify-between px-0 pb-0 pt-3">
                    <button type="button" onclick="cerrarModalRegistrarParticipante()" class="ri-btn ri-btn-outline text-xs px-4 py-2 cursor-pointer">Cerrar</button>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btnRegAlumAnterior" onclick="navegarTabRegistrarAlumno(-1)" class="hidden ri-btn ri-btn-outline text-xs px-3.5 py-2 cursor-pointer">
                            <i class="fas fa-arrow-left mr-1"></i> Anterior
                        </button>
                        <button type="button" id="btnRegAlumSiguiente" onclick="navegarTabRegistrarAlumno(1)" class="ri-btn ri-btn-secondary text-xs px-4 py-2 cursor-pointer">
                            Siguiente <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                        <button type="submit" id="btnGuardarParticipanteAlum" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 cursor-pointer">
                            <i class="fas fa-check-circle mr-1"></i> Inscribir Participante
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: CARGA MASIVA CSV (Encabezado minimalista · PLA-140) -->
    <div id="modalImportarCsvAlum" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="tituloModalCsvAlum">
        <div class="ri-modal-shell w-full max-w-xl max-h-[92vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="tituloModalCsvAlum" class="ri-modal-title">Carga masiva de participantes (.csv)</h3>
                    <p class="ri-modal-subtitle">Importa el padrón escolar mediante archivo CSV estructurado.</p>
                </div>
                <button type="button" onclick="cerrarModalImportarCsv()" aria-label="Cerrar" class="ri-modal-close">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <form id="formImportarCsvAlum" onsubmit="enviarImportacionCsvAlum(event)" class="flex-1 overflow-y-auto flex flex-col">
                <div class="p-6 space-y-4 text-xs flex-1">
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 space-y-1">
                        <p class="font-bold text-slate-700 dark:text-slate-200">Columnas obligatorias del CSV:</p>
                        <p class="font-mono text-[10px] text-teal-800 dark:text-amber-300 break-all">curp,nombre,primer_apellido,segundo_apellido,correo,telefono,numero_control,semestre,codigo_eje</p>
                        <button type="button" onclick="descargarPlantillaCsvEjemplo()" class="text-[11px] font-bold text-teal-700 dark:text-teal-300 hover:underline mt-1 cursor-pointer">
                            <i class="fas fa-download mr-1"></i> Descargar plantilla CSV de ejemplo
                        </button>
                    </div>
                    @if($esUsuarioPlantelAlum && !empty($user?->clave_plantel_asignada))
                        <input type="hidden" name="clave_plantel" value="{{ $user->clave_plantel_asignada }}">
                    @else
                        <div>
                            <label class="ri-label block font-semibold mb-1">Plantel EMS Destino *</label>
                            <select name="clave_plantel" required class="ri-input w-full text-xs font-bold">
                                @foreach($plantelesCatAlum as $plA)
                                    <option value="{{ $plA->clave_plantel }}">{{ $plA->clave_plantel }} · {{ $plA->nombre_plantel }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="ri-label block font-semibold mb-1">Archivo CSV *</label>
                        <input type="file" name="archivo_csv" accept=".csv,.txt" required class="ri-input w-full text-xs">
                    </div>
                    <div id="resumenImportacionCsvAlum" class="hidden p-3 rounded-xl border text-xs max-h-40 overflow-y-auto space-y-1"></div>
                </div>
                <div class="ri-modal-footer">
                    <button type="button" onclick="cerrarModalImportarCsv()" class="ri-btn ri-btn-outline text-xs cursor-pointer">Cerrar</button>
                    <button type="submit" id="btnImportarCsvAlum" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer">Procesar Padrón CSV</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('js/core/camara-sin-fondo.js') }}?v={{ file_exists(public_path('js/core/camara-sin-fondo.js')) ? filemtime(public_path('js/core/camara-sin-fondo.js')) : '1' }}"></script>
    <script>
        const ORDEN_TABS_ALUM = ['datos', 'domicilio', 'matricula'];
        let tabRegAlumActual = 'datos';
        let tabEditAlumActual = 'datos';

        function cambiarTabRegistrarAlumno(tab) {
            tabRegAlumActual = ORDEN_TABS_ALUM.includes(tab) ? tab : 'datos';
            const mapa = {
                datos: 'regAlumPanelDatos',
                domicilio: 'regAlumPanelDomicilio',
                matricula: 'regAlumPanelMatricula'
            };
            Object.entries(mapa).forEach(([k, id]) => {
                document.getElementById(id)?.classList.toggle('hidden', k !== tabRegAlumActual);
            });
            document.querySelectorAll('.reg-alum-tab-btn').forEach((b) => {
                const act = b.dataset.regAlumTab === tabRegAlumActual;
                b.setAttribute('aria-selected', act ? 'true' : 'false');
                b.className = 'reg-alum-tab-btn bs-tab whitespace-nowrap ' + (act ? 'bs-tab-active' : 'bs-tab-inactive');
            });
            const idx = ORDEN_TABS_ALUM.indexOf(tabRegAlumActual);
            document.getElementById('btnRegAlumAnterior')?.classList.toggle('hidden', idx <= 0);
            document.getElementById('btnRegAlumSiguiente')?.classList.toggle('hidden', idx >= ORDEN_TABS_ALUM.length - 1);
        }

        function navegarTabRegistrarAlumno(delta) {
            const idx = Math.max(0, Math.min(ORDEN_TABS_ALUM.length - 1, ORDEN_TABS_ALUM.indexOf(tabRegAlumActual) + delta));
            cambiarTabRegistrarAlumno(ORDEN_TABS_ALUM[idx]);
        }

        function cambiarTabEditarAlumno(tab) {
            tabEditAlumActual = ORDEN_TABS_ALUM.includes(tab) ? tab : 'datos';
            const mapa = {
                datos: 'editAlumPanelDatos',
                domicilio: 'editAlumPanelDomicilio',
                matricula: 'editAlumPanelMatricula'
            };
            Object.entries(mapa).forEach(([k, id]) => {
                document.getElementById(id)?.classList.toggle('hidden', k !== tabEditAlumActual);
            });
            document.querySelectorAll('.edit-alum-tab-btn').forEach((b) => {
                const act = b.dataset.editAlumTab === tabEditAlumActual;
                b.setAttribute('aria-selected', act ? 'true' : 'false');
                b.className = 'edit-alum-tab-btn bs-tab whitespace-nowrap ' + (act ? 'bs-tab-active' : 'bs-tab-inactive');
            });
            const idx = ORDEN_TABS_ALUM.indexOf(tabEditAlumActual);
            document.getElementById('btnEditAlumAnterior')?.classList.toggle('hidden', idx <= 0);
            document.getElementById('btnEditAlumSiguiente')?.classList.toggle('hidden', idx >= ORDEN_TABS_ALUM.length - 1);
        }

        function navegarTabEditarAlumno(delta) {
            const idx = Math.max(0, Math.min(ORDEN_TABS_ALUM.length - 1, ORDEN_TABS_ALUM.indexOf(tabEditAlumActual) + delta));
            cambiarTabEditarAlumno(ORDEN_TABS_ALUM[idx]);
        }

        function abrirModalRegistrarParticipante() {
            const m = document.getElementById('modalRegistrarParticipanteAlum');
            if (m) {
                m.classList.remove('hidden');
                m.classList.add('flex');
                cambiarTabRegistrarAlumno('datos');
                window.RetoIguana?.SepomexUnificado?.init(m);
                window.RetoIguana?.SepomexUnificado?.limpiar('alum_reg');
            }
            vincularHelpersRegistroEstudiante();
        }
        function cerrarModalRegistrarParticipante() {
            window.RetoIguana?.CamaraSinFondo?.detenerCamara();
            const m = document.getElementById('modalRegistrarParticipanteAlum');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
        }
        function iniciarCamaraEstudiante() {
            document.getElementById('alumPlaceholderFoto')?.classList.add('hidden');
            document.getElementById('alumPreviewFoto')?.classList.add('hidden');
            window.RetoIguana?.CamaraSinFondo?.iniciarCamara('alumVideoCamara', 'alumEstadoCamara');
        }
        function capturarFotoEstudiante() {
            document.getElementById('alumPlaceholderFoto')?.classList.add('hidden');
            window.RetoIguana?.CamaraSinFondo?.capturarDesdeVideo('alumVideoCamara', 'alumPreviewFoto', 'alumFotoBase64', 'alumToleranciaFondo', 'alumEstadoCamara');
        }
        function cargarFotoArchivoEstudiante(input) {
            document.getElementById('alumPlaceholderFoto')?.classList.add('hidden');
            document.getElementById('alumVideoCamara')?.classList.add('hidden');
            window.RetoIguana?.CamaraSinFondo?.cargarDesdeArchivo(input, 'alumPreviewFoto', 'alumFotoBase64', 'alumToleranciaFondo', 'alumEstadoCamara');
        }
        function reprocesarFondoEstudiante() {
            const tol = Number(document.getElementById('alumToleranciaFondo')?.value || 42);
            window.RetoIguana?.CamaraSinFondo?.procesarSinFondo('alumPreviewFoto', 'alumFotoBase64', tol, 'alumEstadoCamara');
        }
        function restaurarFotoOriginalEstudiante() {
            window.RetoIguana?.CamaraSinFondo?.restaurarOriginal('alumPreviewFoto', 'alumFotoBase64', 'alumEstadoCamara');
        }
        function vincularHelpersRegistroEstudiante() {
            const curpEl = document.getElementById('alum_reg_curp');
            if (curpEl && !curpEl.dataset.boundCurp) {
                curpEl.dataset.boundCurp = '1';
                curpEl.addEventListener('input', () => {
                    const v = curpEl.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 18);
                    if (curpEl.value !== v) curpEl.value = v;
                    if (/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/.test(v)) {
                        const yy = parseInt(v.substring(4, 6), 10);
                        const mm = v.substring(6, 8);
                        const dd = v.substring(8, 10);
                        const sexo = v.charAt(10);
                        const hom = v.charAt(16);
                        const anio = /[0-9]/.test(hom) ? (1900 + yy) : (2000 + yy);
                        const fEl = document.getElementById('alum_reg_fecha_nac');
                        const gEl = document.getElementById('alum_reg_genero');
                        if (fEl && !fEl.value) fEl.value = `${anio}-${mm}-${dd}`;
                        if (gEl && !gEl.value) gEl.value = sexo === 'H' ? 'M' : 'F';
                    }
                });
            }
            window.RetoIguana?.SepomexUnificado?.init(document.getElementById('modalRegistrarParticipanteAlum') || document);
        }
        function abrirModalImportarCsv() {
            const m = document.getElementById('modalImportarCsvAlum');
            if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
        }
        function cerrarModalImportarCsv() {
            const m = document.getElementById('modalImportarCsvAlum');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
        }
        function descargarPlantillaCsvEjemplo() {
            const csv = "curp,nombre,primer_apellido,segundo_apellido,correo,telefono,numero_control,semestre,codigo_eje\nALUM080510HNTABC01,SOFIA,LOPEZ,GARCIA,sofia.lopez@ems.edu.mx,3191234567,2418000101,6,TRACKTIC\n";
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url; a.download = 'plantilla_participantes_ems.csv'; a.click();
            URL.revokeObjectURL(url);
        }

        async function guardarParticipanteIndividualAlum(e) {
            e.preventDefault();
            const form = document.getElementById('formRegistrarParticipanteAlum');
            const btn = document.getElementById('btnGuardarParticipanteAlum');
            const box = document.getElementById('resultadoRegIndividualAlum');

            const payload = Object.fromEntries(new FormData(form).entries());
            const curpVal = String(payload.curp || '').trim().toUpperCase();
            const correoVal = String(payload.correo || '').trim();
            const nombreVal = String(payload.nombre || '').trim();
            const paternoVal = String(payload.primer_apellido || '').trim();
            const controlVal = String(payload.numero_control || '').trim();

            if (!/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/.test(curpVal) || !nombreVal || !paternoVal) {
                cambiarTabRegistrarAlumno('datos');
                window.appAlert?.('Captura CURP oficial (18 caracteres), Nombre(s) y Primer Apellido del estudiante.', 'warning', 'Datos del Alumno');
                return;
            }
            if (!correoVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correoVal)) {
                cambiarTabRegistrarAlumno('datos');
                window.appAlert?.('El correo electrónico válido es obligatorio para enviar el enlace de activación de cuenta y registro oficial.', 'warning', 'Correo Obligatorio');
                return;
            }
            if (controlVal.length < 3) {
                cambiarTabRegistrarAlumno('matricula');
                window.appAlert?.('Captura el Número de Control / Matrícula escolar (mínimo 3 caracteres).', 'warning', 'Matrícula Requerida');
                return;
            }

            btn.disabled = true; btn.textContent = 'Inscribiendo...';
            try {
                const baseUrl = (window.BASE_URL || '').replace(/\/+$/, '');
                const res = await fetch(`${baseUrl}/dashboard/alumnos/registrar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    const err = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                    throw new Error((data.message || 'No se pudo inscribir.') + (err ? ' ' + err : ''));
                }
                box.classList.remove('hidden');
                box.textContent = '';
                const pFolio = document.createElement('div');
                pFolio.textContent = 'Folio de Inscripción generado: ' + (data.folio_inscripcion || data.folio_participante || '');
                const pUrl = document.createElement('div');
                pUrl.textContent = 'Enlace de activación: ' + (data.url_activacion || '');
                box.appendChild(pFolio);
                box.appendChild(pUrl);
                if (typeof window.appAlert === 'function') window.appAlert(data.message, 'success', 'Participante Inscrito');
            } catch (err) {
                if (typeof window.appAlert === 'function') window.appAlert(err.message, 'error', 'Error de Inscripción');
            } finally {
                btn.disabled = false; btn.textContent = 'Inscribir Participante';
            }
        }

        async function enviarImportacionCsvAlum(e) {
            e.preventDefault();
            const form = document.getElementById('formImportarCsvAlum');
            const btn = document.getElementById('btnImportarCsvAlum');
            const box = document.getElementById('resumenImportacionCsvAlum');
            btn.disabled = true; btn.textContent = 'Procesando...';
            try {
                const baseUrl = (window.BASE_URL || '').replace(/\/+$/, '');
                const res = await fetch(`${baseUrl}/dashboard/alumnos/importar-csv`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: new FormData(form)
                });
                const data = await res.json();
                box.classList.remove('hidden');
                box.className = `p-3 rounded-xl border text-xs max-h-40 overflow-y-auto space-y-1 ${data.total_exito > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'}`;
                box.textContent = '';
                const summary = document.createElement('p');
                summary.className = 'font-bold';
                summary.textContent = data.message || 'Importación finalizada.';
                box.appendChild(summary);
                if (Array.isArray(data.errores) && data.errores.length > 0) {
                    const ul = document.createElement('ul');
                    ul.className = 'list-disc pl-4 mt-1';
                    data.errores.forEach(x => {
                        const li = document.createElement('li');
                        li.textContent = `Fila ${x.fila} (${x.curp}): ${x.error}`;
                        ul.appendChild(li);
                    });
                    box.appendChild(ul);
                }
            } catch (err) {
                if (typeof window.appAlert === 'function') window.appAlert(err.message || 'Error al procesar CSV.', 'error', 'Error CSV');
            } finally {
                btn.disabled = false; btn.textContent = 'Procesar Padrón CSV';
            }
        }

        async function ensamblarExamenParticipanteBtn(folioInscripcion) {
            try {
                const baseUrl = (window.BASE_URL || '').replace(/\/+$/, '');
                const res = await fetch(`${baseUrl}/dashboard/examen/ensamblar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ folio_inscripcion: folioInscripcion })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'No fue posible ensamblar el examen.');
                }
                if (typeof window.appAlert === 'function') {
                    window.appAlert(`${data.message} Folio: ${data.folio_examen} (${data.total_reactivos} reactivos).`, 'success', 'Examen Ensamblado');
                }
            } catch (err) {
                if (typeof window.appAlert === 'function') {
                    window.appAlert(err.message, 'warning', 'Validación de Banco de Reactivos');
                }
            }
        }

        async function consultarAsentamientosEdicion(cp, seleccionado) {
            if (window.RetoIguana?.SepomexUnificado?.hidratar) {
                await window.RetoIguana.SepomexUnificado.hidratar('edit_alumno', {
                    codigo_postal: cp || '',
                    id_asentamiento: seleccionado || ''
                });
            }
        }

        function abrirModalEditarAlumno(folio, nombre, primerAp, segundoAp, curp, correo, telefono, control, semestre, calle, numExt, numInt, cp, idAsent, participa) {
            document.getElementById('edit_alumno_folio').value = folio || '';
            document.getElementById('label_folio_alumno').textContent = folio || 'RI26-XXXX';
            document.getElementById('edit_alumno_nombre').value = nombre || '';
            document.getElementById('edit_alumno_primer_apellido').value = primerAp || '';
            document.getElementById('edit_alumno_segundo_apellido').value = segundoAp || '';
            document.getElementById('edit_alumno_curp').value = curp || '';
            document.getElementById('edit_alumno_correo').value = correo || '';
            document.getElementById('edit_alumno_telefono').value = telefono || '';
            document.getElementById('edit_alumno_numero_control').value = control || '';
            document.getElementById('edit_alumno_semestre').value = semestre || '6';
            document.getElementById('edit_alumno_calle').value = calle || '';
            document.getElementById('edit_alumno_num_ext').value = numExt || '';
            document.getElementById('edit_alumno_num_int').value = numInt || '';
            const pVal = (participa === 0 || participa === '0' || participa === false) ? '0' : '1';
            const partSel = document.getElementById('edit_alumno_participa');
            if (partSel) partSel.value = pVal;

            if ((cp && cp.length === 5) || idAsent) {
                consultarAsentamientosEdicion(cp, idAsent);
            } else {
                window.RetoIguana?.SepomexUnificado?.limpiar('edit_alumno');
            }

            const m = document.getElementById('modalEditarAlumnoParticipante');
            if (m) {
                cambiarTabEditarAlumno('datos');
                m.classList.remove('hidden');
                m.classList.add('flex');
            }
        }

        function cerrarModalEditarAlumno() {
            const m = document.getElementById('modalEditarAlumnoParticipante');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
        }

        async function guardarEdicionAlumno(e) {
            e.preventDefault();
            const btn = document.getElementById('btnGuardarAlumno');
            const folio = document.getElementById('edit_alumno_folio')?.value || '';
            if (!folio) return;

            const payload = {
                nombre: (document.getElementById('edit_alumno_nombre')?.value || '').trim(),
                primer_apellido: (document.getElementById('edit_alumno_primer_apellido')?.value || '').trim(),
                segundo_apellido: (document.getElementById('edit_alumno_segundo_apellido')?.value || '').trim(),
                curp: (document.getElementById('edit_alumno_curp')?.value || '').trim().toUpperCase(),
                numero_control_ems: (document.getElementById('edit_alumno_numero_control')?.value || '').trim(),
                semestre: parseInt(document.getElementById('edit_alumno_semestre')?.value || '6', 10),
                correo_electronico: (document.getElementById('edit_alumno_correo')?.value || '').trim(),
                telefono: (document.getElementById('edit_alumno_telefono')?.value || '').trim(),
                calle: (document.getElementById('edit_alumno_calle')?.value || '').trim(),
                numero_exterior: (document.getElementById('edit_alumno_num_ext')?.value || '').trim(),
                numero_interior: (document.getElementById('edit_alumno_num_int')?.value || '').trim(),
                codigo_postal: (document.getElementById('edit_alumno_cp')?.value || '').trim(),
                id_asentamiento: document.getElementById('edit_alumno_asentamiento')?.value || null,
                participa_evento: parseInt(document.getElementById('edit_alumno_participa')?.value || '1', 10)
            };

            if (!payload.nombre || !payload.primer_apellido || payload.curp.length !== 18) {
                cambiarTabEditarAlumno('datos');
                window.appAlert?.('Completa Nombre(s), Primer Apellido y CURP oficial (18 caracteres).', 'warning', 'Datos del Alumno');
                return;
            }
            if (!payload.correo_electronico || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.correo_electronico)) {
                cambiarTabEditarAlumno('datos');
                window.appAlert?.('El correo electrónico válido es obligatorio para activar la cuenta y validar al estudiante.', 'warning', 'Correo Obligatorio');
                return;
            }
            if (!payload.numero_control_ems) {
                cambiarTabEditarAlumno('matricula');
                window.appAlert?.('El Número de Control / Matrícula es obligatorio.', 'warning', 'Matrícula Requerida');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Guardando...';

            try {
                const baseUrl = (window.BASE_URL || '').replace(/\/+$/, '');
                const res = await fetch(`${baseUrl}/institucional/alumnos/${encodeURIComponent(folio)}/actualizar`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json().catch(() => null);
                if (!res.ok || !data?.success) {
                    throw new Error(data?.message || 'Error al actualizar datos del sustentante.');
                }
                window.appAlert?.(data.message || 'Sustentante actualizado con éxito.', 'success', 'Actualización Exitosa');
                cerrarModalEditarAlumno();
                window.cargarModuloAsincrono?.('alumnos');
            } catch (err) {
                window.appAlert?.(err.message || 'Error al guardar cambios.', 'error', 'Error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-save"></i> Guardar Cambios';
            }
        }
    </script>
</div>
