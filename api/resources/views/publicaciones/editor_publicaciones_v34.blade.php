<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Editor de Publicaciones y Mensajería Institucional · Reto Iguana ITNN</title>
    <link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">
    <link rel="stylesheet" href="{{ asset('css/publicaciones-v34.css') }}">
</head>
<body class="pub-body">
    <header class="pub-header">
        <div class="pub-header-left">
            <a href="{{ $volverDashboardUrl }}" class="pub-back-link">
                <span>← Volver al Panel</span>
            </a>
            <div class="pub-title-group">
                <h1>Publicaciones, Plantillas Combo y Mensajería Privada</h1>
                <p>Reto Iguana · Instituto Tecnológico del Norte de Nayarit</p>
            </div>
        </div>
        <div>
            <button type="button" class="pub-btn pub-btn-secondary" data-pub-action="refresh">Actualizar listado</button>
        </div>
    </header>

    <nav class="pub-tabs" role="tablist" aria-label="Secciones del módulo de publicaciones">
        @if($esGestion)
            <button type="button" role="tab" aria-selected="true" class="pub-tab-btn is-active" data-pub-tab="editor">
                Editor de Comunicado / Combo
            </button>
        @endif
        <button type="button" role="tab" aria-selected="{{ $esGestion ? 'false' : 'true' }}" class="pub-tab-btn {{ $esGestion ? '' : 'is-active' }}" data-pub-tab="listado">
            {{ $esGestion ? 'Gestión Editorial' : 'Avisos y Comunicados' }}
        </button>
        @if($esGestion)
            <button type="button" role="tab" aria-selected="false" class="pub-tab-btn" data-pub-tab="outbox">
                Bandeja de Salida (Correo Institucional)
            </button>
        @endif
    </nav>

    <main class="pub-main">
        <div id="pubStatusBar" class="pub-status-bar is-hidden" role="status" aria-live="polite"></div>

        @if($esGestion)
            <section class="pub-panel is-active" data-pub-panel="editor">
                <div class="pub-grid-2">
                    <div class="pub-card">
                        <h2>Redacción y Segmentación de Audiencia</h2>

                        <div class="pub-field-grid">
                            <div class="pub-field">
                                <label for="pubTipo">Tipo de publicación</label>
                                <select id="pubTipo" class="pub-select"></select>
                            </div>
                            <div class="pub-field">
                                <label for="pubCombo">Plantilla Combo institucional</label>
                                <select id="pubCombo" class="pub-select"></select>
                            </div>
                            <div class="pub-field">
                                <label for="pubAudiencia">Audiencia destino</label>
                                <select id="pubAudiencia" class="pub-select"></select>
                            </div>
                        </div>

                        <div class="pub-checks">
                            <label class="pub-check-label">
                                <input type="checkbox" id="pubMostrarLanding">
                                <span>Mostrar en portada principal (solo audiencia pública)</span>
                            </label>
                            <label class="pub-check-label">
                                <input type="checkbox" id="pubEnviarCorreo">
                                <span>Enviar correo institucional en formato Combo</span>
                            </label>
                        </div>

                        <div class="pub-field">
                            <label for="pubTitulo">Título oficial</label>
                            <input type="text" id="pubTitulo" class="pub-input" maxlength="220" placeholder="Ej. Calendario oficial Fase 1 — Reto Iguana 2027">
                        </div>

                        <div class="pub-field">
                            <label for="pubSubtitulo">Subtítulo (opcional)</label>
                            <input type="text" id="pubSubtitulo" class="pub-input" maxlength="260" placeholder="Ej. Indicaciones para docentes asesores y estudiantes">
                        </div>

                        <div class="pub-field">
                            <label for="pubResumen">Resumen corto para tarjeta y correo</label>
                            <textarea id="pubResumen" class="pub-textarea" maxlength="400" placeholder="Resumen breve visible en tarjetas y notificación..."></textarea>
                        </div>

                        <div class="pub-field">
                            <label for="pubParrafo">Cuerpo principal del comunicado</label>
                            <textarea id="pubParrafo" class="pub-textarea" placeholder="Redacta el mensaje institucional..."></textarea>
                        </div>

                        <div class="pub-field-grid">
                            <div class="pub-field">
                                <label for="pubCtaTexto">Texto de botón de acción (opcional)</label>
                                <input type="text" id="pubCtaTexto" class="pub-input" maxlength="80" placeholder="Ej. Consultar calendario">
                            </div>
                            <div class="pub-field">
                                <label for="pubCtaUrl">Enlace de botón de acción (opcional)</label>
                                <input type="text" id="pubCtaUrl" class="pub-input" maxlength="240" placeholder="https://retoiguana.itnn.edu.mx/dashboard">
                            </div>
                        </div>

                        <div class="pub-field">
                            <label>Objetivos específicos de audiencia (Plantel, Subsistema o Usuario)</label>
                            <div class="pub-field-grid">
                                <select id="pubObjetivoTipo" class="pub-select" aria-label="Tipo de objetivo"></select>
                                <input type="text" id="pubObjetivoClave" class="pub-input" maxlength="50" placeholder="Clave de plantel, subsistema o identificador">
                                <button type="button" class="pub-btn pub-btn-secondary" data-pub-action="add-objetivo">Agregar objetivo</button>
                            </div>
                            <div id="pubObjetivosList" class="pub-chip-list"></div>
                        </div>

                        <div class="pub-field">
                            <label for="pubCorreosManuales">Correos adicionales para envío al publicar (separados por coma)</label>
                            <input type="text" id="pubCorreosManuales" class="pub-input" placeholder="correo1@itnn.edu.mx, correo2@ems.edu.mx">
                        </div>

                        <div class="pub-actions">
                            <button type="button" class="pub-btn pub-btn-primary" data-pub-action="save-draft">Guardar borrador</button>
                        </div>
                    </div>

                    <div class="pub-card">
                        <h2>Vista Previa Institucional (Web + Correo + Aviso)</h2>
                        <div class="pub-preview-frame">
                            <div class="pub-preview-banner">
                                <div id="previewKicker" class="pub-preview-kicker">COMUNICADO_ACADEMICO · Audiencia: TODOS_PUBLICO</div>
                                <h3 id="previewTitulo">Título del comunicado institucional</h3>
                                <div id="previewSubtitulo"></div>
                            </div>
                            <div id="previewCuerpo" class="pub-preview-body">
                                <p>La vista previa refleja en tiempo real el contenido del comunicado con identidad institucional bloqueada.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        <section class="pub-panel {{ $esGestion ? '' : 'is-active' }}" data-pub-panel="listado">
            <div class="pub-card">
                <h2>{{ $esGestion ? 'Listado de Publicaciones y Gobernanza Editorial' : 'Comunicados y Avisos Dirigidos a tu Perfil' }}</h2>
                <table class="pub-table">
                    <thead>
                        <tr>
                            <th>Título</th>
                            <th>Tipo</th>
                            <th>Audiencia</th>
                            <th>Estado</th>
                            <th>Difusión</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="pubTablaBody"></tbody>
                </table>
            </div>
        </section>

        @if($esGestion)
            <section class="pub-panel" data-pub-panel="outbox">
                <div class="pub-card">
                    <h2>Bandeja de Salida de Correos Institucionales</h2>
                    <table class="pub-table">
                        <thead>
                            <tr>
                                <th>Tipo de evento</th>
                                <th>Destinatario</th>
                                <th>Asunto</th>
                                <th>Estado</th>
                                <th>Fecha de registro</th>
                            </tr>
                        </thead>
                        <tbody id="pubOutboxBody"></tbody>
                    </table>
                </div>
            </section>
        @endif
    </main>

    <script type="application/json" id="pubV34Bootstrap">@json($bootstrap)</script>
    <script type="module" src="{{ asset('js/modulos/publicaciones-v34.js') }}"></script>
</body>
</html>
