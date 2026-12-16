<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Publicaciones\Services\PublicationContentValidator;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Spec034EditorWordYNotificacionesModalConfirmadasTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->where('activo', 1)->first()
            ?? User::where('codigo_rol', 'ADM')->where('activo', 1)->first()
            ?? User::first();
        $this->assertNotNull($user);

        return $user;
    }

    public function test_validador_word_preserva_formato_imagenes_alineadas_y_bloquea_xss_o_style_inline(): void
    {
        $validator = app(PublicationContentValidator::class);

        $htmlSucio = '<h2 class="ri-doc-align-center">Convocatoria Oficial</h2>'
            . '<p class="ri-doc-align-justify" style="color:red;" onclick="alert(1)">'
            . 'Texto en <strong class="ri-doc-tone-accent">negrita institucional</strong> y '
            . '<span class="ri-doc-size-lg ri-doc-tone-primary clase-invalida">tamaño grande</span>.'
            . '</p>'
            . '<figure class="ri-doc-img-wrap ri-doc-img-left ri-doc-w-40">'
            . '<div class="ri-doc-frame"><img src="/images/logos/logo-itnn.png" class="ri-doc-img" alt="Logo">'
            . '<img src="https://evil.example/tracker.png" alt="Externo">'
            . '</div><figcaption class="ri-doc-caption">Pie oficial</figcaption></figure>'
            . '<script>evil()</script>';

        $res = $validator->validarYSanitizarContenido([
            'schema_version' => '1.3',
            'meta'           => ['slug' => 'nota-word-spec034'],
            'bloques'        => [
                ['id' => 'b1', 'tipo' => 'DOCUMENTO_WORD', 'html' => $htmlSucio],
            ],
        ]);

        $this->assertSame('1.3', $res['schema_version']);
        $html = (string) $res['bloques'][0]['html'];

        $this->assertStringContainsString('<h2 class="ri-doc-align-center">Convocatoria Oficial</h2>', $html);
        $this->assertStringContainsString('ri-doc-align-justify', $html);
        $this->assertStringContainsString('ri-doc-tone-accent', $html);
        $this->assertStringContainsString('ri-doc-size-lg ri-doc-tone-primary', $html);
        $this->assertStringContainsString('ri-doc-img-wrap ri-doc-img-left ri-doc-w-40', $html);
        $this->assertStringContainsString('/images/logos/logo-itnn.png', $html);

        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('clase-invalida', $html);
        $this->assertStringNotContainsString('evil.example', $html);
    }

    public function test_publicador_web_renderiza_documento_word_tal_como_se_diseno(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $headers = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];
        $slug = 'nota-word-fiel-' . strtolower(Str::random(6));

        $htmlWord = '<h2 class="ri-doc-align-center">Encabezado Diseño Word</h2>'
            . '<figure class="ri-doc-img-wrap ri-doc-img-right ri-doc-w-40"><div class="ri-doc-frame">'
            . '<img src="/images/logos/logo-reto-iguana.png" class="ri-doc-img" alt="Logo">'
            . '</div><figcaption class="ri-doc-caption">Alineación derecha en texto</figcaption></figure>'
            . '<p class="ri-doc-align-justify">Párrafo institucional con <strong class="ri-doc-tone-accent">énfasis oficial</strong> y <u>formato conservado</u>.</p>';

        $crear = $this->actingAs($admin)->postJson('/api/v1/publications', [
            'tipo_publicacion_cod'    => 'NOTICIA_EVENTO',
            'audiencia_cod'           => 'TODOS_PUBLICO',
            'mostrar_en_landing_home' => true,
            'enviar_correo_privado'   => false,
            'titulo'                  => 'Publicación Word Fiel SPEC-034',
            'content_schema_json'     => [
                'schema_version' => '1.3',
                'meta'           => ['slug' => $slug, 'aplicar_marco_oficial' => true],
                'bloques'        => [
                    ['id' => 'b1', 'tipo' => 'DOCUMENTO_WORD', 'html' => $htmlWord],
                ],
            ],
        ], $headers);

        $crear->assertStatus(201);
        $pubId = (string) $crear->json('publicacion.id');

        $this->actingAs($admin)->postJson("/api/v1/publications/{$pubId}/approve", [
            'permitir_landing' => true,
        ], $headers)->assertStatus(200);

        $web = $this->get('/noticias/' . $slug);
        $web->assertStatus(200);
        $web->assertSee('publicaciones-v34.css', false);
        $web->assertSee('Encabezado Diseño Word');
        $web->assertSee('ri-doc-img-wrap ri-doc-img-right ri-doc-w-40', false);
        $web->assertSee('<strong class="ri-doc-tone-accent">énfasis oficial</strong>', false);
        $web->assertSee('<u>formato conservado</u>', false);

        // Limpieza
        $this->actingAs($admin)->postJson("/api/v1/publications/{$pubId}/cancel", [
            'motivo' => 'Limpieza prueba SPEC-034.',
        ], $headers)->assertStatus(200);
    }

    public function test_modal_notificaciones_filtra_solo_planteles_confirmados_y_envia_director_por_defecto_o_individual(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $headers = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

        // 1. Endpoint de destinatarios confirmados excluye sandbox y devuelve solo confirmados reales
        $respLista = $this->actingAs($admin)->getJson('/api/v1/publications/destinatarios-confirmados?planteles[]=01DBH0004I&planteles[]=18ETC0010X&rol=TODOS', $headers);
        $respLista->assertStatus(200)->assertJsonPath('success', true);

        $planteles = $respLista->json('planteles');
        $this->assertNotEmpty($planteles);
        $ccts = array_column($planteles, 'clave_plantel');
        $this->assertContains('01DBH0004I', $ccts);
        foreach ($respLista->json('destinatarios') as $d) {
            $this->assertStringNotContainsString('demo.', strtolower((string) ($d['correo_acceso'] ?? '')));
        }

        // 2. Rechaza plantel no confirmado
        $noConf = $this->actingAs($admin)->postJson('/api/v1/publications/notificacion-directa', [
            'codigo_evento'   => 'MENSAJE_DIRECTO_USUARIO',
            'clave_planteles' => ['PLANTEL_INEXISTENTE'],
        ], $headers);
        $noConf->assertStatus(422);

        // 3. Sin seleccionar personas individuales -> envía al Director por defecto del plantel confirmado
        $envDir = $this->actingAs($admin)->postJson('/api/v1/publications/notificacion-directa', [
            'codigo_evento'        => 'MENSAJE_DIRECTO_USUARIO',
            'clave_planteles'      => ['01DBH0004I'],
            'rol_filtro'           => 'DOCENTE',
            'curps_destinatarios'  => [],
            'asunto_personalizado' => 'Aviso Directivo SPEC-034',
            'cuerpo_personalizado' => 'Mensaje oficial dirigido por defecto al Director de {{plantel}}.',
        ], $headers);
        $envDir->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_encolados', 1)
            ->assertJsonPath('destinatarios.0.rol', 'DIRECTOR');

        $outId1 = (string) $envDir->json('outbox.id');

        // 4. Con filtro individual (Docente confirmado en 18ETC0010X) -> envía exclusivamente a esa persona
        $envInd = $this->actingAs($admin)->postJson('/api/v1/publications/notificacion-directa', [
            'codigo_evento'        => 'MENSAJE_DIRECTO_USUARIO',
            'clave_planteles'      => ['18ETC0010X'],
            'rol_filtro'           => 'DOCENTE',
            'curps_destinatarios'  => ['DOCE800101MNNRXX01'],
            'asunto_personalizado' => 'Aviso Docente Individual SPEC-034',
            'cuerpo_personalizado' => 'Estimado docente {{nombre}} de {{plantel}}.',
        ], $headers);
        $envInd->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_encolados', 1)
            ->assertJsonPath('destinatarios.0.email', 'carlos.evaluador@cecyten.edu.mx');

        $outId2 = (string) $envInd->json('outbox.id');

        // Limpiar registros de prueba de outbox
        DB::table('notification_outbox')->whereIn('id', array_filter([$outId1, $outId2]))->delete();
    }

    public function test_vista_dashboard_contiene_editor_word_y_modal_acoplado_csp_safe(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $res = $this->actingAs($admin)->get('/dashboard/publicaciones');
        $res->assertStatus(200);
        $html = (string) $res->getContent();

        $this->assertStringContainsString('id="pubWordEditor"', $html);
        $this->assertStringContainsString('id="pubWordImgToolbar"', $html);
        $this->assertStringContainsString('id="pubSchemaJsonPreview"', $html);
        $this->assertStringContainsString('id="modalNotificacionDirecta"', $html);
        $this->assertStringContainsString('id="pubModalBuscarPlantel"', $html);
        $this->assertStringContainsString('id="pubModalFiltroRol"', $html);
        $this->assertStringContainsString('Solo planteles confirmados en convocatoria vigente', $html);

        $jsSrc = (string) file_get_contents(public_path('js/modulos/publicaciones-v34.js'));
        $this->assertStringNotContainsString('.innerHTML', $jsSrc);
    }
}
