<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ConvocatoriaPublicadaService;
use App\Services\ResultadosInstitucionalesService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLA-154 — Suite de Integridad y Pruebas Funcionales:
 * 1. Edición integral de convocatorias (parámetros, fechas, indicaciones, hitos, bases, reglas, casos no previstos) sin fugas entre ediciones.
 * 2. Acoplamiento visual global de .bs-nav-tabs + .bs-tab-panel-wrapper dentro de .bs-tabs-coupled (cero separación estilo Bootstrap).
 * 3. Analítica Psicométrica-Vocacional EMS (gráficas Canvas CSP-safe, interpretación vocacional, filtros multidimensionales, cero códigos crudos en UI).
 */
class Pla154ConvocatoriasTabsAcopladosYAnaliticaVocacionalTest extends TestCase
{
    private string $convTemp = 'CONV_T154';

    private function limpiarConvocatoriaTemporal(): void
    {
        $secciones = [];
        try {
            $secciones = DB::table('convocatoria_seccion')
                ->where('id_convocatoria', $this->convTemp)
                ->pluck('codigo_seccion')
                ->all();
        } catch (\Throwable) {
        }

        if ($secciones !== []) {
            DB::table('convocatoria_bloque')->whereIn('codigo_seccion', $secciones)->delete();
        }
        DB::table('convocatoria_bloque')->where('codigo_seccion', 'like', 'SEC-%T154%')->delete();
        DB::table('convocatoria_seccion')->where('id_convocatoria', $this->convTemp)->delete();
        DB::table('plantillas_reconocimientos')->where('codigo_convocatoria', $this->convTemp)->delete();
        DB::table('cronograma_convocatoria')->where('codigo_convocatoria', $this->convTemp)->delete();
        DB::table('fases_convocatoria')->where('codigo_convocatoria', $this->convTemp)->delete();
        DB::table('tracks_convocatoria')->where('codigo_convocatoria', $this->convTemp)->delete();
        DB::table('estimulos_convocatoria')->where('codigo_convocatoria', $this->convTemp)->delete();
        DB::table('perfiles_color_convocatoria')->where('codigo_convocatoria', $this->convTemp)->delete();
        DB::table('convocatorias')->where('codigo_convocatoria', $this->convTemp)->delete();
        app(ConvocatoriaPublicadaService::class)->invalidarCache();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->limpiarConvocatoriaTemporal();
    }

    protected function tearDown(): void
    {
        $this->limpiarConvocatoriaTemporal();
        parent::tearDown();
    }

    private function obtenerSuperAdmin(): User
    {
        $user = User::query()
            ->where('codigo_rol', 'SUPER_ADMIN')
            ->where('activo', 1)
            ->first();

        $this->assertNotNull($user, 'Debe existir un usuario SUPER_ADMIN activo para probar PLA-154.');

        return $user;
    }

    public function test_edicion_integral_convocatoria_aislada_sin_fuga_entre_ediciones(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $this->actingAs($admin, 'web');

        // Snapshot de CONV2027 antes de operar sobre CONV_T154
        $fase1Conv2027Antes = DB::table('fases_convocatoria')
            ->where('codigo_convocatoria', 'CONV2027')
            ->where('codigo_fase', 'FASE1LOC')
            ->first();
        $hito1Conv2027Antes = DB::table('cronograma_convocatoria')
            ->where('codigo_convocatoria', 'CONV2027')
            ->where('codigo_hito', 'HITO01')
            ->first();

        // 1. Crear convocatoria de prueba temporal (inactiva en portal)
        $resCrear = $this->postJson('/institucional/convocatorias/crear', [
            'codigo_convocatoria'      => $this->convTemp,
            'nombre'                   => 'Olimpiada de Prueba PLA154',
            'anio'                     => 2029,
            'periodo'                  => 'Enero - Junio 2029',
            'lema'                     => 'Lema Temporal Prueba',
            'sede_campus'              => 'Campus ITNN Prueba',
            'fecha_inicio_inscripcion' => '2029-02-01',
            'fecha_cierre_inscripcion' => '2029-04-30',
            'fecha_evento'             => '2029-06-20',
            'permite_registro'         => true,
            'activar'                  => false,
        ]);
        $resCrear->assertStatus(201)->assertJsonPath('success', true);

        // 2. Guardar parámetros incluyendo indicaciones_generales y fecha_fase1_inicio
        $resParams = $this->postJson('/institucional/convocatoria/parametros/guardar', [
            'codigo_convocatoria'      => $this->convTemp,
            'nombre'                   => 'Olimpiada Editada PLA154',
            'periodo'                  => 'Febrero - Junio 2029',
            'lema'                     => 'Lema Actualizado 2029',
            'objetivo_general'         => 'Objetivo general actualizado en prueba integral.',
            'indicaciones_generales'   => 'Presentarse 30 minutos antes con credencial escolar vigente y equipo verificado.',
            'sede_campus'              => 'Ruiz, Nayarit · ITNN',
            'fecha_inicio_inscripcion' => '2029-02-05',
            'fecha_cierre_inscripcion' => '2029-04-28',
            'fecha_fase1_inicio'       => '2029-05-10',
            'fecha_fase1_fin'          => '2029-05-22',
            'fecha_evento'             => '2029-06-25',
            'permite_registro'         => true,
        ]);
        $resParams->assertStatus(200)->assertJsonPath('success', true);

        // Verificar aislamiento: CONV2027 NO fue alterada por editar CONV_T154
        $fase1Conv2027Despues = DB::table('fases_convocatoria')
            ->where('codigo_convocatoria', 'CONV2027')
            ->where('codigo_fase', 'FASE1LOC')
            ->first();
        $hito1Conv2027Despues = DB::table('cronograma_convocatoria')
            ->where('codigo_convocatoria', 'CONV2027')
            ->where('codigo_hito', 'HITO01')
            ->first();

        $this->assertEquals($fase1Conv2027Antes?->fecha_inicio, $fase1Conv2027Despues?->fecha_inicio);
        $this->assertEquals($hito1Conv2027Antes?->fecha_inicio, $hito1Conv2027Despues?->fecha_inicio);

        // 3. Editar/crear hito del cronograma y sección normativa (bases + casos no previstos)
        $resHito = $this->postJson('/institucional/convocatoria/hitos/guardar', [
            'codigo_convocatoria' => $this->convTemp,
            'codigo_hito'         => 'HITO-T154-01',
            'orden'               => 1,
            'fecha_texto'         => '05 feb - 28 abr 2029',
            'fecha_inicio'        => '2029-02-05 08:00:00',
            'fecha_fin'           => '2029-04-28 20:00:00',
            'actividad'           => 'Registro institucional y calibración EMS 2029',
            'sede_canal'          => 'Plataforma Reto Iguana',
        ]);
        $resHito->assertStatus(200)->assertJsonPath('success', true);

        $resBases = $this->postJson('/institucional/convocatoria/secciones/guardar', [
            'codigo_convocatoria' => $this->convTemp,
            'codigo_seccion'      => 'SEC-BASES-T154',
            'codigo_tipo_seccion' => 'BASES',
            'titulo'              => 'Bases Generales 2029',
            'orden'               => 1,
            'subtitulo'           => 'Disposiciones generales de participación',
            'contenido_texto'     => 'Regla oficial de participación en modalidad individual por subsistema.',
            'activo'              => true,
        ]);
        $resBases->assertStatus(200)->assertJsonPath('success', true);

        $resCasos = $this->postJson('/institucional/convocatoria/secciones/guardar', [
            'codigo_convocatoria' => $this->convTemp,
            'codigo_seccion'      => 'SEC-17-CASOS-T154',
            'codigo_tipo_seccion' => 'CASOS_NO_PREVISTOS',
            'titulo'              => 'Casos No Previstos 2029',
            'orden'               => 17,
            'subtitulo'           => 'Comité Académico ITNN',
            'contenido_texto'     => 'Cualquier situación extraordinaria será resuelta por el Comité Organizador del ITNN.',
            'activo'              => true,
        ]);
        $resCasos->assertStatus(200)->assertJsonPath('success', true);

        // Verificar que ConvocatoriaPublicadaService expone indicaciones, bases, casos no previstos y cronograma de CONV_T154
        $ctx = app(ConvocatoriaPublicadaService::class)->obtenerContextoOficial($this->convTemp);
        $this->assertNotEmpty($ctx['gruposBases']['indicaciones']);
        $this->assertStringContainsString('credencial escolar vigente', (string) $ctx['gruposBases']['indicaciones']->first()->contenido_texto);
        $this->assertStringContainsString('Comité Organizador del ITNN', (string) ($ctx['casosNoPrevistos']->contenido_texto ?? ''));
        $this->assertTrue($ctx['cronograma']->contains('codigo_hito', 'HITO-T154-01'));

        // Verificar UI de bases-oficiales y fases-convocatoria renderizadas para SUPER_ADMIN
        $respFases = $this->get('/dashboard/modulo/fases-convocatoria');
        $respFases->assertStatus(200);
        $respFases->assertSee('bs-tabs-coupled', false);
        $respFases->assertSee('conv_indicaciones_generales', false);
        $respFases->assertSee('modalEditarHito', false);
        $respFases->assertSee('Editar Fechas / Datos', false);

        $respBases = $this->get('/dashboard/modulo/bases-oficiales');
        $respBases->assertStatus(200);
        $respBases->assertSee('Editar Convocatoria, Fechas y Bases', false);
    }

    public function test_pestanas_nav_tabs_acopladas_en_vistas_y_login_congelado(): void
    {
        $vistasAcopladas = [
            'resources/views/dashboard/modulos/seccion_fases_convocatoria.blade.php',
            'resources/views/dashboard/modulos/seccion_usuarios_gestion.blade.php',
            'resources/views/dashboard/modulos/seccion_tipos_usuario.blade.php',
            'resources/views/dashboard/modulos/seccion_horarios.blade.php',
            'resources/views/dashboard/modulos/seccion_reprogramaciones_y_ventanas.blade.php',
            'resources/views/dashboard/modulos/seccion_estado_situacional_plantel.blade.php',
            'resources/views/dashboard/modulos/seccion_mision_instinto.blade.php',
            'resources/views/dashboard/modulos/seccion_aplicacion_fase1.blade.php',
            'resources/views/dashboard/perfil_institucional/formulario.blade.php',
        ];

        foreach ($vistasAcopladas as $rel) {
            $html = file_get_contents(base_path($rel));
            $this->assertIsString($html, "No se pudo leer {$rel}");
            $this->assertStringContainsString('bs-tabs-coupled', $html, "Falta .bs-tabs-coupled en {$rel}");
            $this->assertStringContainsString('bs-tab-panel-wrapper', $html, "Falta .bs-tab-panel-wrapper en {$rel}");
        }

        $formPerfil = file_get_contents(base_path('resources/views/dashboard/perfil_institucional/formulario.blade.php')) ?: '';
        $this->assertStringNotContainsString('<div class="overflow-x-auto custom-scrollbar">', $formPerfil);

        // Regla estricta: login-home congelado y funcional
        $respLogin = $this->get('/login');
        $respLogin->assertStatus(200);
        $respLogin->assertSee('Ingresar con Google Institucional', false);
        $respLogin->assertSee('Volver al Portal Oficial', false);
    }

    public function test_psicometrico_vocacional_tiene_graficas_interpretacion_filtros_y_cero_codigos_crudos(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $this->actingAs($admin, 'web');

        // SP enriquecido devuelve subsistema, género y nombres legibles
        $filasSp = DB::select('CALL sp_obtener_evaluaciones_iq_vocacional(?, ?, ?, ?)', [
            $admin->curp,
            'SUPER_ADMIN',
            '',
            '',
        ]);
        $this->assertNotEmpty($filasSp);
        $primera = (array) $filasSp[0];
        $this->assertArrayHasKey('codigo_genero', $primera);
        $this->assertArrayHasKey('genero_etiqueta', $primera);
        $this->assertArrayHasKey('siglas_subsistema', $primera);
        $this->assertArrayHasKey('area_primaria_nombre', $primera);

        // Analítica construida en servicio
        $srv = app(ResultadosInstitucionalesService::class);
        $lista = $srv->obtenerEvaluacionesIqVocacional($admin);
        $analitica = $srv->construirAnaliticaPsicometricaVocacional($lista);
        $this->assertNotEmpty($analitica['filtros']['subsistemas']);
        $this->assertNotEmpty($analitica['filtros']['generos']);
        $this->assertNotEmpty($analitica['graficas']['preferencias_estudio']);
        $this->assertNotEmpty($analitica['interpretacion']['preferencia_dominante']);

        // Renderizado HTML del módulo: gráficas Canvas, panel de interpretación y filtros multidimensionales
        $resp = $this->get('/dashboard/modulo/psicometrico-vocacional');
        $resp->assertStatus(200);
        $html = $resp->getContent();

        $this->assertStringContainsString('chartPsiPreferenciasEstudio', $html);
        $this->assertStringContainsString('chartPsiSubsistemas', $html);
        $this->assertStringContainsString('chartPsiGenero', $html);
        $this->assertStringContainsString('chartPsiNivelesResolucion', $html);
        $this->assertStringContainsString('panelInterpretacionVocacionalPsi', $html);
        $this->assertStringContainsString('filtroSubsistemaPsi', $html);
        $this->assertStringContainsString('filtroGeneroPsi', $html);
        $this->assertStringContainsString('filtroPlantelPsi', $html);
        $this->assertStringContainsString('filtroMacroAreaPsi', $html);
        $this->assertStringContainsString('filtroBusquedaPsi', $html);

        // Regla #15: cero códigos crudos visibles como badges en la UI de tabla
        $this->assertStringNotContainsString('>I_INVESTIGATIVO<', $html);
        $this->assertStringNotContainsString('>C_CONVENCIONAL<', $html);
        $this->assertStringNotContainsString('>R_REALISTA<', $html);
        $this->assertStringNotContainsString('>E_EMPRENDEDOR<', $html);
    }
}
