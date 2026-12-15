<?php

namespace App\Providers;

use App\Models\Convocatoria;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            \App\Domains\Reconocimientos\Contracts\PerfilInstitucionalProvider::class,
            \App\Domains\Reconocimientos\Adapters\RetoIguanaPerfilAdapter::class
        );
        $this->app->singleton(
            \App\Domains\Reconocimientos\Contracts\PlantelHistoricoResolver::class,
            \App\Domains\Reconocimientos\Adapters\RetoIguanaPlantelHistoricoAdapter::class
        );
        $this->app->singleton(
            \App\Domains\Reconocimientos\Contracts\DestinatariosElegiblesProvider::class,
            \App\Domains\Reconocimientos\Adapters\RetoIguanaElegibilidadAdapter::class
        );
        $this->app->singleton(
            \App\Domains\Reconocimientos\Contracts\RepositorioDocumentalBridge::class,
            \App\Domains\Reconocimientos\Adapters\RetoIguanaDocumentosBridgeAdapter::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Control de tasa distribuido para resiliencia a 1,000+ usuarios concurrentes y anti-abuso (PLA-116)
        RateLimiter::for('login-plataforma', function (Request $request) {
            $identificador = Str::lower(trim((string) (
                $request->input('identificador')
                ?? $request->input('email')
                ?? $request->input('correo_acceso')
                ?? $request->input('curp')
                ?? 'anon'
            )));

            return Limit::perMinute(15)
                ->by(($request->ip() ?? '0.0.0.0') . '|' . $identificador)
                ->response(function (Request $req, array $headers) {
                    $mensaje = 'Demasiados intentos de acceso. Por seguridad, espera unos segundos antes de volver a intentarlo.';
                    if ($req->expectsJson() || $req->is('api/*')) {
                        return response()->json(['success' => false, 'message' => $mensaje], 429, $headers);
                    }
                    return back()->withInput($req->except('password'))->with('error_login', $mensaje);
                });
        });

        RateLimiter::for('api-examen', function (Request $request) {
            $clave = (string) ($request->user()?->curp ?? $request->ip() ?? '0.0.0.0');
            return Limit::perMinute(240)->by('examen|' . $clave);
        });

        // Rate-limiter compuesto por identificador + plantel para pruebas NAT escolar 1,090 VUs (ING-01)
        RateLimiter::for('sandbox-nat-login', function (Request $request) {
            $identificador = Str::lower(trim((string) (
                $request->input('email')
                ?? $request->input('correo_acceso')
                ?? $request->input('curp')
                ?? 'anon'
            )));
            $plantel = Str::upper(trim((string) $request->input('clave_plantel', 'NAT')));

            return Limit::perMinute(30)->by("sandbox-login|{$identificador}|{$plantel}");
        });

        RateLimiter::for('mision-telemetria', function (Request $request) {
            $clave = (string) ($request->user()?->curp ?? $request->input('codigo_sesion') ?? $request->ip() ?? '0.0.0.0');
            return Limit::perMinute(180)->by('mision|' . $clave);
        });

        RateLimiter::for('registro-aspirante', function (Request $request) {
            return Limit::perMinute(30)->by('registro|' . ($request->ip() ?? '0.0.0.0'));
        });

        // Invalidar caché institucional al guardar o eliminar una convocatoria vía Eloquent
        Convocatoria::saved(function () {
            Cache::forget('portal:convocatoria_activa_v1');
            Cache::forget('portal_inicio_ejes_v1');
            Cache::forget('portal_planteles_validados_v1');
        });
        Convocatoria::deleted(function () {
            Cache::forget('portal:convocatoria_activa_v1');
            Cache::forget('portal_inicio_ejes_v1');
            Cache::forget('portal_planteles_validados_v1');
        });

        // Limpiar token_sesion_activa ante cualquier cierre de sesión (incluyendo Filament /admin/logout)
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function ($event): void {
            if ($event->user instanceof \App\Models\User) {
                try {
                    app(\App\Services\AutenticacionSesionUnicaService::class)->cerrarSesionDefinitiva($event->user);
                } catch (\Throwable) {}
            }
        });

        // Registro global de Gates RBAC Institucionales (Sección 6 Prompt Maestro RBAC)
        \Illuminate\Support\Facades\Gate::before(function ($user, string $ability) {
            if (! $user instanceof \App\Models\User) {
                return null;
            }

            if (str_contains($ability, '.')) {
                return app(\App\Services\Rbac\RbacAutorizacionService::class)->tienePermiso($user, $ability);
            }

            return null;
        });

        // Compartir la convocatoria activa e identidad institucional en todas las vistas con memoización por request (PLA-144)
        View::composer('*', function ($view) {
            static $memoRequestId = null;
            static $memoShared = null;

            $req = app()->runningInConsole() ? null : request();
            $reqId = $req ? spl_object_id($req) : 0;

            if ($memoShared === null || $memoRequestId !== $reqId) {
                $convocatoria = Cache::remember('portal:convocatoria_activa_v1', 120, function () {
                    try {
                        return Convocatoria::where('activo', true)
                            ->orderByDesc('anio')
                            ->first();
                    } catch (\Throwable) {
                        return null;
                    }
                });

                $identidadService = app(\App\Services\IdentidadInstitucionalService::class);
                try {
                    $identidadPublica = app(\App\Services\PerfilInstitucionalService::class)->obtenerIdentidadPublicaCompleta();
                } catch (\Throwable) {
                    $identidadPublica = [
                        'perfil'              => null,
                        'telefonos'           => collect(),
                        'redes'               => collect(),
                        'recursos'            => collect(),
                        'historialDirectores' => collect(),
                    ];
                }

                // Registro atómico de visita solo en navegación HTML GET de documento completo
                if (
                    $req !== null
                    && $req->isMethod('GET')
                    && ! $req->ajax()
                    && ! $req->expectsJson()
                    && ! $req->hasHeader('X-Livewire')
                    && session()
                    && ! session()->has('retoiguana_visita_registrada')
                ) {
                    try {
                        \App\Services\VisitasPortalService::registrarVisita($req);
                    } catch (\Throwable) {
                        // Evitar interrupción ante eventualidades
                    }
                }

                $memoRequestId = $reqId;
                $memoShared = [
                    'convocatoriaActiva' => $convocatoria,
                    'identidadITNN' => $identidadService?->itnn(),
                    'identidadRetoIguana' => $identidadService?->retoIguana(),
                    'identidadInstitucional' => $identidadService,
                    'identidadPublica' => $identidadPublica,
                    'totalVisitasPortal' => \App\Services\VisitasPortalService::obtenerTotalVisitas(),
                ];
            }

            $view->with($memoShared);
        });
    }
}
