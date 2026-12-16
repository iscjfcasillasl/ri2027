<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Editor de Publicaciones y Mensajería Institucional · Reto Iguana ITNN</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.estilos-paleta-convocatoria')
    <link rel="stylesheet" href="{{ asset('css/publicaciones-v34.css') }}?v={{ file_exists(public_path('css/publicaciones-v34.css')) ? filemtime(public_path('css/publicaciones-v34.css')) : '1' }}">
    <script src="{{ asset('js/core/theme-boot.js') }}"></script>
    <script src="{{ asset('js/core/ri-image-dropzone.js') }}" defer></script>
    <script src="{{ asset('js/core/ri-form-guard.js') }}" defer></script>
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
    </header>

    <main class="pub-main">
        @include('dashboard.modulos.seccion_publicaciones_combo', [
            'user' => $user,
            'esGestion' => $esGestion,
            'bootstrap' => $bootstrap,
        ])
    </main>

    <script type="module" src="{{ asset('js/modulos/publicaciones-v34.js') }}?v={{ file_exists(public_path('js/modulos/publicaciones-v34.js')) ? filemtime(public_path('js/modulos/publicaciones-v34.js')) : '1' }}"></script>
</body>
</html>
