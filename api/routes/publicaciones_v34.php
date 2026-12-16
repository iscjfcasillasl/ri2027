<?php

declare(strict_types=1);

use App\Http\Controllers\PublicacionesComboController;
use App\Http\Controllers\ReconocimientosStudioController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PLA-157 — Bloque B (Editor de Publicaciones, Combos y Mensajería Privada)
|           + Brechas Aditivas Bloque A (A-02, A-03, A-06)
|--------------------------------------------------------------------------
*/

// Brecha A-06: Alias 301 /validar-folio/{folio} -> /verificar-documento/{folio}
Route::get('/validar-folio/{folio}', static function (string $folio): RedirectResponse {
    return redirect()->route('verificar.documento', ['folio' => $folio], 301);
})->middleware('throttle:60,1')->name('validar.folio.alias');

// Brechas A-02 y A-03 + Resumen Operativo Integrado (PLA-158): Rectificación y gestión de autoridades firmantes en Estudio v3.4
Route::middleware('auth:web,api')->prefix('api/reconocimientos/v34')->name('reconocimientos.v34.')->group(function () {
    Route::get('/resumen-operativo', [ReconocimientosStudioController::class, 'resumenOperativo'])
        ->name('resumen.operativo');
    Route::post('/emisiones/{emisionId}/rectificar', [ReconocimientosStudioController::class, 'rectificarEmision'])
        ->name('emisiones.rectificar');
    Route::get('/autoridades-firmantes', [ReconocimientosStudioController::class, 'listarAutoridadesFirmantes'])
        ->name('autoridades.listar');
    Route::put('/plantillas/{id}/firmantes', [ReconocimientosStudioController::class, 'guardarPlantillaFirmantes'])
        ->name('plantillas.firmantes.guardar');
});

// Bloque B — Vista Web Dashboard (/dashboard/publicaciones)
Route::get('/dashboard/publicaciones', [PublicacionesComboController::class, 'mostrarEditor'])
    ->middleware('auth')
    ->name('dashboard.publicaciones');

// Bloque B — API REST v1 (/api/v1/publications)
Route::middleware('auth:web,api')->prefix('api/v1/publications')->name('publications.api.')->group(function () {
    Route::get('/combos', [PublicacionesComboController::class, 'listarCombos'])->name('combos.index');
    Route::post('/combos', [PublicacionesComboController::class, 'guardarCombo'])->name('combos.store');
    Route::get('/outbox', [PublicacionesComboController::class, 'listarOutbox'])->name('outbox');
    Route::get('/eventos-directos', [PublicacionesComboController::class, 'listarEventosDirectos'])->name('eventos_directos.index');
    Route::get('/destinatarios-confirmados', [PublicacionesComboController::class, 'listarDestinatariosConfirmados'])->name('destinatarios_confirmados.index');
    Route::post('/notificacion-directa', [PublicacionesComboController::class, 'enviarNotificacionDirecta'])->name('notificacion_directa.send');
    Route::post('/media/upload', [PublicacionesComboController::class, 'subirMedia'])->name('media.upload');

    Route::get('/', [PublicacionesComboController::class, 'listar'])->name('index');
    Route::post('/', [PublicacionesComboController::class, 'crear'])->name('store');
    Route::put('/{ulid}', [PublicacionesComboController::class, 'actualizar'])->name('update');
    Route::post('/{ulid}/approve', [PublicacionesComboController::class, 'aprobar'])->name('approve');
    Route::post('/{ulid}/cancel', [PublicacionesComboController::class, 'cancelar'])->name('cancel');
});
