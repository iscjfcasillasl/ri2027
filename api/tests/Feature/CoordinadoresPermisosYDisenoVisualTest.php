<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CoordinadoresPermisosYDisenoVisualTest extends TestCase
{
    use DatabaseTransactions;
    /**
     * Test 1: El endpoint /dashboard/coordinadores/listar responde exitosamente con estructura JSON esperada.
     */
    public function test_endpoint_listar_coordinadores_responde_correctamente(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin, 'Se requiere un usuario administrador.');

        $response = $this->actingAs($admin, 'web')->getJson('/dashboard/coordinadores/listar');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'total',
                'coordinadores',
            ]);

        $this->assertTrue($response->json('success'));
        $this->assertIsArray($response->json('coordinadores'));
    }

    /**
     * Test 2: Un usuario sin rol de Director de Plantel ni Super Administrador (ej. Alumno o Docente)
     * recibe HTTP 403 al intentar designar coordinadores.
     */
    public function test_usuario_no_autorizado_recibe_403_al_designar_coordinador(): void
    {
        $curpNoAutorizado = 'TEST020202HNNSXX99';
        DB::table('personas')->updateOrInsert(
            ['curp' => $curpNoAutorizado],
            [
                'nombre'             => 'Usuario',
                'primer_apellido'    => 'NoAutorizado',
                'segundo_apellido'   => 'Prueba',
                'correo_electronico' => 'no_autorizado@retoiguana.mx',
                'codigo_genero'      => 'M',
            ]
        );

        DB::table('cuentas_acceso')->updateOrInsert(
            ['curp' => $curpNoAutorizado],
            [
                'correo_acceso'     => 'no_autorizado@retoiguana.mx',
                'contrasena_hash'   => bcrypt('Secreto123!'),
                'codigo_rol'        => 'ALUM',
                'cuenta_confirmada' => 1,
                'activo'            => 1,
            ]
        );

        $usuario = User::where('curp', $curpNoAutorizado)->first();
        $this->assertNotNull($usuario);

        $plantel = DB::table('planteles_medio_superior')->whereNull('deleted_at')->first();
        $this->assertNotNull($plantel);

        $response = $this->actingAs($usuario, 'web')->postJson('/dashboard/coordinadores/designar', [
            'clave_plantel'   => $plantel->clave_plantel,
            'curp'            => 'TEST880101HNNSXX01',
            'nombre'          => 'Intento',
            'primer_apellido' => 'Fallido',
            'correo_acceso'   => 'intento@fallido.mx',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test 3: Un Director de Plantel solo puede designar coordinadores en su plantel de adscripción;
     * si intenta designar en otro plantel, se deniega con HTTP 403 (Seguridad ABAC).
     */
    public function test_director_plantel_solo_puede_designar_en_su_adscripcion(): void
    {
        $directorActivo = DB::table('historial_directores_plantel')
            ->where('codigo_estado', 'ACT')
            ->whereNull('fecha_fin')
            ->first();

        $this->assertNotNull($directorActivo, 'Se requiere al menos un director activo en historial_directores_plantel.');

        $plantelPropio = $directorActivo->clave_plantel;
        $curpDirector = $directorActivo->curp;

        $plantelAjeno = DB::table('planteles_medio_superior')
            ->where('clave_plantel', '!=', $plantelPropio)
            ->whereNull('deleted_at')
            ->value('clave_plantel');

        $this->assertNotNull($plantelAjeno, 'Se requiere un plantel distinto para validar ABAC.');

        $correoDirector = strtolower($curpDirector) . '@plantel.edu.mx';
        DB::table('cuentas_acceso')->updateOrInsert(
            ['curp' => $curpDirector],
            [
                'correo_acceso'     => $correoDirector,
                'contrasena_hash'   => bcrypt('Secreto123!'),
                'codigo_rol'        => 'DIR_EMS',
                'cuenta_confirmada' => 1,
                'activo'            => 1,
            ]
        );

        $directorUser = User::where('curp', $curpDirector)->first();
        $this->assertNotNull($directorUser);
        $this->assertEquals($plantelPropio, $directorUser->clave_plantel_asignada);

        // 1. Intento en plantel ajeno -> Debe retornar 403
        $resAjeno = $this->actingAs($directorUser, 'web')->postJson('/dashboard/coordinadores/designar', [
            'clave_plantel'   => $plantelAjeno,
            'curp'            => 'TEST990101HNNSXX02',
            'nombre'          => 'Coordinador',
            'primer_apellido' => 'Ajeno',
            'correo_acceso'   => 'ajeno@plantel.edu.mx',
        ]);

        $resAjeno->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);

        // 2. Intento en su propio plantel -> Debe proceder con éxito
        $curpCoordPropio = 'TEST990101HNNSXX03';
        DB::table('plantel_coordinadores')->where('curp_coordinador', $curpCoordPropio)->delete();
        $resPropio = $this->actingAs($directorUser, 'web')->postJson('/dashboard/coordinadores/designar', [
            'clave_plantel'      => $plantelPropio,
            'curp'               => $curpCoordPropio,
            'nombre'             => 'Coordinador',
            'primer_apellido'    => 'Propio',
            'segundo_apellido'   => 'Plantel',
            'correo_acceso'      => 'propio@plantel.edu.mx',
            'telefono'           => '3119998877',
            'oficio_designacion' => 'OF-DIR-TEST-002',
        ]);

        $resPropio->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $registroCoord = DB::table('plantel_coordinadores')
            ->where('clave_plantel', $plantelPropio)
            ->where('curp_coordinador', $curpCoordPropio)
            ->orderByDesc('fecha_inicio')
            ->first();

        $this->assertNotNull($registroCoord);
        $this->assertEquals('ACT', $registroCoord->codigo_estado);
    }

    /**
     * Test 4: Las vistas de modales en seccion_alumnos y seccion_coordinadores aplican los tokens
     * institucionales ri-btn, ri-input y ri-card evitando botones invisibles o sin contraste.
     */
    public function test_vistas_incorporan_clases_institucionales_y_diseno_visual(): void
    {
        $vistaAlumnos = file_get_contents(resource_path('views/dashboard/modulos/seccion_alumnos.blade.php'));
        $this->assertStringContainsString('modalEditarAlumnoParticipante', $vistaAlumnos);
        $this->assertStringContainsString('ri-btn ri-btn-primary', $vistaAlumnos);
        $this->assertStringContainsString('ri-btn ri-btn-outline', $vistaAlumnos);
        $this->assertStringContainsString('ri-input', $vistaAlumnos);

        $vistaCoordinadores = file_get_contents(resource_path('views/dashboard/modulos/seccion_coordinadores.blade.php'));
        $this->assertStringContainsString('modalDesignarCoordinador', $vistaCoordinadores);
        $this->assertStringContainsString('ri-btn ri-btn-primary', $vistaCoordinadores);
        $this->assertStringContainsString('ri-select', $vistaCoordinadores);
        $this->assertStringContainsString('cargarListadoCoordinadores();', $vistaCoordinadores);
    }
}
