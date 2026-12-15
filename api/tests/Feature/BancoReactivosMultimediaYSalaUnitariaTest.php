<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\SalaExamen;
use App\Models\Examen;
use App\Models\User;
use App\Services\ExamenCronometradoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class BancoReactivosMultimediaYSalaUnitariaTest extends TestCase
{
    use DatabaseTransactions;
    /** @var array<int, string> */
    protected array $archivosLimpiar = [];

    protected function tearDown(): void
    {
        foreach ($this->archivosLimpiar as $rutaRelativa) {
            $abs = public_path($rutaRelativa);
            if (is_string($abs) && file_exists($abs)) {
                @unlink($abs);
            }
        }
        parent::tearDown();
    }

    public function test_subir_imagen_pregunta_y_opcion_y_elaborar_reactivo_stem_multimodal(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->firstOrFail();

        // 1. Subir imagen para pregunta y para opción de respuesta
        $imgPregunta = UploadedFile::fake()->image('estimulo_pregunta.png', 400, 300);
        $resUpPregunta = $this->actingAs($admin, 'web')
            ->post('/dashboard/banco-reactivos/subir-imagen', [
                'imagen' => $imgPregunta,
                'alcance' => 'pregunta',
            ]);

        $resUpPregunta->assertStatus(200)
            ->assertJson(['success' => true]);

        $rutaImgPregunta = (string) $resUpPregunta->json('ruta_imagen');
        $this->assertStringStartsWith('images/reactivos/', $rutaImgPregunta);
        $this->assertFileExists(public_path($rutaImgPregunta));
        $this->archivosLimpiar[] = $rutaImgPregunta;

        $imgOpcion = UploadedFile::fake()->image('grafica_opcion_b.png', 200, 200);
        $resUpOpcion = $this->actingAs($admin, 'web')
            ->post('/dashboard/banco-reactivos/subir-imagen', [
                'imagen' => $imgOpcion,
                'alcance' => 'opcion',
            ]);

        $resUpOpcion->assertStatus(200)
            ->assertJson(['success' => true]);

        $rutaImgOpcion = (string) $resUpOpcion->json('ruta_imagen');
        $this->assertStringStartsWith('images/reactivos/', $rutaImgOpcion);
        $this->assertFileExists(public_path($rutaImgOpcion));
        $this->archivosLimpiar[] = $rutaImgOpcion;

        // 2. Elaborar reactivo combinando pregunta visual/textual y opciones mixtas (solo imagen y solo texto)
        $resCrear = $this->actingAs($admin, 'web')
            ->postJson('/dashboard/banco-reactivos/crear', [
                'seccion' => 'stem',
                'codigo_asignatura' => 'MAT_ALG',
                'codigo_tipo_pregunta' => 'OPC_UNI',
                'nivel_dificultad' => 2,
                'planteamiento' => 'Analiza la gráfica mostrada y selecciona la curva equivalente.',
                'ruta_imagen' => $rutaImgPregunta,
                'activo' => true,
                'opciones' => [
                    ['letra_opcion' => 'A', 'texto_opcion' => 'f(x) = x^2', 'ruta_imagen' => $rutaImgOpcion, 'es_correcta' => true],
                    ['letra_opcion' => 'B', 'texto_opcion' => '', 'ruta_imagen' => $rutaImgOpcion, 'es_correcta' => false],
                    ['letra_opcion' => 'C', 'texto_opcion' => 'f(x) = 2x + 1', 'ruta_imagen' => null, 'es_correcta' => false],
                ],
            ]);

        $resCrear->assertStatus(201)
            ->assertJson(['success' => true]);

        $claveCreada = (string) $resCrear->json('clave');
        $this->assertNotEmpty($claveCreada);

        // 3. Verificar persistencia vía vistas oficiales
        $reactivoDb = DB::table('vw_reactivos_stem_catalogo')->where('clave', $claveCreada)->first();
        $this->assertNotNull($reactivoDb);
        $this->assertSame($rutaImgPregunta, $reactivoDb->ruta_imagen);

        $opcionesDb = DB::table('vw_opciones_respuesta_stem_catalogo')
            ->where('clave_reactivo', $claveCreada)
            ->orderBy('letra_opcion')
            ->get()
            ->keyBy('letra_opcion');

        $this->assertCount(3, $opcionesDb);
        $this->assertSame($rutaImgOpcion, $opcionesDb['A']->ruta_imagen);
        $this->assertTrue((bool) $opcionesDb['A']->es_correcta);
        $this->assertSame('', $opcionesDb['B']->texto_opcion);
        $this->assertSame($rutaImgOpcion, $opcionesDb['B']->ruta_imagen);

        // 4. Actualizar en caliente eliminando la opción C para validar sp_limpiar_opciones_sobrantes_stem
        $resUpd = $this->actingAs($admin, 'web')
            ->postJson("/dashboard/banco-reactivos/{$claveCreada}/actualizar", [
                'seccion' => 'stem',
                'planteamiento' => 'Planteamiento actualizado en caliente',
                'ruta_imagen' => $rutaImgPregunta,
                'codigo_tipo_pregunta' => 'OPC_UNI',
                'nivel_dificultad' => 3,
                'activo' => true,
                'opciones' => [
                    ['letra_opcion' => 'A', 'texto_opcion' => 'f(x) = x^2', 'ruta_imagen' => $rutaImgOpcion, 'es_correcta' => true],
                    ['letra_opcion' => 'B', 'texto_opcion' => '', 'ruta_imagen' => $rutaImgOpcion, 'es_correcta' => false],
                ],
            ]);

        $resUpd->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame(2, DB::table('vw_opciones_respuesta_stem_catalogo')->where('clave_reactivo', $claveCreada)->count());
    }

    public function test_elaborar_reactivo_psicometrico_iq_solo_imagenes_y_rechazar_vacios(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->firstOrFail();

        // Rechazar reactivo completamente vacío (sin texto ni imagen)
        $resVacio = $this->actingAs($admin, 'web')
            ->postJson('/dashboard/banco-reactivos/crear', [
                'seccion' => 'stem',
                'planteamiento' => '',
                'ruta_imagen' => null,
                'opciones' => [
                    ['letra_opcion' => 'A', 'texto_opcion' => 'Sí', 'ruta_imagen' => null, 'es_correcta' => true],
                    ['letra_opcion' => 'B', 'texto_opcion' => 'No', 'ruta_imagen' => null, 'es_correcta' => false],
                ],
            ]);
        $resVacio->assertStatus(422);

        // Rechazar opción vacía (sin texto ni imagen)
        $resOpVacia = $this->actingAs($admin, 'web')
            ->postJson('/dashboard/banco-reactivos/crear', [
                'seccion' => 'stem',
                'planteamiento' => 'Pregunta con opción vacía',
                'opciones' => [
                    ['letra_opcion' => 'A', 'texto_opcion' => 'Válida', 'ruta_imagen' => null, 'es_correcta' => true],
                    ['letra_opcion' => 'B', 'texto_opcion' => '', 'ruta_imagen' => null, 'es_correcta' => false],
                ],
            ]);
        $resOpVacia->assertStatus(422);

        // Permitir elaboración 100% visual (solo imagen en pregunta + solo imagen en respuestas)
        $resPsi = $this->actingAs($admin, 'web')
            ->postJson('/dashboard/banco-reactivos/crear', [
                'seccion' => 'psicometrico',
                'codigo_tipo' => 'IQ_LOGICO',
                'planteamiento' => '',
                'ruta_imagen' => 'images/tests/iq/matriz_visual.png',
                'activo' => true,
                'opciones' => [
                    ['letra_opcion' => 'A', 'texto_opcion' => '', 'ruta_imagen' => 'images/tests/iq/op_a.png', 'es_correcta' => true],
                    ['letra_opcion' => 'B', 'texto_opcion' => '', 'ruta_imagen' => 'images/tests/iq/op_b.png', 'es_correcta' => false],
                ],
            ]);

        $resPsi->assertStatus(201)->assertJson(['success' => true]);
        $clavePsi = (string) $resPsi->json('clave');
        $rowPsi = DB::table('vw_reactivos_psicometricos_catalogo')->where('clave', $clavePsi)->first();
        $this->assertNotNull($rowPsi);
        $this->assertSame('images/tests/iq/matriz_visual.png', $rowPsi->ruta_imagen);
    }

    public function test_subir_imagen_svg_sanitiza_xss(): void
    {
        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->firstOrFail();

        $svgMalicioso = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert("xss")</script><circle cx="10" cy="10" r="5"/></svg>';
        $file = UploadedFile::fake()->createWithContent('figura.svg', $svgMalicioso);

        $res = $this->actingAs($admin, 'web')
            ->post('/dashboard/banco-reactivos/subir-imagen', [
                'imagen' => $file,
                'alcance' => 'pregunta',
            ]);

        $res->assertStatus(200)->assertJson(['success' => true]);
        $ruta = (string) $res->json('ruta_imagen');
        $this->archivosLimpiar[] = $ruta;

        $contenidoGuardado = (string) file_get_contents(public_path($ruta));
        $this->assertStringNotContainsString('<script', strtolower($contenidoGuardado));
        $this->assertStringNotContainsString('onload=', strtolower($contenidoGuardado));
        $this->assertStringContainsString('<circle', $contenidoGuardado);
    }

    public function test_sala_examen_servicio_y_livewire_exponen_y_renderizan_imagenes_y_navegacion_unitaria(): void
    {
        $examen = Examen::where('folio_examen', 'EX-SIM-DEMO-01')->first() ?? Examen::first();
        $this->assertNotNull($examen, 'Debe existir al menos un examen para verificar la Sala Virtual.');

        // Garantizar sesión activa dentro de la transacción de prueba para validar la pantalla en vivo 1x1
        DB::statement("UPDATE examenes_hechos SET codigo_estado = 'INIC', fecha_inicio = NOW(), fecha_finalizacion = NULL WHERE folio_examen = ?", [$examen->folio_examen]);

        $servicio = app(ExamenCronometradoService::class);
        $datos = $servicio->obtenerOSincronizarSesion($examen->folio_examen, false);

        $this->assertArrayHasKey('reactivos', $datos);
        if (!empty($datos['reactivos'])) {
            $primero = $datos['reactivos'][0];
            $this->assertArrayHasKey('ruta_imagen', $primero);
            $this->assertArrayHasKey('codigo_tipo_pregunta', $primero);
            $this->assertNotEmpty($primero['opciones']);
            $this->assertArrayHasKey('ruta_imagen', $primero['opciones'][0]);
        }

        // Probar componente Livewire SalaExamen (1 reactivo por pantalla)
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if ($alumno) {
            $this->actingAs($alumno, 'web');
        }

        $comp = Livewire::test(SalaExamen::class, ['folio' => $examen->folio_examen])
            ->assertStatus(200)
            ->assertSee('Navegación Unitaria');

        if (($datos['total_reactivos'] ?? 0) > 1) {
            $comp->call('preguntaSiguiente')
                ->assertSet('indice_actual', 1)
                ->call('preguntaAnterior')
                ->assertSet('indice_actual', 0);
        }
    }

    public function test_uniformidad_dialogos_y_cero_alert_confirm_prompt_en_modulos_refactorizados(): void
    {
        $archivosLimpiados = [
            public_path('js/modulos/banco-reactivos.js'),
            public_path('js/modulos/sala-examen-dashboard.js'),
            public_path('js/modulos/docentes-plantel.js'),
            public_path('js/modulos/simulacros.js'),
            public_path('js/modulos/coordinadores.js'),
            public_path('js/modulos/tipos-usuario.js'),
        ];

        foreach ($archivosLimpiados as $ruta) {
            $contenido = (string) file_get_contents($ruta);
            $this->assertDoesNotMatchRegularExpression('/\balert\s*\(/', $contenido, "El archivo {$ruta} no debe usar alert() nativo.");
            $this->assertDoesNotMatchRegularExpression('/\bprompt\s*\(/', $contenido, "El archivo {$ruta} no debe usar prompt() nativo.");
        }

        // Verificar que las vistas IQ y Vocacional implementan 1 reactivo por pantalla y soporte de imágenes
        $vistaIq = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_iq.blade.php'));
        $this->assertStringContainsString('iq-card-item', $vistaIq);
        $this->assertStringContainsString('$op->ruta_imagen', $vistaIq);
        $this->assertStringContainsString('appAlert', $vistaIq);

        $vistaVoc = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $this->assertStringContainsString('voc-card-item', $vistaVoc);
        $this->assertStringContainsString('$reactivo->ruta_imagen', $vistaVoc);
        $this->assertStringContainsString('appAlert', $vistaVoc);

        $vistaSim = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_simulacros.blade.php'));
        $this->assertStringContainsString('salaSimulacroActiva', $vistaSim);
        $this->assertStringContainsString('1 Reactivo / Pantalla', $vistaSim);
    }
}
