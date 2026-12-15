<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Reactivo;
use App\Models\User;
use App\Services\AsignadorExamenService;
use App\Services\ExamenCronometradoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RefactorizacionIntegralSandboxCmsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * 1. Verifica la existencia de los 3 usuarios demo y la validez de la contraseña estándar.
     */
    public function test_usuarios_demo_sandbox_existen_con_contrasena_valida(): void
    {
        $credenciales = [
            'demo.alumno@retoiguana.mx' => 'ALUM',
            'demo.director@retoiguana.mx' => 'DIR_EMS',
            'demo.coordinador@retoiguana.mx' => 'COORD_EMS',
        ];

        foreach ($credenciales as $correo => $rolEsperado) {
            $user = User::where('correo_acceso', $correo)->first();
            $this->assertNotNull($user, "El usuario demo [{$correo}] debe existir en la base de datos.");
            $this->assertEquals($rolEsperado, $user->codigo_rol);
            $this->assertTrue(
                Hash::check('P@55word&2027', (string) $user->contrasena_hash),
                "La contraseña para [{$correo}] debe coincidir con P@55word&2027"
            );
        }
    }

    /**
     * 2. Verifica el bloqueo estricto de recuperación y restablecimiento para perfiles demo.
     */
    public function test_bloqueo_de_restablecimiento_de_contrasena_para_usuarios_demo(): void
    {
        $response = $this->post('/recuperar-contrasena', [
            'identificador' => 'demo.alumno@retoiguana.mx',
        ]);

        // Debe rechazar con error de validación que advierte que es cuenta sandbox
        $response->assertSessionHasErrors(['identificador']);
    }

    /**
     * 3. Saneamiento de planteles: planteles_configuracion no debe contener al ITNN.
     */
    public function test_planteles_configuracion_excluye_al_itnn(): void
    {
        $clavesItnn = ['18DIT0005W', '18DIT0002Z'];

        $conteoItnn = DB::table('planteles_configuracion')
            ->whereIn('clave_plantel', $clavesItnn)
            ->count();

        $this->assertEquals(0, $conteoItnn, 'planteles_configuracion no debe contener registros del ITNN.');
    }

    /**
     * 4. Saneamiento de reactivos: cero reactivos dummy con texto genérico y opciones completas.
     */
    public function test_banco_reactivos_stem_no_contiene_enunciados_dummy(): void
    {
        $conteoDummy = DB::table('reactivos')
            ->where('planteamiento', 'like', '%plantel externo%')
            ->count();

        $this->assertEquals(0, $conteoDummy, 'El banco de reactivos no debe contener enunciados dummy.');

        // Verificar que los reactivos enriquecidos tengan al menos 4 opciones
        $reactivosClave = ['REA_AJENO_01', 'REA_AJENO_03', 'REA_AJENO_04', 'REA_AJENO_09', 'REA_AJENO_010'];
        foreach ($reactivosClave as $clave) {
            $totalOpciones = DB::table('opciones_respuesta')->where('clave_reactivo', $clave)->count();
            $this->assertGreaterThanOrEqual(4, $totalOpciones, "El reactivo [{$clave}] debe tener al menos 4 opciones.");
        }
    }

    /**
     * 5. Ampliación psicométrica: catálogo ampliado para IQ y Vocacional RIASEC.
     */
    public function test_catalogo_psicometrico_ampliado_iq_y_vocacional(): void
    {
        $totalIq = DB::table('reactivos_psicometricos')
            ->where('codigo_tipo', 'IQ_LOGICO')
            ->where('activo', 1)
            ->count();

        $totalVoc = DB::table('reactivos_psicometricos')
            ->where('codigo_tipo', 'VOCACIONAL_RIASEC')
            ->where('activo', 1)
            ->count();

        $this->assertGreaterThanOrEqual(18, $totalIq, 'El catálogo de IQ Lógico debe contar con al menos 18 reactivos.');
        $this->assertGreaterThanOrEqual(36, $totalVoc, 'El catálogo Vocacional RIASEC debe contar con al menos 36 reactivos.');
    }

    /**
     * 6. Algoritmo de examen con exclusión estricta por plantel de autoría.
     */
    public function test_algoritmo_examen_aplica_exclusion_por_plantel(): void
    {
        $alumno = DB::table('vw_alumnos_perfil')->first();
        if (!$alumno) {
            $this->markTestSkipped('No hay alumnos registrados para evaluar la asignación de examen.');
        }

        $clavePlantelAlumno = $alumno->clave_plantel_actual ?? $alumno->clave_plantel;
        $servicio = app(ExamenCronometradoService::class);

        // Buscar un examen asignado
        $examen = DB::table('vw_examenes_asignados')->first();
        if ($examen) {
            $datos = $servicio->iniciarOSincronizarSesion($examen->folio_examen);
            foreach ($datos['reactivos'] as $r) {
                $autor = DB::table('reactivos')->where('clave_reactivo', $r['clave_reactivo'])->first();
                if ($autor && $autor->clave_plantel_autor && $clavePlantelAlumno) {
                    $this->assertNotEquals(
                        $clavePlantelAlumno,
                        $autor->clave_plantel_autor,
                        "El reactivo [{$r['clave_reactivo']}] no debe haber sido elaborado por el plantel del alumno."
                    );
                }
            }
        }
    }

    /**
     * 7. Blindaje de sidebar: El alumno no debe visualizar módulos de administración.
     */
    public function test_sidebar_alumno_no_renderiza_administracion_del_sistema(): void
    {
        $alumnoUser = User::where('codigo_rol', 'ALUM')->first();
        $this->assertNotNull($alumnoUser);

        $vista = view('partials.dashboard-sidebar', [
            'user' => $alumnoUser,
        ])->render();

        $this->assertStringNotContainsString('ADMINISTRACIÓN DEL SISTEMA', $vista);
        $this->assertStringNotContainsString('Tipos de Usuario y Roles', $vista);
    }
}
