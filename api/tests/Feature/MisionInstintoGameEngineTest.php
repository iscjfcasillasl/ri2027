<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLA-109: Pruebas automatizadas del Videojuego Interactivo Misión Instinto.
 * Verifica la disponibilidad del motor Canvas 2D, rutas de pase oficial,
 * telemetría SP-Only y catálogos de metamorfosis y macro-áreas.
 */
class MisionInstintoGameEngineTest extends TestCase
{
    public function test_motor_js_mision_instinto_existe_y_contiene_5_niveles_y_audio(): void
    {
        $enginePath = public_path('js/mision-instinto/engine.js');
        $this->assertFileExists($enginePath, 'El archivo engine.js debe existir en public/js/mision-instinto/');

        $content = (string) file_get_contents($enginePath);
        $this->assertStringContainsString('N1', $content);
        $this->assertStringContainsString('N2', $content);
        $this->assertStringContainsString('N3', $content);
        $this->assertStringContainsString('N4', $content);
        $this->assertStringContainsString('N5', $content);
        $this->assertStringContainsString('SoundFX', $content);
        $this->assertStringContainsString('AudioContext', $content);
        $this->assertStringContainsString('MisionInstintoEngine', $content);
    }

    public function test_vista_mision_instinto_carga_correctamente_con_usuario_autenticado(): void
    {
        $user = User::factory()->make([
            'curp' => 'ABCE281222HTNSML00',
            'name' => 'JUAN CARLOS PEREZ LOPEZ',
            'email' => 'estudiante@nortenayarit.tecnm.mx',
        ]);

        $response = $this->actingAs($user)->get('/estudiante/mision-instinto');
        $response->assertStatus(200);
        $response->assertSee('Misión Instinto: El Despertar Vocacional');
        $response->assertSee('misionInstintoCanvas');
        $response->assertSee('Las 5 Fases de Metamorfosis de la Iguana');
    }

    public function test_pase_oficial_renderiza_con_folio_y_sello_digital(): void
    {
        // Sin autenticación debe redirigir al login (WS1 PLA-123)
        $this->get('/mision-instinto/pase/ABCE281222HTNSML00')->assertStatus(302);

        $user = User::factory()->make([
            'curp' => 'ABCE281222HTNSML00',
            'codigo_rol' => 'ALUM',
            'name' => 'JUAN CARLOS PEREZ LOPEZ',
            'email' => 'estudiante@nortenayarit.tecnm.mx',
        ]);

        $response = $this->actingAs($user, 'web')->get('/mision-instinto/pase/ABCE281222HTNSML00');
        $response->assertStatus(200);
        $response->assertSee('Carta Oficial de Aceptación y Pase');
        $response->assertSee('ITNN-2027-ACPT-');
        $response->assertSee('Verificación oficial:');
        $response->assertSee('Instituto Tecnológico del Norte de Nayarit');
    }

    public function test_api_iniciar_sesion_y_registrar_evento_ejecuta_procedimientos_almacenados(): void
    {
        $curp = 'ABCE281222HTNSML00';
        $user = User::factory()->make([
            'curp' => $curp,
            'codigo_rol' => 'ALUM',
            'name' => 'JUAN CARLOS PEREZ LOPEZ',
            'email' => 'estudiante@nortenayarit.tecnm.mx',
        ]);

        // Anónimo rechazado con 401
        $this->postJson('/api/mision-instinto/iniciar', ['curp' => $curp])->assertStatus(401);

        $this->actingAs($user, 'web');

        // 1. Iniciar sesión
        $resInicio = $this->postJson('/api/mision-instinto/iniciar', [
            'curp' => $curp,
        ]);
        $resInicio->assertStatus(200);
        $resInicio->assertJson(['success' => true]);
        $codigoSesion = $resInicio->json('codigo_sesion');
        $this->assertNotEmpty($codigoSesion);

        // 2. Registrar evento
        $resEvento = $this->postJson('/api/mision-instinto/evento', [
            'codigo_sesion' => $codigoSesion,
            'tipo_evento' => 'CLICK_TEST',
            'nodo' => 'NODO_PRUEBA',
            'tiempo_delta_ms' => 120,
            'x' => 100,
            'y' => 200,
            'dato' => 'Apertura',
        ]);
        $resEvento->assertStatus(200);
        $resEvento->assertJson(['success' => true]);

        // 3. Guardar progreso de nivel
        $resProg = $this->postJson('/api/mision-instinto/guardar-progreso', [
            'curp' => $curp,
            'codigo_nivel' => 'N1',
            'puntaje' => 100,
            'tiempo_segundos' => 45,
            'completado' => 1,
        ]);
        $resProg->assertStatus(200);
        $resProg->assertJson(['success' => true]);

        // 4. Asignar insignia
        $resIns = $this->postJson('/api/mision-instinto/asignar-insignia', [
            'curp' => $curp,
            'codigo_insignia' => 'INS-EXPLORADOR',
        ]);
        $resIns->assertStatus(200);
        $resIns->assertJson(['success' => true]);

        // 5. Finalizar sesión (respuesta imparcial neutra PLA-123)
        $resFin = $this->postJson('/api/mision-instinto/finalizar', [
            'codigo_sesion' => $codigoSesion,
            'curp' => $curp,
            'macro_area' => 'ING',
            'carrera' => 'ITIC',
            'afinidad' => 95.5,
            'analisis' => 'Prueba automatizada satisfactoria.',
        ]);
        $resFin->assertStatus(200);
        $resFin->assertJson(['success' => true, 'carrera' => 'NEUTRO']);
    }

    public function test_exportar_delegacion_plantel_retorna_alumnos_con_pase(): void
    {
        $this->getJson('/api/mision-instinto/delegacion/18DCM0002V')->assertStatus(401);

        $adm = User::where('codigo_rol', 'ADM')->first() ?? User::where('codigo_rol', 'DIR_ITNN')->first();
        $this->assertNotNull($adm);

        $response = $this->actingAs($adm, 'web')->getJson('/api/mision-instinto/delegacion/18DCM0002V');
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonStructure([
            'success',
            'clave_plantel',
            'total',
            'alumnos' => [
                '*' => [
                    'curp',
                    'nombre_completo',
                    'folio_pase',
                    'fecha_pase',
                ]
            ]
        ]);
    }
}
