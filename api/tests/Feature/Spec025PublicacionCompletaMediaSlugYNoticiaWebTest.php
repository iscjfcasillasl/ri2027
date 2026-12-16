<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class Spec025PublicacionCompletaMediaSlugYNoticiaWebTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();
        $this->assertNotNull($user);

        return $user;
    }

    public function test_ciclo_completo_subida_imagen_creacion_publicacion_y_lectura_web_por_slug(): void
    {
        $admin = $this->obtenerSuperAdmin();
        $headers = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

        // 1. Subir imagen real vía /api/v1/publications/media/upload
        $pngMinimo = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAYAAABytg0kAAAAEklEQVR42mNk+M9QzwAEjDAGABX9Agf9n4nRAAAAAElFTkSuQmCC',
            true
        );
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spec025_pub_img.png';
        file_put_contents($tmpPath, $pngMinimo);
        $file = new UploadedFile($tmpPath, 'foto_evento_spec025.png', 'image/png', null, true);

        $up = $this->actingAs($admin)->post('/api/v1/publications/media/upload', [
            'archivo'  => $file,
            'alt_text' => 'Fotografía oficial SPEC-025',
        ], $headers);
        @unlink($tmpPath);

        $up->assertStatus(201);
        $up->assertJsonPath('success', true);
        $urlWeb = (string) $up->json('asset.url_web');
        $this->assertStringStartsWith('/storage/publicaciones/media/', $urlWeb);
        $this->assertFileExists(public_path(ltrim($urlWeb, '/')), 'El archivo subido debe existir físicamente en public/storage/ para evitar 404 en XAMPP.');

        // 2. Crear publicación (sin portada manual -> debe aplicar Logo Reto Iguana por defecto + marco oficial)
        $slugPrueba = 'nota-oficial-spec025-' . strtolower(Str::random(6));
        $crear = $this->actingAs($admin)->postJson('/api/v1/publications', [
            'tipo_publicacion_cod'    => 'NOTICIA_EVENTO',
            'audiencia_cod'           => 'TODOS_PUBLICO',
            'mostrar_en_landing_home' => true,
            'enviar_correo_privado'   => false,
            'titulo'                  => 'Nota Oficial de Prueba SPEC-025',
            'subtitulo'               => 'Verificación integral de publicación web',
            'resumen_corto'           => 'Resumen oficial para tarjeta y portal.',
            'content_schema_json'     => [
                'schema_version' => '1.2',
                'meta'           => [
                    'slug'                  => $slugPrueba,
                    'portada_url'           => '',
                    'aplicar_marco_oficial' => true,
                ],
                'bloques'        => [
                    ['id' => 'h1', 'tipo' => 'ENCABEZADO', 'nivel' => 'h2', 'texto' => 'Desarrollo del Evento'],
                    ['id' => 'p1', 'tipo' => 'PARRAFO', 'html' => '<p>Cuerpo principal de la publicación institucional.</p>'],
                    [
                        'id'            => 'img1',
                        'tipo'          => 'IMAGEN_MARCO',
                        'url'           => $urlWeb,
                        'alineacion'    => 'center',
                        'escala_pct'    => 75,
                        'aplicar_marco' => true,
                        'alt'           => 'Foto de evento',
                        'leyenda'       => 'Ceremonia de apertura ITNN',
                    ],
                ],
            ],
        ], $headers);

        $crear->assertStatus(201);
        $pubId = (string) $crear->json('publicacion.id');
        $this->assertSame(26, strlen($pubId));

        // 3. Aprobar y publicar
        $aprobar = $this->actingAs($admin)->postJson("/api/v1/publications/{$pubId}/approve", [
            'permitir_landing' => true,
        ], $headers);
        $aprobar->assertStatus(200);
        $aprobar->assertJsonPath('success', true);

        // 4. Abrir publicación en portal web por su slug `/noticias/{slug}` (debe responder 200 con marco y contenido)
        $web = $this->get('/noticias/' . $slugPrueba);
        $web->assertStatus(200);
        $web->assertSee('Nota Oficial de Prueba SPEC-025');
        $web->assertSee('Desarrollo del Evento');
        $web->assertSee('Ceremonia de apertura ITNN');
        $web->assertSee('marco_oficial_publicacion.svg');

        // 5. Cancelar la publicación de prueba para mantener limpio el catálogo
        $cancel = $this->actingAs($admin)->postJson("/api/v1/publications/{$pubId}/cancel", [
            'motivo' => 'Limpieza automática de prueba automatizada SPEC-025.',
        ], $headers);
        $cancel->assertStatus(200);
    }
}
