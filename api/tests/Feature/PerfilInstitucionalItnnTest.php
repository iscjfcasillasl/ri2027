<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditoriaPerfilInstitucional;
use App\Models\PerfilInstitucionalItnn;
use App\Models\User;
use App\Services\PerfilInstitucionalService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PerfilInstitucionalItnnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /**
     * Test 1: Arquitectura 5NF, Regla Absoluta 1 (Cero Autoincrementales) y Regla 2 (Cero ENUMs).
     */
    public function test_tabla_perfil_institucional_cumple_cero_autoincrementales_y_cero_enums(): void
    {
        $this->assertTrue(Schema::hasTable('perfil_institucional_itnn'));
        $this->assertTrue(Schema::hasTable('medios_institucionales'));
        $this->assertTrue(Schema::hasTable('auditoria_perfil_institucional'));
        $this->assertTrue(Schema::hasTable('cat_estatus_perfil'));
        $this->assertTrue(Schema::hasTable('cat_tipos_medio_institucional'));
        $this->assertTrue(Schema::hasTable('cat_estatus_cargo_director'));

        // Verificar que perfil_institucional_itnn NO tiene columna 'id' autoincremental
        $this->assertFalse(Schema::hasColumn('perfil_institucional_itnn', 'id'));
        $this->assertTrue(Schema::hasColumn('perfil_institucional_itnn', 'clave_plantel'));

        // Verificar que no existen columnas de tipo ENUM en perfil_institucional_itnn
        $columnas = DB::select("
            SELECT COLUMN_NAME, DATA_TYPE 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
              AND TABLE_NAME = 'perfil_institucional_itnn'
        ");

        foreach ($columnas as $col) {
            $this->assertNotEquals('enum', strtolower($col->DATA_TYPE), "La columna {$col->COLUMN_NAME} no debe ser ENUM.");
        }
    }

    /**
     * Test 2: Vistas SQL de compatibilidad en inglés y vistas de dominio seguro.
     */
    public function test_vistas_sql_de_compatibilidad_y_dominio_funcionan(): void
    {
        // 1. institution_profiles
        $prefiles = DB::select("SELECT * FROM institution_profiles WHERE id = '18DIT0005W'");
        $this->assertNotEmpty($prefiles);
        $this->assertEquals('18DIT0005W', $prefiles[0]->id);
        $this->assertNotEmpty($prefiles[0]->official_name);
        $this->assertNotEmpty($prefiles[0]->motto);

        // 2. vw_perfil_institucional_publico (no debe exponer datos privados de contacto directo del director)
        $publico = DB::select("SELECT * FROM vw_perfil_institucional_publico WHERE clave_plantel = '18DIT0005W'");
        $this->assertNotEmpty($publico);
        $this->assertFalse(property_exists($publico[0], 'director_telefono'));
        $this->assertFalse(property_exists($publico[0], 'director_correo'));
        $this->assertNotEmpty($publico[0]->lema);
    }

    /**
     * Test 3: Procedimientos Almacenados de consulta y guardado.
     */
    public function test_stored_procedures_institucionales_se_ejecutan_correctamente(): void
    {
        // A. sp_obtener_perfil_institucional
        $res = DB::select("CALL sp_obtener_perfil_institucional(?)", ['18DIT0005W']);
        $this->assertNotEmpty($res);
        $this->assertEquals('18DIT0005W', $res[0]->clave_plantel);
        $this->assertEquals('ITNN', $res[0]->nombre_corto);

        // B. sp_obtener_perfil_institucional_publico
        $pub = DB::select("CALL sp_obtener_perfil_institucional_publico(?)", ['18DIT0005W']);
        $this->assertNotEmpty($pub);
        $this->assertEquals('18DIT0005W', $pub[0]->clave_plantel);

        // C. sp_registrar_auditoria_perfil
        $idAudit = (string) Str::uuid();
        DB::select("CALL sp_registrar_auditoria_perfil(?, ?, ?, ?, ?, ?, ?, ?, ?)", [
            $idAudit,
            '18DIT0005W',
            null,
            'TEST_SP',
            'lema',
            'Lema Anterior',
            'Lema Nuevo',
            '127.0.0.1',
            'PHPUnit Test'
        ]);

        $auditLog = DB::table('auditoria_perfil_institucional')->where('id_auditoria', $idAudit)->first();
        $this->assertNotNull($auditLog);
        $this->assertEquals('TEST_SP', $auditLog->accion);
        $this->assertEquals('lema', $auditLog->campo_modificado);
    }

    /**
     * Test 4: Endpoint público devuelve información mínima necesaria (Principio de Mínimo Privilegio).
     */
    public function test_endpoint_publico_retorna_solo_datos_autorizados(): void
    {
        $response = $this->getJson('/institucional/perfil/publico');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clave_plantel' => '18DIT0005W',
                    'nombre_corto'  => 'ITNN',
                ],
            ]);

        $json = $response->json('data');
        $this->assertArrayNotHasKey('director_telefono', $json);
        $this->assertArrayNotHasKey('director_correo', $json);
        $this->assertArrayHasKey('sitio_web', $json);
        $this->assertArrayHasKey('logo_principal_url', $json);
    }

    /**
     * Test 5: Control de Acceso por Roles (RBAC): Estudiante o Invitado no puede editar.
     */
    public function test_usuarios_no_autorizados_no_pueden_modificar_perfil_institucional(): void
    {
        // Invitado (sin sesión) debe ser rechazado por middleware auth (401)
        $responseInvitado = $this->postJson('/institucional/perfil/guardar', [
            'nombre_oficial' => 'Intento Hack',
        ]);
        $responseInvitado->assertStatus(401);

        // Estudiante autenticado
        $estudiante = User::where('codigo_rol', 'ALUM')->first();
        if (!$estudiante) {
            $estudiante = User::create([
                'curp'              => 'TESTALUMNO99999999',
                'name'              => 'Alumno Prueba',
                'email'             => 'alumno_test@nortenayarit.tecnm.mx',
                'password'          => bcrypt('Password123!'),
                'codigo_rol'        => 'ALUM',
                'activo'            => 1,
            ]);
        }

        $responseEstudiante = $this->actingAs($estudiante)->postJson('/institucional/perfil/guardar', [
            'nombre_oficial' => 'Intento Estudiante',
        ]);
        $responseEstudiante->assertStatus(403);
    }

    /**
     * Test 6: Validación de Backend para campos obligatorios y formatos incorrectos.
     */
    public function test_backend_valida_campos_obligatorios_y_formatos(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();
        if (!$admin) {
            $admin = User::create([
                'curp'       => 'TESTADMIN999999999',
                'name'       => 'Admin Prueba',
                'email'      => 'admin_test@nortenayarit.tecnm.mx',
                'password'   => bcrypt('AdminSecure123!'),
                'codigo_rol' => 'ADM',
                'activo'     => 1,
            ]);
        }

        // Caso A: Campos obligatorios vacíos
        $respVacio = $this->actingAs($admin)->postJson('/institucional/perfil/guardar', []);
        $respVacio->assertStatus(422)
            ->assertJsonValidationErrors(['nombre_oficial', 'nombre_corto', 'lema', 'sitio_web', 'correo_institucional', 'codigo_postal']);

        // Caso B: Formatos inválidos (URL, Email, Código Postal no numérico)
        $respInvalido = $this->actingAs($admin)->postJson('/institucional/perfil/guardar', [
            'nombre_oficial'       => 'TecNM ITNN',
            'nombre_corto'         => 'ITNN',
            'subsistema'           => 'TecNM',
            'tipo_institucion'     => 'Educación Superior',
            'lema'                 => 'Ciencia y Tecnología',
            'sitio_web'            => 'no-es-una-url-valida',
            'correo_institucional' => 'correo-sin-arroba',
            'telefono_principal'   => '123',
            'calle'                => 'Carretera',
            'numero_exterior'      => '100',
            'colonia_comunidad'    => 'Centro',
            'municipio'            => 'Ruiz',
            'estado'               => 'Nayarit',
            'codigo_postal'        => 'ABCDE', // Inválido: debe ser 5 dígitos numéricos
            'director_nombre'      => 'Director',
            'director_cargo'       => 'Director',
            'director_correo'      => 'correo-invalido',
        ]);

        $respInvalido->assertStatus(422)
            ->assertJsonValidationErrors(['sitio_web', 'correo_institucional', 'codigo_postal', 'director_correo']);
    }

    /**
     * Test 7: Validación de Archivos (MIME Type real y peso máximo permitido).
     */
    public function test_backend_valida_tipos_y_tamanos_de_archivos(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();

        // Archivo que excede el tamaño máximo permitido (3MB para logo que acepta max 2MB)
        $archivoPesado = UploadedFile::fake()->create('logo_gigante.png', 3500);

        $response = $this->actingAs($admin)->postJson('/institucional/perfil/guardar', [
            'nombre_oficial'       => 'TecNM - ITNN',
            'nombre_corto'         => 'ITNN',
            'subsistema'           => 'TecNM',
            'tipo_institucion'     => 'Educación Superior',
            'lema'                 => 'Ciencia e Innovación',
            'sitio_web'            => 'https://nortenayarit.tecnm.mx',
            'correo_institucional' => 'contacto@nortenayarit.tecnm.mx',
            'telefono_principal'   => '3192330440',
            'calle'                => 'Carretera Ruiz',
            'numero_exterior'      => 'Km 3.5',
            'colonia_comunidad'    => 'El Venado',
            'municipio'            => 'Ruiz',
            'estado'               => 'Nayarit',
            'codigo_postal'        => '63400',
            'director_nombre'      => 'Director ITNN',
            'director_cargo'       => 'Director General',
            'director_correo'      => 'director@nortenayarit.tecnm.mx',
            'logo_principal'       => $archivoPesado,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['logo_principal']);
    }

    /**
     * Test 8: Actualización Exitosa con Carga Segura de Archivos y Registro de Auditoría.
     */
    public function test_actualizacion_exitosa_guarda_en_bd_y_genera_auditoria(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();

        $logoValido = UploadedFile::fake()->image('logo_nuevo.png', 512, 512);

        $nuevoLema = 'Lema Oficial Actualizado ' . Str::random(6);

        $response = $this->actingAs($admin)->postJson('/institucional/perfil/guardar', [
            'nombre_oficial'       => 'Tecnológico Nacional de México - Instituto Tecnológico del Norte de Nayarit',
            'nombre_corto'         => 'ITNN',
            'subsistema'           => 'TecNM',
            'tipo_institucion'     => 'Educación Superior',
            'lema'                 => $nuevoLema,
            'sitio_web'            => 'https://nortenayarit.tecnm.mx',
            'correo_institucional' => 'contacto@nortenayarit.tecnm.mx',
            'telefono_principal'   => '3192330440',
            'calle'                => 'Carretera Ruiz - San Pedro',
            'numero_exterior'      => 'Km 3.5',
            'colonia_comunidad'    => 'El Venado',
            'municipio'            => 'Ruiz',
            'estado'               => 'Nayarit',
            'codigo_postal'        => '63400',
            'director_nombre'      => 'M.C. Dirección ITNN Actualizada',
            'director_cargo'       => 'Director del ITNN',
            'director_correo'      => 'direccion@nortenayarit.tecnm.mx',
            'logo_principal'       => $logoValido,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Perfil institucional del ITNN actualizado correctamente.',
            ]);

        // Verificar en BD que el lema se actualizó
        $perfilBD = PerfilInstitucionalItnn::where('clave_plantel', '18DIT0005W')->first();
        $this->assertEquals($nuevoLema, $perfilBD->lema);
        $this->assertEquals('M.C. Dirección ITNN Actualizada', $perfilBD->director_nombre);

        // Verificar registro en auditoria_perfil_institucional
        // (se filtra por el valor nuevo para no depender del orden de auditorías
        //  previas generadas por otros casos dentro del mismo segundo).
        $auditoria = AuditoriaPerfilInstitucional::where('clave_plantel', '18DIT0005W')
            ->where('campo_modificado', 'lema')
            ->where('valor_nuevo', $nuevoLema)
            ->orderByDesc('fecha_cambio')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertEquals($nuevoLema, $auditoria->valor_nuevo);
    }

    /**
     * Test 9: Simulador de Vista Previa genera tokens para Login, Encabezados y Diplomas.
     */
    public function test_simulador_de_vista_previa_genera_estructura_correcta(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();

        $response = $this->actingAs($admin)->postJson('/institucional/perfil/vista-previa', [
            'tipo'            => 'login',
            'nombre_oficial'  => 'Instituto Tecnológico del Norte de Nayarit',
            'nombre_corto'    => 'ITNN',
            'lema'            => 'Ciencia y Progreso',
            'director_nombre' => 'Director Test',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'previa'  => [
                    'tipo'           => 'login',
                    'nombre_oficial' => 'Instituto Tecnológico del Norte de Nayarit',
                    'nombre_corto'   => 'ITNN',
                    'lema'           => 'Ciencia y Progreso',
                ],
            ]);
    }

    /**
     * Test 10: Renderizado Asíncrono de la vista Blade del formulario dentro de #mainContent.
     */
    public function test_vista_blade_del_formulario_se_renderiza_asincronamente(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();

        $response = $this->actingAs($admin)->get('/institucional/perfil', [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'modulo'  => 'perfil-institucional',
            ]);

        $html = $response->json('html');
        $this->assertStringContainsString('perfilInstitucionalApp', $html);
        $this->assertStringContainsString('Identidad Institucional Oficial', $html);
        $this->assertStringContainsString('Plantillas Oficiales', $html);
        $this->assertStringContainsString('Firmas Digitales Vigentes', $html);
        $this->assertStringNotContainsString('Simulador en Vivo', $html);
    }
}
