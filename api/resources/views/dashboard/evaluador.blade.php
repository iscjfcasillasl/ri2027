@extends('layouts.dashboard')
@section('title', 'Panel de Evaluación')
@section('topbar-title', 'Panel de Evaluación')

@section('content')
<div class="ri-page-header mb-6">
    <h1 id="pageTitle" class="ri-page-title flex items-center gap-2"><i class="fas fa-clipboard-check text-[var(--ri-gold)]"></i> Panel de Evaluación</h1>
    <p id="pageDesc" class="ri-page-subtitle">Revisa y califica los exámenes de los participantes</p>
</div>

<div id="alertEval" class="alert ri-alert"></div>

<div id="sec-examenes" class="section-panel">
    <!-- Paneles de categoría + Lista de exámenes -->
    <div id="examListCard">
        <!-- Tabs de categorías -->
        <div id="categoryTabsContainer" class="flex gap-2.5 flex-wrap mb-4"></div>

        <div class="ri-card p-6 mb-6">
            <div class="ri-card-header flex justify-between items-center gap-4 flex-wrap">
                <span><i class="fas fa-list text-[var(--ri-accent-ink)] mr-1"></i> Exámenes Finalizados — <span id="activeCatLabel" class="text-[var(--ri-accent-ink)]">Todas las categorías</span></span>
                <div id="examsSummaryBadges" class="flex gap-1.5 flex-wrap"></div>
            </div>
            <div class="table-container w-full overflow-x-auto">
                <table class="ri-table">
                    <thead><tr><th>Alumno</th><th>Escuela</th><th>No. Control</th><th>Categoría</th><th>Puntaje</th><th>Fecha Envío</th><th>Progreso / Estado</th><th>Acción</th></tr></thead>
                    <tbody id="examsBody">
                        <tr><td colspan="8" class="loading"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
            <div id="examsPagination" class="flex justify-between items-center mt-5 pt-4 border-t border-[var(--ri-border)] flex-wrap gap-2.5">
                <div class="text-[13px] text-[var(--ri-text-muted)]" id="examsPaginationInfo">Mostrando 0-0 de 0 alumnos</div>
                <div class="flex gap-2" id="examsPaginationButtons"></div>
            </div>
        </div>
    </div>

    <!-- Detalle de examen -->
    <div id="examDetail" class="hidden">
        <button type="button" class="ri-btn ri-btn-outline mb-4 cursor-pointer" data-eval-accion="volver-lista">
            <i class="fas fa-arrow-left"></i> Volver a la lista
        </button>
        <div id="detailContent"></div>
    </div>
</div>

<!-- ============ SECCIÓN: ALUMNOS ============ -->
<div id="sec-alumnos" class="section-panel hidden">
    <!-- Tabs de categorías de alumno -->
    <div id="alumnosCategoryTabs" class="flex gap-2.5 flex-wrap mb-4"></div>

    <div class="ri-card p-6 mb-6">
        <div class="ri-card-header flex justify-between items-center gap-4 flex-wrap">
            <span><i class="fas fa-users text-[var(--ri-accent-ink)] mr-1"></i> Listado de Alumnos — <span id="alumnosActiveCatLabel" class="text-[var(--ri-accent-ink)]">Todos</span></span>
            <!-- Barra de búsqueda -->
            <div class="flex items-center gap-2 bg-[var(--ri-surface-subtle)] border border-[var(--ri-border)] rounded-xl px-3.5 py-1.5 min-w-[280px]">
                <i class="fas fa-search text-[var(--ri-icon-muted)]"></i>
                <input type="text" id="alumnosSearchInput" maxlength="120" class="ri-input border-none bg-transparent shadow-none w-full text-[13px]" placeholder="Buscar por nombre, escuela o No. Control...">
                <button type="button" data-eval-accion="limpiar-busqueda" id="clearSearchBtn" class="hidden bg-transparent border-none cursor-pointer text-[var(--ri-icon-muted)] hover:text-[var(--ri-icon-strong)]" aria-label="Limpiar búsqueda"><i class="fas fa-times"></i></button>
            </div>
        </div>
        <div class="table-container w-full overflow-x-auto">
            <table class="ri-table">
                <thead><tr><th>Alumno</th><th>Escuela</th><th>No. Control</th><th>Categoría</th><th>Acciones</th></tr></thead>
                <tbody id="alumnosBody">
                    <tr><td colspan="5" class="loading"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="alumnosPagination" class="flex justify-between items-center mt-5 pt-4 border-t border-[var(--ri-border)] flex-wrap gap-2.5">
            <div class="text-[13px] text-[var(--ri-text-muted)]" id="alumnosPaginationInfo">Mostrando 0-0 de 0 alumnos</div>
            <div class="flex gap-2" id="alumnosPaginationButtons"></div>
        </div>
    </div>
</div>

<!-- ============ SECCIÓN: MI RECONOCIMIENTO ============ -->
<div id="sec-reconocimiento" class="section-panel hidden">
    <div class="ri-card p-6 mb-6">
        <div class="ri-card-header flex justify-between items-center gap-4 flex-wrap">
            <span><i class="fas fa-medal text-[var(--ri-gold)] mr-1"></i> Mi Reconocimiento como Evaluador</span>
            <div class="hidden gap-2.5 flex-wrap" id="reconocimientoActions">
                <button type="button" class="ri-btn ri-btn-danger cursor-pointer" id="btnDownloadRec" data-eval-accion="descargar-rec">
                    <i class="fas fa-download"></i> Descargar PDF
                </button>
            </div>
        </div>
        <div id="reconocimientoPreviewContainer" class="min-h-[200px] flex items-center justify-center">
            <div class="text-center text-[var(--ri-text-muted)]">
                <i class="fas fa-spinner fa-spin text-2xl opacity-60"></i>
                <p class="mt-3 text-xs font-semibold">Cargando tu reconocimiento...</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal para ver imágenes de justificación -->
<div class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/75 backdrop-blur-xs" id="modalVerImagen" role="dialog" aria-modal="true" aria-labelledby="tituloModalVerImagen">
    <div class="ri-modal-shell w-full max-w-4xl max-h-[92vh] overflow-hidden flex flex-col">
        <div class="ri-modal-header">
            <div>
                <h3 id="tituloModalVerImagen" class="ri-modal-title">Evidencia fotográfica de justificación</h3>
                <p class="ri-modal-subtitle">Desarrollo y procedimiento adjuntado por el sustentante</p>
            </div>
            <button type="button" class="ri-modal-close" data-eval-accion="cerrar-imagen" aria-label="Cerrar imagen">
                <i class="fas fa-times text-xs"></i>
            </button>
        </div>
        <div class="p-4 sm:p-6 bg-slate-100 dark:bg-slate-950 flex-1 overflow-auto flex items-center justify-center">
            <img id="imagenCompletaSrc" src="" alt="Evidencia fotográfica de justificación" class="max-w-full max-h-[72vh] rounded-lg shadow-lg object-contain">
        </div>
        <div class="ri-modal-footer">
            <button type="button" class="ri-btn ri-btn-secondary text-xs cursor-pointer" data-eval-accion="cerrar-imagen">
                Cerrar
            </button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/modulos/evaluador.js') }}?v={{ filemtime(public_path('js/modulos/evaluador.js')) }}"></script>
@endsection
