<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ActivacionDirectorPlantelMailable;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use App\Services\Planteles\DirectorPlantelService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * PLA-053 · P1: página Planteles EMS sólo con inscritos en la convocatoria
 * activa y alta de planteles desde el padrón con gestión del director.
 */
class PlantelesEmsAgregarParticipanteTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->admin(), 'web');
    }

    private function admin(): User
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        $this->assertNotNull($admin, 'Debe existir un usuario administrador.');

        return $admin;
    }

    private function convocatoriaActiva(): string
    {
        $codigo = DB::table('convocatorias')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->value('codigo_convocatoria');

        $this->assertNotNull($codigo, 'Debe existir una convocatoria activa.');

        return (string) $codigo;
    }

    private function plantelDisponible(): string
    {
        $codigo = DB::table('planteles_medio_superior as p')
            ->whereNull('p.deleted_at')
            ->where('p.activo', 1)
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('convocatoria_planteles_participantes as cpp')
                    ->whereColumn('cpp.clave_plantel', 'p.clave_plantel')
                    ->whereIn('cpp.codigo_estado', ['PROP', 'CONF']);
            })
            ->value('p.clave_plantel');

        $this->assertNotNull($codigo, 'Debe existir un plantel disponible en el padrón.');

        return (string) $codigo;
    }

    private function plantelSinDirector(): string
    {
        $codigo = DB::table('planteles_medio_superior as p')
            ->leftJoin('planteles_configuracion as cfg', 'cfg.clave_plantel', '=', 'p.clave_plantel')
            ->whereNull('p.deleted_at')
            ->where('p.activo', 1)
            ->whereNull('cfg.curp_director_actual')
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('historial_directores_plantel as h')
                    ->whereColumn('h.clave_plantel', 'p.clave_plantel')
                    ->where('h.codigo_estado', 'ACT');
            })
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('convocatoria_planteles_participantes as cpp')
                    ->whereColumn('cpp.clave_plantel', 'p.clave_plantel')
                    ->whereIn('cpp.codigo_estado', ['PROP', 'CONF']);
            })
            ->value('p.clave_plantel');

        $this->assertNotNull($codigo, 'Debe existir un plantel sin director y sin inscripción.');

        return (string) $codigo;
    }

    private function estadoDePlantel(string $clavePlantel): string
    {
        $estado = DB::table('vw_planteles_medio_superior_detalle')
            ->where('clave_plantel', $clavePlantel)
            ->value('estado');

        $this->assertNotNull($estado, 'El plantel debe tener estado en la vista normalizada.');

        return (string) $estado;
    }

    private function inscribirFixture(string $clavePlantel, string $estado = 'PROP'): void
    {
        DB::table('convocatoria_planteles_participantes')->updateOrInsert(
            [
                'codigo_convocatoria' => $this->convocatoriaActiva(),
                'clave_plantel' => $clavePlantel,
            ],
            [
                'codigo_estado' => $estado,
            ]
        );
    }

    public function test_disponibles_sin_estado_devuelve_grid_vacio_y_catalogos_base(): void
    {
        $response = $this->getJson('/dashboard/planteles-ems/disponibles');
        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'data',
            'total',
            'catalogos' => ['estados', 'municipios', 'localidades', 'subsistemas'],
        ]);

        $data = $response->json();
        $this->assertSame([], $data['data']);
        $this->assertSame(0, $data['total']);
        $this->assertNotEmpty($data['catalogos']['estados']);
        $this->assertNotEmpty($data['catalogos']['subsistemas']);
        $this->assertSame([], $data['catalogos']['municipios']);
        $this->assertSame([], $data['catalogos']['localidades']);
    }

    public function test_disponibles_lista_solo_planteles_no_inscritos_con_catalogos(): void
    {
        $clave = $this->plantelDisponible();
        $estado = $this->estadoDePlantel($clave);

        // Inscribir temporalmente un plantel para comprobar la exclusión.
        $this->inscribirFixture($clave);

        $response = $this->getJson('/dashboard/planteles-ems/disponibles?estado=' . urlencode($estado) . '&limite=5');
        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'data',
            'catalogos' => ['estados', 'municipios', 'localidades', 'subsistemas'],
        ]);

        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertNotEmpty($data['data']);
        $this->assertNotEmpty($data['catalogos']['estados']);
        $this->assertNotEmpty($data['catalogos']['subsistemas']);

        foreach ($data['data'] as $item) {
            $this->assertFalse((bool) $item['inscrito']);
            $this->assertSame($estado, $item['estado']);
            $this->assertArrayHasKey('director', $item);
            $this->assertArrayHasKey('clave_plantel', $item);
        }

        // El plantel recién inscrito no aparece como disponible.
        $excluido = $this->getJson('/dashboard/planteles-ems/disponibles?estado=' . urlencode($estado) . '&limite=30');
        $excluido->assertOk();
        $claves = collect($excluido->json('data'))->pluck('clave_plantel')->all();
        $this->assertNotContains($clave, $claves);
    }

    public function test_disponibles_cascada_estado_municipio_localidad_y_subsistema(): void
    {
        $fila = DB::table('vw_planteles_medio_superior_detalle')
            ->whereNotNull('estado')->where('estado', '!=', '')
            ->whereNotNull('municipio')->where('municipio', '!=', '')
            ->whereNotNull('localidad')->where('localidad', '!=', '')
            ->where('activo', 1)
            ->first();

        $this->assertNotNull($fila);

        // Con estado: datos del estado y municipios en cascada, sin localidades aún.
        $porEstado = $this->getJson('/dashboard/planteles-ems/disponibles?estado=' . urlencode((string) $fila->estado) . '&limite=30');
        $porEstado->assertOk();
        $dataEstado = $porEstado->json();
        $this->assertNotEmpty($dataEstado['data']);
        $this->assertNotEmpty($dataEstado['catalogos']['municipios']);
        $this->assertSame([], $dataEstado['catalogos']['localidades']);

        foreach ($dataEstado['data'] as $item) {
            $this->assertSame((string) $fila->estado, $item['estado']);
        }

        // Con municipio: localidades disponibles y datos del municipio.
        $porMunicipio = $this->getJson(
            '/dashboard/planteles-ems/disponibles?estado=' . urlencode((string) $fila->estado)
            . '&municipio=' . urlencode((string) $fila->municipio)
            . '&limite=30'
        );
        $porMunicipio->assertOk();
        $dataMunicipio = $porMunicipio->json();
        $this->assertNotEmpty($dataMunicipio['data']);
        $this->assertNotEmpty($dataMunicipio['catalogos']['localidades']);
        $this->assertContains((string) $fila->localidad, $dataMunicipio['catalogos']['localidades']);

        foreach ($dataMunicipio['data'] as $item) {
            $this->assertSame((string) $fila->municipio, $item['municipio']);
        }

        // Con localidad y subsistema: refiltra.
        $porLocalidad = $this->getJson(
            '/dashboard/planteles-ems/disponibles?estado=' . urlencode((string) $fila->estado)
            . '&municipio=' . urlencode((string) $fila->municipio)
            . '&localidad=' . urlencode((string) $fila->localidad)
            . '&subsistema=' . urlencode((string) $fila->codigo_subsistema)
            . '&limite=30'
        );
        $porLocalidad->assertOk();

        foreach ($porLocalidad->json('data') as $item) {
            $this->assertSame((string) $fila->localidad, $item['localidad']);
            $this->assertSame((string) $fila->codigo_subsistema, $item['codigo_subsistema']);
        }
    }

    public function test_inscribir_participante_con_director_envia_correo_de_activacion(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $clave = $this->plantelSinDirector();
        $convocatoria = $this->convocatoriaActiva();
        $sufijo = substr(md5(uniqid('', true)), 0, 6);
        $curp = 'P1DR800101HNTXPR' . str_pad((string) random_int(0, 99), 2, '0', STR_PAD_LEFT);
        $correo = "director.p1.{$sufijo}@example.test";

        $response = $this->actingAs($admin, 'web')->postJson('/dashboard/planteles-ems/inscribir-participante', [
            'clave_plantel' => $clave,
            'mantener_director' => false,
            'director' => [
                'curp' => $curp,
                'nombre' => 'DIRECTOR',
                'primer_apellido' => 'PRUEBA',
                'segundo_apellido' => 'P1',
                'correo' => $correo,
                'telefono' => '3111234567',
                'codigo_genero' => 'M',
                'fecha_inicio' => '2026-01-15',
                'oficio_designacion' => 'OF-P1-001',
            ],
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'inscrito' => true,
            'correo_enviado' => true,
            'correo_destino' => $correo,
        ]);

        $this->assertDatabaseHas('convocatoria_planteles_participantes', [
            'codigo_convocatoria' => $convocatoria,
            'clave_plantel' => $clave,
            'codigo_estado' => 'PROP',
        ]);
        $this->assertDatabaseHas('personas', ['curp' => $curp, 'correo_electronico' => $correo]);
        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => $clave,
            'curp_director_actual' => $curp,
        ]);

        $cuenta = User::query()->where('curp', $curp)->first();
        $this->assertNotNull($cuenta);
        $this->assertSame('DIR_PLANT', $cuenta->codigo_rol);

        Mail::assertQueued(
            ActivacionDirectorPlantelMailable::class,
            fn (ActivacionDirectorPlantelMailable $mailable): bool => $mailable->correo === $correo
                && $mailable->clavePlantel === $clave
                && $mailable->codigoConvocatoria === $convocatoria
                && $mailable->enlaceActivacion !== null
                && $mailable->cuentaNueva === true,
        );

        // El plantel ya aparece en el listado de inscritos.
        $listado = $this->getJson('/dashboard/planteles-ems/listar?busqueda=' . urlencode($clave));
        $listado->assertOk();
        $this->assertSame(1, $listado->json('total'));
        $this->assertSame($clave, $listado->json('data.0.clave_plantel'));
        $this->assertTrue((bool) $listado->json('data.0.inscrito'));

        // Y deja de estar disponible para agregar.
        $estadoPlantel = $this->estadoDePlantel($clave);
        $disponibles = $this->getJson('/dashboard/planteles-ems/disponibles?estado=' . urlencode($estadoPlantel) . '&limite=30');
        $this->assertNotContains($clave, collect($disponibles->json('data'))->pluck('clave_plantel')->all());
    }

    public function test_inscribir_participante_manteniendo_director_actual_no_reenvia_correo(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $clave = $this->plantelSinDirector();
        $sufijo = substr(md5(uniqid('', true)), 0, 6);
        $curp = 'P1MN800101HNTXPR' . str_pad((string) random_int(0, 99), 2, '0', STR_PAD_LEFT);
        $correo = "director.mantener.{$sufijo}@example.test";

        // Director existente designado antes de inscribir el plantel.
        app(DirectorPlantelService::class)->designar($clave, $curp, [
            'nombre' => 'DIRECTORA',
            'primer_apellido' => 'EXISTENTE',
            'segundo_apellido' => 'P1',
            'correo' => $correo,
            'fecha_inicio' => '2026-01-10',
            'oficio_designacion' => 'OF-P1-EXIST',
        ]);

        $response = $this->actingAs($admin, 'web')->postJson('/dashboard/planteles-ems/inscribir-participante', [
            'clave_plantel' => $clave,
            'mantener_director' => true,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true, 'inscrito' => true]);

        $this->assertDatabaseHas('convocatoria_planteles_participantes', [
            'clave_plantel' => $clave,
            'codigo_estado' => 'PROP',
        ]);
        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => $clave,
            'curp_director_actual' => $curp,
        ]);

        Mail::assertNothingQueued();
    }

    public function test_inscribir_sin_director_no_exige_correo_y_solo_crea_participacion(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $clave = $this->plantelSinDirector();
        $convocatoria = $this->convocatoriaActiva();

        $response = $this->actingAs($admin, 'web')->postJson('/dashboard/planteles-ems/inscribir-participante', [
            'clave_plantel' => $clave,
            'mantener_director' => true,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'inscrito' => true,
            'director' => null,
            'correo_enviado' => false,
        ]);

        $this->assertDatabaseHas('convocatoria_planteles_participantes', [
            'codigo_convocatoria' => $convocatoria,
            'clave_plantel' => $clave,
            'codigo_estado' => 'PROP',
        ]);

        Mail::assertNothingQueued();
    }

    public function test_quitar_participante_sin_alumnos_elimina_el_pivote(): void
    {
        $clave = $this->plantelDisponible();
        $convocatoria = $this->convocatoriaActiva();
        $this->inscribirFixture($clave);

        $response = $this->postJson('/dashboard/planteles-ems/quitar-participante', [
            'clave_plantel' => $clave,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'modo' => 'eliminado',
            'clave_plantel' => $clave,
            'alumnos_inscritos' => 0,
        ]);

        $this->assertDatabaseMissing('convocatoria_planteles_participantes', [
            'codigo_convocatoria' => $convocatoria,
            'clave_plantel' => $clave,
        ]);

        // Ya no aparece en el listado de participantes.
        $listado = $this->getJson('/dashboard/planteles-ems/listar?busqueda=' . urlencode($clave));
        $listado->assertOk();
        $this->assertSame(0, $listado->json('total'));
    }

    public function test_quitar_participante_con_alumnos_conserva_registro_como_baja(): void
    {
        $clave = $this->plantelDisponible();
        $convocatoria = $this->convocatoriaActiva();
        $this->inscribirFixture($clave);

        // Alumno de prueba con inscripción vigente (no cancelada) en la convocatoria.
        $curpAlumno = 'P1AL' . strtoupper(substr(md5(uniqid('', true)), 0, 14));
        DB::table('personas')->insert([
            'curp' => $curpAlumno,
            'nombre' => 'ALUMNO',
            'primer_apellido' => 'PRUEBA',
        ]);
        DB::table('alumnos')->insert(['curp' => $curpAlumno]);

        DB::table('inscripciones')->insert([
            'folio_inscripcion' => 'P1QA' . strtoupper(substr(md5(uniqid('', true)), 0, 21)),
            'curp_alumno' => $curpAlumno,
            'clave_plantel' => $clave,
            'codigo_convocatoria' => $convocatoria,
            'codigo_estado' => 'REG',
        ]);

        $response = $this->postJson('/dashboard/planteles-ems/quitar-participante', [
            'clave_plantel' => $clave,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'modo' => 'baja',
            'clave_plantel' => $clave,
            'alumnos_inscritos' => 1,
            'estado_participacion' => 'BAJA',
        ]);

        // El pivote se conserva como BAJA (histórico) y desaparece del listado.
        $this->assertDatabaseHas('convocatoria_planteles_participantes', [
            'codigo_convocatoria' => $convocatoria,
            'clave_plantel' => $clave,
            'codigo_estado' => 'BAJA',
        ]);

        $listado = $this->getJson('/dashboard/planteles-ems/listar?busqueda=' . urlencode($clave));
        $listado->assertOk();
        $this->assertSame(0, $listado->json('total'));

        // Re-agregar el plantel lo vuelve a PROP (participa de nuevo).
        $reingreso = $this->postJson('/dashboard/planteles-ems/inscribir-participante', [
            'clave_plantel' => $clave,
            'mantener_director' => true,
        ]);
        $reingreso->assertOk();
        $this->assertDatabaseHas('convocatoria_planteles_participantes', [
            'codigo_convocatoria' => $convocatoria,
            'clave_plantel' => $clave,
            'codigo_estado' => 'PROP',
        ]);
    }

    public function test_validar_participante_confirma_la_participacion(): void
    {
        Mail::fake();
        $clave = $this->plantelDisponible();
        $convocatoria = $this->convocatoriaActiva();
        $admin = $this->admin();
        $this->inscribirFixture($clave, 'PROP');

        $curpDirector = 'DIRV' . date('ymd') . 'HNN' . substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ'), 0, 3) . random_int(10, 99);
        app(DirectorPlantelService::class)->designar($clave, $curpDirector, [
            'nombre' => 'Elena',
            'primer_apellido' => 'Ríos',
            'segundo_apellido' => 'Valdez',
            'correo' => strtolower($curpDirector) . '@ems.edu.mx',
        ]);

        $response = $this->postJson("/dashboard/planteles-ems/{$clave}/validar-participante");

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'clave_plantel' => $clave,
            'estado_participacion' => 'CONF',
        ]);

        $this->assertDatabaseHas('convocatoria_planteles_participantes', [
            'codigo_convocatoria' => $convocatoria,
            'clave_plantel' => $clave,
            'curp_valido_por' => $admin->curp,
        ]);
    }

    public function test_vista_agregar_plantel_tiene_filtros_en_cascada_y_footer_terminar(): void
    {
        $admin = $this->admin();
        $vista = $this->get('/dashboard/modulo/planteles', [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
        $vista->assertOk();

        $html = (string) $vista->json('html');
        $this->assertStringContainsString('id="modalAgregarPlantelEms"', $html);
        $this->assertStringContainsString('id="agregarEstadoEms"', $html);
        $this->assertStringContainsString('id="agregarMunicipioEms"', $html);
        $this->assertStringContainsString('id="agregarLocalidadEms"', $html);
        $this->assertStringContainsString('id="agregarSubsistemaEms"', $html);
        $this->assertStringContainsString('id="btnTerminarAgregarEms"', $html);
        $this->assertStringContainsString('Terminar', $html);
        $this->assertStringContainsString('agregarPlantelFilaEms', $html);
        $this->assertStringContainsString('validarParticipanteEms', $html);
        $this->assertStringContainsString('quitarParticipanteEms', $html);
        $this->assertStringNotContainsString('agregarCpEms', $html);
        $this->assertStringNotContainsString('agregarBusquedaEms', $html);
    }
}
