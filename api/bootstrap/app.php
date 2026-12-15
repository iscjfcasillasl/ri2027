<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'rbac.permiso' => \App\Http\Middleware\RbacPermissionMiddleware::class,
            'sesion.unica' => \App\Http\Middleware\VerificarSesionUnica::class,
            'sandbox.aislado' => \App\Http\Middleware\BloquearEscrituraSandboxMiddleware::class,
            'jwt.norevocado' => \App\Http\Middleware\VerificarJwtNoRevocadoMiddleware::class,
        ]);

        $middleware->prependToGroup('api', \App\Http\Middleware\VerificarJwtNoRevocadoMiddleware::class);
        $middleware->appendToGroup('api', [
            \App\Http\Middleware\BloquearEscrituraSandboxMiddleware::class,
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
        ]);
        $middleware->prependToGroup('web', \App\Http\Middleware\VerificarJwtNoRevocadoMiddleware::class);

        $middleware->appendToGroup('web', [
            \App\Http\Middleware\BloquearEscrituraSandboxMiddleware::class,
            \App\Http\Middleware\NoCacheAuthMiddleware::class,
            \App\Http\Middleware\VerificarSesionUnica::class,
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            // No interferir con validaciones estándar de Laravel
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return null;
            }

            // Manejo robusto de expiración CSRF (HTTP 419) sin pantalla de error cruda (PLA-097)
            $esErrorCsrf = $e instanceof \Illuminate\Session\TokenMismatchException
                || ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface && $e->getStatusCode() === 419);

            if ($esErrorCsrf) {
                if ($request->expectsJson() || $request->is('api/*') || $request->hasHeader('X-Livewire')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tu sesión previa ha expirado o el token de seguridad es inválido. Por favor recarga e intenta nuevamente.',
                    ], 419);
                }
                return redirect()->route('login')->with('warning', 'La sesión del formulario expiró por inactividad. Por favor ingresa nuevamente tus credenciales.');
            }

            // No interferir con excepciones HTTP legítimas (403, 404, 429, 503…) ni respuestas directas (HttpResponseException):
            if ($e instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
                return $e->getResponse();
            }
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                return null;
            }

            // No interferir con autenticación regular (incluyendo peticiones Livewire)
            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                if ($request->expectsJson() || $request->is('api/*') || $request->hasHeader('X-Livewire')) {
                    return response()->json(['message' => 'No autorizado. Debe iniciar sesión.'], 401);
                }
                return redirect()->guest(route('login'))->with('error', 'Debe iniciar sesión para continuar.');
            }

            // Registrar detalle técnico únicamente para fallos inesperados
            \Illuminate\Support\Facades\Log::error('Excepción global interceptada: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'url' => $request->fullUrl(),
            ]);

            // Regla fundamental de seguridad y diseño ITNN: NUNCA mostrar detalles técnicos o de base de datos
            $mensajeLimpio = 'Ocurrió un inconveniente temporal al procesar su solicitud. Por favor verifique sus datos o intente nuevamente más tarde.';

            if ($request->expectsJson() || $request->is('api/*') || $request->hasHeader('X-Livewire')) {
                return response()->json([
                    'message' => $mensajeLimpio,
                ], 500);
            }

            return response()->view('errors.custom', [
                'mensaje' => $mensajeLimpio,
            ], 500);
        });
    })->create();
