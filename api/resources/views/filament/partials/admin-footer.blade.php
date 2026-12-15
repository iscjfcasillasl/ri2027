@php
    $logoITNN = file_exists(public_path('images/logos/logo_itnn.png')) 
        ? 'images/logos/logo_itnn.png' 
        : 'img/logo_itnn.png';
@endphp

{{-- Pie de página institucional oficial para Paneles Administrativos.
     Sin `style` cromático: las clases .fi-admin-footer* viven en
     `filament/partials/theme-styles.blade.php` y usan tokens --ri-*. --}}
<footer class="fi-admin-footer">
    <div class="fi-admin-footer-inner">
        <div class="fi-admin-footer-left">
            <img src="{{ asset($logoITNN) }}" 
                 alt="Logo Oficial ITNN" 
                 width="22" 
                 height="22" 
                 class="fi-admin-footer-logo">
            <span class="fi-admin-footer-brand">ITNN</span>
            <span class="fi-admin-footer-sep">•</span>
            <span class="fi-admin-footer-inst">Instituto Tecnológico del Norte de Nayarit</span>
            <span class="fi-admin-footer-sep">•</span>
            <span class="fi-admin-footer-evento">Reto Iguana 2027</span>
        </div>
        <div class="fi-admin-footer-right">
            Plataforma Oficial de Convocatorias y Exámenes • Tecnológico Nacional de México
        </div>
    </div>
</footer>
