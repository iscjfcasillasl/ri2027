@extends('layouts.dashboard')
@section('title', 'Mi Examen')
@section('topbar-title', 'Mi Examen')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/modulos/examen.css') }}?v={{ filemtime(public_path('css/modulos/examen.css')) }}">
@endsection

@section('content')
<div id="alertExam" class="alert ri-alert"></div>

<!-- Estado: Sin examen disponible -->
<div id="noExam" class="ri-card card p-6 mb-6" style="text-align: center; display: none;">
    <i class="fas fa-clock" style="font-size: 48px; color: var(--ri-text-secondary); margin-bottom: 16px;"></i>
    <h2 style="margin-bottom: 8px;">Examen no disponible</h2>
    <p style="color: var(--ri-text-secondary);">El examen estará disponible en la fecha programada.</p>
</div>

<!-- Estado: Examen en curso -->
<div id="examContainer" style="display: none;">
    <!-- Wizard Header: Timer & Global Progress -->
    <div class="wizard-grid" style="display: grid; grid-template-columns: 200px 1fr; gap: 20px; margin-bottom: 25px;">
        <div class="timer-card">
            <span id="timer">00:00:00</span>
            <small>TIEMPO RESTANTE</small>
        </div>
        <div class="ri-card card p-6 mb-6" style="padding: 15px 25px; display: flex; flex-direction: column; justify-content: center;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-weight: 800; font-size: 11px; color: var(--ri-text-secondary);">
                <span>PROGRESO GENERAL DEL EXAMEN</span>
                <span id="progressText">0%</span>
            </div>
            <div style="height: 10px; background: var(--ri-border); border-radius: 5px; overflow: hidden;">
                <div id="progressBar" style="height: 100%; width: 0%; background: var(--ri-accent); transition: width 0.4s ease;"></div>
            </div>
        </div>
    </div>

    <!-- Category Tabs -->
    <div class="wizard-steps" id="catTabs"></div>

    <form id="examForm" onsubmit="enviarExamen(event)">
        <!-- Question Card with Internal Navigation -->
        <div class="question-view-card">
            <div id="questionContent"></div>
            
            <!-- Navigation Inside the Panel -->
            <div class="nav-panel">
                <button type="button" class="ri-btn ri-btn-outline" id="btnPrev" onclick="moveQ(-1)">
                    <i class="fas fa-chevron-left"></i> Anterior
                </button>
                <div class="step-indicator">
                    Pregunta <span id="currentQNum">1</span> de <span id="totalQNum">0</span>
                </div>
                <button type="button" class="ri-btn ri-btn-primary" id="btnNext" onclick="moveQ(1)">
                    Siguiente <i class="fas fa-chevron-right"></i>
                </button>
                <button type="submit" class="ri-btn ri-btn-primary" id="btnFinalizar" style="display: none;">
                    <i class="fas fa-check-double"></i> FINALIZAR EXAMEN
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Estado: Examen completado y resultados -->
<div id="examDone" class="ri-card card p-6 mb-6" style="display: none; padding: 40px;">
    <div style="text-align: center; margin-bottom: 40px;">
        <i class="fas fa-check-circle" style="font-size: 60px; color: var(--ri-accent); margin-bottom: 15px;"></i>
        <h2 style="margin-bottom: 5px;">Examen Finalizado</h2>
        <p style="color: var(--ri-text-secondary);">Aquí puedes consultar el resumen de tus respuestas.</p>
    </div>

    <div id="resultsList">
        <!-- Se cargarán las respuestas calificadas -->
    </div>

    <div style="text-align: center; margin-top: 30px;">
        <button type="button" class="ri-btn ri-btn-primary" id="btnRefreshExamResults" style="padding: 12px 40px;">Actualizar Resultados</button>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/modulos/examen.js') }}?v={{ filemtime(public_path('js/modulos/examen.js')) }}"></script>
@endsection
