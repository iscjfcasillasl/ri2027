<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Spec018MediosContactoUnificadosTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();
        $this->assertNotNull($user);

        return $user;
    }

    public function test_migracion_preserva_todos_los_medios_contacto_sin_perdida(): void
    {
        $catalogo = DB::table('vw_cat_tipos_contacto')->pluck('codigo_tipo_contacto')->all();
        foreach (['PAGINA_WEB', 'EMAIL', 'TELEFONO', 'WHATSAPP', 'FACEBOOK', 'INSTAGRAM', 'YOUTUBE', 'X_TWITTER', 'TIKTOK'] as $tipo) {
            $this->assertContains($tipo, $catalogo, "Falta el tipo de contacto {$tipo} en vw_cat_tipos_contacto.");
        }

        $activos = DB::table('vw_plantel_medios_contacto')
            ->where('clave_plantel', '18DIT0005W')
            ->pluck('codigo_tipo_contacto')
            ->all();

        $this->assertContains('PAGINA_WEB', $activos);
        $this->assertContains('EMAIL', $activos);
        $this->assertContains('TELEFONO', $activos);
        $this->assertContains('FACEBOOK', $activos);
    }

    public function test_validacion_dinamica_rechaza_formatos_invalidos_por_tipo(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $headers = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

        // Email inválido
        $this->actingAs($admin)->postJson('/institucional/perfil/medios-contacto/guardar', [
            'codigo_tipo_contacto' => 'EMAIL',
            'valor'                => 'no-es-un-correo',
        ], $headers)->assertStatus(422);

        // Teléfono demasiado corto
        $this->actingAs($admin)->postJson('/institucional/perfil/medios-contacto/guardar', [
            'codigo_tipo_contacto' => 'TELEFONO',
            'valor'                => '123',
        ], $headers)->assertStatus(422);

        // URL de Facebook con dominio incorrecto
        $this->actingAs($admin)->postJson('/institucional/perfil/medios-contacto/guardar', [
            'codigo_tipo_contacto' => 'FACEBOOK',
            'valor'                => 'https://dominio-falso.mx/perfil',
        ], $headers)->assertStatus(422);

        // Página web sin esquema URL
        $this->actingAs($admin)->postJson('/institucional/perfil/medios-contacto/guardar', [
            'codigo_tipo_contacto' => 'PAGINA_WEB',
            'valor'                => 'sin-esquema-valido',
        ], $headers)->assertStatus(422);
    }

    public function test_crud_completo_medio_contacto_unificado_sp_only(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $headers = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

        $crear = $this->actingAs($admin)->postJson('/institucional/perfil/medios-contacto/guardar', [
            'codigo_tipo_contacto' => 'WHATSAPP',
            'valor'                => '3192330499',
            'etiqueta'             => 'WhatsApp Atención Aspirantes SPEC-018',
            'es_principal'         => false,
        ], $headers);

        $crear->assertStatus(200);
        $crear->assertJsonPath('success', true);
        $id = (string) $crear->json('medio_contacto.id_medio_contacto');
        $this->assertSame(26, strlen($id));

        $existe = DB::table('vw_plantel_medios_contacto')->where('id_medio_contacto', $id)->first();
        $this->assertNotNull($existe);
        $this->assertSame('chat-bubble-left-right', (string) $existe->icono_heroicon);

        // Limpiar vía SP eliminar
        $del = $this->actingAs($admin)->postJson('/institucional/perfil/medios-contacto/eliminar', [
            'id_medio_contacto' => $id,
        ], $headers);
        $del->assertStatus(200);
        $del->assertJsonPath('success', true);

        $eliminado = DB::table('vw_plantel_medios_contacto')->where('id_medio_contacto', $id)->first();
        $this->assertNull($eliminado);
    }

    public function test_entidades_devuelve_catalogo_unificado_y_blade_contiene_datagrid(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $resp = $this->actingAs($admin)->getJson('/institucional/perfil/entidades');
        $resp->assertStatus(200);
        $resp->assertJsonStructure(['medios_contacto', 'catalogo_tipos_contacto']);

        $blade = (string) file_get_contents(resource_path('views/dashboard/perfil_institucional/formulario.blade.php'));
        $this->assertStringContainsString('tablaMediosContactoBD', $blade);
        $this->assertStringContainsString('nuevoMedioContactoTipo', $blade);
        $this->assertStringContainsString('hintValidacionMedioContacto', $blade);
    }
}
