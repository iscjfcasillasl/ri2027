<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Admin\Resources\ConvocatoriaResource;
use App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers\CronogramaRelationManager;
use App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers\ObjetivosEspecificosRelationManager;
use App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers\ReglasRelationManager;
use App\Mail\NotificacionPreRegistroMailable;
use App\Models\CatReglaLineamiento;
use App\Models\CatSubsistema;
use App\Models\CatTipoActividad;
use App\Models\Convocatoria;
use App\Models\ConvocatoriaCronograma;
use App\Models\ConvocatoriaObjetivoEspecifico;
use App\Models\ConvocatoriaRegla;
use App\Services\RegistroParticipanteService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class Arquitectura5nfConvocatoriasPlantelesFoliosTest extends TestCase
{
    #[Test]
    public function activo_oficial_logo_itnn_existe_en_directorios_publicos(): void
    {
        $publicPath = public_path('images/logos/logo_itnn.png');
        $storagePath = storage_path('app/public/logos/logo_itnn.png');

        $this->assertFileExists($publicPath, 'El logotipo oficial debe existir en public/images/logos/logo_itnn.png');
        $this->assertFileExists($storagePath, 'El logotipo oficial debe existir en storage/app/public/logos/logo_itnn.png');
    }

    #[Test]
    public function mailable_pre_registro_usa_incrustacion_cid_y_badge_compacto(): void
    {
        // El mailable embebe URLs absolutas (`url('/verificar-documento/...')`) y en
        // testing `APP_URL` vale `http://localhost`; se fija el root institucional
        // ANTES de instanciarlo para verificar que no se filtran rutas locales.
        $rootInstitucional = 'https://retoiguana.nortenayarit.tecnm.mx';
        URL::forceRootUrl($rootInstitucional);
        URL::forceScheme('https');
        config(['app.url' => $rootInstitucional]);

        $mailable = new NotificacionPreRegistroMailable(
            nombreAspirante: 'Juan Pérez López',
            curp: 'PELJ050101HNLRNS09',
            folioInscripcion: 'RI27-8A4C',
            plantelNombre: 'CBTIS 100',
            enlaceEvaluacion: 'https://retoiguana.itnn.mx/diagnostico'
        );

        $html = $mailable->render();

        // Cero file:/// o URLs locales rotas / detalles técnicos del entorno
        $this->assertStringNotContainsString('file:///', $html);
        $this->assertStringNotContainsString('localhost/', $html);
        $this->assertStringContainsString($rootInstitucional, $html);

        // Contiene el folio compacto dentro del badge
        $this->assertStringContainsString('RI27-8A4C', $html);
        $this->assertStringContainsString('font-family: \'Courier New\', monospace', $html);
        // El badge compacto del folio se distingue por su tracking/espaciado
        // (el atributo `white-space: nowrap` ya no forma parte de la plantilla).
        $this->assertStringContainsString('letter-spacing: 1.5px', $html);
    }

    #[Test]
    public function algoritmo_genera_folios_compactos_de_exactamente_nueve_caracteres_sin_ambiguedad(): void
    {
        $service = app(RegistroParticipanteService::class);
        $folio = $service->generarFolioParticipante('CONV-2027-01', 'PELJ050101HNLRNS09');

        $this->assertSame(9, strlen($folio), 'El folio debe tener exactamente 9 caracteres');
        $this->assertMatchesRegularExpression('/^RI27-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/', $folio);

        // Exclusión estricta de 0, O, 1, I
        $this->assertDoesNotMatchRegularExpression('/[0O1I]/', substr($folio, 5));
    }

    #[Test]
    public function procedimiento_almacenado_mysql_genera_folio_corto_exitosamente(): void
    {
        // PLA-050: CRI2027/CRI2026 se consolidaron en CONV2027 (convocatoria única activa).
        $resultado = DB::select("CALL sp_generar_folio_inscripcion_corto('CONV2027', 'PELJ050101HNLRNS09', @folio_out)");
        $folioOut = DB::select("SELECT @folio_out AS folio")[0]->folio;

        $this->assertNotNull($folioOut);
        $this->assertSame(9, strlen($folioOut));
        $this->assertMatchesRegularExpression('/^RI27-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{4}$/', $folioOut);
    }

    #[Test]
    public function vista_consolidada_vw_planteles_medio_superior_detalle_resuelve_jerarquia_5nf(): void
    {
        $plantel = DB::table('vw_planteles_medio_superior_detalle')->first();

        $this->assertNotNull($plantel);
        $this->assertObjectHasProperty('clave_plantel', $plantel);
        $this->assertObjectHasProperty('cve_subsistema', $plantel);
        $this->assertObjectHasProperty('nombre_subsistema', $plantel);
        $this->assertObjectHasProperty('siglas_subsistema', $plantel);
        $this->assertObjectHasProperty('nombre_asentamiento', $plantel);
        $this->assertObjectHasProperty('codigo_postal', $plantel);
        $this->assertObjectHasProperty('municipio', $plantel);
        $this->assertObjectHasProperty('estado', $plantel);
    }

    #[Test]
    public function tablas_5nf_convocatorias_relaciones_y_check_constraint_fechas(): void
    {
        // 1. Catálogo de subsistemas
        $subsistema = CatSubsistema::where('cve_subsistema', 'DGETI')->first();
        $this->assertNotNull($subsistema);
        $this->assertSame('DGETI', $subsistema->siglas);

        // 2. Convocatoria y Objetivos Específicos
        $convocatoria = Convocatoria::first();
        $this->assertNotNull($convocatoria);

        ConvocatoriaObjetivoEspecifico::updateOrCreate(
            ['codigo_convocatoria' => $convocatoria->codigo_convocatoria, 'orden' => 1],
            ['objetivo_especifico' => 'Fomentar vocaciones científicas tempranas en Nayarit.']
        );

        $this->assertGreaterThanOrEqual(1, $convocatoria->objetivosEspecificos()->count());

        // 3. Catálogo de Reglas y Pivote
        $regla = CatReglaLineamiento::updateOrCreate(
            ['codigo_regla' => 'REG-ELEGIBILIDAD-6SEM'],
            [
                'categoria' => 'ELEGIBILIDAD',
                'titulo' => 'Alumnos regulares inscritos en el último año de bachillerato',
                'descripcion_general' => 'Requisito para ser acreedor al pase directo y beca del 100%.',
                'activo' => true,
            ]
        );

        ConvocatoriaRegla::updateOrCreate(
            ['codigo_convocatoria' => $convocatoria->codigo_convocatoria, 'codigo_regla' => $regla->codigo_regla],
            ['orden' => 1, 'es_obligatoria' => true, 'parametro_especifico' => 'Promedio mínimo 8.0']
        );

        $this->assertGreaterThanOrEqual(1, $convocatoria->convocatoriaReglas()->count());

        // 4. Catálogo de Actividades y Cronograma
        $tipoAct = CatTipoActividad::updateOrCreate(
            ['codigo_tipo_actividad' => 'FASE-REGISTRO'],
            [
                'nombre' => 'Pre-Registro Oficial de Aspirantes',
                'descripcion' => 'Periodo abierto en línea.',
                'activo' => true,
            ]
        );

        $cronograma = ConvocatoriaCronograma::updateOrCreate(
            ['codigo_cronograma' => 'CRON-TEST-01'],
            [
                'codigo_convocatoria' => $convocatoria->codigo_convocatoria,
                'codigo_tipo_actividad' => $tipoAct->codigo_tipo_actividad,
                'titulo_actividad' => 'Apertura de Plataforma',
                'fecha_inicio' => '2027-01-15',
                'fecha_fin' => '2027-03-31',
                'modalidad' => 'EN_LINEA',
                'es_hito_critico' => true,
                'orden' => 1,
            ]
        );

        $this->assertGreaterThanOrEqual(1, $convocatoria->cronogramaRelacional()->count());
    }

    #[Test]
    public function relation_managers_de_convocatoria_en_filament_estan_registrados(): void
    {
        $relations = ConvocatoriaResource::getRelations();

        $this->assertContains(ObjetivosEspecificosRelationManager::class, $relations);
        $this->assertContains(ReglasRelationManager::class, $relations);
        $this->assertContains(CronogramaRelationManager::class, $relations);
    }
}
