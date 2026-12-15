<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-129: Pruebas automatizadas de:
 * 1. Normalización 5FN de perfil_institucional_itnn (cero columnas redundantes de director y actores;
 *    relación directa cat_estatus_cargo_director -> historial_directores_itnn; tabla N:N perfil_institucional_actores).
 * 2. Concordancia de usuarios Sandbox y aislamiento de sesión/JWT al cambiar de alumno demo.
 * 3. Modo claro forzado en portal público (Landing Home y Simulador) e imparcialidad vocacional en Landing Home.
 * 4. Rediseño del Login Home con fondo_login_home.webp, logotipos oficiales en el header del formulario e icono iguana.png.
 */
class Pla129NormalizacionPerfilSandboxLoginLandingTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * 1. Verifica que perfil_institucional_itnn ya no contenga las columnas duplicadas del director
     *    ni los atributos repetidos de actores, y que existan cat_roles_actor_institucional y perfil_institucional_actores.
     */
    public function test_normalizacion_5fn_perfil_institucional_y_tabla_nn_actores(): void
    {
        $this->assertTrue(Schema::hasTable('cat_roles_actor_institucional'));
        $this->assertTrue(Schema::hasTable('perfil_institucional_actores'));
        $this->assertTrue(Schema::hasTable('historial_directores_itnn'));

        $columnasEliminadas = [
            'director_nombre',
            'curp_director',
            'director_cargo',
            'director_correo',
            'director_fecha_inicio',
            'director_fecha_fin',
            'director_ruta_fotografia',
            'firma_director',
            'cve_estatus_cargo',
            'curp_creador',
            'curp_actualizador',
            'curp_aprobador',
            'fecha_aprobacion',
        ];

        foreach ($columnasEliminadas as $col) {
            $this->assertFalse(
                Schema::hasColumn('perfil_institucional_itnn', $col),
                "La columna redundante {$col} no debe existir en la tabla física perfil_institucional_itnn."
            );
        }

        // La vista vw_perfil_institucional_completo debe proyectar todos los atributos mediante JOIN/subconsultas
        $vistaRow = DB::table('vw_perfil_institucional_completo')
            ->where('clave_plantel', '18DIT0005W')
            ->first();

        $this->assertNotNull($vistaRow);
        $this->assertNotEmpty($vistaRow->director_nombre);
        $this->assertNotEmpty($vistaRow->director_cargo);
        $this->assertNotEmpty($vistaRow->cve_estatus_cargo);
        $this->assertNotEmpty($vistaRow->firma_director);

        // Verificar que cat_estatus_cargo_director está relacionado con historial_directores_itnn
        $fkHdi = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'historial_directores_itnn'
               AND COLUMN_NAME = 'cve_estatus_cargo'
               AND REFERENCED_TABLE_NAME = 'cat_estatus_cargo_director'"
        );
        $this->assertNotNull($fkHdi, 'historial_directores_itnn debe tener FK directa hacia cat_estatus_cargo_director.');
    }

    /**
     * 2. Verifica la concordancia entre las tarjetas del Simulador y los perfiles reales en BD,
     *    y que iniciar con distintos alumnos demo nunca redirija erróneamente al perfil de Juan Carlos Hernández.
     */
    public function test_concordancia_usuarios_sandbox_y_aislamiento_entre_alumnos_demo(): void
    {
        $resSimulador = $this->get('/simulador');
        $resSimulador->assertStatus(200);
        $htmlSim = $resSimulador->getContent();

        $this->assertStringContainsString('JUAN CARLOS HERNANDEZ SALAZAR', $htmlSim);
        $this->assertStringContainsString('ALVARO DEMO MONTES CASTILLO', $htmlSim);
        $this->assertStringContainsString('BEATRIZ DEMO SANDOVAL LOPEZ', $htmlSim);
        $this->assertStringContainsString('FERNANDO SALGADO RIOS', $htmlSim);
        $this->assertStringContainsString('CARMEN DELGADILLO LOPEZ', $htmlSim);

        // Iniciar primero con Alumno 1 (Juan Carlos)
        $this->get('/simulador?curp=DEMO010101HNNSAL01')
            ->assertRedirect('/dashboard/admin?modulo=aplicacion-fase1');
        $this->assertSame('DEMO010101HNNSAL01', auth('web')->user()?->curp);
        $this->assertSame('EX-SIM-DEMO-01', session('folio_examen_activo'));

        // Cambiar inmediatamente a Alumno 2 (Álvaro Demo Montes Castillo)
        $this->get('/simulador?curp=DEMO010101HNNSAL02')
            ->assertRedirect('/dashboard/admin?modulo=aplicacion-fase1');
        $this->assertSame('DEMO010101HNNSAL02', auth('web')->user()?->curp);
        $this->assertSame('DEMO010101HNNSAL02', session('jwt_token_curp'));
        $this->assertSame('EX-SIM-DEMO-02', session('folio_examen_activo'));

        $resModuloAlum2 = $this->get('/dashboard/modulo/aplicacion-fase1');
        $resModuloAlum2->assertStatus(200);
        $contenidoAlum2 = $resModuloAlum2->getContent();
        $this->assertStringContainsString('ALVARO DEMO MONTES CASTILLO', $contenidoAlum2);
        $this->assertStringNotContainsString('JUAN CARLOS HERNANDEZ SALAZAR', $contenidoAlum2);

        // Cambiar inmediatamente a Alumna 3 (Beatriz Demo Sandoval López)
        $this->get('/simulador?curp=DEMO010101HNNSAL03')
            ->assertRedirect('/dashboard/admin?modulo=aplicacion-fase1');
        $this->assertSame('DEMO010101HNNSAL03', auth('web')->user()?->curp);
        $this->assertSame('DEMO010101HNNSAL03', session('jwt_token_curp'));
        $this->assertSame('EX-SIM-DEMO-03', session('folio_examen_activo'));

        $resModuloAlum3 = $this->get('/dashboard/modulo/aplicacion-fase1');
        $resModuloAlum3->assertStatus(200);
        $contenidoAlum3 = $resModuloAlum3->getContent();
        $this->assertStringContainsString('BEATRIZ DEMO SANDOVAL LOPEZ', $contenidoAlum3);
        $this->assertStringNotContainsString('JUAN CARLOS HERNANDEZ SALAZAR', $contenidoAlum3);
    }

    /**
     * 3. Verifica que el Landing Home esté en modo claro forzado y sea imparcial respecto a la oferta educativa del ITNN.
     */
    public function test_landing_home_modo_claro_e_imparcialidad_vocacional(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $html = $response->getContent();

        $this->assertStringContainsString("document.documentElement.classList.remove('dark')", $html);
        $this->assertStringNotContainsString("document.documentElement.classList.add('dark')", $html);
        $this->assertStringContainsString('Áreas de Evaluación y Exploración Vocacional Universal', $html);
        $this->assertStringNotContainsString('Conocer la carrera y bases', $html);
    }

    /**
     * 4. Verifica que el Login Home integre fondo_login_home.webp, los logos oficiales en el header
     *    y el botón Volver al Portal Oficial con el icono iguana.png.
     */
    public function test_login_home_usa_fondo_login_home_logos_e_icono_iguana(): void
    {
        $this->assertFileExists(public_path('images/teki/fondo_login_home.webp'));
        $this->assertFileExists(public_path('images/teki/iguana.png'));

        $response = $this->get('/login');
        $response->assertStatus(200);
        $html = $response->getContent();

        $this->assertStringContainsString('images/teki/fondo_login_home.webp', $html);
        $this->assertStringContainsString('images/teki/iguana.png', $html);
        $this->assertStringContainsString('Volver al Portal Oficial', $html);
        $this->assertStringContainsString('images/logos/logo-tecnm.webp', $html);
        $this->assertStringContainsString('images/logos/logo-itnn.webp', $html);
        $this->assertStringContainsString('images/logos/logo-reto-iguana.webp', $html);
    }
}
