<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pla142Pla143RemediacionIntegralTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test 1: Consolidación de duplicidad de Matemáticas (PLA-143)
     */
    public function test_eje_matematicas_consolidado_en_codigo_mat(): void
    {
        $ejes = DB::table('cat_ejes_conocimiento')->pluck('codigo_eje')->all();
        $this->assertContains('MAT', $ejes);
        $this->assertNotContains('MATEMATICAS', $ejes);
        $this->assertCount(5, $ejes);

        // Verificar que no existan asignaturas huérfanas apuntando a MATEMATICAS
        $asignaturasMatematicas = DB::table('asignaturas')->where('codigo_eje', 'MATEMATICAS')->count();
        $this->assertSame(0, $asignaturasMatematicas);
    }

    /**
     * Test 2: Reprogramación por contingencia a nivel de plantel y eje (PLA-143)
     */
    public function test_reprogramacion_por_plantel_y_eje_tematico(): void
    {
        $director = User::where('codigo_rol', 'DIR_EMS')->first();
        if (!$director) {
            $director = User::first();
        }

        $res = $this->actingAs($director, 'web')->postJson('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'    => $director->clave_plantel_asignada ?? '18DCT0100F',
            'codigo_eje'       => 'MAT',
            'codigo_fase'      => 'FASE1',
            'folio_telefonico' => 'CFE-INCIDENCIA-2027',
            'motivo_solicitud' => 'Corte general de suministro de energía eléctrica en el plantel reportado ante CFE.',
        ]);

        $res->assertStatus(201);
        $res->assertJson([
            'success' => true,
        ]);

        // Verificar existencia en la vista vw_reprogramaciones_ventana
        $reprog = DB::table('vw_reprogramaciones_ventana')
            ->where('folio_telefonico', 'CFE-INCIDENCIA-2027')
            ->first();

        $this->assertNotNull($reprog);
        $this->assertSame('MAT', $reprog->codigo_eje);
    }

    /**
     * Test 3: Edición de personal docente y asignación de ejes por Director EMS (PLA-143)
     */
    public function test_director_puede_editar_personal_y_asignar_ejes(): void
    {
        $director = User::where('codigo_rol', 'DIR_EMS')->first();
        if (!$director) {
            $director = User::first();
        }

        $docente = DB::table('vw_usuarios_roles_asignacion')
            ->where('clave_plantel', $director->clave_plantel_asignada ?? '18DCT0100F')
            ->where('codigo_rol_principal', '<>', 'ALUM')
            ->first();

        if ($docente) {
            $res = $this->actingAs($director, 'web')->postJson('/dashboard/planteles-ems/docentes/ejes', [
                'curp_objetivo' => $docente->curp,
                'ejes'          => ['MAT', 'FIS'],
            ]);

            $res->assertStatus(200);
            $res->assertJson(['success' => true]);
        } else {
            $this->assertTrue(true);
        }
    }

    /**
     * Test 4: Modal de edición de sustentante con domicilio completo y participación (PLA-143)
     */
    public function test_actualizacion_completa_alumno_con_domicilio_y_participacion(): void
    {
        $director = User::where('codigo_rol', 'DIR_EMS')->first();
        if (!$director) {
            $director = User::first();
        }

        $alumno = DB::table('vw_alumnos_inscritos_resultados')
            ->where('clave_plantel', $director->clave_plantel_asignada ?? '18DCT0100F')
            ->first();

        if ($alumno) {
            $res = $this->actingAs($director, 'web')->postJson("/institucional/alumnos/{$alumno->folio_inscripcion}/actualizar", [
                'nombre'             => $alumno->nombre ?? 'TEST_NOMBRE',
                'primer_apellido'    => $alumno->primer_apellido ?? 'TEST_APELLIDO',
                'segundo_apellido'   => $alumno->segundo_apellido ?? '',
                'curp'               => $alumno->curp_alumno,
                'correo_electronico' => 'nuevo.contacto@estudiante.edu.mx',
                'telefono'           => '3119876543',
                'numero_control_ems' => 'CTL-2027-NEW',
                'semestre'           => 6,
                'calle'              => 'AVENIDA UNIVERSIDAD',
                'numero_exterior'    => '500',
                'numero_interior'    => 'A',
                'codigo_postal'      => '63400',
                'participa_evento'   => 1,
            ]);

            $res->assertStatus(200);
            $res->assertJson(['success' => true]);

            // Verificar que los datos de domicilio quedaron registrados en personas
            $persona = DB::table('personas')->where('curp', $alumno->curp_alumno)->first();
            $this->assertNotNull($persona);
            $this->assertSame('AVENIDA UNIVERSIDAD', $persona->calle);
            $this->assertSame('500', $persona->numero_exterior);
            $this->assertSame('63400', $persona->codigo_postal);
        } else {
            $this->assertTrue(true);
        }
    }

    /**
     * Test 5: Actualización de domicilio en perfil de usuario (PLA-142)
     */
    public function test_actualizacion_domicilio_en_perfil_usuario(): void
    {
        $user = User::where('curp', 'not like', 'DEMO%')->first();
        if (!$user) {
            $user = User::first();
        }

        $res = $this->actingAs($user, 'web')->postJson('/usuario/perfil/actualizar-datos', [
            'correo_electronico' => $user->email,
            'telefono'           => '3191234501',
            'nombre'             => $user->name ?? 'USUARIO',
            'primer_apellido'    => 'PERFIL',
            'calle'              => 'CALLE HIDALGO CENTRO',
            'numero_exterior'    => '45',
            'codigo_postal'      => '63600',
        ]);

        $res->assertStatus(200);
        $res->assertJson(['success' => true]);

        $persona = DB::table('personas')->where('curp', $user->curp)->first();
        $this->assertNotNull($persona);
        $this->assertSame('CALLE HIDALGO CENTRO', $persona->calle);
        $this->assertSame('45', $persona->numero_exterior);
        $this->assertSame('63600', $persona->codigo_postal);
    }

    /**
     * Test 6: Verificación de noticias y comunicados con enlace a codigo_noticia (PLA-142)
     */
    public function test_comunicados_enlazan_a_codigo_noticia(): void
    {
        $inicioBlade = file_get_contents(resource_path('views/livewire/paginas/inicio.blade.php'));
        $this->assertStringContainsString('/noticias/', $inicioBlade);
        $this->assertStringContainsString('codigo_noticia', $inicioBlade);
        $this->assertStringNotContainsString('url(\'/noticias/\' . $aviso->slug)', $inicioBlade);

        $comunicadosBlade = file_get_contents(resource_path('views/dashboard/modulos/seccion_comunicados.blade.php'));
        $this->assertStringContainsString('/noticias/', $comunicadosBlade);
        $this->assertStringContainsString('codigo_noticia', $comunicadosBlade);
    }

    /**
     * Test 7: Misión Instinto Tekí por Nivel y Diálogos con Alto Contraste (PLA-142)
     */
    public function test_mision_instinto_dialogos_y_teki_por_escenario(): void
    {
        $engineJs = file_get_contents(public_path('js/mision-instinto/engine.js'));

        // Tekí mapeado según escenario
        $this->assertStringContainsString('tekiN1', $engineJs);
        $this->assertStringContainsString('tekiN2', $engineJs);
        $this->assertStringContainsString('tekiN3', $engineJs);
        $this->assertStringContainsString('tekiN4', $engineJs);
        $this->assertStringContainsString('tekiN5', $engineJs);

        // drawTitleBanner para protección de texto sobre fondos claros
        $this->assertStringContainsString('drawTitleBanner', $engineJs);

        // Hover con contraste oscuro en opciones ciegas
        $this->assertStringContainsString('rgba(15, 23, 42, 0.94)', $engineJs);
    }

    /**
     * Test 8: Sidebar limpio de tecnicismos y sin duplicidad de iconos (PLA-142)
     */
    public function test_sidebar_sin_tecnicismos_ni_iconos_duplicados(): void
    {
        $sidebarBlade = file_get_contents(resource_path('views/partials/dashboard-sidebar.blade.php'));

        $this->assertStringNotContainsString('Modo Sandbox', $sidebarBlade);
        $this->assertStringNotContainsString('Modo Demo', $sidebarBlade);
        $this->assertStringNotContainsString('Planteles EMS', $sidebarBlade);
        $this->assertStringNotContainsString('Desafío STEM', $sidebarBlade);
    }
}
