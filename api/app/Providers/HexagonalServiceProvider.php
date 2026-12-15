<?php

namespace App\Providers;

use App\Application\Ports\Outbound\CatalogRepositoryPort;
use App\Application\Ports\Outbound\PlantelRepositoryPort;
use App\Application\Ports\Outbound\SecurityContextPort;
use App\Application\Ports\Outbound\SecurityRepositoryPort;
use App\Infrastructure\Adapters\Inbound\Livewire\Planteles\PlantelDirectoryComponent;
use App\Infrastructure\Adapters\Outbound\Persistence\StoredProcedureCatalogRepository;
use App\Infrastructure\Adapters\Outbound\Persistence\StoredProcedurePlantelRepository;
use App\Infrastructure\Adapters\Outbound\Persistence\StoredProcedureSecurityRepository;
use App\Infrastructure\Adapters\Outbound\Security\LaravelSecurityContext;
use App\Infrastructure\Adapters\Outbound\Security\LaravelSessionUserAdapter;
use App\Infrastructure\Adapters\Outbound\Security\StoredProcedureUserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class HexagonalServiceProvider extends ServiceProvider
{
    /**
     * Registro de Puertos y Adaptadores en el contenedor de dependencias.
     */
    public function register(): void
    {
        $this->app->singleton(SecurityRepositoryPort::class, StoredProcedureSecurityRepository::class);
        $this->app->singleton(SecurityContextPort::class, LaravelSecurityContext::class);
        $this->app->singleton(CatalogRepositoryPort::class, StoredProcedureCatalogRepository::class);
        $this->app->singleton(PlantelRepositoryPort::class, StoredProcedurePlantelRepository::class);
        $this->app->singleton(\App\Application\Ports\Outbound\AspiranteRepositoryPort::class, \App\Infrastructure\Adapters\Outbound\Persistence\StoredProcedureAspiranteRepository::class);
        $this->app->singleton(\App\Application\Ports\Outbound\ExamenRepositoryPort::class, \App\Infrastructure\Adapters\Outbound\Persistence\StoredProcedureExamenRepository::class);
    }

    /**
     * Configuración del UserProvider SP, Gate RBAC y autodescubrimiento Livewire.
     */
    public function boot(): void
    {
        // 1. Registro del UserProvider sp_hexagonal para autenticación sin Eloquent
        Auth::provider('sp_hexagonal', function ($app, array $config) {
            return new StoredProcedureUserProvider(
                $app->make(SecurityRepositoryPort::class)
            );
        });

        // 2. Conectar Gate::before al AuthenticatedPrincipal
        Gate::before(function ($user, string $ability) {
            if ($user instanceof LaravelSessionUserAdapter) {
                return $user->getPrincipal()->hasPermission($ability) ? true : null;
            }
            return null;
        });

        // 3. Registro de componentes Livewire hexagonales
        if (class_exists(Livewire::class)) {
            Livewire::component('planteles.plantel-directory', PlantelDirectoryComponent::class);
        }
    }
}
