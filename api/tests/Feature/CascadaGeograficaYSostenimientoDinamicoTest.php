<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CascadaGeograficaYSostenimientoDinamicoTest extends TestCase
{
    /**
     * Test 1: Si no se selecciona estado, municipios y localidades vienen vacíos pero subsistemas y sostenimientos sí se obtienen.
     */
    public function test_sin_estado_municipios_y_localidades_estan_vacios_pero_subsistemas_y_sostenimientos_disponibles(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/datos');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $data = $response->json();

        // 1. Estados debe contener datos
        $this->assertNotEmpty($data['estados']);

        // 2. Sin estado seleccionado, municipios y localidades deben estar estrictamente vacíos
        $this->assertEmpty($data['municipios'], 'Municipios debe ser un array vacío cuando no hay estado seleccionado.');
        $this->assertEmpty($data['localidades'], 'Localidades debe ser un array vacío cuando no hay estado seleccionado.');

        // 3. Subsistemas y sostenimientos deben estar disponibles globalmente
        $this->assertNotEmpty($data['subsistemas'], 'Subsistemas debe estar disponible a escala global de preinscritos.');
        $this->assertNotEmpty($data['sostenimientos'], 'Sostenimientos debe contener el catálogo dinámico.');
    }

    /**
     * Test 2: Con estado seleccionado, se devuelven los municipios correspondientes.
     */
    public function test_con_estado_seleccionado_devuelve_municipios_correspondientes(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        // Obtener un estado preinscrito válido
        $estadoValido = DB::table('vw_planteles_participantes_convocatoria')
            ->whereNotNull('estado')
            ->where('estado', '!=', '')
            ->whereIn('codigo_estado', ['PROP', 'CONF'])
            ->value('estado');

        if (!$estadoValido) {
            $estadoValido = 'NAYARIT';
        }

        $response = $this->actingAs($admin, 'web')->getJson("/dashboard/planteles-ems/datos?estado={$estadoValido}");

        $response->assertStatus(200);
        $data = $response->json();

        $this->assertNotEmpty($data['municipios'], "Debe retornar municipios para el estado {$estadoValido}.");
        // Sin municipio seleccionado, localidades debe seguir vacío
        $this->assertEmpty($data['localidades'], 'Localidades debe permanecer vacío hasta seleccionar un municipio.');
    }

    /**
     * Test 3: Catálogo normalizado cat_tipos_sostenimiento contiene los regímenes estándar sin ENUMs.
     */
    public function test_catalogo_tipos_sostenimiento_contiene_registros_normalizados(): void
    {
        $sostenimientos = DB::table('cat_tipos_sostenimiento')->get();
        $this->assertNotEmpty($sostenimientos);

        $codigos = $sostenimientos->pluck('codigo_sostenimiento')->toArray();
        $this->assertContains('FEDERAL', $codigos);
        $this->assertContains('ESTATAL', $codigos);
        $this->assertContains('AUTONOMO', $codigos);
        $this->assertContains('PUBLICO', $codigos);
        $this->assertContains('PRIVADO_CAPITAL', $codigos);
        $this->assertContains('ASOC_CIVIL', $codigos);
        $this->assertContains('PRIVADO', $codigos);
    }

    /**
     * Test 4: Filtrado en listar por régimen dinámico en index().
     */
    public function test_filtrado_listar_planteles_por_regimen_dinamico(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        $responsePublico = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/listar?sostenimiento=PUBLICO');
        $responsePublico->assertStatus(200);

        $responsePrivado = $this->actingAs($admin, 'web')->getJson('/dashboard/planteles-ems/listar?sostenimiento=PRIVADO');
        $responsePrivado->assertStatus(200);
    }
}
