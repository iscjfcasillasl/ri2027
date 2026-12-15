<?php

/*
|--------------------------------------------------------------------------
| Configuración del Portal Público — Reto Iguana ITNN (PLA-017)
|--------------------------------------------------------------------------
| Fuente única de los menús del encabezado, pie de página y enlaces
| externos. Las vistas (portal público y render hooks de Filament) leen
| esta configuración para evitar menús duplicados o divergentes.
|
| - 'ruta'   : nombre de ruta interna (se renderiza con wire:navigate).
| - 'patron' : patrón para request()->routeIs() que marca la opción activa.
| - 'url'    : enlace externo (target="_blank" rel="noopener noreferrer").
*/

return [

    'menu_principal' => [
        ['etiqueta' => 'Inicio',        'ruta' => 'inicio',              'patron' => 'inicio',              'icono' => 'fa-house'],
        ['etiqueta' => 'Convocatoria',  'ruta' => 'convocatoria',        'patron' => 'convocatoria',        'icono' => 'fa-scroll'],
        ['etiqueta' => 'Categorías',    'ruta' => 'categorias',          'patron' => 'categorias',          'icono' => 'fa-shapes'],
        ['etiqueta' => 'Cronograma',    'ruta' => 'cronograma',          'patron' => 'cronograma',          'icono' => 'fa-calendar-days'],
        ['etiqueta' => 'Premiación',    'ruta' => 'premiacion',          'patron' => 'premiacion',          'icono' => 'fa-trophy'],
        ['etiqueta' => 'Pre-Registro',  'ruta' => 'registro.aspirante',  'patron' => 'registro.*',          'icono' => 'fa-file-signature'],
    ],

    'menu_legal' => [
        ['etiqueta' => 'Aviso de Privacidad',  'ruta' => 'privacidad', 'patron' => 'privacidad', 'icono' => 'fa-user-shield'],
        ['etiqueta' => 'Términos de Uso',      'ruta' => 'terminos',   'patron' => 'terminos',   'icono' => 'fa-file-contract'],
        ['etiqueta' => 'Contacto y Ubicación', 'ruta' => 'contacto',   'patron' => 'contacto',   'icono' => 'fa-location-dot'],
    ],

    'enlaces_externos' => [
        ['etiqueta' => 'Portal TecNM',                'url' => 'https://www.tecnm.mx',                         'icono' => 'fa-building-columns'],
        ['etiqueta' => 'Plataforma de Transparencia', 'url' => 'https://www.plataformadetransparencia.org.mx', 'icono' => 'fa-scale-balanced'],
    ],

    // Identificador publicado en el póster oficial: @ITNNayaritOficial (validar URLs con Vinculación ITNN).
    'redes_sociales' => [
        ['etiqueta' => 'Facebook',  'url' => 'https://www.facebook.com/ITNNayaritOficial',  'icono' => 'fa-facebook-f'],
        ['etiqueta' => 'Instagram', 'url' => 'https://www.instagram.com/ITNNayaritOficial', 'icono' => 'fa-instagram'],
        ['etiqueta' => 'X',         'url' => 'https://x.com/ITNNayaritOficial',             'icono' => 'fa-x-twitter'],
        ['etiqueta' => 'YouTube',   'url' => 'https://www.youtube.com/@ITNNayaritOficial',  'icono' => 'fa-youtube'],
    ],

    'contacto' => [
        'dependencia' => 'Coordinación de Vinculación ITNN',
        'correo' => 'retoiguana@nortenayarit.tecnm.mx',
        'sitio' => 'https://retoiguana.nortenayarit.tecnm.mx',
        'domicilio' => 'Carretera Ruiz-San Pedro km 3.5, Ruiz, Nayarit, México.',
    ],

    'lema_institucional' => 'Ciencia, Tecnología e Innovación para el Desarrollo',
    'grito' => '¡Somos Iguanas, Somos Tec!',
];
