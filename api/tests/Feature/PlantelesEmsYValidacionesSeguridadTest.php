<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\RegistroAspirante;
use App\Models\CatSubsistema;
use App\Models\PlantelConfiguracion;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class PlantelesEmsYValidacionesSeguridadTest extends TestCase
{
    /**
     * Test 1: Seguridad en Recuperación de Contraseña:
     * El link de restablecimiento NUNCA debe mostrarse en pantalla ni enviarse a la sesión.
     */
    public function test_recuperacion_contrasena_nunca_expone_link_en_pantalla_ni_en_sesion(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $this->assertNotNull($admin, 'Debe existir un usuario administrador en base de datos.');

        // Solicitud POST de recuperación
        $response = $this->post('/recuperar-contrasena', [
            'identificador' => $admin->correo_acceso,
        ]);

        $response->assertStatus(302);
        $response->assertSessionMissing('enlace_temporal');
        $response->assertSessionHas('status');

        // Verificamos que la vista no contenga rastros de exposición del enlace en pantalla
        $vistaResponse = $this->get('/recuperar-contrasena');
        $vistaResponse->assertStatus(200);
        $contenido = $vistaResponse->getContent();

        $this->assertStringNotContainsString('enlace_temporal', $contenido);
        $this->assertStringNotContainsString('ambiente simulacro', $contenido);
        $this->assertStringContainsString('Enlace Seguro Enviado', $contenido);
    }

    /**
     * Test 2: Validación estricta de tipos de datos y formato en el Pre-Registro (Paso 1, 2 y 3):
     * Paso 1: Identidad (CURP 18 caracteres oficial RENAPO)
     * Paso 2: Domicilio y Contacto (Teléfono 10 dígitos, CP 5 dígitos, email)
     * Paso 3: Procedencia Académica (Solo escuelas participantes)
     */
    public function test_preregistro_valida_formatos_longitud_y_orden_de_pasos(): void
    {
        $testCurpValida = 'TEST010101MDFRRN09';

        // 1. Paso 1: Rechaza CURP de longitud o formato inválido
        Livewire::test(RegistroAspirante::class)
            ->set('paso_actual', 1)
            ->set('curp', 'CURPINVALIDA') // Longitud incorrecta
            ->call('siguientePaso')
            ->assertHasErrors(['curp'])
            ->assertSet('paso_actual', 1);

        // Paso 1 con datos válidos avanza a Paso 2 (Domicilio)
        $componente = Livewire::test(RegistroAspirante::class)
            ->set('paso_actual', 1)
            ->set('curp', $testCurpValida)
            ->set('nombre', 'CARLOS')
            ->set('primer_apellido', 'GONZALEZ')
            ->set('segundo_apellido', 'HERNANDEZ')
            ->set('codigo_genero', 'M')
            ->set('fecha_nacimiento', '2008-03-15')
            ->call('siguientePaso')
            ->assertHasNoErrors()
            ->assertSet('paso_actual', 2);

        // 2. Paso 2: Rechaza teléfono con letras o diferente de 10 dígitos
        $componente
            ->set('telefono', '311ABC1234')
            ->set('correo_electronico', 'correo_invalido')
            ->call('siguientePaso')
            ->assertHasErrors(['telefono', 'correo_electronico'])
            ->assertSet('paso_actual', 2);

        // Paso 2 con datos válidos avanza a Paso 3 (Procedencia Académica)
        $asentamientoValido = DB::table('asentamientos')->first();
        $idAsenta = $asentamientoValido ? $asentamientoValido->id_asentamiento : '01X8N';
        $cpAsenta = $asentamientoValido ? ($asentamientoValido->codigo_postal ?? $asentamientoValido->id_cp ?? '63000') : '63000';

        $componente
            ->set('codigo_postal', (string) $cpAsenta)
            ->set('id_asentamiento', (string) $idAsenta)
            ->set('calle', 'AV MEXICO')
            ->set('numero_exterior', '123')
            ->set('telefono', '3111234567')
            ->set('correo_electronico', 'carlos.test@gmail.com')
            ->call('siguientePaso')
            ->assertHasNoErrors()
            ->assertSet('paso_actual', 3);

        // 3. Paso 3: Rechaza plantel que NO esté marcado como participante en el evento
        $plantelNoParticipante = PlantelMedioSuperior::where('participa_evento', 0)->first();
        if ($plantelNoParticipante) {
            $componente
                ->set('clave_plantel', $plantelNoParticipante->clave_plantel)
                ->call('siguientePaso')
                ->assertHasErrors(['clave_plantel']);
        }
    }

    /**
     * Test 3: Endpoint de Catálogos y Métricas del Directorio EMS.
     * El padrón es nacional: sin filtro por defecto y con 3 KPIs reales.
     */
    public function test_endpoint_datos_directorio_ems_retorna_metricas_y_catalogos(): void
    {
        $this->actingAs(User::where('codigo_rol', 'ADM')->firstOrFail(), 'web');

        $response = $this->getJson('/dashboard/planteles-ems/datos');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'estados',
            'municipios',
            'subsistemas',
            'convocatoria',
            'fase',
            'metricas' => [
                'total_planteles',
                'total_participantes',
                'estados_representados',
                'planteles_inscritos',
                'participantes_activos',
                'subsistemas_participantes',
                'fuente',
            ],
        ]);

        $data = $response->json();
        $this->assertTrue($data['success']);

        // KPIs del evento calculados EXCLUSIVAMENTE desde el pivote de la
        // convocatoria activa (PLA-050; sin fallback al padrón).
        $convocatoriaActiva = DB::table('convocatorias')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->orderBy('codigo_convocatoria')
            ->first();

        $pivoteActivo = $convocatoriaActiva
            ? DB::table('convocatoria_planteles_participantes')
                ->where('codigo_convocatoria', $convocatoriaActiva->codigo_convocatoria)
                ->whereIn('codigo_estado', ['PROP', 'CONF'])
            : null;

        $inscritosEsperados = $pivoteActivo ? (clone $pivoteActivo)->count() : 0;
        $subsistemasEsperados = $pivoteActivo
            ? (clone $pivoteActivo)
                ->join('planteles_medio_superior as p', 'p.clave_plantel', '=', 'convocatoria_planteles_participantes.clave_plantel')
                ->whereNull('p.deleted_at')
                ->distinct()
                ->count('p.codigo_subsistema')
            : 0;

        $this->assertSame($inscritosEsperados, $data['metricas']['planteles_inscritos']);
        $this->assertGreaterThanOrEqual(0, $data['metricas']['participantes_activos']);
        $this->assertSame($subsistemasEsperados, $data['metricas']['subsistemas_participantes']);
        $this->assertSame('pivote', $data['metricas']['fuente']);
        $this->assertNotNull($data['fase']);
        $this->assertContains($data['fase']['numero'], [1, 2]);
        $this->assertNotEmpty($data['fase']['etiqueta']);

        // KPIs reales (ninguno debe ser "-" ni un valor fijo)
        $this->assertGreaterThan(0, $data['metricas']['total_planteles']);
        $this->assertGreaterThanOrEqual(0, $data['metricas']['total_participantes']);
        $this->assertGreaterThan(0, $data['metricas']['estados_representados']);

        // El catálogo de estados deriva de los preinscritos en la convocatoria activa
        $this->assertNotEmpty($data['estados']);
        $this->assertSame(count($data['estados']), $data['metricas']['estados_representados']);
        $this->assertArrayHasKey('localidades', $data);

        // Se eliminaron las métricas del diseño anterior
        $this->assertArrayNotHasKey('total_nacional', $data['metricas']);
        $this->assertArrayNotHasKey('total_nayarit', $data['metricas']);
        $this->assertArrayNotHasKey('total_subsistemas', $data['metricas']);

        // El selector inicial está en "Todos los estados" (sin filtro de sede)
        $admin = User::where('codigo_rol', 'ADM')->first();
        if ($admin) {
            $vista = $this->actingAs($admin, 'web')->get('/dashboard/modulo/planteles', [
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
            ]);
            $this->assertSame(200, $vista->status());
            $html = (string) $vista->json('html');
            $this->assertStringContainsString('<option value="TODOS" selected>Todos los estados</option>', $html);
            $this->assertStringNotContainsString('NAYARIT (Sede)', $html);

            // KPIs de la convocatoria activa y badge de fase 1/2.
            $this->assertStringContainsString('Planteles inscritos', $html);
            $this->assertStringContainsString('Participantes activos', $html);
            $this->assertStringContainsString('Subsistemas participantes', $html);
            $this->assertStringContainsString('id="faseActivaEms"', $html);

            // Submenú colapsado inline (sin panel flotante dependiente del hover).
            $shell = $this->actingAs($admin, 'web')->get('/dashboard/admin');
            $shell->assertOk();
            $shell->assertSee('submenu-label', false);
            $shell->assertSee('submenu-open', false);
            $shell->assertDontSee('html.sidebar-is-collapsed .nav-group-item:hover .submenu-accordion', false);
            $shell->assertDontSee('left: var(--sidebar-collapsed-w) !important', false);
        }
    }

    /**
     * Test 4: El listado sólo devuelve planteles INSCRITOS en la convocatoria
     * activa (PLA-053), manteniendo filtros y paginación.
     */
    public function test_endpoint_listar_planteles_ems_devuelve_solo_inscritos(): void
    {
        $this->actingAs(User::where('codigo_rol', 'ADM')->firstOrFail(), 'web');

        $convocatoriaActiva = DB::table('convocatorias')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->orderBy('codigo_convocatoria')
            ->first();

        $totalInscritos = $convocatoriaActiva
            ? DB::table('convocatoria_planteles_participantes')
                ->where('codigo_convocatoria', $convocatoriaActiva->codigo_convocatoria)
                ->whereIn('codigo_estado', ['PROP', 'CONF', 'PEND_ACTIVACION', 'EXPIRADO'])
                ->count()
            : 0;

        $response = $this->getJson('/dashboard/planteles-ems/listar?per_page=10');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'data',
            'total',
            'current_page',
            'last_page',
            'per_page',
        ]);

        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertSame($totalInscritos, $data['total']);

        // Todo lo listado está inscrito (no hay padrón completo ni "No inscrito").
        foreach ($data['data'] as $item) {
            $this->assertTrue((bool) $item['inscrito']);
        }

        // Los filtros se aplican sobre los inscritos.
        $filtrado = $this->getJson('/dashboard/planteles-ems/listar?estado=NAYARIT&sostenimiento=PUBLICO&per_page=10');
        $filtrado->assertStatus(200);

        // 'PUBLICO' es un régimen general: incluye los códigos de sostenimiento
        // del catálogo cuyo regimen_general = 'PUBLICO' (ESTATAL, FEDERAL, ...).
        $codigosPublicos = DB::table('vw_cat_tipos_sostenimiento')
            ->where('regimen_general', 'PUBLICO')
            ->pluck('codigo_sostenimiento')
            ->all();
        $codigosPublicos[] = 'PUBLICO';

        foreach ($filtrado->json('data') as $item) {
            $this->assertContains($item['tipo_sostenimiento'], $codigosPublicos);
        }
    }

    /**
     * Test 5: Conmutador de Participación de Planteles EMS en Reto Iguana
     */
    public function test_conmutar_participacion_modifica_estado_en_base_de_datos(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $this->assertNotNull($admin);

        $plantel = PlantelMedioSuperior::first();
        $this->assertNotNull($plantel);

        $estadoInicial = (bool) $plantel->participa_evento;
        $nuevoEstadoEsperado = !$estadoInicial;

        $response = $this->actingAs($admin, 'web')->postJson("/dashboard/planteles-ems/{$plantel->clave_plantel}/participacion", [
            'participa' => $nuevoEstadoEsperado ? 1 : 0,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'participa_evento' => $nuevoEstadoEsperado,
        ]);

        // Verificar persistencia en base de datos
        $plantel->refresh();
        $this->assertEquals($nuevoEstadoEsperado, (bool) $plantel->participa_evento);

        // Restaurar estado original para no alterar idempotencia
        $plantel->participa_evento = $estadoInicial;
        $plantel->save();
    }

    /**
     * Test 6: Edición y Complemento de Datos del Plantel y Designación de Director
     */
    public function test_guardar_datos_plantel_valida_y_actualiza_director_y_contacto(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $plantel = PlantelMedioSuperior::first();
        $this->assertNotNull($plantel);

        $curpDirectorPrueba = 'PERD750412HDFRRN08';
        $telefonoPrueba = '3119876543';

        $response = $this->actingAs($admin, 'web')->postJson("/dashboard/planteles-ems/{$plantel->clave_plantel}/guardar", [
            'calle_y_numero' => 'AV INSURGENTES 456',
            'telefono_contacto' => $telefonoPrueba,
            'correo_contacto' => 'direccion.ems@nayarit.edu.mx',
            'curp_director_actual' => $curpDirectorPrueba,
            'nombre_director_manual' => 'DIRECTOR PRUEBA EMS',
            'tipo_sostenimiento' => 'PUBLICO',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Verificar en planteles_configuracion
        $cfg = PlantelConfiguracion::where('clave_plantel', $plantel->clave_plantel)->first();
        $this->assertNotNull($cfg);
        $this->assertEquals($curpDirectorPrueba, $cfg->curp_director_actual);
        $this->assertEquals($telefonoPrueba, $cfg->telefono_contacto);
        $this->assertEquals('DIRECTOR PRUEBA EMS', $cfg->nombre_director_manual);
    }

    /**
     * Test 7: Carga de Logotipo de Subsistema Educativo
     */
    public function test_subir_logotipo_subsistema_almacena_archivo_y_actualiza_ruta(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $subsistema = CatSubsistema::first();
        $this->assertNotNull($subsistema);

        $archivoPrueba = UploadedFile::fake()->image('logo_sub_test.png', 200, 200);

        $response = $this->actingAs($admin, 'web')->postJson("/dashboard/subsistemas/{$subsistema->cve_subsistema}/logotipo", [
            'logo_subsistema' => $archivoPrueba,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $subsistema->refresh();
        $this->assertNotNull($subsistema->ruta_logotipo);
        $this->assertStringContainsString('images/subsistemas/', $subsistema->ruta_logotipo);

        // Limpiar archivo creado durante el test
        $rutaCompleta = public_path($subsistema->ruta_logotipo);
        if (File::exists($rutaCompleta)) {
            File::delete($rutaCompleta);
        }
    }

    /**
     * Test 8: Cascada Geográfica de Subsistemas en Disponibles (Modal Agregar Plantel)
     * Si se selecciona Estado, el selector de subsistemas sólo lista los subsistemas
     * presentes en dicho Estado. Si se selecciona Municipio o Localidad, se restringe aún más.
     */
    public function test_endpoint_disponibles_filtra_subsistemas_en_cascada_por_estado_municipio_y_localidad(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $this->assertNotNull($admin);

        // 1. Sin estado seleccionado: devuelve catálogo base completo de subsistemas activos
        $respSinEstado = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/disponibles');
        $respSinEstado->assertStatus(200);
        $subsTotal = count($respSinEstado->json('catalogos.subsistemas'));
        $this->assertGreaterThan(10, $subsTotal);

        // 2. Con estado seleccionado (Aguascalientes): el número de subsistemas debe ser menor o igual al total
        $respEstado = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/disponibles?estado=Aguascalientes');
        $respEstado->assertStatus(200);
        $subsEstado = $respEstado->json('catalogos.subsistemas');
        $this->assertNotEmpty($subsEstado);
        $this->assertLessThanOrEqual($subsTotal, count($subsEstado));

        // 3. Con municipio específico (Cosío): los subsistemas deben reducirse a los de ese municipio
        $respMunicipio = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/disponibles?estado=Aguascalientes&municipio=Cos%C3%ADo');
        $respMunicipio->assertStatus(200);
        $subsMunicipio = $respMunicipio->json('catalogos.subsistemas');
        $this->assertNotEmpty($subsMunicipio);
        $this->assertLessThanOrEqual(count($subsEstado), count($subsMunicipio));

        // Todos los subsistemas del municipio deben estar contenidos en los subsistemas del estado
        $codigosEstado = array_column($subsEstado, 'cve_subsistema');
        foreach ($subsMunicipio as $subMun) {
            $this->assertContains($subMun['cve_subsistema'], $codigosEstado);
        }
    }

    /**
     * Test 9: En la ventana de planteles sólo se puede filtrar por estados, municipios,
     * localidades y subsistemas que se encuentren preinscritos, permitiendo combinaciones libres.
     */
    public function test_filtros_directorio_ems_derivan_exclusivamente_de_planteles_preinscritos(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $this->assertNotNull($admin);

        $convocatoria = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $this->assertNotNull($convocatoria, 'Debe existir una convocatoria activa.');

        // Obtener preinscritos reales en la convocatoria
        $preinscritos = DB::table('vw_planteles_participantes_convocatoria')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->whereIn('codigo_estado', ['PROP', 'CONF'])
            ->get();

        $estadosEsperados = $preinscritos->pluck('estado')->filter()->unique()->values()->toArray();
        $municipiosEsperados = $preinscritos->pluck('municipio')->filter()->unique()->values()->toArray();
        $localidadesEsperadas = $preinscritos->pluck('localidad')->filter()->unique()->values()->toArray();

        // 1. Endpoint de catálogos del directorio sin estado seleccionado: cascada geográfica estricta (PLA-067)
        $response = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/datos');
        $response->assertStatus(200);
        $data = $response->json();

        // Los estados en el filtro deben coincidir exactamente con los preinscritos
        $this->assertEqualsCanonicalizing($estadosEsperados, $data['estados']);
        // Sin estado seleccionado, los municipios y localidades deben estar vacíos por cascada estricta
        $this->assertEmpty($data['municipios']);
        $this->assertEmpty($data['localidades']);

        // Con estado seleccionado, los municipios deben coincidir con los preinscritos de dicho estado
        if (!empty($estadosEsperados)) {
            $primerEstado = $estadosEsperados[0];
            $resConEstado = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/datos?estado=' . urlencode($primerEstado));
            $resConEstado->assertStatus(200);
            $munEstadoEsperados = $preinscritos->where('estado', $primerEstado)->pluck('municipio')->filter()->unique()->values()->toArray();
            $this->assertEqualsCanonicalizing($munEstadoEsperados, $resConEstado->json('municipios'));
        }

        // 2. Combinaciones en el listado de planteles:
        // Filtrar por Municipio y Localidad combinados
        if (count($municipiosEsperados) > 0 && count($localidadesEsperadas) > 0) {
            $munPrueba = $municipiosEsperados[0];
            $locPrueba = $preinscritos->where('municipio', $munPrueba)->pluck('localidad')->first();

            $listadoCombinado = $this->actingAs($admin, 'web')->getJson(
                "/dashboard/planteles-ems/listar?municipio=" . urlencode($munPrueba) . "&localidad=" . urlencode((string) $locPrueba)
            );
            $listadoCombinado->assertStatus(200);
            $items = $listadoCombinado->json('data');

            foreach ($items as $item) {
                $this->assertEquals($munPrueba, $item['municipio']);
                $this->assertEquals($locPrueba, $item['localidad']);
            }
        }
    }

    /**
     * Test 10: Para el pre-registro, sólo se pueden seleccionar planteles confirmados y validados (CONF).
     * Los planteles propuestos (PROP) o no participantes son rechazados.
     */
    public function test_preregistro_solo_permite_planteles_confirmados_y_validados_al_evento(): void
    {
        $convocatoria = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $this->assertNotNull($convocatoria);

        // Plantel confirmado (CONF)
        $plantelConfirmado = DB::table('vw_planteles_participantes_convocatoria')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('codigo_estado', 'CONF')
            ->first();
        $this->assertNotNull($plantelConfirmado, 'Debe existir al menos un plantel CONF en la convocatoria activa.');

        // Plantel propuesto (PROP)
        $plantelPropuesto = DB::table('vw_planteles_participantes_convocatoria')
            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)
            ->where('codigo_estado', 'PROP')
            ->first();

        $asenta = DB::table('asentamientos')->first();
        $this->assertNotNull($asenta);

        // 1. Plantel CONF: pasa la validación del Paso 3
        Livewire::test(RegistroAspirante::class)
            ->set('paso_actual', 3)
            ->set('clave_plantel', $plantelConfirmado->clave_plantel)
            ->set('semestre', 6)
            ->set('promedio_general', 9.5)
            ->set('codigos_ejes', ['MAT'])
            ->set('acepto_terminos', true)
            ->set('acepto_privacidad', true)
            ->call('validarPaso3')
            ->assertHasNoErrors(['clave_plantel']);

        // 2. Plantel PROP (no confirmado aún): es rechazado
        if ($plantelPropuesto) {
            Livewire::test(RegistroAspirante::class)
                ->set('paso_actual', 3)
                ->set('clave_plantel', $plantelPropuesto->clave_plantel)
                ->set('semestre', 6)
                ->set('promedio_general', 9.5)
                ->set('codigos_ejes', ['MAT'])
                ->set('acepto_terminos', true)
                ->set('acepto_privacidad', true)
                ->call('validarPaso3')
                ->assertHasErrors(['clave_plantel']);
        }
    }
}


