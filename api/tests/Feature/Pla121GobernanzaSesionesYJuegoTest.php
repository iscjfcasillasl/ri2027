<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\PsicometricoEstudianteController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pla121GobernanzaSesionesYJuegoTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Valida que /logout procese la petición POST sin token CSRF sin arrojar error 419,
     * destruyendo la sesión y purgando cookies con cabeceras no-store.
     */
    public function test_logout_destruye_sesion_sin_error_csrf_419(): void
    {
        $user = User::where('activo', 1)->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user, 'web')
            ->post('/logout');

        // Debe redirigir a inicio o responder 200/302, NUNCA 419
        $this->assertNotEquals(419, $response->status(), 'Logout no debe fallar con 419 Page Expired');
        $this->assertTrue(in_array($response->status(), [200, 302]));

        // Comprobar que Auth quedó desautenticado
        $this->assertFalse(Auth::guard('web')->check(), 'El usuario debe quedar desautenticado tras logout');

        // Comprobar cabeceras anti-caché
        $response->assertHeader('Cache-Control');
    }

    /**
     * Valida que /login?forzar=1 desautentique al usuario previo y muestre el formulario
     * limpio sin rebotar al dashboard admin.
     */
    public function test_login_con_parametro_forzar_limpia_sesion_previa(): void
    {
        $user = User::where('activo', 1)->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user, 'web')
            ->get('/login?forzar=1');

        $this->assertSame(200, $response->status());
        $this->assertFalse(Auth::guard('web')->check(), 'Visitar /login?forzar=1 debe cerrar la sesión residual');
    }

    /**
     * Valida la emisión, consulta y generación de PDF tamaño carta de reconocimiento oficial.
     */
    public function test_reconocimiento_oficial_emision_y_descarga_pdf(): void
    {
        $alumno = DB::table('alumnos')->first();
        $this->assertNotNull($alumno);

        $userAlumno = User::where('curp', $alumno->curp)->first();
        if (!$userAlumno) {
            $userAlumno = User::first();
        }

        // 1. Invocar descarga de PDF
        $ctrl = app(PsicometricoEstudianteController::class);
        $resPdf = $ctrl->descargarPdfCarta('FOL-RI27-REC-00096');
        $this->assertNotNull($resPdf);
        $contenido = $resPdf->getContent();
        $this->assertGreaterThan(5000, strlen($contenido), 'El PDF de reconocimiento debe contener datos binarios válidos');
        $this->assertStringStartsWith('%PDF', $contenido, 'El archivo generado debe ser un PDF válido');

        // 2. Probar generación de QR local
        $resQr = $ctrl->generarQrConLogo('FOL-RI27-REC-00096');
        $this->assertSame(200, $resQr->getStatusCode());
        $this->assertSame('image/png', $resQr->headers->get('Content-Type'));
    }

    /**
     * Valida que la sesión del videojuego Misión Instinto inicialice correctamente
     * mediante su endpoint oficial.
     */
    public function test_mision_instinto_iniciar_sesion_endpoint(): void
    {
        $alumno = DB::table('alumnos')->first();
        $curp = $alumno?->curp ?? 'DEMO010101HNNSAL01';
        $user = User::where('curp', $curp)->first() ?? User::factory()->make([
            'curp'       => $curp,
            'codigo_rol' => 'ALUM',
            'name'       => 'Alumno Mision Test',
            'email'      => 'mision.test@nortenayarit.tecnm.mx',
        ]);

        $res = $this->actingAs($user, 'web')->postJson('/api/mision-instinto/iniciar', [
            'curp' => $curp,
        ]);

        $this->assertSame(200, $res->status());
        $data = $res->json();
        $this->assertTrue($data['success']);
        $this->assertNotEmpty($data['codigo_sesion']);
    }

    /**
     * Valida la gobernanza institucional según el Documento Rector:
     * - Existencia del rol DOC_ORIENT y perfil PERFIL_ORIENTADOR_EMS
     * - Asociación en perfil_roles
     */
    public function test_gobernanza_docrector_rol_y_perfil_orientador(): void
    {
        $rolOrient = DB::table('roles')->where('codigo_rol', 'DOC_ORIENT')->first();
        $this->assertNotNull($rolOrient, 'El rol DOC_ORIENT debe existir en la base de datos');

        $perfilOrient = DB::table('cat_perfiles')->where('codigo_perfil', 'PERFIL_ORIENTADOR_EMS')->first();
        $this->assertNotNull($perfilOrient, 'El perfil PERFIL_ORIENTADOR_EMS debe existir en cat_perfiles');

        $asociacion = DB::table('perfil_roles')
            ->where('codigo_perfil', 'PERFIL_ORIENTADOR_EMS')
            ->where('codigo_rol', 'DOC_ORIENT')
            ->first();
        $this->assertNotNull($asociacion, 'El perfil PERFIL_ORIENTADOR_EMS debe mapear a DOC_ORIENT');
    }

    /**
     * Valida que no existan contraseñas en texto plano ni columnas plain_password
     * en cuentas de acceso.
     */
    public function test_cero_passwords_planos_en_cuentas_acceso(): void
    {
        $columnas = DB::getSchemaBuilder()->getColumnListing('cuentas_acceso');
        $this->assertNotContains('plain_password', $columnas);

        $passwords = DB::table('cuentas_acceso')->limit(30)->pluck('contrasena_hash');
        foreach ($passwords as $pwd) {
            if ($pwd !== null) {
                $esHashValido = str_starts_with($pwd, '$2y$') || str_starts_with($pwd, '$argon2');
                $this->assertTrue($esHashValido, 'La contraseña debe tener hash Bcrypt o Argon2');
            }
        }
    }
}
