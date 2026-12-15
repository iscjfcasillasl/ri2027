<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-050 · Normalización de direcciones por asentamiento y convocatoria única.
 *
 * Cubre:
 *  (a) `planteles_medio_superior` ya no almacena `entidad`/`municipio`/`localidad`
 *      (la jerarquía geográfica se resuelve por la vista normalizada).
 *  (b) `planteles_configuracion` y `perfil_institucional_itnn` usan `id_asentamiento`.
 *  (c) Consolidad de convocatorias: sólo CONV2027 activa; CRI2027/CRI2026 eliminadas
 *      y CONV-2026 conservada como histórico inactivo.
 *  (d) Invariante de convocatoria única: guardar una nueva activa desactiva la anterior.
 *  (e) `convocatorias:desactivar-vencidas` desactiva las convocatorias vencidas.
 *
 * Todas las pruebas escriben dentro de `DatabaseTransactions` para no contaminar
 * la BD de pruebas `reto_iguanas`.
 */
class NormalizacionDireccionesYConvocatoriaUnicaTest extends TestCase
{
    use DatabaseTransactions;

    // ---------------------------------------------------------------------
    // (a) Planteles sin columnas derivadas de ubicación
    // ---------------------------------------------------------------------

    public function test_planteles_medio_superior_no_tiene_entidad_municipio_ni_localidad(): void
    {
        foreach (['entidad', 'municipio', 'localidad'] as $columnaDerivada) {
            $this->assertFalse(
                Schema::hasColumn('planteles_medio_superior', $columnaDerivada),
                "planteles_medio_superior no debe almacenar la columna derivada [{$columnaDerivada}]."
            );
        }

        $this->assertTrue(Schema::hasColumn('planteles_medio_superior', 'id_asentamiento'));
        $this->assertTrue(Schema::hasColumn('planteles_medio_superior', 'codigo_postal'));

        // La ubicación se resuelve por la vista normalizada (join con asentamientos
        // y catálogos geográficos).
        $plantel = DB::table('vw_planteles_medio_superior_detalle')
            ->whereNotNull('id_asentamiento')
            ->whereNotNull('localidad')
            ->first();

        $this->assertNotNull($plantel, 'La vista vw_planteles_medio_superior_detalle debe resolver la jerarquía geográfica.');
        $this->assertNotEmpty($plantel->nombre_asentamiento);
        $this->assertNotEmpty($plantel->municipio);
        $this->assertNotEmpty($plantel->estado);
        $this->assertNotEmpty($plantel->entidad);
        $this->assertSame(5, strlen((string) $plantel->codigo_postal));
    }

    // ---------------------------------------------------------------------
    // (b) id_asentamiento en configuración de plantel y perfil institucional
    // ---------------------------------------------------------------------

    public function test_configuracion_plantel_y_perfil_institucional_guardan_id_asentamiento(): void
    {
        $this->assertTrue(Schema::hasColumn('planteles_configuracion', 'id_asentamiento'));
        $this->assertFalse(
            Schema::hasColumn('planteles_configuracion', 'cve_asentamiento'),
            'planteles_configuracion ya no debe conservar cve_asentamiento (PLA-050).'
        );
        $this->assertTrue(Schema::hasColumn('perfil_institucional_itnn', 'id_asentamiento'));

        // El perfil institucional existente quedó hidratado con un asentamiento válido.
        $perfil = DB::table('perfil_institucional_itnn')->first();
        $this->assertNotNull($perfil, 'Debe existir el perfil institucional del ITNN.');
        $this->assertNotNull($perfil->id_asentamiento, 'El perfil institucional debe tener id_asentamiento hidratado.');
        $this->assertTrue(
            DB::table('asentamientos')->where('id_asentamiento', $perfil->id_asentamiento)->exists(),
            'perfil_institucional_itnn.id_asentamiento debe existir en el catálogo asentamientos.'
        );

        // Escritura normalizada de la configuración del plantel (sin cve_asentamiento).
        $configuracion = DB::table('planteles_configuracion')->first();
        $this->assertNotNull($configuracion, 'Debe existir al menos una configuración de plantel.');

        $asentamiento = DB::table('asentamientos')
            ->join('codigos_postales', 'codigos_postales.codigo_postal', '=', 'asentamientos.codigo_postal')
            ->select(['asentamientos.id_asentamiento', 'codigos_postales.cp_oficial'])
            ->where('codigos_postales.cp_oficial', '63000')
            ->first();

        $this->assertNotNull($asentamiento, 'El catálogo postal debe tener asentamientos para el CP 63000.');

        DB::table('planteles_configuracion')
            ->where('clave_plantel', $configuracion->clave_plantel)
            ->update([
                'id_asentamiento' => $asentamiento->id_asentamiento,
                'codigo_postal' => $asentamiento->cp_oficial,
            ]);

        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => $configuracion->clave_plantel,
            'id_asentamiento' => $asentamiento->id_asentamiento,
            'codigo_postal' => $asentamiento->cp_oficial,
        ]);

        $detalle = DB::table('vw_planteles_configuracion_detalle')
            ->where('clave_plantel', $configuracion->clave_plantel)
            ->first();

        $this->assertNotNull($detalle, 'La vista vw_planteles_configuracion_detalle debe resolver la configuración.');
        $this->assertSame((string) $asentamiento->id_asentamiento, (string) $detalle->id_asentamiento);
    }

    // ---------------------------------------------------------------------
    // (c) Convocatoria única: consolidación de duplicados
    // ---------------------------------------------------------------------

    public function test_consolidacion_de_convocatorias_deja_una_sola_activa(): void
    {
        // CRI2027/CRI2026 eran duplicados y fueron eliminados.
        $this->assertDatabaseMissing('convocatorias', ['codigo_convocatoria' => 'CRI2027']);
        $this->assertDatabaseMissing('convocatorias', ['codigo_convocatoria' => 'CRI2026']);

        // CONV2027 es la única activa; CONV-2026 se conserva como histórico inactivo.
        $this->assertDatabaseHas('convocatorias', ['codigo_convocatoria' => 'CONV2027', 'activo' => 1]);
        $this->assertDatabaseHas('convocatorias', ['codigo_convocatoria' => 'CONV-2026', 'activo' => 0]);

        $this->assertSame(
            1,
            DB::table('convocatorias')->where('activo', 1)->count(),
            'Debe existir exactamente una convocatoria activa.'
        );
    }

    // ---------------------------------------------------------------------
    // (d) Invariante: guardar una nueva activa desactiva la anterior
    // ---------------------------------------------------------------------

    public function test_guardar_una_convocatoria_activa_desactiva_la_anterior(): void
    {
        $activaAntes = DB::table('convocatorias')->where('activo', 1)->value('codigo_convocatoria');
        $this->assertNotNull($activaAntes, 'Debe existir una convocatoria activa antes de la prueba.');

        $nueva = Convocatoria::create([
            'codigo_convocatoria' => 'TST-PLA050-ACT',
            'nombre' => 'Convocatoria de prueba PLA-050',
            'anio' => 2099,
            'fecha_inicio_inscripcion' => '2099-01-10',
            'fecha_cierre_inscripcion' => '2099-02-10',
            'fecha_evento' => '2099-06-01',
            'activo' => 1,
        ]);

        $this->assertSame('TST-PLA050-ACT', $nueva->codigo_convocatoria);
        $this->assertSame(
            1,
            (int) DB::table('convocatorias')->where('codigo_convocatoria', 'TST-PLA050-ACT')->value('activo')
        );
        $this->assertSame(
            0,
            (int) DB::table('convocatorias')->where('codigo_convocatoria', $activaAntes)->value('activo'),
            'La convocatoria activa anterior debe quedar inactiva al guardar la nueva.'
        );
        $this->assertSame(1, DB::table('convocatorias')->where('activo', 1)->count());
    }

    // ---------------------------------------------------------------------
    // (e) Comando de desactivación de convocatorias vencidas
    // ---------------------------------------------------------------------

    public function test_comando_desactivar_vencidas_marca_convocatorias_con_fecha_pasada(): void
    {
        DB::table('convocatorias')->update(['activo' => 0]);

        DB::table('convocatorias')->insert([
            'codigo_convocatoria' => 'TST-PLA050-VENCIDA',
            'nombre' => 'Convocatoria vencida de prueba',
            'anio' => 2026,
            'fecha_inicio_inscripcion' => '2020-01-10',
            'fecha_cierre_inscripcion' => '2020-02-10',
            'fecha_evento' => '2020-06-01',
            'activo' => 1,
        ]);

        DB::table('convocatorias')->insert([
            'codigo_convocatoria' => 'TST-PLA050-VIGENTE',
            'nombre' => 'Convocatoria vigente de prueba',
            'anio' => 2099,
            'fecha_inicio_inscripcion' => '2099-01-10',
            'fecha_cierre_inscripcion' => '2099-02-10',
            'fecha_evento' => '2099-06-01',
            'activo' => 1,
        ]);

        $this->artisan('convocatorias:desactivar-vencidas')
            ->expectsOutputToContain('Convocatorias desactivadas por ciclo de vida: 1.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('convocatorias', ['codigo_convocatoria' => 'TST-PLA050-VENCIDA', 'activo' => 0]);
        $this->assertDatabaseHas('convocatorias', ['codigo_convocatoria' => 'TST-PLA050-VIGENTE', 'activo' => 1]);
    }

    public function test_dashboard_puede_inscribir_un_plantel_del_padron_en_la_convocatoria_activa(): void
    {
        $admin = User::query()->where('codigo_rol', 'ADM')->firstOrFail();
        $convocatoriaActiva = (string) DB::table('convocatorias')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->value('codigo_convocatoria');

        $plantel = DB::table('planteles_medio_superior as p')
            ->whereNull('p.deleted_at')
            ->whereNotExists(function ($query) use ($convocatoriaActiva): void {
                $query->select(DB::raw(1))
                    ->from('convocatoria_planteles_participantes as cpp')
                    ->whereColumn('cpp.clave_plantel', 'p.clave_plantel')
                    ->where('cpp.codigo_convocatoria', $convocatoriaActiva);
            })
            ->select('p.clave_plantel')
            ->first();

        $this->assertNotNull($plantel, 'Debe existir al menos un plantel del padrón sin inscribir.');

        $this->actingAs($admin, 'web')
            ->postJson("/dashboard/planteles-ems/{$plantel->clave_plantel}/inscribir-convocatoria")
            ->assertOk()
            ->assertJson(['success' => true, 'inscrito' => true]);

        $this->assertDatabaseHas('convocatoria_planteles_participantes', [
            'codigo_convocatoria' => $convocatoriaActiva,
            'clave_plantel' => $plantel->clave_plantel,
            'codigo_estado' => 'PROP',
        ]);
    }
}
