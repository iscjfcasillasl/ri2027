<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\SandboxExamenApiV1Controller;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas API v1 — Bloque C/D Instrec (Sandbox 1090, Motor Ranking y Auditoría Forense)
|--------------------------------------------------------------------------
| Fachada estrictamente SP-Only / View-Only sin alterar /login ni landing-home.
*/
Route::prefix('v1')->group(function (): void {
    // Autenticación sandbox/carga con rate-limiter por identificador + plantel (ING-01)
    Route::post('/auth/sandbox-login', [SandboxExamenApiV1Controller::class, 'sandboxLogin'])
        ->middleware('throttle:sandbox-nat-login');

    // Rutas protegidas por JWT
    Route::middleware(['auth:api', 'throttle:api-examen'])->prefix('examen')->group(function (): void {
        Route::post('/iniciar', [SandboxExamenApiV1Controller::class, 'iniciarExamen']);
        Route::post('/responder', [SandboxExamenApiV1Controller::class, 'responderReactivo']);
        Route::post('/finalizar', [SandboxExamenApiV1Controller::class, 'finalizarExamen']);
        Route::post('/evidencia', [SandboxExamenApiV1Controller::class, 'subirEvidencia']);
    });

    // Gobernanza de Ranking Multi-Nivel y Auditoría Forense (SUPER_ADMIN / ADM / SUB_ACAD)
    Route::middleware('auth:api')->group(function (): void {
        Route::post('/ranking/consolidar', [SandboxExamenApiV1Controller::class, 'consolidarRanking']);
        Route::post('/auditoria/forense', [SandboxExamenApiV1Controller::class, 'ejecutarAuditoriaForense']);
    });
});
