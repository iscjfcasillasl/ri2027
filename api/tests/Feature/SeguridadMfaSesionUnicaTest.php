<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\VerificarSesionUnica;
use App\Livewire\SalaExamen;
use App\Models\Alumno;
use App\Models\Examen;
use App\Models\ExamenReactivo;
use App\Models\Inscripcion;
use App\Models\OpcionRespuesta;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Models\Reactivo;
use App\Models\RespuestaAlumno;
use App\Models\Subsistema;
use App\Models\User;
use App\Services\AutenticacionSesionUnicaService;
use App\Services\ExamenCronometradoService;
use App\Services\SeguridadMfaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SeguridadMfaSesionUnicaTest extends TestCase
{
    protected string $correoAdmin = 'admin_service@nortenayarit.tecnm.mx';
    protected string $curpAlumno = 'ALUM070707HNNSEC01';
    protected string $folioExamen = 'EX-TEST-MFA-SEC-01';

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Asegurar Super Admin
        $this->artisan('retoiguana:crear-super-admin');

        // 2. Asegurar Alumno con examen de prueba
        Subsistema::updateOrCreate(['codigo_subsistema' => 'DGETI'], ['nombre' => 'DGETI', 'siglas' => 'DGETI', 'activo' => true]);
        PlantelMedioSuperior::updateOrCreate(['clave_plantel' => '18DIT0055K'], [
            'codigo_subsistema' => 'DGETI', 'nombre' => 'CBTIS 55', 'codigo_postal' => '63000', 'id_asentamiento' => '01X8N', 'activo' => true,
        ]);

        Persona::updateOrCreate(['curp' => $this->curpAlumno], [
            'nombre' => 'LORENA', 'primer_apellido' => 'SEGURIDAD', 'correo_electronico' => 'lorena_sec@test.edu',
        ]);
        Alumno::updateOrCreate(['curp' => $this->curpAlumno], ['semestre' => 6, 'promedio_general' => 9.5]);

        DB::table('cuentas_acceso')->updateOrInsert(['curp' => $this->curpAlumno], [
            'correo_acceso' => 'lorena_sec@test.edu',
            'contrasena_hash' => bcrypt('password123'),
            'codigo_rol' => 'ALUM',
            'activo' => true,
        ]);

        // PLA-050: CONV-2026 se conserva como histórico inactivo (una sola activa: CONV2027).
        DB::table('convocatorias')->updateOrInsert(['codigo_convocatoria' => 'CONV-2026'], ['nombre' => 'Reto 2026', 'anio' => 2026, 'activo' => 0]);
        DB::table('cat_ejes_conocimiento')->updateOrInsert(['codigo_eje' => 'MATEMATICAS'], ['nombre' => 'Matemáticas', 'activo' => true]);
        DB::table('asignaturas')->updateOrInsert(['codigo_asignatura' => 'CALC_SEC'], [
            'codigo_eje' => 'MATEMATICAS', 'nombre' => 'Cálculo Seguridad', 'ponderacion_defecto' => 1.0,
        ]);

        Inscripcion::updateOrCreate(['folio_inscripcion' => 'INS-SEC-01'], [
            'curp_alumno' => $this->curpAlumno,
            'clave_plantel' => '18DIT0055K',
            'codigo_convocatoria' => 'CONV-2026',
            'codigo_estado' => 'CONF',
        ]);

        // 3. Crear docente autor válido
        $curpDocente = 'DOCE090909HNNDOC01';
        Persona::updateOrCreate(['curp' => $curpDocente], [
            'nombre' => 'DOCENTE', 'primer_apellido' => 'AUTOR', 'correo_electronico' => 'docente_sec@test.edu',
        ]);
        DB::table('docentes')->updateOrInsert(['curp' => $curpDocente], [
            'clave_plantel_adscripcion' => '18DIT0002B',
        ]);

        // Crear 2 reactivos
        for ($i = 1; $i <= 2; $i++) {
            $clave = "REA_SEC_0{$i}";
            Reactivo::updateOrCreate(['clave_reactivo' => $clave], [
                'codigo_asignatura' => 'CALC_SEC',
                'curp_autor' => $curpDocente,
                'clave_plantel_autor' => '18DIT0002B',
                'codigo_subsistema_autor' => 'DGETI',
                'planteamiento' => "Reactivo Seguridad {$i}",
                'codigo_tipo_pregunta' => 'OPC_UNI',
                'codigo_estado' => 'APRO',
            ]);

            OpcionRespuesta::updateOrCreate(['clave_reactivo' => $clave, 'letra_opcion' => 'A'], ['texto_opcion' => 'Incorrecta', 'es_correcta' => false]);
            OpcionRespuesta::updateOrCreate(['clave_reactivo' => $clave, 'letra_opcion' => 'B'], ['texto_opcion' => 'Correcta B', 'es_correcta' => true]);
        }

        RespuestaAlumno::where('folio_examen', $this->folioExamen)->delete();
        DB::table('examenes_hechos')->where('folio_examen', $this->folioExamen)->delete();

        // PLA-059 · 3b: el examen se crea como hecho 5FN (sin escribir en `examenes`).
        DB::select('CALL sp_asegurar_asignacion_examen(?, ?, ?, ?, ?)', [
            $this->curpAlumno, '18DIT0055K', 'MATEMATICAS', 'CONV-2026', now()->format('Y-m-d H:i:s'),
        ]);

        DB::select('CALL sp_registrar_examen_hecho(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $this->folioExamen,
            'INS-SEC-01',
            $this->curpAlumno,
            '18DIT0055K',
            'MATEMATICAS',
            'CONV-2026',
            now()->format('Y-m-d H:i:s'),
            null,
            null,
            90,
            2,
            null,
            0,
            0,
            'PROG',
        ]);

        DB::select('CALL sp_asignar_reactivo_examen(?, ?, ?, ?)', [$this->folioExamen, 'REA_SEC_01', 1, 1.00]);
        DB::select('CALL sp_asignar_reactivo_examen(?, ?, ?, ?)', [$this->folioExamen, 'REA_SEC_02', 2, 1.00]);
    }

    public function test_super_admin_aprovisionado_con_mfa_activo_y_secreto_valido(): void
    {
        $admin = User::where('correo_acceso', $this->correoAdmin)->first();

        $this->assertNotNull($admin);
        $this->assertEquals('ADMI010101HNNSXX01', $admin->curp);
        $this->assertEquals('ADM', $admin->codigo_rol);
        $this->assertTrue($admin->mfa_activo);
        $this->assertNotEmpty($admin->mfa_secreto);

        $mfaService = new SeguridadMfaService();
        $codigoActual = $mfaService->calcularCodigoTotp($admin->mfa_secreto);

        $this->assertEquals(6, strlen($codigoActual));
        $this->assertTrue($mfaService->verificarCodigoTotp($admin->mfa_secreto, $codigoActual));
        $this->assertFalse($mfaService->verificarCodigoTotp($admin->mfa_secreto, '000000'));

        // Probar código de recuperación
        $this->assertTrue($mfaService->verificarCodigoRecuperacion($admin, 'REC-2026-IGUANA-ADM'));
        $this->assertFalse($mfaService->verificarCodigoRecuperacion($admin, 'CODIGO-FALSO'));
    }

    public function test_sesion_unica_concurrente_invalida_sesion_previa_al_iniciar_en_otra_ventana(): void
    {
        $sesionService = new AutenticacionSesionUnicaService();
        $admin = User::where('correo_acceso', $this->correoAdmin)->first();

        // 1. Iniciar sesión en Terminal A (Ventana 1)
        $tokenTerminalA = $sesionService->registrarInicioSesion($admin);
        session(['token_sesion_activa' => $tokenTerminalA]);

        $this->assertTrue($sesionService->esSesionActivaValida($admin));

        // 2. El usuario inicia sesión en Terminal B (Ventana 2 o Equipo B)
        $tokenTerminalB = $sesionService->registrarInicioSesion($admin->fresh());

        $this->assertNotEquals($tokenTerminalA, $tokenTerminalB);

        // 3. Terminal A (que aún tiene $tokenTerminalA en su sesión) intenta navegar
        session(['token_sesion_activa' => $tokenTerminalA]);
        $this->assertFalse($sesionService->esSesionActivaValida($admin->fresh()));

        // 4. El middleware detecta la colisión y expulsa la sesión vieja
        Auth::login($admin->fresh());
        $middleware = new VerificarSesionUnica($sesionService);

        $request = Request::create('/dashboard/admin', 'GET');
        $respuesta = $middleware->handle($request, function () {
            return response('Acceso permitido');
        });

        // Debe redirigir y cerrar la sesión vieja
        $this->assertTrue($respuesta->isRedirection());
        $this->assertFalse(Auth::check());
    }

    public function test_preservacion_total_de_avance_de_examen_tras_cierre_de_sesion_concurrente(): void
    {
        $examenService = new ExamenCronometradoService();
        $sesionService = new AutenticacionSesionUnicaService();
        $alumno = User::where('curp', $this->curpAlumno)->first();

        // 1. Alumno inicia sesión y comienza a responder su examen
        $token1 = $sesionService->registrarInicioSesion($alumno);
        session(['token_sesion_activa' => $token1]);

        $examenService->iniciarOSincronizarSesion($this->folioExamen);
        $examenService->guardarRespuesta($this->folioExamen, 'REA_SEC_01', 'B');

        // 2. Se inicia sesión en otro equipo (token 2) y la sesión previa caduca
        $token2 = $sesionService->registrarInicioSesion($alumno->fresh());
        session(['token_sesion_activa' => $token2]);

        // 3. Cuando el alumno reingresa en el nuevo equipo, su avance está 100% preservado
        $sesionRestaurada = $examenService->iniciarOSincronizarSesion($this->folioExamen);

        $this->assertArrayHasKey('REA_SEC_01', $sesionRestaurada['respuestas']);
        $this->assertEquals('B', $sesionRestaurada['respuestas']['REA_SEC_01']);
        $this->assertEquals('INIC', $sesionRestaurada['codigo_estado']);
        $this->assertFalse($sesionRestaurada['finalizado']);
    }

    public function test_confidencialidad_al_participante_no_se_le_muestra_resultado_hasta_verificacion_comite(): void
    {
        $examenService = new ExamenCronometradoService();
        $examenService->iniciarOSincronizarSesion($this->folioExamen);

        // Responder reactivo 1 (acierto) y reactivo 2 (error)
        $examenService->guardarRespuesta($this->folioExamen, 'REA_SEC_01', 'B');
        $examenService->guardarRespuesta($this->folioExamen, 'REA_SEC_02', 'A');

        // Concluir el examen
        $examenService->finalizarExamen($this->folioExamen, false);

        // 1. Sincronizar estado del alumno: ¡CALIFICACIÓN Y ACIERTOS DEBEN SER NULOS!
        $sesionAlumno = $examenService->iniciarOSincronizarSesion($this->folioExamen);

        $this->assertTrue($sesionAlumno['finalizado']);
        $this->assertFalse($sesionAlumno['resultados_publicados']);
        $this->assertNull($sesionAlumno['calificacion_obtenida'], "La calificación NO debe ser visible al participante antes de la verificación.");
        $this->assertNull($sesionAlumno['aciertos'], "El conteo de aciertos NO debe ser visible al participante antes de la verificación.");

        // Verificar en componente Livewire que no se exponen los resultados
        Livewire::test(SalaExamen::class, ['folio' => $this->folioExamen])
            ->assertSet('finalizado', true)
            ->assertSet('resultados_publicados', false)
            ->assertSet('calificacion', null)
            ->assertSet('aciertos', null)
            ->assertSee('Respuestas en Custodia del Comité Evaluador');

        // 2. El Comité Evaluador verifica colegiadamente y aprueba la publicación
        $curpEvaluador = 'DOCE010101HNNEEE01';
        $examenService->verificarYPublicarPorComite($this->folioExamen, $curpEvaluador);

        // 3. Una vez publicado por el Comité, los resultados ya son revelados oficialmente
        $sesionPublicada = $examenService->iniciarOSincronizarSesion($this->folioExamen);
        $this->assertTrue($sesionPublicada['resultados_publicados']);
        $this->assertEquals(50.00, $sesionPublicada['calificacion_obtenida']);
        $this->assertEquals(1, $sesionPublicada['aciertos']);
    }
}
