@php
    $usuario = auth()->user();
    $esPlantelNms = false;
    $urlLogoPlantel = null;
    $disenoSrv = app(\App\Services\PlantillaDisenoService::class);
    $perfilItnn = app(\App\Services\PerfilInstitucionalService::class)->obtenerPerfil();

    if ($usuario) {
        $cveInstitucion = $usuario->cve_institucion ?? $usuario->clave_plantel ?? null;
        if (!empty($cveInstitucion) && $cveInstitucion !== \App\Services\PerfilInstitucionalService::CLAVE_PLANTEL_ITNN && $cveInstitucion !== 'ITNN') {
            $esPlantelNms = true;
            $cfg = \Illuminate\Support\Facades\DB::table('vw_planteles_configuracion_detalle')
                ->where('clave_plantel', $cveInstitucion)
                ->first();
            $rutaLogoPlantel = $cfg->ruta_logo_institucional ?? $cfg->ruta_logotipo ?? null;
            if (!empty($rutaLogoPlantel)) {
                $urlLogoPlantel = $disenoSrv->resolverUrlPublica((string) $rutaLogoPlantel, 'images/logos/logo_itnn.png');
            }
        }
    }

    $urlLogoITNN = $disenoSrv->resolverUrlPublica(
        (string) ($perfilItnn?->ruta_logo_principal ?? ''),
        file_exists(public_path('images/logos/logo_itnn.png')) ? 'images/logos/logo_itnn.png' : 'img/logo_itnn.png'
    );

    $urlLogoRetoIguana = $disenoSrv->resolverUrlPublica(
        (string) ($perfilItnn?->ruta_logo_secundario ?? ''),
        file_exists(public_path('images/logos/logo-reto-iguana.png')) ? 'images/logos/logo-reto-iguana.png' : 'img/logo_reto_iguana_oficial.png'
    );
@endphp

{{-- Logotipos Oficiales Equilibrados en el Header / Topbar (SPEC-019: resolución dinámica desde BD) --}}
<div class="fi-topbar-header-brand flex items-center gap-3 py-1 select-none">
    @if($esPlantelNms && !empty($urlLogoPlantel))
        <!-- Logo Propio del Plantel de Nivel Medio Superior Participante -->
        <img src="{{ $urlLogoPlantel }}"
             alt="Logo Plantel"
             width="44"
             height="44"
             class="h-10 w-auto object-contain">
    @else
        <!-- 1. Logo Oficial ITNN (Sede Anfitriona / Vista General — Solo Escudo Oficial) -->
        <img src="{{ $urlLogoITNN }}"
             alt="Logo Oficial ITNN"
             width="44"
             height="44"
             class="h-10 w-auto object-contain">
    @endif

    <!-- Separador vertical sutil -->
    <div class="fi-topbar-brand-divider" aria-hidden="true"></div>

    <!-- 2. Logo Oficial Reto Iguana (Emblema Oficial de la Olimpiada) -->
    <img src="{{ $urlLogoRetoIguana }}"
         alt="Logo Reto Iguana"
         width="56"
         height="44"
         class="h-10 w-auto object-contain"
         style="height: 38px; width: auto; max-width: 58px; object-fit: contain;">
</div>
