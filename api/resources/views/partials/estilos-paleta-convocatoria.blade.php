@php
    /**
     * Paleta dinámica de la convocatoria activa · PLA-041
     *
     * Regla normativa (docs/sistema-diseno-visual.md §3):
     *  - Sólo se sobreescriben acentos: --ri-primary, --ri-primary-light,
     *    --ri-accent, --ri-accent-hover, --ri-gold y --ri-amber.
     *  - NUNCA se tocan --ri-header-* ni --ri-sidebar-*: los esquemas
     *    claro/oscuro del shell quedan garantizados por tokens.css.
     *  - Si la convocatoria no define un color, no se emite la variable y el
     *    token canónico permanece intacto (sin hexadecimales de respaldo).
     *
     * Los alias heredados (--primary, --primary-light, --accent, --warning,
     * --color-*, --radius-*, --shadow-*) se conservan como puente de
     * compatibilidad para las vistas previas a PLA-041; apuntan a los tokens
     * --ri-* y desaparecerán cuando concluya la homogeneización.
     */
    try {
        $paletaColores = $paletaColores ?? \App\Models\PerfilColorConvocatoria::obtenerPerfilActivo();
    } catch (\Throwable $e) {
        $paletaColores = \App\Models\PerfilColorConvocatoria::paletaRespaldoOficial();
    }

    $rutaThemeDefault = file_exists(public_path('css/theme-default.css'))
        ? asset('css/theme-default.css') . '?v=' . filemtime(public_path('css/theme-default.css'))
        : asset('css/theme-default.css');
@endphp
<!-- Plantilla Modular Base Predeterminada (theme-default.css) -->
<link rel="stylesheet" href="{{ $rutaThemeDefault }}" id="link-tema-default-activo">

<style id="estilos-paleta-convocatoria-dinamica" @if(!empty($cspNonce)) nonce="{{ $cspNonce }}" @endif>
    :root {
        /* ---- Acentos dinámicos de la Convocatoria Activa (única vía permitida) ---- */
        @if(!empty($paletaColores?->color_primario))
            --ri-primary: {{ $paletaColores->color_primario }};
        @endif
        @if(!empty($paletaColores?->color_secundario))
            --ri-primary-light: {{ $paletaColores->color_secundario }};
        @endif
        @if(!empty($paletaColores?->color_acento))
            --ri-accent: {{ $paletaColores->color_acento }};
        @endif
        @if(!empty($paletaColores?->color_acento_hover))
            --ri-accent-hover: {{ $paletaColores->color_acento_hover }};
        @endif
        @if(!empty($paletaColores?->color_resalte))
            --ri-gold: {{ $paletaColores->color_resalte }};
        @endif

        /* ---- Alias heredados: apuntan a los tokens --ri-* ---- */
        --primary: {{ $paletaColores?->color_primario ?: 'var(--ri-primary)' }};
        --primary-light: {{ $paletaColores?->color_secundario ?: 'var(--ri-primary-light)' }};
        --accent: {{ $paletaColores?->color_acento ?: 'var(--ri-accent)' }};
        --accent-hover: {{ $paletaColores?->color_acento_hover ?: 'var(--ri-accent-hover)' }};
        --warning: {{ $paletaColores?->color_resalte ?: 'var(--ri-amber)' }};

        /* Variables semánticas universales de la Convocatoria Activa */
        --color-primario: {{ $paletaColores?->color_primario ?: 'var(--ri-primary)' }};
        --color-secundario: {{ $paletaColores?->color_secundario ?: 'var(--ri-primary-light)' }};
        --color-acento: {{ $paletaColores?->color_acento ?: 'var(--ri-accent)' }};
        --color-acento-hover: {{ $paletaColores?->color_acento_hover ?: 'var(--ri-accent-hover)' }};
        --color-resalte: {{ $paletaColores?->color_resalte ?: 'var(--ri-amber)' }};
        --color-fondo: {{ $paletaColores?->color_fondo ?: 'var(--ri-canvas)' }};
        --color-superficie: {{ $paletaColores?->color_superficie ?: 'var(--ri-surface)' }};
        --color-texto: {{ $paletaColores?->color_texto ?: 'var(--ri-text)' }};
        --color-sidebar: {{ $paletaColores?->color_sidebar ?: 'var(--ri-sidebar-bg)' }};

        /* Curvas suaves y sombras difusas estándar (12px a 16px) */
        --radius-card: 16px;
        --radius-button: 12px;
        --radius-input: 12px;
        --shadow-natural: 0 4px 20px rgba(0, 0, 0, 0.04);
        --shadow-floating: 0 10px 25px -5px rgba(0, 0, 0, 0.04);
    }

    /* Modo oscuro: sólo sombras; los colores de superficie y navegación
       provienen de los tokens canónicos (claro/oscuro) de tokens.css. */
    html.dark {
        --shadow-natural: 0 4px 20px rgba(0, 0, 0, 0.28);
        --shadow-floating: 0 10px 25px -5px rgba(0, 0, 0, 0.35);
    }
</style>
