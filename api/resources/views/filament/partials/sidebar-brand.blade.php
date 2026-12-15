@php
    $logoITNN = file_exists(public_path('images/logos/logo_itnn.png')) 
        ? 'images/logos/logo_itnn.png' 
        : 'img/logo_itnn.png';

    $logoRetoIguana = file_exists(public_path('images/logos/logo-reto-iguana.png')) 
        ? 'images/logos/logo-reto-iguana.png' 
        : 'img/logo_reto_iguana_oficial.png';
@endphp

<div class="fi-sidebar-brand-wrapper" style="display: none !important;">
    <!-- 1. Logotipo Oficial ITNN (Emblema Escudo 1:1 docs/logo_itnn.png) -->
    <img src="{{ asset($logoITNN) }}"
         alt="Logo Oficial ITNN"
         width="34"
         height="34"
         style="height: 34px !important; width: 34px !important; object-fit: contain !important;">

    <!-- 2. Logotipo Oficial Reto Iguana (Emblema 1:1) -->
    <img src="{{ asset($logoRetoIguana) }}"
         alt="Logo Reto Iguana"
         width="34"
         height="34"
         style="height: 34px !important; width: 34px !important; object-fit: contain !important;">

    <!-- 3. Rótulo Institucional -->
    <div>
        <span>ITNN</span>
        <span>Reto Iguana</span>
    </div>
</div>
