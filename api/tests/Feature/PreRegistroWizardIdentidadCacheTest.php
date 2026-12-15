<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\RegistroAspirante;
use App\Models\IdentidadInstitucional;
use App\Models\Persona;
use App\Services\IdentidadInstitucionalService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PreRegistroWizardIdentidadCacheTest extends TestCase
{
    /**
     * Test 1: El servicio de Identidad Institucional persiste y recupera datos mediante Cache::rememberForever()
     */
    public function test_servicio_identidad_institucional_persiste_y_recupera_en_cache(): void
    {
        Cache::forget(IdentidadInstitucionalService::CLAVE_CACHE);

        $service = app(IdentidadInstitucionalService::class);
        $itnn = $service->itnn();
        $retoIguana = $service->retoIguana();

        $this->assertNotNull($itnn, 'Los metadatos del ITNN deben estar registrados.');
        $this->assertEquals('ITNN', $itnn->codigo_institucion);
        $this->assertEquals('Instituto Tecnológico del Norte de Nayarit', $itnn->nombre_oficial);
        $this->assertEquals(200, $itnn->dimension_ancho);
        $this->assertEquals(52, $itnn->dimension_alto);

        $this->assertNotNull($retoIguana, 'Los metadatos de Reto Iguana deben estar registrados.');
        $this->assertEquals('RETO_IGUANA', $retoIguana->codigo_institucion);

        $this->assertTrue(
            Cache::has(IdentidadInstitucionalService::CLAVE_CACHE),
            'El catálogo institucional debe residir en caché para evitar consultas SQL repetitivas.'
        );
    }

    /**
     * Test 2: El pie de página (footer) incluye logos optimizados con loading="lazy" y dimensiones explícitas contra CLS
     */
    public function test_footer_institucional_incluye_logos_optimizados_contra_cls(): void
    {
        $response = $this->get('/convocatoria');
        $response->assertStatus(200);

        $contenido = $response->getContent();

        $this->assertStringContainsString('loading="lazy"', $contenido);
        $this->assertStringContainsString('logo_itnn.png', $contenido);
        $this->assertStringContainsString('logo-reto-iguana.png', $contenido);
        $this->assertStringContainsString('width="150"', $contenido);
        $this->assertStringContainsString('height="38"', $contenido);
        $this->assertStringContainsString('width="120"', $contenido);
    }

    /**
     * Test 3: El Wizard de Pre-Registro inicia en el Paso 1 y valida únicamente los campos del paso activo (Identidad)
     */
    public function test_wizard_inicia_en_paso_1_y_valida_paso_activo(): void
    {
        Livewire::test(RegistroAspirante::class)
            ->assertSet('paso_actual', 1)
            ->call('siguientePaso')
            ->assertHasErrors(['curp', 'nombre', 'primer_apellido'])
            ->assertSet('paso_actual', 1);
    }

    /**
     * Test 4: Validación estricta de teléfono (exactamente 10 dígitos numéricos en Paso 2 de Contacto)
     */
    public function test_wizard_valida_telefono_de_exactamente_10_digitos(): void
    {
        Livewire::test(RegistroAspirante::class)
            ->set('paso_actual', 2)
            ->set('telefono', '12345')
            ->call('validarPaso2')
            ->assertHasErrors(['telefono'])
            ->set('telefono', '311123456789') // 12 dígitos
            ->call('validarPaso2')
            ->assertHasErrors(['telefono'])
            ->set('telefono', '3111234567') // 10 dígitos válidos
            ->set('codigo_postal', '63000')
            ->set('id_asentamiento', '00001')
            ->set('correo_electronico', 'carlos@ejemplo.com')
            ->call('validarPaso2')
            ->assertHasNoErrors(['telefono']);
    }

    /**
     * Test 5: Validación estricta de CURP de 18 caracteres en mayúsculas y formato RENAPO
     */
    public function test_wizard_valida_curp_formato_renapo_y_longitud(): void
    {
        Livewire::test(RegistroAspirante::class)
            ->set('curp', 'CURPINVALIDA')
            ->call('siguientePaso')
            ->assertHasErrors(['curp'])
            ->set('curp', 'TEST010101HNNEEE01')
            ->assertSet('curp', 'TEST010101HNNEEE01')
            ->assertSet('fecha_nacimiento', '2001-01-01')
            ->assertSet('codigo_genero', 'M');
    }

    /**
     * Test 6: Transición ágil al Paso 2 tras validar el Paso 1
     */
    public function test_wizard_avanza_al_paso_2_con_datos_validos(): void
    {
        Livewire::test(RegistroAspirante::class)
            ->set('curp', 'TEST010101HNNEEE99')
            ->set('nombre', 'María')
            ->set('primer_apellido', 'Gómez')
            ->set('codigo_genero', 'F')
            ->set('fecha_nacimiento', '2005-05-15')
            ->set('telefono', '3119876543')
            ->set('correo_electronico', 'maria.gomez@ejemplo.com')
            ->call('siguientePaso')
            ->assertHasNoErrors()
            ->assertSet('paso_actual', 2);
    }

    /**
     * Test 7: Normalización de CURP y Correo Electrónico mediante Triggers en MySQL
     */
    public function test_triggers_normalizan_curp_a_mayusculas_y_correo_a_minusculas(): void
    {
        $curpTest = 'trig050505hnneee01';
        $correoTest = 'ESTUDIANTE.PRUEBA@ITNN.EDU.MX';

        // Limpiar si existiera de pruebas anteriores
        DB::table('personas')->where('curp', strtoupper($curpTest))->delete();

        DB::table('personas')->insert([
            'curp' => $curpTest, // Insertado en minúsculas deliberadamente
            'nombre' => 'PRUEBA',
            'primer_apellido' => 'TRIGGER',
            'codigo_genero' => 'M',
            'correo_electronico' => $correoTest, // Insertado en mayúsculas deliberadamente
            'fecha_registro' => now(),
        ]);

        $persona = DB::table('personas')->where('curp', strtoupper($curpTest))->first();

        $this->assertNotNull($persona, 'La persona debió ser insertada con CURP normalizada en mayúsculas.');
        $this->assertEquals(strtoupper($curpTest), $persona->curp, 'El trigger debe forzar CURP en mayúsculas.');
        $this->assertEquals(strtolower($correoTest), $persona->correo_electronico, 'El trigger debe forzar correo en minúsculas.');

        // Limpiar registro de prueba
        DB::table('personas')->where('curp', strtoupper($curpTest))->delete();
    }

    /**
     * Test 8: El índice único compuesto en inscripciones previene doble inscripción en la misma convocatoria
     */
    public function test_indice_compuesto_previene_doble_inscripcion(): void
    {
        $indices = DB::select("SHOW INDEX FROM inscripciones WHERE Key_name = 'idx_convocatoria_curp'");
        $this->assertNotEmpty($indices, 'El índice único compuesto idx_convocatoria_curp debe existir en MySQL.');
    }

    /**
     * Test 9: Los campos input text se capturan y normalizan en UPPERCASE
     */
    public function test_campos_de_texto_se_capturan_y_normalizan_en_uppercase(): void
    {
        Livewire::test(RegistroAspirante::class)
            ->set('nombre', 'juan carlos')
            ->assertSet('nombre', 'JUAN CARLOS')
            ->set('primer_apellido', 'peña')
            ->assertSet('primer_apellido', 'PEÑA')
            ->set('segundo_apellido', 'núñez')
            ->assertSet('segundo_apellido', 'NÚÑEZ')
            ->set('calle', 'av. insurgentes')
            ->assertSet('calle', 'AV. INSURGENTES')
            ->set('numero_exterior', '123-b')
            ->assertSet('numero_exterior', '123-B')
            ->set('numero_interior', 'depto 4')
            ->assertSet('numero_interior', 'DEPTO 4');
    }
}
