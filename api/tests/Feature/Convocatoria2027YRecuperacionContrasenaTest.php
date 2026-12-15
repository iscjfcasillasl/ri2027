<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Convocatoria;
use App\Models\Persona;
use App\Models\TokenRecuperacionContrasena;
use App\Models\User;
use App\Services\RecuperacionContrasenaService;
use Database\Seeders\Convocatoria2027Seeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Convocatoria2027YRecuperacionContrasenaTest extends TestCase
{
    protected string $curpPrueba = 'REST080808HNNPRU01';
    protected string $correoPrueba = 'usuario.prueba@nortenayarit.tecnm.mx';

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Sembrar Convocatoria 2027
        $this->seed(Convocatoria2027Seeder::class);

        // 2. Crear persona y cuenta de usuario para pruebas
        Persona::updateOrCreate(
            ['curp' => $this->curpPrueba],
            [
                'nombre' => 'JUAN PABLO',
                'primer_apellido' => 'RAMIREZ',
                'segundo_apellido' => 'SANDOVAL',
                'telefono' => '3119998877',
            ]
        );

        User::updateOrCreate(
            ['curp' => $this->curpPrueba],
            [
                'correo_acceso' => $this->correoPrueba,
                'contrasena_hash' => Hash::make('ClaveAntigua#1'),
                'codigo_rol' => 'ALUM',
                'activo' => true,
                'cuenta_confirmada' => true,
            ]
        );
    }

    public function test_convocatoria_2027_estructura_er_y_relaciones_completas(): void
    {
        $convocatoria = Convocatoria::with(['tracks', 'fases', 'cronograma', 'estimulos'])->find('CONV2027');

        $this->assertNotNull($convocatoria);
        $this->assertEquals('Olimpiada Regional del Conocimiento Reto Iguana 2027', $convocatoria->nombre);
        $this->assertEquals('Descubre tu talento, impulsa tu futuro', $convocatoria->lema);
        $this->assertTrue($convocatoria->es_gratuita);

        // Tracks de Ingeniería ITNN
        $this->assertCount(3, $convocatoria->tracks);
        $this->assertContains('TRACKTIC', $convocatoria->tracks->pluck('codigo_track')->toArray());
        $this->assertContains('TRACKIGE', $convocatoria->tracks->pluck('codigo_track')->toArray());
        $this->assertContains('TRACKIDC', $convocatoria->tracks->pluck('codigo_track')->toArray());

        // Fases
        $this->assertCount(3, $convocatoria->fases);

        // Cronograma
        $this->assertCount(6, $convocatoria->cronograma);

        // Estímulos
        $this->assertCount(4, $convocatoria->estimulos);
    }

    public function test_landing_page_publica_datos_convocatoria_oficial_y_logo_itnn(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Reto Iguana 2027');
        $response->assertSee('Descubre tu talento, impulsa tu futuro');
        $response->assertSee('images/logos/logo_itnn.png');
        $response->assertSee('Campus Ruiz');
        // Los tracks de carreras son de control interno y no deben exponerse al público
        $response->assertDontSee('Alineación con Carreras ITNN');
    }

    public function test_solicitud_recuperacion_contrasena_por_curp_o_correo(): void
    {
        $service = app(RecuperacionContrasenaService::class);

        // Por CURP
        $resultadoCurp = $service->solicitarRecuperacion($this->curpPrueba);
        $this->assertTrue($resultadoCurp['exito']);
        $this->assertNotNull($resultadoCurp['enlace']);

        $tokenEnBd = TokenRecuperacionContrasena::where('curp', $this->curpPrueba)->latest('fecha_creacion')->first();
        $this->assertNotNull($tokenEnBd);
        $this->assertFalse($tokenEnBd->utilizado);
        $this->assertEquals($this->correoPrueba, $tokenEnBd->correo_acceso);

        // Por Correo
        $resultadoCorreo = $service->solicitarRecuperacion($this->correoPrueba);
        $this->assertTrue($resultadoCorreo['exito']);
    }

    public function test_validacion_reglas_contrasena_fuerte(): void
    {
        $service = app(RecuperacionContrasenaService::class);

        // Muy corta
        $this->assertNotEmpty($service->validarContrasenaSegura('Ab1!'));

        // Muy larga (> 14 caracteres)
        $this->assertNotEmpty($service->validarContrasenaSegura('ContrasenaLarga1234!'));

        // Sin mayúscula
        $this->assertNotEmpty($service->validarContrasenaSegura('valida1234!'));

        // Sin minúscula
        $this->assertNotEmpty($service->validarContrasenaSegura('VALIDA1234!'));

        // Sin número
        $this->assertNotEmpty($service->validarContrasenaSegura('ValidaSigno!'));

        // Sin carácter especial
        $this->assertNotEmpty($service->validarContrasenaSegura('ValidaNum123'));

        // Contraseña fuerte válida (entre 8 y 14 chars, A-Z, a-z, 0-9, especial)
        $this->assertEmpty($service->validarContrasenaSegura('IguanaTec#27'));
    }

    public function test_restablecimiento_exitoso_de_contrasena_con_bcrypt_e_invalidacion_de_token(): void
    {
        $service = app(RecuperacionContrasenaService::class);
        $solicitud = $service->solicitarRecuperacion($this->curpPrueba);
        $this->assertTrue($solicitud['exito']);

        $token = TokenRecuperacionContrasena::where('curp', $this->curpPrueba)->where('utilizado', false)->first();
        $this->assertNotNull($token);

        $nuevaClave = 'IguanaTec#27';

        // Restablecer
        $resultado = $service->restablecerContrasena($token->id_token, $nuevaClave, $nuevaClave);
        $this->assertTrue($resultado['exito']);

        // Verificar token invalidado
        $token->refresh();
        $this->assertTrue($token->utilizado);

        // Verificar contraseña hasheada con Bcrypt
        $usuario = User::where('curp', $this->curpPrueba)->first();
        $this->assertTrue(Hash::check($nuevaClave, $usuario->contrasena_hash));

        // Intento de reutilizar el mismo token debe ser rechazado
        $segundoIntento = $service->restablecerContrasena($token->id_token, 'OtraClave#99', 'OtraClave#99');
        $this->assertFalse($segundoIntento['exito']);
    }

    public function test_api_recuperacion_contrasena_y_cero_fuga_detalles_tecnicos(): void
    {
        // 1. Solicitud vía API POST /api/recuperar-contrasena
        $response = $this->postJson('/api/recuperar-contrasena', [
            'identificador' => $this->curpPrueba,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'exito' => true,
        ]);

        // 2. Solicitud con usuario inexistente (CURP válida pero no registrada)
        $responseInexistente = $this->postJson('/api/recuperar-contrasena', [
            'identificador' => 'PELJ050101HNLRNS99',
        ]);

        $responseInexistente->assertStatus(400);
        $data = $responseInexistente->json();
        $this->assertStringNotContainsString('SQLSTATE', $data['mensaje']);
        $this->assertStringNotContainsString('Exception', $data['mensaje']);
    }
}
