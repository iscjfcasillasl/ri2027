<?php

namespace Tests\Feature;

use App\Domains\Publicaciones\Services\NotificacionDirectaEventoService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Spec020PublicacionesSimplificadasYNotificacionesDirectasTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();
        $this->assertNotNull($user);

        return $user;
    }

    public function test_catalogo_notificaciones_directas_cubre_los_10_escenarios_en_bd(): void
    {
        /** @var NotificacionDirectaEventoService $srv */
        $srv = app(NotificacionDirectaEventoService::class);
        $eventos = $srv->listarEventosDisponibles();
        $codigos = array_column($eventos, 'codigo');

        foreach ([
            'CAMBIO_CONTRASENA',
            'PASE_SIGUIENTE_FASE',
            'LUGAR_OBTENIDO_EVENTO',
            'CONFIRMACION_INSCRIPCION',
            'ACTIVACION_CUENTA',
            'EMISION_KARDEX_CONSTANCIA',
            'CONTINGENCIA_REPROGRAMACION',
            'RECORDATORIO_VENTANA_EXAMEN',
            'VALIDACION_PLANTEL_DIRECTOR',
            'MENSAJE_DIRECTO_USUARIO',
        ] as $codigo) {
            $this->assertContains($codigo, $codigos, "Falta el evento directo {$codigo} en vw_cat_tipos_evento_outbox.");
        }
    }

    public function test_endpoints_eventos_directos_y_envio_notificacion_directa_sp_only(): void
    {
        $admin = $this->obtenerSuperAdmin();

        $listar = $this->actingAs($admin)->getJson('/api/v1/publications/eventos-directos');
        $listar->assertStatus(200);
        $listar->assertJsonPath('success', true);
        $this->assertGreaterThanOrEqual(10, count($listar->json('eventos')));

        // Envío directo: pase a siguiente fase
        $envioFase = $this->actingAs($admin)->postJson('/api/v1/publications/notificacion-directa', [
            'codigo_evento'  => 'PASE_SIGUIENTE_FASE',
            'correo_destino' => 'alumno.spec020@nortenayarit.tecnm.mx',
            'variables'      => [
                'nombre'  => 'VALERIA SOFÍA MENDOZA RODRÍGUEZ',
                'plantel' => 'CBTis 100',
                'fase'    => 'Fase Estatal Presencial',
                'folio'   => 'RI-2027-0042',
            ],
        ]);
        $envioFase->assertStatus(201);
        $envioFase->assertJsonPath('success', true);
        $idOutbox = (string) $envioFase->json('outbox.id');
        $this->assertSame(26, strlen($idOutbox));

        $registro = DB::table('vw_notification_outbox')->where('id', $idOutbox)->first();
        $this->assertNotNull($registro);
        $this->assertSame('PASE_SIGUIENTE_FASE', (string) $registro->evento_tipo_cod);
        $this->assertStringContainsString('VALERIA SOFÍA MENDOZA RODRÍGUEZ', (string) $registro->asunto);

        // Envío directo por servicio: lugar obtenido + cambio contraseña
        /** @var NotificacionDirectaEventoService $srv */
        $srv = app(NotificacionDirectaEventoService::class);
        $lugar = $srv->notificarLugarObtenido('alumno.spec020@nortenayarit.tecnm.mx', 'VALERIA SOFÍA', 1, 'Matemáticas', 'CBTis 100', 'RI-2027-0042');
        $this->assertSame('LUGAR_OBTENIDO_EVENTO', (string) ($lugar['evento_tipo_cod'] ?? ''));

        $pass = $srv->notificarCambioContrasena('alumno.spec020@nortenayarit.tecnm.mx', 'VALERIA SOFÍA');
        $this->assertSame('CAMBIO_CONTRASENA', (string) ($pass['evento_tipo_cod'] ?? ''));
    }

    public function test_vista_publicaciones_muestra_listado_primero_editor_avanzado_y_notificaciones_directas(): void
    {
        $admin = $this->obtenerSuperAdmin();

        // Render Blade real de seccion_publicaciones_combo sin error 500 (verifica todos los partials.heroicons.*)
        $html = view('dashboard.modulos.seccion_publicaciones_combo', ['user' => $admin])->render();
        $this->assertStringContainsString('moduloPublicacionesComboV34', $html);
        $this->assertStringContainsString('data-pub-action="nueva-publicacion"', $html);
        $this->assertStringContainsString('2. Editor Avanzado', $html);
        $this->assertStringContainsString('4. Notificaciones Directas', $html);
        $this->assertStringContainsString('Portal Web (Inicio / Tablero)', $html);
        $this->assertStringContainsString('Correo Electrónico (Por defecto al usuario o plantel)', $html);
        $this->assertStringNotContainsString('style="background', $html);
    }
}
