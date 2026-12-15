<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\User;
use App\Support\AccesoDatosSpOnly;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-071: Pruebas automatizadas de la gestión de avatares con jerarquía de precedencia:
 *  1. Fotografía personal subida por el usuario (Prioridad 1 / Predeterminada).
 *  2. Avatar extraído de la cuenta Google Workspace (Prioridad 2).
 *  3. Ilustración vectorial institucional según género registrado (M/F) (Prioridad 3).
 *  4. Monograma institucional de iniciales (Prioridad 4 / Fallback final).
 */
class GestionAvatarPerfilUsuarioTest extends TestCase
{
    private ?string $archivoCreado = null;

    protected function tearDown(): void
    {
        if ($this->archivoCreado && File::exists($this->archivoCreado)) {
            @unlink($this->archivoCreado);
        }
        parent::tearDown();
    }

    /**
     * Test 1: Verificación de estructura DDL y Stored Procedures del avatar.
     */
    public function test_columna_foto_personal_y_procedimientos_existen_en_esquema(): void
    {
        $this->assertTrue(Schema::hasTable('cuentas_acceso'));
        $this->assertTrue(Schema::hasColumn('cuentas_acceso', 'foto_personal_url'), 'cuentas_acceso debe contener la columna foto_personal_url');

        // Verificar vista con resolución de precedencia
        $dbName = DB::getDatabaseName();
        $vistaExiste = DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_{$dbName} = 'vw_preferencias_usuario_detalle'");
        $this->assertNotEmpty($vistaExiste, 'La vista vw_preferencias_usuario_detalle debe existir');

        // Procedimientos almacenados
        $procs = DB::select("SHOW PROCEDURE STATUS WHERE Db = '{$dbName}' AND Name IN ('sp_actualizar_avatar_personal', 'sp_eliminar_avatar_personal')");
        $nombresProcs = array_column($procs, 'Name');
        $this->assertContains('sp_actualizar_avatar_personal', $nombresProcs);
        $this->assertContains('sp_eliminar_avatar_personal', $nombresProcs);
    }

    /**
     * Test 2: Jerarquía estricta de precedencia en los accesores del modelo User.
     */
    public function test_jerarquia_de_precedencia_en_modelo_user(): void
    {
        // Escenario A: Usuario con Foto Personal subida (Máxima prioridad / Predeterminada)
        $userA = new User();
        $userA->curp = 'TEST010101HNNSXX01';
        $userA->foto_personal_url = 'storage/avatares/mi_foto.jpg';
        $userA->avatar_url = 'https://lh3.googleusercontent.com/avatar_google.png';
        
        $this->assertSame('personal', $userA->tipo_avatar_efectivo);
        $this->assertNotNull($userA->avatar_efectivo);
        $this->assertStringContainsString('storage/avatares/mi_foto.jpg', $userA->avatar_efectivo);

        // Escenario B: Usuario SIN foto personal, pero CON avatar de Google
        $userB = new User();
        $userB->curp = 'TEST010101HNNSXX02';
        $userB->foto_personal_url = null;
        $userB->avatar_url = 'https://lh3.googleusercontent.com/avatar_google.png';

        $this->assertSame('google', $userB->tipo_avatar_efectivo);
        $this->assertSame('https://lh3.googleusercontent.com/avatar_google.png', $userB->avatar_efectivo);

        // Escenario C: Usuario SIN foto y SIN Google, pero de Género Masculino ('M')
        $personaM = new Persona(['curp' => 'TEST010101HNNSXX03', 'nombre' => 'Carlos', 'primer_apellido' => 'Ruiz', 'codigo_genero' => 'M']);
        $userC = new User();
        $userC->curp = 'TEST010101HNNSXX03';
        $userC->foto_personal_url = null;
        $userC->avatar_url = null;
        $userC->setRelation('persona', $personaM);

        $this->assertSame('genero_masculino', $userC->tipo_avatar_efectivo);
        $this->assertNull($userC->avatar_efectivo, 'Para avatares vectoriales por género avatar_efectivo debe ser null para renderizar SVG');

        // Escenario D: Usuario SIN foto y SIN Google, pero de Género Femenino ('F')
        $personaF = new Persona(['curp' => 'TEST010101MNNRXX04', 'nombre' => 'María', 'primer_apellido' => 'López', 'codigo_genero' => 'F']);
        $userD = new User();
        $userD->curp = 'TEST010101MNNRXX04';
        $userD->foto_personal_url = null;
        $userD->avatar_url = null;
        $userD->setRelation('persona', $personaF);

        $this->assertSame('genero_femenino', $userD->tipo_avatar_efectivo);
        $this->assertNull($userD->avatar_efectivo);

        // Escenario E: Usuario sin foto, sin Google y sin género (Monograma de iniciales)
        $personaSinGenero = new Persona(['curp' => 'TEST010101XNNXXX05', 'nombre' => 'Soporte', 'primer_apellido' => 'Técnico', 'codigo_genero' => null]);
        $userE = new User();
        $userE->curp = 'TEST010101XNNXXX05';
        $userE->foto_personal_url = null;
        $userE->avatar_url = null;
        $userE->setRelation('persona', $personaSinGenero);

        $this->assertSame('iniciales', $userE->tipo_avatar_efectivo);
        $this->assertNull($userE->avatar_efectivo);
    }

    /**
     * Test 3: Renderizado Blade del componente parcial user-avatar respetando la jerarquía.
     */
    public function test_renderizado_blade_user_avatar_refleja_precedencia(): void
    {
        // 1. Con foto personal
        $userFoto = new User(['curp' => 'USER010101HNNSXX01', 'foto_personal_url' => 'storage/avatares/foto_test.jpg']);
        $htmlFoto = Blade::render('@include("partials.user-avatar", ["user" => $user])', ['user' => $userFoto]);
        $this->assertStringContainsString('storage/avatares/foto_test.jpg', $htmlFoto);
        $this->assertStringContainsString('<img', $htmlFoto);

        // 2. Con Google (sin foto personal)
        $userGoogle = new User(['curp' => 'USER010101HNNSXX02', 'avatar_url' => 'https://lh3.googleusercontent.com/test_google.jpg']);
        $htmlGoogle = Blade::render('@include("partials.user-avatar", ["user" => $user])', ['user' => $userGoogle]);
        $this->assertStringContainsString('https://lh3.googleusercontent.com/test_google.jpg', $htmlGoogle);
        $this->assertStringContainsString('<img', $htmlGoogle);

        // 3. Con género masculino (sin imagen externa)
        $personaM = new Persona(['curp' => 'USER010101HNNSXX03', 'codigo_genero' => 'M', 'nombre' => 'Pedro', 'primer_apellido' => 'Gómez']);
        $userM = new User(['curp' => 'USER010101HNNSXX03']);
        $userM->setRelation('persona', $personaM);
        $htmlM = Blade::render('@include("partials.user-avatar", ["user" => $user])', ['user' => $userM]);
        $this->assertStringNotContainsString('storage/avatares', $htmlM);
        $this->assertStringContainsString('<svg', $htmlM);
        $this->assertStringContainsString('stroke="var(--ri-accent-hover)"', $htmlM); // Trazo masculino

        // 4. Con género femenino (sin imagen externa)
        $personaF = new Persona(['curp' => 'USER010101MNNRXX04', 'codigo_genero' => 'F', 'nombre' => 'Ana', 'primer_apellido' => 'Pérez']);
        $userF = new User(['curp' => 'USER010101MNNRXX04']);
        $userF->setRelation('persona', $personaF);
        $htmlF = Blade::render('@include("partials.user-avatar", ["user" => $user])', ['user' => $userF]);
        $this->assertStringNotContainsString('storage/avatares', $htmlF);
        $this->assertStringContainsString('<svg', $htmlF);
        $this->assertStringContainsString('stroke="var(--ri-amber)"', $htmlF); // Trazo femenino
    }

    /**
     * Test 4: Endpoint de subida valida formato y rechaza archivos inválidos o no autenticados.
     */
    public function test_endpoint_subida_avatar_valida_entradas_y_seguridad(): void
    {
        // 4.1 Sin autenticación debe redirigir a login o responder 401
        $responseInvitado = $this->postJson('/usuario/avatar/subir', []);
        $responseInvitado->assertStatus(401);

        // 4.2 Con usuario autenticado pero sin archivo
        $usuario = User::where('curp', 'ADMI010101HNNSXX01')->first() ?? User::first();
        $this->assertNotNull($usuario, 'Debe existir un usuario en el sistema para pruebas');

        $responseVacio = $this->actingAs($usuario, 'web')->postJson('/usuario/avatar/subir', []);
        $responseVacio->assertStatus(422)
            ->assertJsonValidationErrors(['foto']);

        // 4.3 Archivo no imagen (ej. documento de texto)
        $archivoTxt = UploadedFile::fake()->create('archivo.txt', 100, 'text/plain');
        $responseTxt = $this->actingAs($usuario, 'web')->postJson('/usuario/avatar/subir', [
            'foto' => $archivoTxt,
        ]);
        $responseTxt->assertStatus(422)
            ->assertJsonValidationErrors(['foto']);

        // 4.4 Archivo que exceda 2MB
        $archivoPesado = UploadedFile::fake()->create('foto_pesada.jpg', 2500, 'image/jpeg'); // 2.5 MB
        $responsePesado = $this->actingAs($usuario, 'web')->postJson('/usuario/avatar/subir', [
            'foto' => $archivoPesado,
        ]);
        $responsePesado->assertStatus(422)
            ->assertJsonValidationErrors(['foto']);
    }

    /**
     * Test 5: Subida exitosa de fotografía personal y su posterior eliminación.
     */
    public function test_flujo_completo_subida_y_eliminacion_de_fotografia_personal(): void
    {
        $usuario = User::where('curp', 'ADMI010101HNNSXX01')->first() ?? User::first();
        $this->assertNotNull($usuario);

        $fotoFake = UploadedFile::fake()->image('mi_avatar.jpg', 400, 400);

        // 5.1 Subir fotografía
        $responseSubida = $this->actingAs($usuario, 'web')->postJson('/usuario/avatar/subir', [
            'foto' => $fotoFake,
        ]);

        $responseSubida->assertStatus(200)
            ->assertJson([
                'success'     => true,
                'tipo_avatar' => 'personal',
            ]);

        $datosSubida = $responseSubida->json();
        $this->assertNotEmpty($datosSubida['foto_personal_url']);
        $this->assertNotEmpty($datosSubida['avatar_efectivo']);

        // Verificar persistencia en base de datos
        $dbRow = DB::table('cuentas_acceso')->where('curp', $usuario->curp)->first();
        $this->assertNotNull($dbRow->foto_personal_url);
        $this->assertStringContainsString('storage/avatares/', $dbRow->foto_personal_url);

        $this->archivoCreado = public_path($dbRow->foto_personal_url);

        // 5.2 Eliminar fotografía
        $responseEliminar = $this->actingAs($usuario, 'web')->postJson('/usuario/avatar/eliminar');
        $responseEliminar->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Verificar que en base de datos quedó en null
        $dbRowPostEliminar = DB::table('cuentas_acceso')->where('curp', $usuario->curp)->first();
        $this->assertNull($dbRowPostEliminar->foto_personal_url);
    }

    /**
     * Test 6: Carga asíncrona del módulo perfil en dashboard.
     */
    public function test_carga_modulo_perfil_en_dashboard(): void
    {
        $usuario = User::where('curp', 'ADMI010101HNNSXX01')->first() ?? User::first();
        $this->assertNotNull($usuario);

        $response = $this->actingAs($usuario, 'web')->get('/dashboard/modulo/perfil');
        $response->assertStatus(200);
        $response->assertSee('Mi Perfil de Usuario');
        $response->assertSee('Subir Nueva Fotografía Personal');
        $response->assertSee('perfil-usuario.js');
    }

    /**
     * Test 7: La política SP-Only se mantiene con baseline en cero (0) deudas.
     */
    public function test_politica_sp_only_se_mantiene_en_cero_deudas(): void
    {
        $rutaBaseline = base_path('tests/Fixtures/acceso_datos_baseline.json');
        $this->assertFileExists($rutaBaseline);

        $baseline = json_decode((string) file_get_contents($rutaBaseline), true, 512, JSON_THROW_ON_ERROR);
        $actual = AccesoDatosSpOnly::escanear(app_path());
        $diferencias = AccesoDatosSpOnly::diferencias($baseline, $actual);

        $this->assertSame(
            [],
            $diferencias,
            "Se detectaron accesos directos nuevos o incrementados:\n" . implode("\n", $diferencias)
        );
    }
}
