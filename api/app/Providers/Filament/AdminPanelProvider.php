<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Reto Iguana ITNN - Administración')
            ->login()
            ->darkMode(false)

            // 1. PALETA ALINEADA A LOS TOKENS --ri-* (PLA-041 / docs/sistema-diseno-visual.md)
            ->colors([
                'primary' => Color::hex('#11244d'), // --ri-primary     (azul marino institucional)
                'success' => Color::hex('#0f766e'), // --ri-accent      (verde institucional)
                'warning' => Color::hex('#f59e0b'), // --ri-amber       (ámbar de estado)
                'danger'  => Color::hex('#9d2449'), // --ri-danger      (guinda institucional)
                'info'    => Color::hex('#1f5cad'), // --ri-info        (azul analítico)
                'gray'    => Color::Slate,          // Gris pizarra de alto contraste
            ])

            // 2. NAVEGACIÓN 100% ASÍNCRONA (SPA) Y ANCHO COMPLETO (100% FULL WIDTH)
            ->spa()
            ->maxContentWidth(Width::Full)

            // 3. SIDEBAR COLAPSABLE EN MINI-BARRA LATERAL DE ÍCONOS
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('16.5rem')
            ->collapsedSidebarWidth('4.5rem')

            // 4. LOGOTIPO INSTITUCIONAL (UBICADO EN EL HEADER)
            ->brandLogo(fn () => view('filament.partials.topbar-header-brand'))
            ->brandLogoHeight('2.5rem')

            // 6. INYECTAR EL BOTÓN COLAPSADOR FLOTANTE JUSTO A LA MITAD VERTICAL DEL SIDEBAR
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn (): string => Blade::render('@include("filament.partials.sidebar-mid-toggle")')
            )

            // 7. INDICADOR DE PERFIL Y ADSCRIPCIÓN JUNTO AL MENÚ DE USUARIO DERECHO
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => Blade::render('@include("filament.partials.user-role-badge")')
            )

            // 8. HOJA ÚNICA DEL SISTEMA DE DISEÑO: tokens + tema institucional (PLA-041).
            //    HEAD_START la carga ANTES de los estilos de Filament y de theme-styles.
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): string => Blade::render('<link rel="stylesheet" href="{{ asset(\'css/theme-default.css\') }}">')
            )

            // 9. ESTILOS Y FORMATOS INSTITUCIONALES DEL PANEL (sólo variables --ri-*)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('@include("filament.partials.theme-styles")')
            )

            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\\Filament\\Admin\\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
