<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ActivacionDirectorPlantelMailable;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ValidacionAlumnosYCoordinadoresPlantelTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /**
     * Test 1: sp_validar_inscripcion_alumno actualiza la inscripción y registra auditoría en bitacora_auditoria_sistema 5NF.
     */
    public function test_sp_validar_inscripcion_alumno_registra_auditoria_5nf_sin_error_1054(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin, 'Se requiere un usuario administrador.');

        $inscripcion = DB::table('inscripciones')->first();
        $this->assertNotNull($inscripcion, 'Se requiere al menos una inscripción de prueba.');

        DB::statement('CALL sp_validar_inscripcion_alumno(?, ?, ?, ?)', [
            $inscripcion->folio_inscripcion,
            $admin->curp,
            'CONF',
            'Validación automatizada de prueba PLA-066',
        ]);

        $inscripcionActualizada = DB::table('inscripciones')
            ->where('folio_inscripcion', $inscripcion->folio_inscripcion)
            ->first();
        $this->assertEquals('CONF', $inscripcionActualizada->codigo_estado);

        $auditoria = DB::table('bitacora_auditoria_sistema')
            ->where('nombre_tabla', 'inscripciones')
            ->where('clave_primaria_nueva', $inscripcion->folio_inscripcion)
            ->orderByDesc('fecha_hora')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertEquals('VALIDACION_CONF', $auditoria->tipo_operacion);
        $this->assertNotEmpty($auditoria->folio_auditoria);
        $this->assertNotEmpty($auditoria->hash_evento);
    }

    /**
     * Test 2: Endpoint POST /institucional/alumnos/{folio}/actualizar actualiza los datos del sustentante.
     */
    public function test_endpoint_actualizar_alumno_sustentante(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $inscripcion = DB::table('inscripciones')->first();
        $this->assertNotNull($inscripcion);

        // Aseguramos una CURP válida y única de 18 caracteres en la persona e inscripción
        $curpValida = 'TEST' . date('ymd') . 'HNN' . substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ'), 0, 3) . rand(10, 99);
        DB::table('personas')->where('curp', $inscripcion->curp_alumno)->update(['curp' => $curpValida]);
        DB::table('alumnos')->where('curp', $inscripcion->curp_alumno)->update(['curp' => $curpValida]);
        DB::table('inscripciones')->where('folio_inscripcion', $inscripcion->folio_inscripcion)->update(['curp_alumno' => $curpValida]);

        $response = $this->actingAs($admin, 'web')->postJson("/institucional/alumnos/{$inscripcion->folio_inscripcion}/actualizar", [
            'nombre'             => 'Aspirante',
            'primer_apellido'    => 'Actualizado',
            'segundo_apellido'   => 'Verificado',
            'curp'               => $curpValida,
            'correo_electronico' => 'aspirante.actualizado@prueba.edu.mx',
            'telefono'           => '3111234567',
            'numero_control_ems' => '202418001',
            'semestre'           => 4,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('alumno.folio', $inscripcion->folio_inscripcion);

        $persona = DB::table('personas')->where('curp', $curpValida)->first();
        $this->assertEquals('ASPIRANTE', $persona->nombre);
        $this->assertEquals('ACTUALIZADO', $persona->primer_apellido);
        $this->assertEquals('aspirante.actualizado@prueba.edu.mx', $persona->correo_electronico);
    }

    /**
     * Test 3: Gestión de coordinadores de plantel EMS (listar, designar y concluir periodo).
     */
    public function test_gestion_coordinadores_plantel_ems(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $plantel = DB::table('planteles_medio_superior')->whereNull('deleted_at')->first();
        $this->assertNotNull($plantel);

        $curpCoord = 'CORD850101HNNSXX01';

        // 1. Designar coordinador
        $resDesignar = $this->actingAs($admin, 'web')->postJson('/dashboard/coordinadores/designar', [
            'clave_plantel'      => $plantel->clave_plantel,
            'curp'               => $curpCoord,
            'nombre'             => 'Coordinador',
            'primer_apellido'    => 'Prueba',
            'segundo_apellido'   => 'Sistemas',
            'correo_acceso'      => 'coordinador.prueba@plantel.edu.mx',
            'telefono'           => '3115551234',
            'oficio_designacion' => 'OF-COORD-TEST-001',
        ]);

        $resDesignar->assertStatus(200)
            ->assertJson(['success' => true]);

        // 2. Listar coordinadores
        $resListar = $this->actingAs($admin, 'web')->getJson('/dashboard/coordinadores/listar');
        $resListar->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertNotEmpty($resListar->json('coordinadores'));

        // 3. Concluir periodo
        $resConcluir = $this->actingAs($admin, 'web')->postJson("/dashboard/coordinadores/{$plantel->clave_plantel}/{$curpCoord}/concluir");
        $resConcluir->assertStatus(200)
            ->assertJson(['success' => true]);

        $periodo = DB::table('plantel_coordinadores')
            ->where('clave_plantel', $plantel->clave_plantel)
            ->where('curp_coordinador', $curpCoord)
            ->first();
        $this->assertEquals('CONC', $periodo->codigo_estado);
        $this->assertNotNull($periodo->fecha_fin);
    }

    /**
     * Test 4: Al validar la participación de un plantel, se genera cuenta DIR_PLANT y se despacha ActivacionDirectorPlantelMailable.
     */
    public function test_validar_participante_crea_usuario_director_y_despacha_correo_activacion(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $convocatoria = DB::table('vw_convocatorias_activas')->first();
        $this->assertNotNull($convocatoria);

        // Elegir o crear un plantel con correo de contacto
        $plantel = DB::table('planteles_medio_superior')
            ->whereNotNull('correo_contacto')
            ->where('correo_contacto', '!=', '')
            ->whereNull('deleted_at')
            ->first();
        $this->assertNotNull($plantel);

        // Asegurar que está inscrito en estado PROP
        DB::table('convocatoria_planteles_participantes')->updateOrInsert(
            [
                'codigo_convocatoria' => $convocatoria->codigo_convocatoria,
                'clave_plantel'       => $plantel->clave_plantel,
            ],
            [
                'codigo_estado' => 'PROP',
                'fecha_registro' => now(),
            ]
        );

        $response = $this->actingAs($admin, 'web')->postJson("/dashboard/planteles-ems/{$plantel->clave_plantel}/validar-participante");

        $response->assertStatus(200)
            ->assertJson([
                'success'              => true,
                'clave_plantel'        => $plantel->clave_plantel,
                'estado_participacion' => 'CONF',
                'correo_enviado'       => true,
            ]);

        Mail::assertQueued(ActivacionDirectorPlantelMailable::class, function ($mail) use ($plantel) {
            return $mail->hasTo($plantel->correo_contacto)
                && $mail->clavePlantel === $plantel->clave_plantel;
        });

        // Verificar que el usuario director quedó registrado con rol DIR_PLANT
        $usuarioDirector = User::where('correo_acceso', $plantel->correo_contacto)->first();
        $this->assertNotNull($usuarioDirector);
        $this->assertEquals('DIR_PLANT', $usuarioDirector->codigo_rol);
    }
}
