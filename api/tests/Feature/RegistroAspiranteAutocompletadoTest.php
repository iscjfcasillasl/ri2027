<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\RegistroAspirante;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Services\CatalogoPostalService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class RegistroAspiranteAutocompletadoTest extends TestCase
{
    private CatalogoPostalService $postalService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->postalService = new CatalogoPostalService();

        // PLA-050: CONV-2026 se conserva como histórico inactivo.
        DB::table('convocatorias')->updateOrInsert(
            ['codigo_convocatoria' => 'CONV-2026'],
            [
                'nombre' => 'Convocatoria Oficial Reto Iguana 2026',
                'anio' => 2026,
                'fecha_inicio_inscripcion' => '2026-01-15',
                'fecha_cierre_inscripcion' => '2026-11-30',
                'fecha_evento' => '2026-12-05',
                'activo' => false,
            ]
        );

        // La procedencia exige que el plantel esté inscrito en la convocatoria activa.
        $convocatoriaActiva = DB::table('convocatorias')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->value('codigo_convocatoria');

        if ($convocatoriaActiva !== null) {
            DB::table('convocatoria_planteles_participantes')->updateOrInsert(
                ['codigo_convocatoria' => $convocatoriaActiva, 'clave_plantel' => '18DCT0100F'],
                ['codigo_estado' => 'CONF']
            );
        }
    }

    /**
     * Valida que el servicio postal autocomplete códigos postales de múltiples estados en tiempo real.
     */
    public function test_servicio_postal_autocompleta_codigo_postal_nacional(): void
    {
        // 1. Nayarit (Tepic: 63000)
        $resNayarit = $this->postalService->autocompletarPorCodigoPostal('63000');
        $this->assertTrue($resNayarit['encontrado']);
        $this->assertEquals('NAYARIT', $resNayarit['estado']);
        $this->assertEquals('TEPIC', $resNayarit['municipio']);
        $this->assertEquals('18', $resNayarit['clave_estado']);
        $this->assertNotEmpty($resNayarit['asentamientos']);

        // Cada asentamiento debe contar con su clave alfanumérica de 5 caracteres [00001 - ZZZZZ]
        $primerAsenta = $resNayarit['asentamientos'][0];
        $this->assertArrayHasKey('id_asentamiento', $primerAsenta);
        $this->assertEquals(5, strlen($primerAsenta['id_asentamiento']));
        $this->assertMatchesRegularExpression('/^[0-9A-Z]{5}$/', $primerAsenta['id_asentamiento']);

        // 2. Jalisco (Guadalajara: 44100)
        $resJalisco = $this->postalService->autocompletarPorCodigoPostal('44100');
        $this->assertTrue($resJalisco['encontrado']);
        $this->assertEquals('JALISCO', $resJalisco['estado']);
        $this->assertEquals('GUADALAJARA', $resJalisco['municipio']);
        $this->assertEquals('14', $resJalisco['clave_estado']);

        // 3. CDMX (Álvaro Obregón: 01000)
        $resCdmx = $this->postalService->autocompletarPorCodigoPostal('01000');
        $this->assertTrue($resCdmx['encontrado']);
        $this->assertStringContainsString('CIUDAD DE M', $resCdmx['estado']);
        $this->assertEquals('09', $resCdmx['clave_estado']);

        // 4. Código postal inválido o inexistente
        $resInvalido = $this->postalService->autocompletarPorCodigoPostal('99999');
        $this->assertFalse($resInvalido['encontrado']);
        $this->assertEmpty($resInvalido['asentamientos']);
    }

    /**
     * Valida que se resuelva unívocamente la geografía mediante la clave alfanumérica [00001 - ZZZZZ].
     */
    public function test_servicio_postal_resuelve_por_id_asentamiento(): void
    {
        $detalle = $this->postalService->obtenerDetalleAsentamiento('00001');
        $this->assertNotNull($detalle);
        $this->assertEquals('00001', $detalle['id_asentamiento']);
        $this->assertEquals(5, strlen($detalle['codigo_postal']));
        $this->assertNotEmpty($detalle['asentamiento']);
        $this->assertNotEmpty($detalle['municipio']);
        $this->assertNotEmpty($detalle['estado']);
    }

    /**
     * Valida la búsqueda y filtrado de planteles por ubicación geográfica.
     */
    public function test_servicio_postal_filtra_planteles_por_ubicacion(): void
    {
        $planteles = $this->postalService->buscarPlantelesPorUbicacion('Nayarit', 'Tepic');
        $this->assertNotEmpty($planteles);

        // Validar que los planteles cuenten con CCT natural y subsistema
        $primerPlantel = $planteles->first();
        $this->assertNotNull($primerPlantel->clave_plantel);
        $this->assertNotNull($primerPlantel->codigo_subsistema);
        $this->assertEquals(5, strlen($primerPlantel->codigo_postal));
    }

    /**
     * Valida la reactividad en tiempo real de Livewire al teclear el CP y la CURP.
     */
    public function test_componente_livewire_autocompleta_en_tiempo_real(): void
    {
        Livewire::test(RegistroAspirante::class)
            // 1. Escribir CP 63000 reactivamente
            ->set('codigo_postal', '63000')
            ->assertSet('postal_resuelto', true)
            ->assertSet('estado', 'NAYARIT')
            ->assertSet('municipio', 'TEPIC')
            ->assertCount('asentamientos_disponibles', DB::table('asentamientos')->where('codigo_postal', '63000')->count())
            // 2. Inferencia de datos desde la CURP
            ->set('curp', 'ROAJ060820HNLRNS08')
            ->assertSet('fecha_nacimiento', '2006-08-20')
            ->assertSet('codigo_genero', 'M');
    }

    /**
     * Valida el flujo completo de registro de un aspirante vinculando Persona, Plantel y Asentamiento.
     */
    public function test_componente_livewire_registra_aspirante_con_vinculacion_postal(): void
    {
        // Limpiar registro de prueba previo si existiera
        $curpPrueba = 'TEST060515HNLRNS88';
        DB::table('examenes_hechos')->where('curp', $curpPrueba)->delete();
        DB::table('alumno_elegibilidad_eje')->where('curp', $curpPrueba)->delete();
        DB::table('alumno_sede_registro')->where('curp', $curpPrueba)->delete();
        DB::table('inscripciones_ejes')->whereIn('folio_inscripcion', function ($q) use ($curpPrueba) {
            $q->select('folio_inscripcion')->from('inscripciones')->where('curp_alumno', $curpPrueba);
        })->delete();
        DB::table('inscripciones')->where('curp_alumno', $curpPrueba)->delete();
        DB::table('historial_alumnos_plantel')->where('curp', $curpPrueba)->delete();
        DB::table('alumnos')->where('curp', $curpPrueba)->delete();
        DB::table('preferencias_usuario')->where('curp', $curpPrueba)->delete();
        DB::table('cuentas_acceso')->where('curp', $curpPrueba)->delete();
        DB::table('personas')->where('curp', $curpPrueba)->delete();

        // Obtener un asentamiento válido de Tepic (CP 63000)
        $asenta = DB::table('asentamientos')->where('codigo_postal', '63000')->first();
        $this->assertNotNull($asenta);

        // Obtener un plantel válido de Nayarit (CBTIS 100)
        $plantel = PlantelMedioSuperior::where('clave_plantel', '18DCT0100F')->first();
        $this->assertNotNull($plantel);

        Livewire::test(RegistroAspirante::class)
            ->set('curp', $curpPrueba)
            ->set('nombre', 'Estudiante')
            ->set('primer_apellido', 'Prueba')
            ->set('segundo_apellido', 'Iguana')
            ->set('codigo_genero', 'M')
            ->set('fecha_nacimiento', '2006-05-15')
            ->set('telefono', '3119876543')
            ->set('correo_electronico', 'estudiante.prueba88@tecnm.mx')
            ->set('codigo_postal', '63000')
            ->set('id_asentamiento', $asenta->id_asentamiento)
            ->set('clave_plantel', $plantel->clave_plantel)
            ->set('numero_control_ems', 'CTL-2027-10022')
            ->set('semestre', 6)
            ->set('promedio_general', 9.85)
            ->set('codigo_eje', 'MAT')
            ->set('codigo_convocatoria', 'CONV-2026')
            ->set('acepto_terminos', true)
            ->set('acepto_privacidad', true)
            ->call('registrar')
            ->assertHasNoErrors()
            ->assertSet('registro_exitoso', true);

        // 1. Validar que Persona se guardó con id_asentamiento y codigo_postal
        $persona = Persona::where('curp', $curpPrueba)->first();
        $this->assertNotNull($persona);
        $this->assertEquals('63000', $persona->codigo_postal);
        $this->assertEquals($asenta->id_asentamiento, $persona->id_asentamiento);
        $this->assertNotNull($persona->asentamiento);

        // 2. Validar perfil Alumno
        $this->assertDatabaseHas('alumnos', [
            'curp' => $curpPrueba,
            'semestre' => 6,
        ]);

        // 3. Validar historial y adscripción al plantel de procedencia
        $this->assertDatabaseHas('historial_alumnos_plantel', [
            'curp' => $curpPrueba,
            'clave_plantel' => $plantel->clave_plantel,
            'codigo_estado' => 'ACT',
        ]);

        // 4. Validar inscripción en el concurso y eje
        $this->assertDatabaseHas('inscripciones', [
            'curp_alumno' => $curpPrueba,
            'clave_plantel' => $plantel->clave_plantel,
            'codigo_convocatoria' => 'CONV-2026',
        ]);

        $this->assertDatabaseHas('inscripciones_ejes', [
            'codigo_eje' => 'MAT',
        ]);
    }

    /**
     * Valida que no se permitan duplicados por CURP respetando la identidad central.
     */
    public function test_componente_livewire_valida_curp_duplicada(): void
    {
        // CURP con inscripción existente en la convocatoria histórica CONV-2026.
        $curpDuplicada = 'ALUM010101HNNEEE01';

        Livewire::test(RegistroAspirante::class)
            ->set('curp', $curpDuplicada)
            ->set('nombre', 'Otro')
            ->set('primer_apellido', 'Alumno')
            ->set('codigo_genero', 'M')
            ->set('fecha_nacimiento', '2006-05-15')
            ->set('telefono', '3119876543')
            ->set('correo_electronico', 'otro@tecnm.mx')
            ->set('codigo_convocatoria', 'CONV-2026')
            ->set('codigo_postal', '63000')
            ->call('registrar')
            ->assertHasErrors(['curp']);
    }

    /**
     * Valida que el servicio postal obtenga estados, municipios y asentamientos por filtro geográfico.
     */
    public function test_servicio_postal_obtiene_estados_municipios_y_asentamientos_por_estado_municipio(): void
    {
        $estados = $this->postalService->obtenerEstadosPostales();
        $this->assertNotEmpty($estados);
        $this->assertContains('NAYARIT', $estados);

        $municipiosNayarit = $this->postalService->obtenerMunicipiosPostalesPorEstado('NAYARIT');
        $this->assertNotEmpty($municipiosNayarit);
        $this->assertContains('TEPIC', $municipiosNayarit);

        $asentamientosTepic = $this->postalService->buscarAsentamientosPorEstadoMunicipio('NAYARIT', 'TEPIC', null, 20);
        $this->assertNotEmpty($asentamientosTepic);

        $primer = $asentamientosTepic[0];
        $this->assertArrayHasKey('id_asentamiento', $primer);
        $this->assertArrayHasKey('codigo_postal', $primer);
        $this->assertEquals('NAYARIT', $primer['estado']);
        $this->assertEquals('TEPIC', $primer['municipio']);
    }

    /**
     * Valida la interacción reactiva de Livewire al cambiar modo de búsqueda y seleccionar por Estado/Municipio.
     */
    public function test_componente_livewire_permite_busqueda_por_estado_y_municipio(): void
    {
        $componente = Livewire::test(RegistroAspirante::class)
            ->call('cambiarModoBusquedaDomicilio', 'estado_municipio')
            ->assertSet('modo_busqueda_domicilio', 'estado_municipio')
            ->set('filtro_estado_domicilio', 'NAYARIT')
            ->set('filtro_municipio_domicilio', 'TEPIC');

        $this->assertNotEmpty($componente->get('asentamientos_municipio'));

        $asentaTepic = $this->postalService->buscarAsentamientosPorEstadoMunicipio('NAYARIT', 'TEPIC', null, 5)[0];

        $componente->call('seleccionarAsentamiento', $asentaTepic['id_asentamiento'])
            ->assertSet('postal_resuelto', true)
            ->assertSet('id_asentamiento', $asentaTepic['id_asentamiento'])
            ->assertSet('codigo_postal', $asentaTepic['codigo_postal'])
            ->assertSet('estado', 'NAYARIT')
            ->assertSet('municipio', 'TEPIC');
    }

    /**
     * Valida que el registro de aspirante rechace correos electrónicos ya registrados para prevenir duplicidad.
     */
    public function test_componente_livewire_rechaza_correo_electronico_duplicado(): void
    {
        // 1. Correo que ya existe en cuentas_acceso
        Livewire::test(RegistroAspirante::class)
            ->set('curp', 'NUEV070707HNNSEC99')
            ->set('correo_electronico', 'admin_service@nortenayarit.tecnm.mx')
            ->set('paso_actual', 2)
            ->call('siguientePaso')
            ->assertHasErrors(['correo_electronico']);

        // 2. Correo nuevo y válido
        Livewire::test(RegistroAspirante::class)
            ->set('curp', 'NUEV070707HNNSEC99')
            ->set('codigo_postal', '63000')
            ->set('id_asentamiento', '00001')
            ->set('telefono', '3111234567')
            ->set('correo_electronico', 'aspirante.unico.' . uniqid() . '@gmail.com')
            ->set('paso_actual', 2)
            ->call('siguientePaso')
            ->assertHasNoErrors(['correo_electronico'])
            ->assertSet('paso_actual', 3);
    }
}

