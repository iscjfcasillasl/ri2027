<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ResultadosInstitucionalesService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pla134OptimizaDashboardCoordinadoresConvocatoriasReportesTest extends TestCase
{
    use DatabaseTransactions;

    private function obtenerSuperAdmin(): User
    {
        return User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->firstOrFail();
    }

    public function test_dashboard_ssr_tema_preferido_prehidratacion_y_ruta_convocatorias_sin_404(): void
    {
        $admin = $this->obtenerSuperAdmin();

        // Guardar preferencia explícita en modo claro
        $this->actingAs($admin, 'web')
            ->postJson('/usuario/preferencias', ['theme_mode' => 'light', 'sidebar_collapsed' => false])
            ->assertStatus(200);

        $dash = $this->actingAs($admin, 'web')->get('/dashboard/admin');
        $dash->assertStatus(200);
        $html = $dash->getContent();

        $this->assertStringContainsString('data-user-theme="light"', $html);
        $this->assertStringNotContainsString('<html lang="es"' . "\n" . '    class="h-full dark', $html);
        $this->assertStringContainsString('data-initial-modulo="dashboard"', $html);
        $this->assertStringContainsString('w-14 h-14 sm:w-16 sm:h-16', $html);
        // KPIs prehidratados desde SSR (no guion "-")
        $this->assertMatchesRegularExpression('/id="st-alumnos">\d+</', $html);

        // Acceso AJAX a /dashboard/modulo/convocatorias no debe retornar 404
        $convRes = $this->actingAs($admin, 'web')->getJson('/dashboard/modulo/convocatorias');
        $convRes->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertStringContainsString('seccionFasesConvocatoria', (string) $convRes->json('html'));
    }

    public function test_coordinadores_planteles_convocatoria_curp_identidad_protegida_y_traslado(): void
    {
        $admin = $this->obtenerSuperAdmin();

        // 1. Planteles elegibles pertenecen a la convocatoria activa
        $eligiblesRes = $this->actingAs($admin, 'web')->getJson('/dashboard/coordinadores/planteles-elegibles');
        $eligiblesRes->assertStatus(200)->assertJson(['success' => true]);
        $planteles = $eligiblesRes->json('data');
        $this->assertNotEmpty($planteles);
        $this->assertGreaterThanOrEqual(2, count($planteles));

        $plantelA = $planteles[0]['clave_plantel'];
        $plantelB = $planteles[1]['clave_plantel'];
        $curpCoord = 'TEST910315HNNSXX88';

        // Limpiar posible estado previo dentro de transacción
        DB::table('plantel_coordinadores')->where('curp_coordinador', $curpCoord)->delete();
        DB::table('cuentas_acceso')->where('curp', $curpCoord)->delete();
        DB::table('personas')->where('curp', $curpCoord)->delete();

        // Designar nuevo coordinador en Plantel A
        $this->actingAs($admin, 'web')->postJson('/dashboard/coordinadores/designar', [
            'clave_plantel'      => $plantelA,
            'curp'               => $curpCoord,
            'nombre'             => 'PATRICIA',
            'primer_apellido'    => 'MENDEZ',
            'segundo_apellido'   => 'LUNA',
            'correo_acceso'      => 'patricia.mendez.pla134@ems.edu.mx',
            'telefono'           => '3115551234',
            'oficio_designacion' => 'OF-COORD-A',
        ])->assertStatus(200)->assertJson(['success' => true]);

        // 2. Consultar CURP detecta coincidencia exacta en Plantel A
        $this->actingAs($admin, 'web')
            ->getJson("/dashboard/coordinadores/consultar-curp?curp={$curpCoord}&clave_plantel={$plantelA}")
            ->assertStatus(200)
            ->assertJson([
                'success'                        => true,
                'existe_persona'                 => true,
                'coincide_plantel_actual'        => true,
                'requiere_confirmacion_traslado' => false,
            ]);

        // 3. Intentar designar en Plantel B sin confirmar traslado -> 409 TRASLADO_REQUERIDO
        $this->actingAs($admin, 'web')->postJson('/dashboard/coordinadores/designar', [
            'clave_plantel'      => $plantelB,
            'curp'               => $curpCoord,
            'nombre'             => 'NOMBRE_ALTERADO',
            'primer_apellido'    => 'APELLIDO_ALTERADO',
            'correo_acceso'      => 'patricia.mendez.pla134@ems.edu.mx',
            'telefono'           => '3115551234',
            'oficio_designacion' => 'OF-COORD-B',
        ])->assertStatus(409)->assertJson([
            'success' => false,
            'code'    => 'TRASLADO_REQUERIDO',
        ]);

        // 4. Confirmar traslado -> 200, mantiene identidad original registrada y cierra Plantel A
        $this->actingAs($admin, 'web')->postJson('/dashboard/coordinadores/designar', [
            'clave_plantel'      => $plantelB,
            'curp'               => $curpCoord,
            'nombre'             => 'NOMBRE_ALTERADO',
            'primer_apellido'    => 'APELLIDO_ALTERADO',
            'correo_acceso'      => 'patricia.mendez.pla134@ems.edu.mx',
            'telefono'           => '3115551234',
            'oficio_designacion' => 'OF-COORD-B',
            'confirmar_traslado' => true,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $personaDb = DB::table('personas')->where('curp', $curpCoord)->first();
        $this->assertSame('PATRICIA', $personaDb?->nombre);
        $this->assertSame('MENDEZ', $personaDb?->primer_apellido);

        $activos = DB::table('plantel_coordinadores')
            ->where('curp_coordinador', $curpCoord)
            ->where('codigo_estado', 'ACT')
            ->whereNull('fecha_fin')
            ->get();
        $this->assertCount(1, $activos);
        $this->assertSame($plantelB, $activos->first()->clave_plantel);
    }

    public function test_ventanas_globales_y_gestion_ejes_tematicos(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $conv = DB::table('vw_convocatorias_catalogo')->where('activo', 1)->first();
        $this->assertNotNull($conv);

        // Alta y conmutación de Eje Temático
        $this->actingAs($admin, 'web')->postJson('/institucional/ejes/guardar', [
            'codigo_eje'  => 'EJE_PLA134',
            'nombre'      => 'Inteligencia Computacional Aplicada',
            'descripcion' => 'Eje de prueba automatizada PLA-134',
            'activo'      => true,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($admin, 'web')->postJson('/institucional/ejes/conmutar', [
            'codigo_eje' => 'EJE_PLA134',
            'activo'     => false,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $ejeDb = DB::table('cat_ejes_conocimiento')->where('codigo_eje', 'EJE_PLA134')->first();
        $this->assertNotNull($ejeDb);
        $this->assertEquals(0, (int) $ejeDb->activo);

        // Registro de ventana GLOBAL dentro de la vigencia de la fase activa (PLA-135) + desactivación
        $faseRef = DB::table('vw_fases_convocatoria')
            ->where('codigo_convocatoria', $conv->codigo_convocatoria)
            ->orderBy('numero_fase')
            ->first();
        $aperturaFase = $faseRef?->fecha_inicio ? date('Y-m-d 09:00:00', strtotime((string) $faseRef->fecha_inicio)) : now()->format('Y-m-d H:i:s');
        $cierreFase = $faseRef?->fecha_fin ? date('Y-m-d 18:00:00', strtotime((string) $faseRef->fecha_fin)) : now()->addDays(2)->format('Y-m-d H:i:s');

        $winRes = $this->actingAs($admin, 'web')->postJson('/institucional/ventanas/guardar', [
            'codigo_convocatoria' => $conv->codigo_convocatoria,
            'clave_plantel'       => 'GLOBAL',
            'codigo_eje'          => 'GLOBAL',
            'fecha_apertura'      => $aperturaFase,
            'fecha_cierre'        => $cierreFase,
            'tolerancia_minutos'  => 20,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $codigoVen = $winRes->json('codigo_ventana_eje');
        $this->assertNotEmpty($codigoVen);

        $this->actingAs($admin, 'web')->postJson('/institucional/ventanas/conmutar', [
            'codigo_ventana_eje' => $codigoVen,
            'activo'             => false,
        ])->assertStatus(200)->assertJson(['success' => true]);

        // Un alumno no puede modificar ejes
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if ($alumno) {
            $this->actingAs($alumno, 'web')->postJson('/institucional/ejes/guardar', [
                'codigo_eje' => 'EJE_DENY',
                'nombre'     => 'Denegado',
            ])->assertStatus(403);
        }
    }

    public function test_convocatoria_cerrada_bloquea_ediciones_y_sincronizacion_por_fecha_funciona(): void
    {
        $admin = $this->obtenerSuperAdmin();

        // Crear convocatoria histórica ya concluida (activo = 0 y fecha_evento pasada)
        DB::table('convocatorias')->insert([
            'codigo_convocatoria'      => 'CONV_CERR_134',
            'nombre'                   => 'Edición Concluida 2024',
            'anio'                     => 2024,
            'periodo'                  => 'Enero - Junio 2024',
            'fecha_inicio_inscripcion' => '2024-02-01',
            'fecha_cierre_inscripcion' => '2024-04-01',
            'fecha_evento'             => '2024-05-15',
            'activo'                   => 0,
            'permite_registro'         => 0,
        ]);

        // Intentar editar convocatoria cerrada debe retornar 422
        $this->actingAs($admin, 'web')->postJson('/institucional/convocatorias/actualizar', [
            'codigo_convocatoria'      => 'CONV_CERR_134',
            'nombre'                   => 'Intento Edición Cerrada',
            'anio'                     => 2024,
            'fecha_inicio_inscripcion' => '2024-02-01',
            'fecha_cierre_inscripcion' => '2024-04-01',
            'fecha_evento'             => '2024-05-15',
        ])->assertStatus(422)->assertJson(['success' => false]);

        $this->actingAs($admin, 'web')->postJson('/institucional/convocatoria/fases/conmutar', [
            'codigo_convocatoria' => 'CONV_CERR_134',
            'codigo_fase'         => 'FASE1LOC',
            'activa'              => true,
        ])->assertStatus(422);

        // Sincronización por fechas en convocatoria vigente debe responder 200
        $convActiva = DB::table('vw_convocatorias_catalogo')->where('activo', 1)->first();
        $this->assertNotNull($convActiva);
        $this->actingAs($admin, 'web')->postJson('/institucional/convocatoria/fases/sincronizar-fechas', [
            'codigo_convocatoria' => $convActiva->codigo_convocatoria,
        ])->assertStatus(200)->assertJson(['success' => true]);
    }

    public function test_sidebar_administrativo_retira_simulacros(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $this->actingAs($admin, 'web');

        $sidebar = Blade::render('@include("partials.dashboard-sidebar")');
        $this->assertStringNotContainsString('id="subnav-simulacros"', $sidebar);
        $this->assertStringContainsString('fases-convocatoria', $sidebar);
    }

    public function test_reportes_estrategicos_y_exportacion_oficio_pdf_y_xlsx(): void
    {
        $admin = $this->obtenerSuperAdmin();

        $diag = app(ResultadosInstitucionalesService::class)
            ->obtenerDiagnosticoIntegralAcademicoYVocacional($admin);
        $this->assertCount(5, $diag['respuestas_clave'] ?? []);

        $pdfRes = $this->actingAs($admin, 'web')
            ->get('/dashboard/exportar/estado-situacional?formato=pdf');
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        $xlsxRes = $this->actingAs($admin, 'web')
            ->get('/dashboard/exportar/fortalezas-debilidades?formato=xlsx');
        $xlsxRes->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', (string) $xlsxRes->headers->get('content-type'));
        $this->assertStringStartsWith('PK', (string) $xlsxRes->getContent());

        $pdfEje = $this->actingAs($admin, 'web')
            ->get('/dashboard/exportar/por-eje?formato=pdf');
        $pdfEje->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $pdfEje->getContent());
    }

    public function test_perfil_institucional_director_historico_solo_editable_por_super_admin(): void
    {
        $sa = User::where('codigo_rol', 'SUPER_ADMIN')->first() ?? $this->obtenerSuperAdmin();
        $dirItnn = User::where('codigo_rol', 'DIR_ITNN')->first();

        $curpHist = 'DIRT850505HNNSXX11';
        $fechaHist = '2025-01-15';
        $fakePng = UploadedFile::fake()->image('firma_relevo_134.png', 200, 70);

        $this->actingAs($sa, 'web')->post('/institucional/perfil/director-historico', [
            'curp_director'    => $curpHist,
            'nombre'           => 'Carlos',
            'primer_apellido'  => 'Ramirez',
            'segundo_apellido' => 'Soto',
            'cargo_director'   => 'Director ITNN Prueba',
            'correo_director'  => 'carlos.ramirez.134@nortenayarit.tecnm.mx',
            'fecha_inicio'     => $fechaHist,
            'oficio'           => 'OF-DIR-134',
            'firma_director'   => $fakePng,
        ], ['Accept' => 'application/json'])->assertStatus(200)->assertJson(['success' => true]);

        // Verificar que la firma quedó generada con hash SHA-256
        $firmaRow = DB::table('vw_firmas_autografas_vigentes')->where('curp', $curpHist)->first();
        $this->assertNotNull($firmaRow);
        $this->assertSame(64, strlen((string) $firmaRow->hash_sha256_firma));

        // Limpiar imagen temporal generada en disco
        if (!empty($firmaRow->ruta_imagen_firma) && str_starts_with((string) $firmaRow->ruta_imagen_firma, 'img/firmas/')) {
            @unlink(public_path((string) $firmaRow->ruta_imagen_firma));
        }

        // Usuario no-SuperAdmin (DIR_ITNN) debe recibir 403 al intentar editar historial
        if ($dirItnn) {
            $this->actingAs($dirItnn, 'web')->postJson('/institucional/perfil/director-historico/editar', [
                'curp_director'     => $curpHist,
                'fecha_inicio'      => $fechaHist,
                'nombre_director'   => 'Intento Ilegal',
                'cargo_director'    => 'Director',
                'correo_director'   => 'carlos.ramirez.134@nortenayarit.tecnm.mx',
                'cve_estatus_cargo' => 'INACTIVO',
            ])->assertStatus(403);
        }

        // Super Admin sí puede editar registro histórico
        $this->actingAs($sa, 'web')->postJson('/institucional/perfil/director-historico/editar', [
            'curp_director'     => $curpHist,
            'fecha_inicio'      => $fechaHist,
            'nombre_director'   => 'Carlos Ramirez Soto Editado',
            'cargo_director'    => 'Director General ITNN',
            'correo_director'   => 'carlos.ramirez.134@nortenayarit.tecnm.mx',
            'oficio'            => 'OF-DIR-134-EDIT',
            'fecha_fin'         => '2026-01-15',
            'cve_estatus_cargo' => 'INACTIVO',
            'vigente'           => false,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $actualizado = DB::table('vw_historial_directores_itnn')
            ->where('curp_director', $curpHist)
            ->where('fecha_inicio', $fechaHist)
            ->first();
        $this->assertSame('Carlos Ramirez Soto Editado', $actualizado?->nombre_director);
        $this->assertSame('OF-DIR-134-EDIT', $actualizado?->oficio_designacion);
    }
}
