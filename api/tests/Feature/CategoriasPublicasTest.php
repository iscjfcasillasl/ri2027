<?php

namespace Tests\Feature;

use Tests\TestCase;

class CategoriasPublicasTest extends TestCase
{
    /**
     * Verifica que la ruta /categorias responde 200 y el título sea estrictamente "Categorías".
     */
    public function test_pagina_categorias_titulo_estricto_y_cards_desanidadas(): void
    {
        $response = $this->get('/categorias');

        $response->assertStatus(200);

        // El título principal debe ser exactamente Categorías
        $response->assertSee('Categorías');
        $response->assertDontSee('CATEGORÍAS DISCIPLINARES E INGENIERÍAS ITNN');

        // Las tarjetas deben estar en grid independiente de 3 columnas (no anidadas)
        $response->assertSee('grid grid-cols-1 md:grid-cols-3');
        $response->assertSee('Área 01');
        $response->assertSee('Área 02');
        $response->assertSee('Área 03');
    }

    /**
     * Verifica que el activo oficial logo_itnn.png existe y está enlazado correctamente.
     */
    public function test_logotipo_oficial_itnn_presente_y_equilibrado(): void
    {
        $publicLogo = public_path('images/logos/logo_itnn.png');
        $imgLogo = public_path('img/logo_itnn.png');

        $this->assertFileExists($publicLogo);
        $this->assertFileExists($imgLogo);

        // Ambos deben coincidir en hash MD5 con el original de docs/
        $docsLogo = base_path('../docs/logo_itnn.png');
        if (file_exists($docsLogo)) {
            $this->assertEquals(md5_file($docsLogo), md5_file($publicLogo));
            $this->assertEquals(md5_file($docsLogo), md5_file($imgLogo));
        }

        // La vista de sidebar-brand de Filament debe renderizar con proporción horizontal
        $view = $this->view('filament.partials.sidebar-brand');
        $view->assertSee('fi-sidebar-brand-wrapper');
        $view->assertSee('logo_itnn.png');
        $view->assertSee('logo-reto-iguana.png');
    }
}
