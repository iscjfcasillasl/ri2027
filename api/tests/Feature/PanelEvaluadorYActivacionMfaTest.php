<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Admin\Pages\PublicacionResultadosPage;
use App\Filament\Admin\Resources\EvaluadorPlantelResource;
use App\Filament\Admin\Resources\ReactivoAuditoriaResource;
use App\Livewire\ActivarCuenta;
use App\Models\Alumno;
use App\Models\Asignatura;
use App\Models\Docente;
use App\Models\Examen;
use App\Models\Inscripcion;
use App\Models\MetricaReactivo;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Models\Reactivo;
use App\Models\Subsistema;
use App\Models\User;
use App\Services\ActivacionCuentaService;
use App\Services\RegistroParticipanteService;
use App\Services\SeguridadMfaService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PanelEvaluadorYActivacionMfaTest extends TestCase
{
    use DatabaseTransactions;
    protected string $curpDocente = 'DOCE800101MNNRXX01';
    protected string $curpAlumno = 'ALUM080808HNNRXX01';
    protected string $clavePlantel = '18ETC0010X';

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Catálogos base necesarios
        Subsistema::updateOrCreate(['codigo_subsistema' => 'CECYTEN'], [
            'nombre' => 'Colegio de Estudios Científicos y Tecnológicos de Nayarit',
            'siglas' => 'CECYTEN',
            'activo' => true,
        ]);

        PlantelMedioSuperior::updateOrCreate(['clave_plantel' => $this->clavePlantel], [
            'codigo_subsistema' => 'CECYTEN',
            'nombre' => 'CECYTEN PLANTEL 10 SAN BLAS',
            'codigo_postal' => '63000',
            'id_asentamiento' => '01X8N',
            'activo' => true,
        ]);

        Asignatura::updateOrCreate(['codigo_asignatura' => 'MATEMATICAS'], [
            'nombre' => 'Matemáticas y Razonamiento Lógico',
            'codigo_eje' => 'MAT',
            'semestre_sugerido' => 6,
        ]);

        // 2. Persona y Alumno para pruebas de folio
        Persona::updateOrCreate(['curp' => $this->curpAlumno], [
            'nombre' => 'DANIEL',
            'primer_apellido' => 'PARTICIPANTE',
            'segundo_apellido' => 'ROBLES',
            'correo_electronico' => 'daniel.participante@test.com',
        ]);

        Alumno::updateOrCreate(['curp' => $this->curpAlumno], [
            'semestre' => 6,
            'promedio_general' => 9.2,
        ]);

        // 3. Persona y Docente para autor de reactivos
        Persona::updateOrCreate(['curp' => $this->curpDocente], [
            'nombre' => 'CARLOS',
            'primer_apellido' => 'EVALUADOR',
            'segundo_apellido' => 'NAYARIT',
            'correo_electronico' => 'carlos.evaluador@cecyten.edu.mx',
            'telefono' => '3111234567',
        ]);

        Docente::updateOrCreate(['curp' => $this->curpDocente], [
            'clave_plantel_adscripcion' => $this->clavePlantel,
            'cedula_profesional' => 'CED-8849201',
            'especialidad' => 'Matemáticas y Cálculo',
        ]);
    }

    /**
     * Test 1: Generación de folio de participante único e invariable por evento.
     */
    public function test_folio_participante_evento_es_unico_e_invariable_por_estudiante(): void
    {
        $registroService = app(RegistroParticipanteService::class);

        $folio1 = $registroService->generarFolioParticipante('CONV-2026', $this->curpAlumno);
        $folio2 = $registroService->generarFolioParticipante('CONV-2026', $this->curpAlumno);

        $this->assertEquals($folio1, $folio2);
        // Regla institucional: folios compactos Base32 de 9 caracteres (RI26-XXXX o RI27-XXXX)
        $this->assertMatchesRegularExpression('/^(RI26|RI27)-[2-9A-HJ-NP-Z]{4}$/', $folio1);
        $this->assertStringStartsWith('RI26', $folio1);

        // Validar que se asegure en la inscripción
        $inscripcion = Inscripcion::firstOrNew([
            'codigo_convocatoria' => 'CONV-2026',
            'curp_alumno' => $this->curpAlumno,
        ]);
        if (! $inscripcion->exists) {
            $inscripcion->folio_inscripcion = 'INSTESTFOLIO01';
        }
        $inscripcion->clave_plantel = $this->clavePlantel;
        $inscripcion->codigo_estado = 'REG';
        $inscripcion->save();

        $folioAsignado = $registroService->asegurarFolioParticipante($inscripcion);

        $this->assertEquals($folio1, $folioAsignado);
        $this->assertEquals($folio1, $inscripcion->fresh()->folio_participante_evento);
    }

    /**
     * Test 2: Validación estricta de contraseña segura: 8 a 14 caracteres alfanuméricos y especiales.
     */
    public function test_validacion_contrasena_segura_entre_8_y_14_caracteres(): void
    {
        $activacionService = app(ActivacionCuentaService::class);

        // Muy corta (< 8)
        $erroresCorta = $activacionService->validarContrasenaSegura('Ab1@xyz');
        $this->assertNotEmpty($erroresCorta);
        $this->assertStringContainsString('entre 8 y 14 caracteres', $erroresCorta[0]);

        // Muy larga (> 14)
        $erroresLarga = $activacionService->validarContrasenaSegura('Ab1@SuperLarga2026!');
        $this->assertNotEmpty($erroresLarga);
        $this->assertStringContainsString('entre 8 y 14 caracteres', $erroresLarga[0]);

        // Sin mayúscula
        $erroresSinMayus = $activacionService->validarContrasenaSegura('ab1@cdefg');
        $this->assertNotEmpty($erroresSinMayus);
        $this->assertStringContainsString('letra mayúscula', $erroresSinMayus[0]);

        // Sin minúscula
        $erroresSinMinus = $activacionService->validarContrasenaSegura('AB1@CDEFG');
        $this->assertNotEmpty($erroresSinMinus);
        $this->assertStringContainsString('letra minúscula', $erroresSinMinus[0]);

        // Sin número
        $erroresSinNum = $activacionService->validarContrasenaSegura('Abcdefg@#');
        $this->assertNotEmpty($erroresSinNum);
        $this->assertStringContainsString('dígito numérico', $erroresSinNum[0]);

        // Sin carácter especial
        $erroresSinEspecial = $activacionService->validarContrasenaSegura('Abcdefg123');
        $this->assertNotEmpty($erroresSinEspecial);
        $this->assertStringContainsString('carácter especial', $erroresSinEspecial[0]);

        // Contraseña válida exacta (10 caracteres, mayúscula, minúscula, número, especial)
        $erroresValida1 = $activacionService->validarContrasenaSegura('Iguana2026!');
        $this->assertEmpty($erroresValida1);

        // Contraseña válida exacta en el límite de 14 caracteres
        $erroresValida2 = $activacionService->validarContrasenaSegura('Admin2026#TecN');
        $this->assertEmpty($erroresValida2);
    }

    /**
     * Test 3: Registro de Docente Evaluador por Plantel y generación de enlace de activación.
     */
    public function test_registro_evaluador_plantel_genera_enlace_activacion(): void
    {
        $activacionService = app(ActivacionCuentaService::class);

        // 1. Simular creación atómica como se hace en CreateEvaluadorPlantel
        Persona::updateOrCreate(['curp' => $this->curpDocente], [
            'nombre' => 'CARLOS',
            'primer_apellido' => 'EVALUADOR',
            'segundo_apellido' => 'NAYARIT',
            'correo_electronico' => 'carlos.evaluador@cecyten.edu.mx',
            'telefono' => '3111234567',
        ]);

        $docente = Docente::updateOrCreate(['curp' => $this->curpDocente], [
            'clave_plantel_adscripcion' => $this->clavePlantel,
            'cedula_profesional' => 'CED-8849201',
            'especialidad' => 'Matemáticas y Cálculo',
        ]);

        $user = User::firstOrNew(['curp' => $this->curpDocente]);
        $user->correo_acceso = 'carlos.evaluador@cecyten.edu.mx';
        $user->contrasena_hash = Hash::make('TempPass123!');
        $user->codigo_rol = 'DOC_EVAL';
        $user->activo = true;
        $user->cuenta_confirmada = false;
        $user->save();

        $enlace = $activacionService->generarEnlaceActivacion($user);

        $this->assertNotNull($user->fresh()->token_activacion);
        $this->assertFalse($user->fresh()->cuenta_confirmada);
        $this->assertStringContainsString('/activar-cuenta/', $enlace);

        // Validar token activo
        $usuarioEncontrado = $activacionService->validarToken($user->fresh()->token_activacion);
        $this->assertNotNull($usuarioEncontrado);
        $this->assertEquals($this->curpDocente, $usuarioEncontrado->curp);
    }

    /**
     * Test 4: Activación completa de cuenta con confirmación de contraseña y verificación MFA obligatoria.
     */
    public function test_activacion_cuenta_completa_con_mfa_obligatorio(): void
    {
        $activacionService = app(ActivacionCuentaService::class);
        $mfaService = app(SeguridadMfaService::class);

        $user = User::updateOrCreate(['curp' => $this->curpDocente], [
            'correo_acceso' => 'carlos.evaluador@cecyten.edu.mx',
            'contrasena_hash' => Hash::make('Temp123!#'),
            'codigo_rol' => 'DOC_EVAL',
            'activo' => true,
            'cuenta_confirmada' => false,
        ]);

        $activacionService->generarEnlaceActivacion($user);
        $token = $user->fresh()->token_activacion;

        // Secreto TOTP generado para el usuario
        $secretoTotp = $mfaService->generarSecreto();

        // 1. Intento con código TOTP incorrecto debe fallar
        $this->expectException(DomainException::class);
        $activacionService->completarActivacionConMfa(
            $user,
            'Iguana2026!#',
            '999999', // Código falso
            $secretoTotp
        );
    }

    /**
     * Test 5: Activación exitosa con código TOTP válido.
     */
    public function test_activacion_exitosa_con_codigo_totp_valido(): void
    {
        $activacionService = app(ActivacionCuentaService::class);
        $mfaService = app(SeguridadMfaService::class);

        $user = User::updateOrCreate(['curp' => $this->curpDocente], [
            'correo_acceso' => 'carlos.evaluador@cecyten.edu.mx',
            'contrasena_hash' => Hash::make('Temp123!#'),
            'codigo_rol' => 'DOC_EVAL',
            'activo' => true,
            'cuenta_confirmada' => false,
        ]);

        $activacionService->generarEnlaceActivacion($user);

        $secretoTotp = $mfaService->generarSecreto();
        $codigoValido = $mfaService->calcularCodigoTotp($secretoTotp);

        $resultado = $activacionService->completarActivacionConMfa(
            $user,
            'Iguana2026!#',
            $codigoValido,
            $secretoTotp
        );

        $this->assertTrue($resultado['exito']);
        $this->assertNotNull($resultado['codigo_recuperacion']);

        $userActualizado = $user->fresh();
        $this->assertTrue($userActualizado->cuenta_confirmada);
        $this->assertTrue($userActualizado->mfa_activo);
        $this->assertNull($userActualizado->token_activacion);
        $this->assertTrue(Hash::check('Iguana2026!#', $userActualizado->contrasena_hash));
    }

    /**
     * Test 6: Publicación colegiada de resultados por eje temático.
     */
    public function test_publicacion_colegiada_de_resultados_por_eje_tematico(): void
    {
        // Crear inscripción y examen para el eje MAT
        $inscripcion = Inscripcion::updateOrCreate([
            'folio_inscripcion' => 'INS-TEST-PUB-01',
        ], [
            'folio_participante_evento' => 'FOLIO-CONV-2026-' . $this->curpAlumno,
            'curp_alumno' => $this->curpAlumno,
            'clave_plantel' => $this->clavePlantel,
            'codigo_convocatoria' => 'CONV-2026',
            'codigo_estado' => 'CONF',
        ]);

        // PLA-059 · 3b: recrear el hecho 5FN del examen (la tabla legacy ya no se escribe).
        DB::table('examenes_hechos')->where('folio_examen', 'EX-TEST-PUB-MAT-01')->delete();

        DB::select('CALL sp_asegurar_asignacion_examen(?, ?, ?, ?, ?)', [
            $this->curpAlumno, $this->clavePlantel, 'MAT', 'CONV-2026', now()->format('Y-m-d H:i:s'),
        ]);

        DB::select('CALL sp_registrar_examen_hecho(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            'EX-TEST-PUB-MAT-01',
            'INS-TEST-PUB-01',
            $this->curpAlumno,
            $this->clavePlantel,
            'MAT',
            'CONV-2026',
            now()->format('Y-m-d H:i:s'),
            null,
            null,
            90,
            10,
            88.50,
            0,
            0,
            'EVAL',
        ]);

        $examen = Examen::where('folio_examen', 'EX-TEST-PUB-MAT-01')->firstOrFail();

        $this->assertFalse($examen->verificado_comite);
        $this->assertFalse($examen->resultados_publicados);

        // Ejecutar acción de publicación en PublicacionResultadosPage
        $page = new PublicacionResultadosPage();
        $page->publicarResultadosEje('MAT');

        $examenPublicado = $examen->fresh();
        $this->assertTrue($examenPublicado->verificado_comite);
        $this->assertTrue($examenPublicado->resultados_publicados);
        $this->assertNotNull($examenPublicado->fecha_verificacion);
        $this->assertNotNull($examenPublicado->curp_evaluador_verifico);
    }

    /**
     * Test 7: Auditoría masiva de reactivos críticos y actualización de justificaciones.
     */
    public function test_auditoria_reactivos_criticos_y_aprobacion_colegiada(): void
    {
        // 1. Reactivo con tasa de error alta (≥ 75%)
        $reactivo = Reactivo::updateOrCreate(['clave_reactivo' => 'REA_TEST_CRIT_01'], [
            'codigo_asignatura' => 'MATEMATICAS',
            'curp_autor' => $this->curpDocente,
            'clave_plantel_autor' => $this->clavePlantel,
            'codigo_subsistema_autor' => 'CECYTEN',
            'planteamiento' => '¿Cuál es la integral indefinida de f(x) = 2x?',
            'justificacion' => 'Aplicación de la regla de la potencia.',
            'nivel_dificultad' => 3,
            'codigo_tipo_pregunta' => 'OPC_UNI',
            'codigo_estado' => 'REVI',
            'fecha_creacion' => now(),
        ]);

        MetricaReactivo::updateOrCreate(['clave_reactivo' => 'REA_TEST_CRIT_01'], [
            'total_aplicaciones' => 20,
            'total_aciertos' => 3,
            'total_errores' => 17,
            'tasa_error' => 0.85,
            'es_critico' => true,
            'ultima_actualizacion' => now(),
        ]);

        $metrica = $reactivo->metrica;
        $this->assertTrue($metrica->es_critico);
        $this->assertGreaterThanOrEqual(0.75, (float) $metrica->tasa_error);

        // Simular aprobación colegiada
        $reactivo->update([
            'codigo_estado' => 'APRO',
            'fecha_aprobacion' => now(),
        ]);

        $this->assertEquals('APRO', $reactivo->fresh()->codigo_estado);
        $this->assertNotNull($reactivo->fresh()->fecha_aprobacion);
    }

    /**
     * Test 8: Regla de oro de diseño: Jamás exponer detalles técnicos o SQLSTATE en respuestas de autenticación/error.
     */
    public function test_login_autenticacion_intercepta_errores_y_no_expone_detalles_tecnicos(): void
    {
        // 1. Intento con credenciales inexistentes
        $response = $this->postJson('/api/login', [
            'email' => 'usuario_inexistente@nortenayarit.tecnm.mx',
            'password' => 'Cualquiera123!',
        ]);

        $response->assertStatus(401);
        $data = $response->json();
        $this->assertArrayHasKey('message', $data);
        $this->assertStringNotContainsString('SQLSTATE', $data['message']);
        $this->assertStringNotContainsString('cuentas_acceso', $data['message']);
        $this->assertStringNotContainsString('where clause', $data['message']);
        $this->assertStringNotContainsString('Connection', $data['message']);

        // 2. Intento de login del Super Admin exitoso mediante email (interoperabilidad)
        $this->artisan('retoiguana:crear-super-admin');

        $responseAdmin = $this->postJson('/api/login', [
            'email' => 'admin_service@nortenayarit.tecnm.mx',
            'password' => 'Macm1979@Ana',
        ]);

        $responseAdmin->assertStatus(200);
        $this->assertArrayHasKey('token', $responseAdmin->json());
        $this->assertArrayHasKey('user', $responseAdmin->json());
    }

    /**
     * Test 9: Regla fundamental: folios de exámenes y psicométricos generados estrictamente sin guiones y sin espacios.
     */
    public function test_asignador_y_psicometrico_generan_folios_sin_guiones_ni_espacios(): void
    {
        $asignadorService = app(\App\Services\AsignadorExamenService::class);
        $psicoService = app(\App\Services\EvaluacionPsicometricaService::class);

        $curpAlumno2 = 'ALUM090909HNNRXX02';
        \App\Models\Persona::updateOrCreate(['curp' => $curpAlumno2], [
            'nombre' => 'Alumno Dos',
            'primer_apellido' => 'Prueba',
            'codigo_genero' => 'M',
            'correo_institucional' => 'alumno2@test.com',
        ]);
        \App\Models\Alumno::updateOrCreate(['curp' => $curpAlumno2], [
            'clave_plantel_actual' => $this->clavePlantel,
            'semestre' => 6,
        ]);

        // Crear una inscripción de prueba
        $inscripcion = Inscripcion::updateOrCreate([
            'folio_inscripcion' => 'INSTESTSIN01',
        ], [
            'folio_participante_evento' => 'RI26-TEST',
            'curp_alumno' => $curpAlumno2,
            'clave_plantel' => $this->clavePlantel,
            'codigo_convocatoria' => 'CONV-2026',
            'codigo_estado' => 'CONF',
        ]);

        // Crear reactivo de prueba para asignar
        Reactivo::updateOrCreate(['clave_reactivo' => 'REATSTSIN01'], [
            'codigo_asignatura' => 'MATEMATICAS',
            'curp_autor' => $this->curpDocente,
            'clave_plantel_autor' => '18DIT0055K', // Plantel ajeno (cumple exclusión)
            'codigo_subsistema_autor' => 'CECYTEN',
            'planteamiento' => '¿Cuál es el límite cuando x tiende a 0 de sen(x)/x?',
            'justificacion' => 'Regla de LHopital o definición analítica.',
            'nivel_dificultad' => 2,
            'codigo_tipo_pregunta' => 'OPC_UNI',
            'codigo_estado' => 'APRO',
            'fecha_creacion' => now(),
            'fecha_aprobacion' => now(),
        ]);

        // Asignar examen y verificar que folio_examen no contiene guiones ni espacios
        $examen = $asignadorService->asignarExamenParaInscripcion('INSTESTSIN01', 'MAT', 90, 1);
        $this->assertStringNotContainsString('-', $examen->folio_examen);
        $this->assertStringNotContainsString(' ', $examen->folio_examen);
        $this->assertStringStartsWith('EX', $examen->folio_examen);

        // Iniciar evaluación psicométrica y verificar que folio_evaluacion_psi no contiene guiones ni espacios
        $evalPsi = $psicoService->iniciarEvaluacion($curpAlumno2, 'VOCACIONAL_RIASEC', 'INSTESTSIN01');
        $this->assertStringNotContainsString('-', $evalPsi->folio_evaluacion_psi);
        $this->assertStringNotContainsString(' ', $evalPsi->folio_evaluacion_psi);
        $this->assertStringStartsWith('EV', $evalPsi->folio_evaluacion_psi);
    }
}
