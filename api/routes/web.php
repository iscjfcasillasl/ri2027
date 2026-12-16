<?php



use Illuminate\Support\Facades\Route;

use App\Http\Controllers\RecuperacionContrasenaController;

use App\Http\Controllers\AdminController;

use App\Livewire\RegistroAspirante;

use App\Livewire\EvaluacionPsicometricaAspirante;

use App\Livewire\SalaExamen;

use App\Livewire\ActivarCuenta;

use App\Http\Controllers\LoginWebController;

use App\Http\Controllers\PreRegistroExportController;



// Componentes Livewire de Páginas SPA del Portal Institucional

use App\Livewire\Paginas\Inicio;

use App\Livewire\Paginas\Convocatorias;

use App\Livewire\Paginas\Categorias;

use App\Livewire\Paginas\Cronograma;

use App\Livewire\Paginas\Premiacion;

use App\Livewire\Paginas\Privacidad;

use App\Livewire\Paginas\Terminos;

use App\Livewire\Paginas\Contacto;

use App\Livewire\Paginas\Resultados;

use App\Livewire\Paginas\Planteles;

use App\Livewire\Paginas\VerificarDocumento;



// =========================================================================

// 1. Rutas del Portal Público Institucional (SPA con wire:navigate)

// =========================================================================

Route::get('/', Inicio::class)->name('inicio');

Route::redirect('/home', '/')->name('home');

Route::get('/convocatoria', Convocatorias::class)->name('convocatoria');

Route::get('/convocatorias', Convocatorias::class)->name('convocatorias');

Route::get('/categorias', Categorias::class)->name('categorias');

Route::get('/servicios', Categorias::class)->name('servicios');

Route::get('/cronograma', Cronograma::class)->name('cronograma');

Route::get('/planteles', Planteles::class)->name('planteles');

Route::redirect('/planteles-ems', '/planteles');

Route::get('/premiacion', Premiacion::class)->name('premiacion');

Route::get('/resultados', Resultados::class)->name('resultados');

Route::get('/verificar-documento/{folio}/constancia', [\App\Http\Controllers\QrVerificationController::class, 'descargarConstanciaVerificacion'])
    ->middleware('throttle:60,1')
    ->name('verificar.documento.constancia');

Route::get('/verificar-documento/{folio?}', [\App\Http\Controllers\QrVerificationController::class, 'mostrar'])
    ->middleware('throttle:60,1')
    ->name('verificar.documento');

Route::get('/aviso-de-privacidad', Privacidad::class)->name('privacidad');

Route::get('/terminos-de-uso', Terminos::class)->name('terminos');

Route::get('/contacto', Contacto::class)->name('contacto');



// =========================================================================

// 2. Rutas de Autenticación de Sesión Web y Google Auth Oficial

// =========================================================================

Route::get('/csrf-token', function () {
    return response()->json(['csrf_token' => csrf_token()]);
})->name('csrf.token');

Route::get('/login', [LoginWebController::class, 'mostrarLogin'])->name('login');

Route::post('/login', [LoginWebController::class, 'procesarLogin'])->middleware('throttle:login-plataforma')->name('login.post');

Route::get('/auth/google/redirect', [LoginWebController::class, 'redirectGoogle'])->name('auth.google.redirect');

Route::get('/auth/google/callback', [LoginWebController::class, 'callbackGoogle'])->name('auth.google.callback');

Route::post('/auth/google', [LoginWebController::class, 'loginGoogle'])->name('login.google');

Route::post('/auth/google/verificar', [LoginWebController::class, 'verificarMfaGoogle'])->middleware('throttle:10,1')->name('login.google.verificar');

Route::post('/auth/google/reenviar', [LoginWebController::class, 'reenviarMfaGoogle'])->middleware('throttle:5,1')->name('login.google.reenviar');

Route::post('/logout', [LoginWebController::class, 'logout'])->name('logout');



// =========================================================================

// 3. Rutas de Dashboards y Reconocimientos

// =========================================================================

// Redirección unificada para todos los perfiles de usuario

Route::get('/dashboard', fn() => redirect('/dashboard/admin'))->name('dashboard');

Route::view('/dashboard/admin', 'dashboard.admin')->middleware('auth');

Route::get('/dashboard/evaluador', fn() => redirect('/dashboard/admin'))->middleware('auth');

Route::get('/dashboard/examen', fn() => redirect('/dashboard/admin'))->middleware('auth');



// Explorador del Workspace (PLA-042 · herramienta de desarrollo, sólo lectura)

Route::get('/workspace', \App\Livewire\Workspace\ExploradorWorkspace::class)

    ->middleware('auth')

    ->name('workspace.explorador');



// Carga asíncrona modular y preferencias

Route::get('/dashboard/modulo/{modulo}', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'cargarModulo'])->name('dashboard.modulo')->middleware('auth:web,api');

Route::get('/usuario/preferencias', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'obtener'])->name('usuario.preferencias.get')->middleware('auth:web,api');

Route::post('/usuario/preferencias', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'guardar'])->name('usuario.preferencias.post')->middleware('auth:web,api');

Route::post('/usuario/avatar/subir', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'subirAvatar'])->name('usuario.avatar.subir')->middleware('auth');

Route::post('/usuario/avatar/eliminar', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'eliminarAvatar'])->name('usuario.avatar.eliminar')->middleware('auth');

Route::post('/usuario/estudiante/actualizar-datos', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'actualizarDatosEstudiante'])->name('usuario.estudiante.actualizar_datos')->middleware('auth:web,api');

Route::post('/usuario/perfil/actualizar-datos', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'actualizarPerfilGeneral'])->name('usuario.perfil.actualizar_datos')->middleware('auth:web,api');

// Conformación de Comités de Evaluación por Convocatoria y Eje (SPEC-035)
Route::middleware(['auth:web,api'])->prefix('dashboard/comites-evaluacion')->group(function () {
    Route::get('/datos', [\App\Http\Controllers\ComitesEvaluacionController::class, 'datos'])->name('dashboard.comites.datos');
    Route::post('/guardar', [\App\Http\Controllers\ComitesEvaluacionController::class, 'guardar'])->name('dashboard.comites.guardar');
    Route::post('/desactivar', [\App\Http\Controllers\ComitesEvaluacionController::class, 'desactivar'])->name('dashboard.comites.desactivar');
});

// Sala Virtual Embebida en Dashboard (PLA-094 / PLA-105)
Route::middleware(['auth:web,api', 'throttle:api-examen'])->prefix('dashboard/examen')->group(function () {
    Route::post('/seleccionar-eje', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'seleccionarEjeExamen'])->name('dashboard.examen.seleccionar_eje');
    Route::post('/iniciar', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'iniciarExamenSesion'])->name('dashboard.examen.iniciar');
    Route::post('/guardar-respuesta', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'guardarRespuestaExamen'])->name('dashboard.examen.guardar_respuesta');
    Route::post('/subir-evidencia', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'subirEvidenciaExamen'])->name('dashboard.examen.subir_evidencia');
    Route::post('/finalizar', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'finalizarExamenSesion'])->name('dashboard.examen.finalizar');
});



// Rutas de Evaluación Psicométrica y Reconocimiento del Alumno

Route::middleware('auth')->prefix('estudiante')->group(function () {

    Route::get('/psicometrico/{tipo}', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'obtenerOIniciar'])->name('estudiante.psicometrico.obtener');

    Route::post('/psicometrico/guardar', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'guardarRespuesta'])->name('estudiante.psicometrico.guardar');

    Route::post('/psicometrico/finalizar-vocacional', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'finalizarVocacional'])->name('estudiante.psicometrico.finalizar_vocacional');

    Route::post('/psicometrico/finalizar-iq', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'finalizarIq'])->name('estudiante.psicometrico.finalizar_iq');

    Route::post('/psicometrico/{tipo}/reiniciar', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'reiniciarTest'])->name('estudiante.psicometrico.reiniciar');

    Route::get('/reconocimiento', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'obtenerReconocimiento'])->name('estudiante.reconocimiento.obtener');

    Route::post('/documento/enviar-correo', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'enviarDocumentoPorCorreo'])->name('estudiante.documento.enviar_correo');

});

// =========================================================================
// Misión Instinto: Videojuego Web y Telemetría Psicométrica (PLA-109)
// =========================================================================
Route::middleware('auth:web,api')->group(function () {
    Route::get('/estudiante/mision-instinto', [\App\Http\Controllers\MisionInstintoController::class, 'index'])->name('estudiante.mision-instinto');
    Route::get('/estudiante/mision-instinto/pase/{curp?}', [\App\Http\Controllers\MisionInstintoController::class, 'verPase'])->name('estudiante.mision-instinto.pase');
    Route::get('/mision-instinto', [\App\Http\Controllers\MisionInstintoController::class, 'index'])->name('mision-instinto');
    Route::get('/mision-instinto/pase/{curp?}', [\App\Http\Controllers\MisionInstintoController::class, 'verPase'])->name('mision-instinto.pase');
});

Route::middleware(['auth:web,api', 'throttle:mision-telemetria'])->prefix('api/mision-instinto')->group(function () {
    Route::post('/iniciar', [\App\Http\Controllers\MisionInstintoController::class, 'iniciarSesion'])->name('api.mision-instinto.iniciar');
    Route::post('/evento', [\App\Http\Controllers\MisionInstintoController::class, 'registrarEvento'])->name('api.mision-instinto.evento');
    Route::post('/eventos-lote', [\App\Http\Controllers\MisionInstintoController::class, 'registrarEventosLote'])->name('api.mision-instinto.eventos-lote');
    Route::post('/guardar-progreso', [\App\Http\Controllers\MisionInstintoController::class, 'guardarProgresoRonda'])->name('api.mision-instinto.guardar-progreso');
    Route::post('/asignar-insignia', [\App\Http\Controllers\MisionInstintoController::class, 'asignarInsignia'])->name('api.mision-instinto.asignar-insignia');
    Route::post('/finalizar', [\App\Http\Controllers\MisionInstintoController::class, 'finalizarSesion'])->name('api.mision-instinto.finalizar');
    Route::post('/creacion-n4', [\App\Http\Controllers\MisionInstintoController::class, 'registrarCreacionN4'])->name('api.mision-instinto.creacion_n4');
    Route::post('/crisis-n5', [\App\Http\Controllers\MisionInstintoController::class, 'registrarCrisisN5'])->name('api.mision-instinto.crisis_n5');
    Route::post('/fracaso', [\App\Http\Controllers\MisionInstintoController::class, 'registrarFracaso'])->name('api.mision-instinto.fracaso');
    Route::post('/consentimiento', [\App\Http\Controllers\MisionInstintoController::class, 'guardarConsentimiento'])->name('api.mision-instinto.consentimiento');
    Route::get('/temas', [\App\Http\Controllers\MisionInstintoController::class, 'obtenerTemasRonda'])->name('api.mision-instinto.temas');
    Route::get('/estado', [\App\Http\Controllers\MisionInstintoController::class, 'obtenerEstado'])->name('api.mision-instinto.estado');
    Route::get('/delegacion/{clave_plantel}', [\App\Http\Controllers\MisionInstintoController::class, 'exportarDelegacionPlantel'])->name('api.mision-instinto.delegacion');
    Route::get('/microjuegos', [\App\Http\Controllers\MisionInstintoController::class, 'obtenerCatalogoMicrojuegos'])->name('api.mision-instinto.microjuegos');
    Route::get('/arcade/ranking', [\App\Http\Controllers\MisionInstintoController::class, 'obtenerRankingArcade'])->name('api.mision-instinto.arcade.ranking');
    Route::post('/arcade/alias', [\App\Http\Controllers\MisionInstintoController::class, 'guardarAliasArcade'])->name('api.mision-instinto.arcade.alias');
    Route::post('/arcade/registrar', [\App\Http\Controllers\MisionInstintoController::class, 'registrarResultadoArcade'])->name('api.mision-instinto.arcade.registrar');
    Route::post('/telemetria', [\App\Http\Controllers\MisionInstintoController::class, 'registrarTelemetriaUnificada'])->name('api.mision-instinto.telemetria');
});

Route::middleware(['auth:web,api', 'throttle:mision-telemetria'])
    ->post('/api/telemetria', [\App\Http\Controllers\MisionInstintoController::class, 'registrarTelemetriaUnificada'])
    ->name('api.telemetria');



// Rutas Públicas de Descarga y Verificación de Reconocimiento Oficial (Tamaño Carta y QR con Logo ITNN)

Route::get('/reconocimiento/qr/{folio}', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'generarQrConLogo'])->middleware('throttle:30,1')->name('reconocimiento.qr');

Route::get('/reconocimiento/pdf/{folio}', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'descargarPdfCarta'])->middleware('throttle:30,1')->name('reconocimiento.pdf');







// Rutas de Resultados Institucionales Delimitados (Scoped) y Catálogos
Route::middleware('auth:web,api')->group(function () {
    Route::get('/institucional/tipos-usuario', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerTiposUsuario'])->name('institucional.tipos_usuario');
    Route::get('/institucional/resultados', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerResultados'])->name('institucional.resultados');
    Route::get('/institucional/evaluaciones-iq-vocacional', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerIqVocacional'])->name('institucional.iq_vocacional');
    Route::get('/institucional/docentes-evaluadores', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerDocentesEvaluadores'])->name('institucional.docentes_evaluadores');
    Route::get('/institucional/alumnos', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerAlumnos'])->name('institucional.alumnos');
    Route::get('/institucional/alumnos/coordinador', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerAlumnosCoordinador'])->name('institucional.alumnos_coordinador');
    Route::post('/institucional/alumnos/validar', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'validarInscripcionAlumno'])->name('institucional.alumnos_validar');
    Route::get('/institucional/metricas-departamento/{depto}', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerMetricasDepartamento'])->name('institucional.metricas_depto');
    Route::post('/institucional/simular-perfil', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'simularPerfil'])->name('institucional.simular_perfil');
});



// Rutas de Gestión de Coordinadores de Plantel EMS (PLA-066 / PLA-134)

Route::get('/dashboard/coordinadores/listar', [\App\Http\Controllers\CoordinadorPlantelController::class, 'listar'])->name('coordinadores.listar')->middleware('auth');

Route::get('/dashboard/coordinadores/planteles-elegibles', [\App\Http\Controllers\CoordinadorPlantelController::class, 'plantelesElegibles'])->name('coordinadores.planteles_elegibles')->middleware('auth');

Route::get('/dashboard/coordinadores/consultar-curp', [\App\Http\Controllers\CoordinadorPlantelController::class, 'consultarCurp'])->name('coordinadores.consultar_curp')->middleware('auth');

Route::post('/dashboard/coordinadores/designar', [\App\Http\Controllers\CoordinadorPlantelController::class, 'designar'])->name('coordinadores.designar')->middleware('auth');

Route::post('/dashboard/coordinadores/{clavePlantel}/{curp}/concluir', [\App\Http\Controllers\CoordinadorPlantelController::class, 'concluir'])->name('coordinadores.concluir')->middleware('auth');



// Rutas de Administración y Edición en Caliente de Tests y Banco de Reactivos
Route::middleware('auth:web,api')->group(function () {
    Route::get('/dashboard/banco-reactivos/listar', [\App\Http\Controllers\BancoReactivosController::class, 'index'])->name('banco_reactivos.listar');
    Route::post('/dashboard/banco-reactivos/crear', [\App\Http\Controllers\BancoReactivosController::class, 'crear'])->name('banco_reactivos.crear');
    Route::post('/dashboard/banco-reactivos/subir-imagen', [\App\Http\Controllers\BancoReactivosController::class, 'subirImagen'])->name('banco_reactivos.subir_imagen');
    Route::post('/dashboard/banco-reactivos/distribuir-equitativamente', [\App\Http\Controllers\BancoReactivosController::class, 'distribuirEquitativamente'])->name('banco_reactivos.distribuir_equitativamente');
    Route::get('/dashboard/banco-reactivos/resumen-distribucion', [\App\Http\Controllers\BancoReactivosController::class, 'resumenDistribucion'])->name('banco_reactivos.resumen_distribucion');
    Route::post('/dashboard/banco-reactivos/{clave}/actualizar', [\App\Http\Controllers\BancoReactivosController::class, 'actualizar'])->name('banco_reactivos.actualizar');
    Route::post('/dashboard/banco-reactivos/{clave}/conmutar', [\App\Http\Controllers\BancoReactivosController::class, 'conmutarEstado'])->name('banco_reactivos.conmutar');
    Route::post('/dashboard/banco-reactivos/{clave}/transicionar-estado', [\App\Http\Controllers\BancoReactivosController::class, 'transicionarEstado'])->name('banco-reactivos.transicionar-estado');
});

Route::middleware(['auth:web,api', 'role:admin,coordinator'])->group(function () {
    Route::get('/admin/usuarios/{id}/reconocimiento', [AdminController::class, 'generarReconocimiento']);
    Route::post('/admin/usuarios/{id}/enviar-reconocimiento', [AdminController::class, 'enviarReconocimientoEmail']);
});

Route::get('/verificar/{token}', [AdminController::class, 'verificarParticipante']);



// Rutas de datos administrativos para el Dashboard web
Route::middleware('auth:web,api')->prefix('admin')->group(function () {
    Route::get('/stats', [AdminController::class, 'stats'])->name('admin.stats');
    Route::get('/ranking', [AdminController::class, 'ranking'])->name('admin.ranking');

    Route::middleware('role:ADM,SUPER_ADMIN,DIR_ITNN,DPTO_ACAD,SUB_ACAD')->group(function () {
        Route::get('/eventos', [AdminController::class, 'listarEventos'])->name('admin.eventos');
        Route::post('/eventos', [AdminController::class, 'crearEvento']);
        Route::put('/eventos/{id}', [AdminController::class, 'actualizarEvento']);
        Route::delete('/eventos/{id}', [AdminController::class, 'eliminarEvento']);
        Route::get('/preguntas', [AdminController::class, 'listarPreguntas'])->name('admin.preguntas');
        Route::post('/preguntas', [AdminController::class, 'crearPregunta']);
        Route::put('/preguntas/{id}', [AdminController::class, 'actualizarPregunta']);
        Route::delete('/preguntas/{id}', [AdminController::class, 'eliminarPregunta']);
        Route::get('/categorias', [AdminController::class, 'listarCategorias'])->name('admin.categorias');
        Route::get('/usuarios', [AdminController::class, 'listarUsuarios'])->name('admin.usuarios');
        Route::get('/examenes', [AdminController::class, 'listarExamenes'])->name('admin.examenes');
        Route::post('/usuarios', [AdminController::class, 'crearUsuario']);
        Route::put('/usuarios/{id}', [AdminController::class, 'actualizarUsuario']);
        Route::delete('/usuarios/{id}', [AdminController::class, 'eliminarUsuario']);
        Route::post('/usuarios/{id}/reenviar-credenciales', [AdminController::class, 'reenviarCredenciales']);
        Route::get('/roles', [AdminController::class, 'listarRoles'])->name('admin.roles');
    });
});



// =========================================================================

// 4. Rutas de Recuperación y Restablecimiento de Contraseñas Seguras

// =========================================================================

Route::get('/recuperar-contrasena', [RecuperacionContrasenaController::class, 'mostrarFormularioSolicitud'])->name('password.request');

Route::post('/recuperar-contrasena', [RecuperacionContrasenaController::class, 'procesarSolicitud'])->middleware('throttle:5,1')->name('password.email');

Route::get('/restablecer-contrasena/{token}', [RecuperacionContrasenaController::class, 'mostrarFormularioRestablecer'])->name('password.reset');

Route::post('/restablecer-contrasena', [RecuperacionContrasenaController::class, 'procesarRestablecer'])->middleware('throttle:5,1')->name('password.update');



// =========================================================================

// 5. Rutas de Registro de Aspirantes, Evaluaciones y Sala de Examen

// =========================================================================

Route::get('/registro', function (\Illuminate\Http\Request $request) {
    $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
    $rol = strtoupper((string) ($user?->codigo_rol ?? ''));
    if ($user && in_array($rol, ['SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_EMS', 'DIR_PLANT', 'COORD_EMS'], true)) {
        return redirect('/dashboard/admin?modulo=alumnos');
    }

    return response()->view('paginas.registro_restringido', [], 403);
})->name('registro.aspirante');

Route::get('/evaluacion-vocacional/{folio}', EvaluacionPsicometricaAspirante::class)->middleware('auth')->name('evaluacion.vocacional');

Route::get('/examen/{folio}', function (string $folio, \Illuminate\Http\Request $request) {
    if (!\Illuminate\Support\Facades\Auth::check()) {
        session(['url.intended' => url()->full()]);
        return redirect()->route('login')->with('error', 'Debes iniciar sesión con tu cuenta oficial para ingresar al examen.');
    }
    session(['folio_examen_activo' => $folio]);
    return redirect('/dashboard/admin?modulo=aplicacion-fase1');
})->name('examen.sala');

$manejadorSimuladorSandbox = function (\Illuminate\Http\Request $request) {
    abort_unless((bool) config('app.sandbox_enabled', !app()->isProduction()), 404);
    $servicioSaneamiento = app(\App\Services\SaneamientoCuentasDemoService::class);
    $servicioSesionUnica = app(\App\Services\AutenticacionSesionUnicaService::class);

    // 1. Acceso Directo con Cuenta Demo Oficial seleccionada (?curp=DEMO...)
    if ($request->filled('curp')) {
        $curpSolicitada = strtoupper(trim((string) $request->query('curp')));
        $demoUser = \App\Models\User::where('curp', $curpSolicitada)->first();
        if ($demoUser && str_starts_with($demoUser->curp, 'DEMO')) {
            \Illuminate\Support\Facades\Auth::guard('web')->logout();
            \Illuminate\Support\Facades\Auth::forgetGuards();
            $request->session()->forget([
                'jwt_token',
                'jwt_token_curp',
                'folio_examen_activo',
                'rbac_simulacion_rol',
                'rbac_modo_simulacion_readonly',
                'url.intended',
            ]);
            $request->session()->regenerate();
            \Illuminate\Support\Facades\Auth::guard('web')->login($demoUser);
            // PLA-142: Preservar avance en Sandbox durante la sesión; reinicio automático al cerrar sesión (logout).
            $demoUser->refresh();

            $tokenSesion = bin2hex(random_bytes(24));
            try {
                $servicioSesionUnica->registrarInicioSesion($demoUser, $tokenSesion);
            } catch (\Throwable $e) {
                session(['token_sesion_activa' => $tokenSesion]);
            }

            try {
                $jwtNuevo = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($demoUser);
                session([
                    'jwt_token' => $jwtNuevo,
                    'jwt_token_curp' => $demoUser->curp,
                ]);
            } catch (\Throwable $e) {}

            session([
                'es_sesion_sandbox' => true,
                'sandbox_perfil_activo' => $demoUser->codigo_rol,
                'sandbox_curp_activa' => $demoUser->curp,
            ]);

            if ($demoUser->codigo_rol === 'ALUM') {
                $examen = \App\Models\Examen::where('curp_alumno', $curpSolicitada)
                    ->orderByDesc('fecha_programada')
                    ->first();

                if ($examen) {
                    session(['folio_examen_activo' => $examen->folio_examen]);
                } else {
                    session()->forget('folio_examen_activo');
                }
                return redirect('/dashboard/admin?modulo=aplicacion-fase1');
            }

            return redirect('/dashboard/admin');
        }
    }

    // 2. Parámetro legacy o pruebas automatizadas (?auto=1) restringido estrictamente a cuenta DEMO
    if ($request->boolean('auto')) {
        $demoUser = \App\Models\User::where('curp', 'DEMO010101HNNSAL01')->first();
        if ($demoUser && str_starts_with($demoUser->curp, 'DEMO')) {
            $request->session()->regenerate();
            \Illuminate\Support\Facades\Auth::guard('web')->login($demoUser);
            // PLA-142: Preservar avance en Sandbox durante la sesión; reinicio automático al cerrar sesión (logout).
            $tokenSesion = bin2hex(random_bytes(24));
            try {
                $servicioSesionUnica->registrarInicioSesion($demoUser, $tokenSesion);
            } catch (\Throwable $e) {
                session(['token_sesion_activa' => $tokenSesion]);
            }
            session([
                'es_sesion_sandbox' => true,
                'sandbox_perfil_activo' => $demoUser->codigo_rol,
                'sandbox_curp_activa' => $demoUser->curp,
                'folio_examen_activo' => 'EX-SIM-DEMO-01',
            ]);
            return redirect()->route('examen.sala', ['folio' => 'EX-SIM-DEMO-01']);
        }
    }

    // 3. Renderizar el Centro Oficial de Simulación e Inducción con Cuentas Demo (PLA-108 / PLA-115)
    return view('paginas.simulador_selector');
};

Route::get('/simulador', $manejadorSimuladorSandbox)->name('simulador.acceso');
Route::get('/sandbox', $manejadorSimuladorSandbox)->name('sandbox.acceso');

Route::post('/sandbox/reiniciar', function (\Illuminate\Http\Request $request) {
    abort_unless((bool) config('app.sandbox_enabled', !app()->isProduction()), 404);
    $resultado = app(\App\Services\SaneamientoCuentasDemoService::class)->ejecutarSaneamientoDemos();
    if ($request->expectsJson() || $request->ajax()) {
        return response()->json($resultado);
    }
    return back()->with('success', $resultado['mensaje'] ?? 'Entorno Sandbox reiniciado.');
})->middleware('throttle:10,1')->name('sandbox.reiniciar');

Route::get('/activar-cuenta/{token}', ActivarCuenta::class)->name('cuenta.activar');



// =========================================================================

// 6. Rutas de Exportación Oficial de Pre-Registros a Excel y Cédula PDF

// =========================================================================

Route::get('/exportar/pre-registros/excel', [PreRegistroExportController::class, 'exportarExcel'])->middleware('auth')->name('exportar.pre_registros.excel');

Route::get('/exportar/pre-registros/pdf', [PreRegistroExportController::class, 'exportarPdf'])->middleware('auth')->name('exportar.pre_registros.pdf');

// Exportación Multiformato Universal (XLSX, CSV, PDF, DOCX - PLA-102)
Route::get('/dashboard/exportar/{modulo}', [\App\Http\Controllers\ExportacionMultiformatoController::class, 'exportar'])->middleware('auth')->name('dashboard.exportar');



// =========================================================================

// 7. Rutas del Módulo Institucional del Plantel ITNN (Captura, Edición, Previa)

// =========================================================================

// Rutas públicas de lectura institucional
Route::get('/institucional/perfil/publico', [\App\Http\Controllers\PerfilInstitucionalController::class, 'obtenerPublico'])->name('institucional.perfil.publico');
Route::get('/institucional/perfil/paleta-activa', [\App\Http\Controllers\PerfilInstitucionalController::class, 'obtenerPaletaActiva'])->name('institucional.perfil.paleta_activa');

// Rutas autenticadas de administración de identidad institucional ITNN
Route::middleware('auth:web,api')->group(function () {
    Route::get('/institucional/perfil', [\App\Http\Controllers\PerfilInstitucionalController::class, 'formulario'])->name('institucional.perfil.formulario');
    Route::get('/institucional/perfil/datos', [\App\Http\Controllers\PerfilInstitucionalController::class, 'obtener'])->name('institucional.perfil.obtener');
    Route::post('/institucional/perfil/guardar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardar'])->name('institucional.perfil.guardar');
    Route::post('/institucional/perfil-institucional/guardar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardar'])->name('institucional.perfil_institucional.guardar');
    Route::post('/institucional/perfil/vista-previa', [\App\Http\Controllers\PerfilInstitucionalController::class, 'vistaPrevia'])->name('institucional.perfil.vista_previa');
    Route::post('/institucional/perfil/guardar-paleta', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardarPaleta'])->name('institucional.perfil.guardar_paleta');
    Route::post('/institucional/perfil-institucional/paleta/guardar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardarPaleta'])->name('institucional.perfil_institucional.guardar_paleta');

    // Entidades normalizadas de identidad institucional ITNN (Teléfonos, Redes, Directores Históricos - PLA-117)
    Route::get('/institucional/perfil/entidades', [\App\Http\Controllers\PerfilInstitucionalController::class, 'listarEntidadesIdentidad'])->name('institucional.perfil.entidades');
    Route::post('/institucional/perfil/telefonos', [\App\Http\Controllers\PerfilInstitucionalController::class, 'agregarTelefono'])->name('institucional.perfil.telefonos.agregar');
    Route::post('/institucional/perfil/telefonos/eliminar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'eliminarTelefono'])->name('institucional.perfil.telefonos.eliminar');
    Route::post('/institucional/perfil/redes', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardarRedSocial'])->name('institucional.perfil.redes.guardar');
    Route::post('/institucional/perfil/redes/eliminar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'eliminarRedSocial'])->name('institucional.perfil.redes.eliminar');
    Route::post('/institucional/perfil/medios-contacto/guardar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardarMedioContacto'])->name('institucional.perfil.medios_contacto.guardar');
    Route::post('/institucional/perfil/medios-contacto/eliminar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'eliminarMedioContacto'])->name('institucional.perfil.medios_contacto.eliminar');
    Route::post('/institucional/perfil/director-historico', [\App\Http\Controllers\PerfilInstitucionalController::class, 'registrarDirectorHistorico'])->name('institucional.perfil.director_historico');
    Route::post('/institucional/perfil/director-historico/editar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'editarDirectorHistorico'])->name('institucional.perfil.director_historico.editar');
    Route::post('/institucional/perfil-institucional/medios/guardar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'guardarMedioInstitucional'])->name('institucional.perfil.medios.guardar');
    Route::post('/institucional/perfil-institucional/medios/eliminar', [\App\Http\Controllers\PerfilInstitucionalController::class, 'eliminarMedioInstitucional'])->name('institucional.perfil.medios.eliminar');
});



// Rutas de Noticias Institucionales, Comentarios de Estudiantes y Difusión Masiva

Route::get('/noticias/{codigo}/comentarios', [\App\Http\Controllers\NoticiasInstitucionalesController::class, 'obtenerComentarios'])->name('noticias.comentarios');

Route::post('/noticias/{codigo}/comentar', [\App\Http\Controllers\NoticiasInstitucionalesController::class, 'publicarComentario'])->name('noticias.comentar')->middleware('auth');

Route::post('/noticias/{codigo}/reaccionar', [\App\Http\Controllers\NoticiasInstitucionalesController::class, 'conmutarReaccion'])->name('noticias.reaccionar')->middleware('auth');

Route::post('/institucional/noticias/{codigo}/difundir-masivo', [\App\Http\Controllers\NoticiasInstitucionalesController::class, 'difundirMasivo'])->name('noticias.difundir_masivo')->middleware('auth');



// Lectura de Comunicado en Página Completa (Diseño Editorial Institucional)

Route::get('/noticias/{codigo}', \App\Livewire\Paginas\NoticiaEditorial::class)->name('noticias.detalle');

Route::get('/comunicados/{codigo}', \App\Livewire\Paginas\NoticiaEditorial::class)->name('comunicados.detalle');



// Rutas de Administración Dinámica de Fases y Rúbricas de Dictámenes (Fase 5)

Route::post('/institucional/convocatoria/fases/conmutar', [\App\Http\Controllers\FasesYDictamenesController::class, 'conmutarFase'])->name('convocatoria.fases.conmutar')->middleware('auth');
Route::post('/institucional/convocatoria/fases/actualizar', [\App\Http\Controllers\FasesYDictamenesController::class, 'actualizarFase'])->name('convocatoria.fases.actualizar')->middleware('auth');
Route::post('/institucional/convocatoria/fases/sincronizar-fechas', [\App\Http\Controllers\FasesYDictamenesController::class, 'sincronizarFasesPorFecha'])->name('convocatoria.fases.sincronizar_fechas')->middleware('auth:web,api');

Route::post('/institucional/dictamenes/registrar', [\App\Http\Controllers\FasesYDictamenesController::class, 'registrarDictamen'])->name('dictamenes.registrar')->middleware('auth');
Route::post('/institucional/dictamenes/doble-arbitro', [\App\Http\Controllers\FasesYDictamenesController::class, 'registrarDobleArbitro'])->name('dictamenes.doble_arbitro')->middleware('auth:web,api');
Route::post('/institucional/convocatoria/parametros/guardar', [\App\Http\Controllers\FasesYDictamenesController::class, 'guardarParametrosConvocatoria'])->name('convocatoria.parametros.guardar')->middleware('auth');
Route::post('/institucional/convocatoria/secciones/guardar', [\App\Http\Controllers\FasesYDictamenesController::class, 'guardarSeccionConvocatoria'])->name('convocatoria.secciones.guardar')->middleware('auth:web,api');
Route::post('/institucional/convocatoria/hitos/guardar', [\App\Http\Controllers\FasesYDictamenesController::class, 'guardarHitoConvocatoria'])->name('convocatoria.hitos.guardar')->middleware('auth:web,api');

Route::middleware('auth:web,api')->group(function () {
    Route::get('/institucional/orientador/resumen', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'orientadorResumen'])->name('institucional.orientador.resumen');
    Route::get('/institucional/ventanas', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'listarVentanas'])->name('institucional.ventanas.listar');
    Route::post('/institucional/ventanas/guardar', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'guardarVentana'])->name('institucional.ventanas.guardar');
    Route::post('/institucional/ventanas/conmutar', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'conmutarVentana'])->name('institucional.ventanas.conmutar');
    Route::post('/institucional/ejes/guardar', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'guardarEjeTematico'])->name('institucional.ejes.guardar');
    Route::post('/institucional/ejes/conmutar', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'conmutarEjeTematico'])->name('institucional.ejes.conmutar');
    Route::get('/institucional/reprogramaciones', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'listarReprogramaciones'])->name('institucional.reprogramaciones.listar');
    Route::post('/institucional/reprogramaciones/solicitar', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'solicitarReprogramacion'])->name('institucional.reprogramaciones.solicitar');
    Route::post('/institucional/reprogramaciones/resolver', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'resolverReprogramacion'])->name('institucional.reprogramaciones.resolver');
    Route::get('/dashboard/contingencias/evidencia/{codigoEvidencia}', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'descargarEvidencia'])->name('dashboard.contingencias.evidencia');
    Route::get('/dashboard/contingencias/{codigo}/historial', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'obtenerHistorialReprogramacion'])->name('dashboard.contingencias.historial');
    Route::post('/dashboard/fases/generar-examenes-pendientes', [\App\Http\Controllers\FasesYDictamenesController::class, 'generarExamenesPendientes'])->name('fases.generar_examenes_pendientes');
    Route::get('/institucional/firmas', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'listarFirmas'])->name('institucional.firmas.listar');
    Route::post('/institucional/firmas/guardar', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'guardarFirmaAutografa'])->name('institucional.firmas.guardar');
    Route::get('/institucional/egresados', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'listarEgresados'])->name('institucional.egresados.listar');
    Route::post('/institucional/egresados/registrar', [\App\Http\Controllers\OrientadorYContingenciasController::class, 'registrarEgresado'])->name('institucional.egresados.registrar');
    Route::get('/institucional/convocatorias', [\App\Http\Controllers\FasesYDictamenesController::class, 'listarConvocatorias'])->name('convocatorias.listar');
    Route::post('/institucional/convocatorias/crear', [\App\Http\Controllers\FasesYDictamenesController::class, 'crearConvocatoria'])->name('convocatorias.crear');
    Route::post('/institucional/convocatorias/actualizar', [\App\Http\Controllers\FasesYDictamenesController::class, 'actualizarConvocatoria'])->name('convocatorias.actualizar');
    Route::post('/institucional/convocatorias/activar', [\App\Http\Controllers\FasesYDictamenesController::class, 'activarConvocatoria'])->name('convocatorias.activar');
    Route::post('/institucional/convocatorias/inscribir-plantel', [\App\Http\Controllers\FasesYDictamenesController::class, 'inscribirPlantelConvocatoria'])->name('convocatorias.inscribir_plantel');

    Route::get('/institucional/plantillas', [\App\Http\Controllers\PlantillasDocumentosController::class, 'listar'])->name('institucional.plantillas.listar');
    Route::get('/institucional/plantillas/{codigo}/bloques', [\App\Http\Controllers\PlantillasDocumentosController::class, 'obtenerBloques'])->name('institucional.plantillas.bloques');
    Route::get('/institucional/plantillas/{codigo}/previsualizar', [\App\Http\Controllers\PlantillasDocumentosController::class, 'previsualizar'])->name('institucional.plantillas.previsualizar');
    Route::get('/institucional/plantillas/{codigo}/pdf', [\App\Http\Controllers\PlantillasDocumentosController::class, 'exportarPdf'])->name('institucional.plantillas.pdf');
    Route::post('/institucional/plantillas/subir-imagen', [\App\Http\Controllers\PlantillasDocumentosController::class, 'subirImagenCanvas'])->name('institucional.plantillas.subir-imagen');
    Route::post('/institucional/plantillas/guardar', [\App\Http\Controllers\PlantillasDocumentosController::class, 'guardar'])->name('institucional.plantillas.guardar');

    Route::post('/dashboard/alumnos/registrar', [\App\Http\Controllers\ParticipantesInstitucionalesController::class, 'registrarParticipantePlantel'])->name('dashboard.alumnos.registrar');
    Route::post('/dashboard/alumnos/importar-csv', [\App\Http\Controllers\ParticipantesInstitucionalesController::class, 'importarParticipantesCsvPlantel'])->name('dashboard.alumnos.importar_csv');
    Route::post('/dashboard/examen/ensamblar', [\App\Http\Controllers\ParticipantesInstitucionalesController::class, 'ensamblarExamenParticipante'])->name('dashboard.examen.ensamblar');
});

Route::post('/dashboard/admin/saneamiento-demos', [\App\Http\Controllers\PreferenciaUsuarioController::class, 'ejecutarSaneamientoDemos'])->name('admin.saneamiento_demos')->middleware('auth');




// =========================================================================

// 8. Rutas del Directorio y Gestión de Planteles EMS (Filtros, Participación, Edición y Logotipos)

// =========================================================================

Route::get('/dashboard/codigo-postal/consultar', [\App\Http\Controllers\PlantelesEmsController::class, 'consultarCodigoPostal'])->name('dashboard.codigo_postal.consultar')->middleware('auth');

Route::get('/dashboard/ubicaciones/estados', [\App\Http\Controllers\PlantelesEmsController::class, 'obtenerEstadosNacionalesV1'])->name('dashboard.ubicaciones.estados')->middleware('auth');

Route::get('/dashboard/ubicaciones/municipios', [\App\Http\Controllers\PlantelesEmsController::class, 'obtenerMunicipiosNacionalesV1'])->name('dashboard.ubicaciones.municipios')->middleware('auth');

Route::get('/dashboard/ubicaciones/asentamientos', [\App\Http\Controllers\PlantelesEmsController::class, 'obtenerAsentamientosNacionalesV1'])->name('dashboard.ubicaciones.asentamientos')->middleware('auth');

Route::get('/dashboard/ubicaciones/buscar', [\App\Http\Controllers\PlantelesEmsController::class, 'buscarUbicacionesV1'])->name('dashboard.ubicaciones.buscar')->middleware('auth');

Route::get('/dashboard/planteles-ems/datos', [\App\Http\Controllers\PlantelesEmsController::class, 'datos'])->name('planteles_ems.datos')->middleware('auth');

Route::get('/dashboard/planteles-ems/listar', [\App\Http\Controllers\PlantelesEmsController::class, 'index'])->name('planteles_ems.listar')->middleware('auth');

Route::get('/dashboard/planteles-ems/disponibles', [\App\Http\Controllers\PlantelesEmsController::class, 'disponibles'])->name('planteles_ems.disponibles')->middleware('auth');

Route::get('/dashboard/planteles-ems/consultar-curp-director', [\App\Http\Controllers\PlantelesEmsController::class, 'consultarCurpDirector'])->name('planteles_ems.consultar_curp_director')->middleware('auth');

Route::post('/dashboard/planteles-ems/inscribir-participante', [\App\Http\Controllers\PlantelesEmsController::class, 'inscribirParticipante'])->name('planteles_ems.inscribir_participante')->middleware('auth');

Route::post('/dashboard/planteles-ems/quitar-participante', [\App\Http\Controllers\PlantelesEmsController::class, 'quitarParticipante'])->name('planteles_ems.quitar_participante')->middleware('auth');

Route::post('/dashboard/planteles-ems/{clave}/validar-participante', [\App\Http\Controllers\PlantelesEmsController::class, 'validarParticipante'])->name('planteles_ems.validar_participante')->middleware('auth');

Route::get('/dashboard/planteles-ems/{clave}', [\App\Http\Controllers\PlantelesEmsController::class, 'obtener'])->name('planteles_ems.obtener')->middleware('auth');

Route::post('/dashboard/planteles-ems/{clave}/participacion', [\App\Http\Controllers\PlantelesEmsController::class, 'conmutarParticipacion'])->name('planteles_ems.participacion')->middleware('auth');

Route::post('/dashboard/planteles-ems/{clave}/inscribir-convocatoria', [\App\Http\Controllers\PlantelesEmsController::class, 'inscribirConvocatoria'])->name('planteles_ems.inscribir_convocatoria')->middleware('auth');

Route::post('/dashboard/planteles-ems/{clave}/guardar', [\App\Http\Controllers\PlantelesEmsController::class, 'guardar'])->name('planteles_ems.guardar')->middleware('auth');

Route::post('/dashboard/subsistemas/{codigo}/logotipo', [\App\Http\Controllers\PlantelesEmsController::class, 'guardarLogotipoSubsistema'])->name('subsistemas.logotipo')->middleware('auth:web,api');

Route::get('/activar-plantel/{token}', [\App\Http\Controllers\PlantelesEmsController::class, 'confirmarActivacionPlantel'])->name('plantel.activar');



// Gestión institucional de alumnos y docentes para directores EMS (PLA-100)

Route::post('/institucional/alumnos/{folio}/actualizar', [\App\Http\Controllers\PlantelesEmsController::class, 'actualizarAlumnoInstitucional'])->name('institucional.alumnos.actualizar')->middleware('auth:web,api');

Route::post('/dashboard/planteles-ems/docentes/registrar', [\App\Http\Controllers\PlantelesEmsController::class, 'registrarDocenteInstitucional'])->name('planteles_ems.docentes.registrar')->middleware('auth:web,api');
Route::get('/dashboard/planteles/buscar', [\App\Http\Controllers\PlantelesEmsController::class, 'buscarPlantelesAsync'])->name('dashboard.planteles.buscar')->middleware('auth:web,api');
Route::post('/dashboard/planteles-ems/docentes/editar', [\App\Http\Controllers\PlantelesEmsController::class, 'editarPersonalPlantel'])->name('planteles_ems.docentes.editar')->middleware('auth:web,api');
Route::post('/dashboard/planteles-ems/docentes/estado', [\App\Http\Controllers\PlantelesEmsController::class, 'alternarEstadoPersonalPlantel'])->name('planteles_ems.docentes.estado')->middleware('auth:web,api');
Route::post('/dashboard/planteles-ems/docentes/ejes', [\App\Http\Controllers\PlantelesEmsController::class, 'sincronizarEjesPersonalPlantel'])->name('planteles_ems.docentes.ejes')->middleware('auth:web,api');
Route::post('/dashboard/planteles-ems/docentes/roles', [\App\Http\Controllers\PlantelesEmsController::class, 'gestionarRolPersonalPlantel'])->name('planteles_ems.docentes.roles')->middleware('auth:web,api');



















// =========================================================================

// 9. Rutas del Sistema RBAC Institucional de 3 Niveles y Modo Simulación (PLA-085)

// =========================================================================

Route::middleware('auth:web,api')->group(function () {
    Route::post('/institucional/detener-simulacion', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'detenerSimulacion'])->name('institucional.detener_simulacion');
    Route::post('/institucional/cambiar-perfil', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'cambiarPerfilActivo'])->name('institucional.cambiar_perfil');
    Route::get('/institucional/contexto-rbac', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'obtenerContextoRbac'])->name('institucional.contexto_rbac');
    Route::post('/institucional/evaluar-sustentante', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'evaluarSustentante'])->name('institucional.evaluar_sustentante');
    Route::post('/institucional/rbac/asignar-rol', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'asignarRolRbac'])->name('institucional.rbac.asignar_rol');
    Route::post('/institucional/rbac/revocar-rol', [\App\Http\Controllers\ResultadosInstitucionalesController::class, 'revocarRolRbac'])->name('institucional.rbac.revocar_rol');
});



// =========================================================================

// 10. Rutas de Gestión de Roles Personalizados y Accesos Granulares (PLA-097)

// =========================================================================

Route::middleware(['auth:web,api', 'role:ADM,SUPER_ADMIN,DIR_ITNN,SUB_ACAD'])->prefix('dashboard/rbac')->group(function () {

    Route::post('/roles', [\App\Http\Controllers\RbacGestionController::class, 'crearRol'])->name('rbac.roles.crear');

    Route::put('/roles/{codigo_rol}', [\App\Http\Controllers\RbacGestionController::class, 'actualizarRol'])->name('rbac.roles.actualizar');

    Route::get('/permisos', [\App\Http\Controllers\RbacGestionController::class, 'listarPermisosFilas'])->name('rbac.permisos.listar');

    Route::post('/permisos', [\App\Http\Controllers\RbacGestionController::class, 'guardarPermisoCatalogo'])->name('rbac.permisos.guardar');

    Route::get('/roles/{codigo_rol}/permisos', [\App\Http\Controllers\RbacGestionController::class, 'obtenerPermisosRol'])->name('rbac.roles.permisos');

    Route::post('/roles/{codigo_rol}/permisos', [\App\Http\Controllers\RbacGestionController::class, 'guardarPermisos'])->name('rbac.roles.guardar_permisos');

    Route::delete('/roles/{codigo_rol}', [\App\Http\Controllers\RbacGestionController::class, 'eliminarRol'])->name('rbac.roles.eliminar');

    Route::get('/usuarios/buscar', [\App\Http\Controllers\RbacGestionController::class, 'buscarUsuarios'])->name('rbac.usuarios.buscar');

    Route::post('/usuarios/actualizar', [\App\Http\Controllers\RbacGestionController::class, 'actualizarUsuario'])->name('rbac.usuarios.actualizar');

    Route::post('/usuarios/estado', [\App\Http\Controllers\RbacGestionController::class, 'alternarEstadoUsuario'])->name('rbac.usuarios.estado');

    Route::post('/usuarios/ejes', [\App\Http\Controllers\RbacGestionController::class, 'sincronizarEjesUsuario'])->name('rbac.usuarios.ejes');

    Route::post('/usuarios/asignar-rol', [\App\Http\Controllers\RbacGestionController::class, 'asignarRolUsuario'])->name('rbac.usuarios.asignar_rol');

    Route::post('/usuarios/revocar-rol', [\App\Http\Controllers\RbacGestionController::class, 'revocarRolUsuario'])->name('rbac.usuarios.revocar_rol');

    // M:N Perfiles de Usuario (PLA-101)
    Route::get('/perfiles', [\App\Http\Controllers\RbacGestionController::class, 'listarPerfiles'])->name('rbac.perfiles.listar');
    Route::post('/perfiles', [\App\Http\Controllers\RbacGestionController::class, 'crearPerfil'])->name('rbac.perfiles.crear');
    Route::post('/usuarios/asignar-perfil', [\App\Http\Controllers\RbacGestionController::class, 'asignarPerfilUsuario'])->name('rbac.usuarios.asignar_perfil');
    Route::post('/usuarios/revocar-perfil', [\App\Http\Controllers\RbacGestionController::class, 'revocarPerfilUsuario'])->name('rbac.usuarios.revocar_perfil');

    // Asignación de Plantel Institucional a Usuario (PLA-104)
    Route::post('/usuarios/asignar-plantel', [\App\Http\Controllers\RbacGestionController::class, 'asignarPlantelUsuario'])->name('rbac.usuarios.asignar_plantel');

});

// Consulta Pública de Constancias y Reconocimientos en el Libro Maestro (PLA-101)
Route::get('/api/public/certificados/consultar', [\App\Http\Controllers\PsicometricoEstudianteController::class, 'consultarFolioLibroMaestro'])->middleware('throttle:30,1')->name('public.certificados.consultar');

// =========================================================================
// 11. Generador de Reconocimientos v3.4 — API Estudio Visual, DRM y Portal QR (PLA-155)
// =========================================================================

// API pública de verificación QR (portal consolidado en GET /verificar-documento/{folio?} arriba; sin colisión con /verificar/{token})
Route::get('/api/public/verificar-documento/{codigo}', [\App\Http\Controllers\QrVerificationController::class, 'consultarApi'])
    ->middleware('throttle:60,1')
    ->name('api.public.verificar_documento');

// Estudio Visual v3.4 pantalla completa (protegido auth + roles SUPER_ADMIN, ADM, DIR_ITNN, SUB_ACAD)
Route::get('/dashboard/reconocimientos/estudio/{idPlantilla?}', [\App\Http\Controllers\ReconocimientosStudioController::class, 'mostrarEstudio'])
    ->middleware('auth')
    ->name('reconocimientos.estudio');

// Descarga temporal firmada (TTL 5 min) con aislamiento RBAC/ABAC y auditoría SP-Only
Route::get('/dashboard/reconocimientos/emisiones/{emisionId}/descargar', [\App\Http\Controllers\ReconocimientosStudioController::class, 'descargarEmisionFirmada'])
    ->middleware(['auth:web,api', 'signed'])
    ->name('reconocimientos.emisiones.descargar_firmada');

// API autenticada del Estudio Visual v3.4, Versionado, Asignación, Emisión y DRM
Route::middleware('auth:web,api')->prefix('api/reconocimientos/v34')->name('reconocimientos.v34.')->group(function () {
    Route::get('/plantillas', [\App\Http\Controllers\ReconocimientosStudioController::class, 'listar'])->name('plantillas.listar');
    Route::get('/plantillas/{id}', [\App\Http\Controllers\ReconocimientosStudioController::class, 'obtener'])->name('plantillas.obtener');
    Route::post('/plantillas', [\App\Http\Controllers\ReconocimientosStudioController::class, 'guardar'])->name('plantillas.guardar');
    Route::post('/plantillas/{id}/clonar', [\App\Http\Controllers\ReconocimientosStudioController::class, 'clonar'])->name('plantillas.clonar');
    Route::post('/plantillas/{id}/activar', [\App\Http\Controllers\ReconocimientosStudioController::class, 'activarPlantilla'])->name('plantillas.activar');
    Route::post('/plantillas/{id}/desactivar', [\App\Http\Controllers\ReconocimientosStudioController::class, 'desactivarPlantilla'])->name('plantillas.desactivar');
    Route::post('/plantillas/{id}/publicar', [\App\Http\Controllers\ReconocimientosStudioController::class, 'publicarVersion'])->name('plantillas.publicar');
    Route::get('/origenes-datos', [\App\Http\Controllers\ReconocimientosStudioController::class, 'origenesDatos'])->name('origenes_datos');
    Route::post('/media/upload', [\App\Http\Controllers\ReconocimientosStudioController::class, 'subirImagenMedia'])->name('media.upload');
    Route::get('/logos/historial', [\App\Http\Controllers\ReconocimientosStudioController::class, 'historialLogos'])->name('logos.historial');
    Route::post('/logos/actualizar', [\App\Http\Controllers\ReconocimientosStudioController::class, 'actualizarLogoVersionado'])->name('logos.actualizar');
    Route::get('/datos-reales-muestra', [\App\Http\Controllers\ReconocimientosStudioController::class, 'datosRealesMuestra'])->name('datos_reales_muestra');
    Route::get('/kardex-estudiante/{curp?}', [\App\Http\Controllers\ReconocimientosStudioController::class, 'descargarKardexEstudiante'])->name('kardex_estudiante');
    Route::get('/verificador-config', [\App\Http\Controllers\ReconocimientosStudioController::class, 'obtenerConfigVerificador'])->name('verificador.config');
    Route::post('/verificador-config', [\App\Http\Controllers\ReconocimientosStudioController::class, 'guardarConfigVerificador'])->name('verificador.guardar');
    Route::post('/convocatorias/asignar', [\App\Http\Controllers\ReconocimientosStudioController::class, 'asignarConvocatoria'])->name('convocatorias.asignar');
    Route::get('/plantillas/{id}/preview', [\App\Http\Controllers\ReconocimientosStudioController::class, 'vistaPreviaSandbox'])->name('plantillas.preview');
    Route::get('/plantillas/{id}/pdf-protegido', [\App\Http\Controllers\ReconocimientosStudioController::class, 'descargarPdfProtegido'])->name('plantillas.pdf_protegido');
    Route::get('/plantillas/{id}/html-protegido', [\App\Http\Controllers\ReconocimientosStudioController::class, 'descargarHtmlProtegido'])->name('plantillas.html_protegido');
    Route::get('/plantillas/{id}/drm-clave', [\App\Http\Controllers\ReconocimientosStudioController::class, 'consultarClaveDrm'])->name('plantillas.drm_clave');
    Route::post('/lotes/emitir', [\App\Http\Controllers\ReconocimientosStudioController::class, 'emitirLote'])->name('lotes.emitir');
    Route::get('/libro-maestro/hojas', [\App\Http\Controllers\ReconocimientosStudioController::class, 'listarLibroMaestro'])->name('libro_maestro.hojas');
});

// =========================================================================
// 12. Bloque B: Editor de Publicaciones, Combos y Mensajería + Brechas A (PLA-157)
// =========================================================================
require __DIR__ . '/publicaciones_v34.php';




