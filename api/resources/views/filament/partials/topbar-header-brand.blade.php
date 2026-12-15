@php
    $usuario = auth()->user();
    $esPlantelNms = false;
    $rutaLogoPlantel = null;

    if ($usuario) {
        $cveInstitucion = $usuario->cve_institucion ?? $usuario->clave_plantel ?? null;
        if (!empty($cveInstitucion) && $cveInstitucion !== '18DIT0002Z' && $cveInstitucion !== 'ITNN') {
            $esPlantelNms = true;
            $cfg = \Illuminate\Support\Facades\DB::table('planteles_configuracion')
                ->where('clave_plantel', $cveInstitucion)
                ->first();
            $rutaLogoPlantel = $cfg->ruta_logo_institucional ?? $cfg->ruta_logotipo ?? null;
        }
    }

    $logoITNN = file_exists(public_path('images/logos/logo_itnn.png')) 
        ? 'images/logos/logo_itnn.png' 
        : 'img/logo_itnn.png';

    $logoRetoIguana = file_exists(public_path('images/logos/logo-reto-iguana.png')) 
        ? 'images/logos/logo-reto-iguana.png' 
        : 'img/logo_reto_iguana_oficial.png';
@endphp

{{-- Logotipos Oficiales Equilibrados en el Header / Topbar (Únicamente los 2 Logotipos sin texto lateral) --}}
<div class="fi-topbar-header-brand flex items-center gap-3 py-1 select-none">
    @if($esPlantelNms && !empty($rutaLogoPlantel))
        <!-- Logo Propio del Plantel de Nivel Medio Superior Participante -->
        <img src="{{ asset('storage/' . $rutaLogoPlantel) }}"
             alt="Logo Plantel"
             width="44"
             height="44"
             class="h-10 w-auto object-contain"
             style="height: 38px; width: auto; max-width: 50px; object-fit: contain;">
    @else
        <!-- 1. Logo Oficial ITNN (Sede Anfitriona / Vista General — Solo Escudo Oficial) -->
        <img src="{{ asset($logoITNN) }}"
             alt="Logo Oficial ITNN"
             width="44"
             height="44"
             class="h-10 w-auto object-contain"
             style="height: 38px; width: 38px; min-width: 38px; object-fit: contain;">
    @endif

    <!-- Separador vertical sutil -->
    <div class="fi-topbar-brand-divider" aria-hidden="true"></div>

    <!-- 2. Logo Oficial Reto Iguana (Emblema Oficial de la Olimpiada) -->
    <img src="{{ asset($logoRetoIguana) }}"
         alt="Logo Reto Iguana"
         width="56"
         height="44"
         class="h-10 w-auto object-contain"
         style="height: 38px; width: auto; max-width: 58px; object-fit: contain;">
</div>
