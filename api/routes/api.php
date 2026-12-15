<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\EvaluatorController;
use App\Http\Controllers\AdminController;

/*
|--------------------------------------------------------------------------
| Rutas de la API - Concurso de Ciencias Básicas ITNN
|--------------------------------------------------------------------------
*/

// ========== RUTAS PÚBLICAS ==========
Route::post('/registro', [AuthController::class, 'registro'])->middleware('throttle:registro-aspirante');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login-plataforma');
Route::post('/recuperar-contrasena', [\App\Http\Controllers\RecuperacionContrasenaController::class, 'procesarSolicitud'])->middleware('throttle:5,1');
Route::post('/restablecer-contrasena', [\App\Http\Controllers\RecuperacionContrasenaController::class, 'procesarRestablecer'])->middleware('throttle:5,1');
Route::get('/institucional/perfil/publico', [\App\Http\Controllers\PerfilInstitucionalController::class, 'obtenerPublico']);
Route::get('/publico/convocatorias/{codigo_convocatoria}/resultados', [\App\Http\Controllers\RbacApiController::class, 'consultarResultadosPublicos']);
Route::get('/consulta-folio-aspirante', [\App\Http\Controllers\RbacApiController::class, 'consultarFolioAspirante'])->middleware('throttle:30,1');
Route::post('/planteles/confirmar-activacion', [\App\Http\Controllers\PlantelesEmsController::class, 'confirmarActivacionPlantelApi']);

// ========== RUTAS V1 - GESTIÓN PLANTELES EMS Y UBICACIONES (PLA-083 / PLA-146) ==========
Route::prefix('v1')->group(function () {
    Route::middleware('auth:api,web')->group(function () {
        Route::post('/planteles/activar', [\App\Http\Controllers\PlantelesEmsController::class, 'activarPlantelV1']);
        Route::put('/planteles/actualizar', [\App\Http\Controllers\PlantelesEmsController::class, 'actualizarPlantelV1']);
        Route::post('/planteles/actualizar', [\App\Http\Controllers\PlantelesEmsController::class, 'actualizarPlantelV1']);
    });
    Route::get('/ubicaciones/buscar', [\App\Http\Controllers\PlantelesEmsController::class, 'buscarUbicacionesV1'])->middleware('throttle:60,1');
    Route::get('/ubicaciones/estados', [\App\Http\Controllers\PlantelesEmsController::class, 'obtenerEstadosNacionalesV1'])->middleware('throttle:60,1');
    Route::get('/ubicaciones/municipios', [\App\Http\Controllers\PlantelesEmsController::class, 'obtenerMunicipiosNacionalesV1'])->middleware('throttle:60,1');
    Route::get('/ubicaciones/asentamientos', [\App\Http\Controllers\PlantelesEmsController::class, 'obtenerAsentamientosNacionalesV1'])->middleware('throttle:60,1');
});


// ========== RUTAS PROTEGIDAS POR JWT ==========
Route::middleware('auth:api')->group(function () {

    // Identidad y Gestión de Perfil RBAC Protegida
    Route::put('/personas/mi-perfil', [\App\Http\Controllers\RbacApiController::class, 'actualizarMiPerfil']);
    Route::post('/vinculacion/planteles/{clave_plantel}/director', [\App\Http\Controllers\RbacApiController::class, 'sustituirDirectorPlantel']);
    Route::patch('/planteles/{clave_plantel}/inscripciones/{folio_inscripcion}/dictamen', [\App\Http\Controllers\RbacApiController::class, 'dictaminarInscripcion']);

    // Autenticación
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/perfil', [AuthController::class, 'perfil']);

    // Preferencias de Usuario (Tema claro/oscuro, sidebar colapsable, avatar)
    Route::get('/usuario/preferencias', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'obtener']);
    Route::post('/usuario/preferencias', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'guardar']);
    Route::post('/usuario/avatar/subir', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'subirAvatar']);
    Route::post('/usuario/avatar/eliminar', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'eliminarAvatar']);
    Route::get('/modulos/{modulo}', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'cargarModulo']);

    // Perfil Institucional ITNN
    Route::get('/institucional/perfil', [\App\Http\Controllers\PerfilInstitucionalController::class, 'obtener']);
    Route::post('/institucional/perfil', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardar']);
    Route::post('/institucional/perfil/guardar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardar']);
    Route::post('/institucional/perfil-institucional/guardar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardar']);
    Route::post('/institucional/perfil/guardar-paleta', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardarPaleta']);
    Route::post('/institucional/perfil-institucional/paleta/guardar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardarPaleta']);
    Route::post('/institucional/perfil/vista-previa', [\App\Http\Controllers\PerfilInstitucionalController::class, 'vistaPrevia']);
    Route::post('/noticias/{codigo}/reaccionar', [\App\Http\Controllers\NoticiasInstitucionalesController::class, 'conmutarReaccion']);

    // Resultados Institucionales Delimitados por Rol (Scoped) y Tipos de Usuario
    Route::get('/institucional/resultados', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerResultados']);
    Route::get('/institucional/evaluaciones-iq-vocacional', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerIqVocacional']);
    Route::get('/institucional/docentes-evaluadores', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerDocentesEvaluadores']);
    Route::get('/institucional/alumnos', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerAlumnos']);
    Route::get('/institucional/tipos-usuario', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerTiposUsuario']);
    Route::get('/institucional/metricas-departamento/{depto}', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerMetricasDepartamento']);
    Route::post('/institucional/simular-perfil', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'simularPerfil']);


    // ========== RUTAS LEGACY CLAUSURADAS (SPEC-002 · Candado Inmutabilidad USR-06 y Exclusión por Plantel) ==========
    // El motor legacy en inglés (`exams`/`student_answers`, `reabrirExamen` y ensamblado sin exclusión) queda
    // permanentemente retirado. Todo flujo oficial opera en `/api/v1/examen/*` y `/dashboard/examen/*` (5NF SP-Only).
    Route::any('/examen/{any?}', static fn () => response()->json([
        'success' => false,
        'code' => 'LEGACY_ROUTE_RETIRED',
        'message' => 'Endpoint retirado por seguridad e integridad 5FN. Utilice /api/v1/examen/* o la Sala Virtual en /dashboard.',
    ], 410))->where('any', '.*');

    Route::any('/evaluador/{any?}', static fn () => response()->json([
        'success' => false,
        'code' => 'LEGACY_ROUTE_RETIRED',
        'message' => 'Endpoint retirado por política de inmutabilidad post-cierre (USR-06) y exclusión por plantel.',
    ], 410))->where('any', '.*');

    // ========== RUTAS DE ADMINISTRADOR Y COORDINADOR ==========
    Route::middleware('role:admin,coordinator')->prefix('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/ranking', [AdminController::class, 'ranking']);
        Route::get('/eventos', [AdminController::class, 'listarEventos']);
        Route::post('/eventos', [AdminController::class, 'crearEvento']);
        Route::put('/eventos/{id}', [AdminController::class, 'actualizarEvento']);
        Route::delete('/eventos/{id}', [AdminController::class, 'eliminarEvento']);
        Route::get('/preguntas', [AdminController::class, 'listarPreguntas']);
        Route::post('/preguntas', [AdminController::class, 'crearPregunta']);
        Route::put('/preguntas/{id}', [AdminController::class, 'actualizarPregunta']);
        Route::delete('/preguntas/{id}', [AdminController::class, 'eliminarPregunta']);
        Route::get('/categorias', [AdminController::class, 'listarCategorias']);
        Route::get('/usuarios', [AdminController::class, 'listarUsuarios']);
        Route::get('/examenes', [AdminController::class, 'listarExamenes']);
        Route::post('/usuarios', [AdminController::class, 'crearUsuario']);
        Route::put('/usuarios/{id}', [AdminController::class, 'actualizarUsuario']);
        Route::delete('/usuarios/{id}', [AdminController::class, 'eliminarUsuario']);
        Route::post('/usuarios/{id}/reenviar-credenciales', [AdminController::class, 'reenviarCredenciales']);
        Route::get('/roles', [AdminController::class, 'listarRoles']);
    });

    // ========== GESTIÓN DE ROLES PERSONALIZADOS Y PERMISOS RBAC (PLA-097) ==========
    Route::middleware('role:ADM,SUPER_ADMIN,DIR_ITNN,SUB_ACAD')->prefix('rbac')->group(function () {
        Route::post('/roles', [\App\Http\Controllers\RbacGestionController::class, 'crearRol']);
        Route::get('/roles/{codigo_rol}/permisos', [\App\Http\Controllers\RbacGestionController::class, 'obtenerPermisosRol']);
        Route::post('/roles/{codigo_rol}/permisos', [\App\Http\Controllers\RbacGestionController::class, 'guardarPermisos']);
        Route::delete('/roles/{codigo_rol}', [\App\Http\Controllers\RbacGestionController::class, 'eliminarRol']);
        Route::post('/usuarios/asignar-rol', [\App\Http\Controllers\RbacGestionController::class, 'asignarRolUsuario']);
        Route::post('/usuarios/revocar-rol', [\App\Http\Controllers\RbacGestionController::class, 'revocarRolUsuario']);
    });
});

// ========== RUTAS V1 INSTREC (BLOQUES C y D — SANDBOX 1090, RANKING Y AUDITORÍA FORENSE) ==========
require __DIR__ . '/instrec_v1_api.php';
