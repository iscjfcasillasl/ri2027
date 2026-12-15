<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Persona;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;

/**
 * Rediseño UI minimalista y temas — actualizado a la especificación PLA-041
 * (docs/sistema-diseno-visual.md): tokens `--ri-*`, bundle único
 * `public/css/theme-default.css`, logos oficiales en `images/logos/` y
 * atributos funcionales de login/dashboard conservados.
 */
class RedisenioUiMinimalistaYTemasTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test 1: El bundle generado theme-default.css existe y expone los tokens
     * canónicos PLA-041 (paleta, superficies, sombras y radios).
     */
    public function test_theme_default_css_existe_y_define_tokens_canonicos_pla041(): void
    {
        $rutaCss = public_path('css/theme-default.css');
        $this->assertTrue(File::exists($rutaCss), "El archivo theme-default.css debe existir en public/css/");

        $contenidoCss = File::get($rutaCss);

        $tokensCanonicos = [
            '--ri-primary:',
            '--ri-sidebar-bg:',
            '--ri-accent:',
            '--ri-gold:',
            '--shadow-natural: 0 4px 20px rgba(0, 0, 0, 0.04);',
            '--radius-card: 4px;',
            '--radius-button: 3px;',
            '--radius-input: 3px;',
        ];

        foreach ($tokensCanonicos as $token) {
            $this->assertStringContainsString(
                $token,
                $contenidoCss,
                "El bundle theme-default.css debe contener el token canónico [{$token}]."
            );
        }

        // El navy ad-hoc del diseño anterior ya no debe existir en el bundle.
        $this->assertStringNotContainsString('--sidebar-bg: #142340;', $contenidoCss);
    }

    /**
     * Test 2: La vista de Inicio carga con el bundle del tema y los logotipos
     * oficiales TecNM + ITNN en sus rutas únicas de `images/logos/`.
     */
    public function test_vista_inicio_incluye_theme_default_y_logos_simetricos(): void
    {
        $response = $this->get(route('inicio'));
        $response->assertStatus(200);

        // Debe incluir el enlace a theme-default.css
        $response->assertSee('theme-default.css');

        // Debe contener los logotipos oficiales de TecNM e ITNN (rutas únicas PLA-041)
        $response->assertSee('Tecnológico Nacional de México');
        $response->assertSee('Instituto Tecnológico del Norte de Nayarit');
        $response->assertSee('images/logos/logo-tecnm.png');
        $response->assertSee('logo_itnn.png');
    }

    /**
     * Test 3: La pantalla de Login home usa el layout split-screen (hero con la
     * convocatoria + panel derecho) con los logos oficiales y el formulario.
     */
    public function test_pantalla_login_incluye_logos_simetricos_y_campos_estilizados(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);

        // Logos oficiales TecNM e ITNN (rutas únicas del sistema de diseño)
        $response->assertSee('images/logos/logo-tecnm.png');
        $response->assertSee('logo_itnn.png');
        $response->assertSee('Logo Oficial ITNN');

        // Layout split-screen sin scroll + formulario de acceso
        $response->assertSee('login-shell');
        $response->assertSee('login-hero');
        $response->assertSee('login-panel');
        $response->assertSee('Iniciar Sesión');
        $response->assertSee('Ingresar');
        $response->assertSee('inputIdentificador');
        $response->assertSee('inputPassword');
    }

    /**
     * Test 4: El Dashboard carga con el tema institucional, sidebar homogéneo
     * (clase + token) y métricas estilizadas.
     */
    public function test_dashboard_admin_carga_con_estilos_suaves_y_sidebar_armonico(): void
    {
        // Buscar o crear usuario administrador para la prueba
        $adminUser = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        if (!$adminUser) {
            $curp = 'TESTADM2026102001';
            Persona::firstOrCreate(
                ['curp' => $curp],
                [
                    'nombre' => 'Admin',
                    'primer_apellido' => 'Prueba',
                    'segundo_apellido' => 'UI',
                    'correo' => 'test_ui_admin@nortenayarit.tecnm.mx',
                    'telefono' => '3110000000',
                    'fecha_nacimiento' => '1990-01-01',
                    'codigo_genero' => 'H',
                ]
            );
            $adminUser = User::firstOrCreate(
                ['curp' => $curp],
                [
                    'email' => 'test_ui_admin@nortenayarit.tecnm.mx',
                    'password' => bcrypt('AdminPrueba123!'),
                    'codigo_rol' => 'SUPER_ADMIN',
                    'activo' => true,
                ]
            );
        }

        $response = $this->actingAs($adminUser)->get('/dashboard/admin');
        $response->assertStatus(200);

        // Sidebar homogéneo: clase del tema (equivalente canónico del antiguo
        // `--sidebar-bg: #142340`), sombra natural y métricas.
        $response->assertSee('sidebar-institucional');
        $response->assertSee('theme-default.css');
        $response->assertSee('stat-card');
        $response->assertSee('stats-grid');
        $response->assertSee('--shadow-natural: 0 4px 20px rgba(0, 0, 0, 0.04)');

        // Sin el hex heredado del sidebar v39.
        $response->assertDontSee('#142340');
    }

    /**
     * Test 5: La vista de Inicio incluye el carrusel interactivo y contraste
     * garantizado en premios mediante tokens del tema.
     */
    public function test_vista_inicio_incluye_carrusel_interactivo_y_contraste_en_premios(): void
    {
        $response = $this->get(route('inicio'));
        $response->assertStatus(200);

        // Debe contener directivas de Alpine.js para el carrusel de contenidos iniciales
        $response->assertSee('activeSlide: 0');
        $response->assertSee('slidesCount: 5');
        $response->assertSee('Categorías y Fases del Reto');
        $response->assertSee('Lógica y Ciencias Exactas');
        $response->assertSee('Económico - Administrativo');
        $response->assertSee('Ciencias Naturales y Entorno');
        $response->assertSee('Elegibilidad y Reglas');

        // Sección de Premios con contraste garantizado por tokens (equivalente
        // canónico del antiguo gradiente inline #11244d → #162e60 → #0f766e).
        $response->assertSee('Premios, Pases Directos y Becas del 100%');
        $response->assertSee('bg-[var(--ri-gold)]');
        $response->assertDontSee('#162e60');
    }

    /**
     * Test 6: El Dashboard incluye el sidebar con tipografía de 14px,
     * Heroicons de 24px, tokens del tema y el dropdown de perfil rediseñado.
     */
    public function test_dashboard_incluye_sidebar_legible_y_dropdown_perfil_redisenado(): void
    {
        $adminUser = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $response = $this->actingAs($adminUser)->get('/dashboard/admin');
        $response->assertStatus(200);

        // Sidebar tokenizado (equivalente canónico del `background: #142340 !important;`)
        // con clases de texto e iconos ampliados.
        $response->assertSee('sidebar-institucional');
        $response->assertSee('--shadow-natural');
        $response->assertSee('text-[14px]');
        $response->assertSee('w-6 h-6');
        $response->assertDontSee('background: #142340 !important;');

        // Dropdown profile menu estilizado
        $response->assertSee('userDropdownMenu');
        $response->assertSee('Mi Perfil Institucional');
        $response->assertSee('Tipos de Usuario y Roles');
        $response->assertSee('Tema de Interfaz');
        $response->assertSee('Cerrar Sesión Segura');
    }
}
