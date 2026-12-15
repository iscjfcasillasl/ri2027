<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PerfilInstitucionalItnn;
use App\Models\User;
use App\Services\PerfilInstitucionalService;
use App\Services\VisitasPortalService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerfilInstitucionalMediosYTelemetriaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /**
     * Test 1: Catálogo cat_tipos_medio_institucional contiene FIRMA_DIRECTOR y FONDO_HERO.
     */
    public function test_cat_tipos_medio_institucional_contiene_firma_y_fondo(): void
    {
        $tipos = DB::table('cat_tipos_medio_institucional')
            ->whereIn('cve_tipo_medio', ['FIRMA_DIRECTOR', 'FONDO_HERO'])
            ->pluck('cve_tipo_medio')
            ->toArray();

        $this->assertContains('FIRMA_DIRECTOR', $tipos, 'El catálogo debe contener FIRMA_DIRECTOR');
        $this->assertContains('FONDO_HERO', $tipos, 'El catálogo debe contener FONDO_HERO');
    }

    /**
     * Test 2: Guardado integral de firma de director y fondo hero sin violaciones de clave foránea 1452.
     */
    public function test_guardado_perfil_con_firma_y_fondo_hero_persiste_correctamente(): void
    {
        $service = app(PerfilInstitucionalService::class);
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->orWhere('codigo_rol', 'ADM')->first();

        $firmaDummy = UploadedFile::fake()->image('firma_directora.png', 300, 150);
        $fondoDummy = UploadedFile::fake()->image('fondo_hero_campus.jpg', 1280, 720);

        $datos = [
            'clave_plantel'        => '18DIT0005W',
            'nombre_oficial'       => 'Instituto Tecnológico del Norte de Nayarit',
            'nombre_corto'         => 'ITNN',
            'subsistema'           => 'TecNM',
            'tipo_institucion'     => 'Educación Superior',
            'lema'                 => 'Ciencia, Tecnología e Innovación para el Desarrollo',
            'sitio_web'            => 'https://nortenayarit.tecnm.mx',
            'correo_institucional' => 'contacto@nortenayarit.tecnm.mx',
            'telefono_principal'   => '3192330440',
            'calle'                => 'Carretera Ruiz - San Pedro',
            'numero_exterior'      => 'Km 3.5',
            'colonia_comunidad'    => 'El Venado',
            'municipio'            => 'Ruiz',
            'estado'               => 'Nayarit',
            'codigo_postal'        => '63610',
            'id_asentamiento'      => '01Y80',
            'director_nombre'      => 'Dirección Titular Oficial',
            'director_cargo'       => 'Director del Instituto Tecnológico del Norte de Nayarit',
            'director_correo'      => 'direccion@nortenayarit.tecnm.mx',
            'cve_estatus_cargo'    => 'ACTIVO',
            'cve_estatus_perfil'   => 'ACTIVO',
        ];

        $archivos = [
            'firma_director' => $firmaDummy,
            'fondo_hero'     => $fondoDummy,
        ];

        $perfil = $service->guardarPerfil($datos, $archivos, $user);

        $this->assertInstanceOf(PerfilInstitucionalItnn::class, $perfil);
        $this->assertNotEmpty($perfil->firma_director);
        $this->assertNotEmpty($perfil->fondo_hero_url);

        // Verificar persistencia en base de datos normalizada (vista 5FN)
        $enDb = DB::table('vw_perfil_institucional_completo')->where('clave_plantel', '18DIT0005W')->first();
        $this->assertNotNull($enDb);
        $this->assertStringContainsString('institucional/18DIT0005W/', $enDb->firma_director);
        $this->assertStringContainsString('institucional/18DIT0005W/', $enDb->fondo_hero_url);

        // Verificar registro en medios_institucionales
        $medioFirma = DB::table('medios_institucionales')
            ->where('clave_plantel', '18DIT0005W')
            ->where('cve_tipo_medio', 'FIRMA_DIRECTOR')
            ->exists();
        $this->assertTrue($medioFirma, 'Debe existir registro en medios_institucionales con cve_tipo_medio=FIRMA_DIRECTOR');
    }

    /**
     * Test 3: Telemetría de visitas del portal devuelve valores válidos y no nulos.
     */
    public function test_telemetria_visitas_portal_registra_y_obtiene_totales(): void
    {
        $total = VisitasPortalService::obtenerTotalVisitas();
        $this->assertIsInt($total);
        $this->assertGreaterThan(0, $total);

        $stats = VisitasPortalService::obtenerEstadisticas();
        $this->assertArrayHasKey('total_visitas', $stats);
        $this->assertArrayHasKey('visitantes_unicos', $stats);
        $this->assertGreaterThan(0, $stats['total_visitas']);
    }

    /**
     * Test 4: La vista del Landing-Home incluye la franja superior de logos y los contadores de visitas.
     */
    public function test_landing_home_contiene_header_institucional_y_contador_visitas(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Header institucional restaurado
        $response->assertSee('ids-band', false);
        $response->assertSee('Secretaría de Educación Pública', false);
        $response->assertSee('Tecnológico Nacional de México', false);

        // Contador de visitas en el Landing-Home
        $response->assertSee('Visitas al Portal', false);
        $response->assertSee('Visitantes Únicos', false);
        $response->assertSee('Padrón:', false);
    }
}
