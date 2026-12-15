<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ConvocatoriaPublicadaService;
use App\Services\ExamenCronometradoService;
use App\Services\GeneradorExamenesMasivoService;
use App\Services\PerfilInstitucionalService;
use App\Services\PerfilPsicometricoIntegralService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * PLA-153 Ola 4 — Suite Adversarial e Integridad Total (Reqs #1 .. #9 + Goldfish).
 *
 * Ataca activamente los 9 requisitos de PLA-153:
 * - Req #1: UI personal/rúbricas sin códigos BD, separación de ejes por facultad y reparto equitativo 1:1.
 * - Req #2 & #6: Congruencia Demo 18DCT0100F, cero "Preguntas de Práctica", cero [DEMO], cierre FASE0VAL.
 * - Req #3 & #7: Homogeneización modal .ri-modal-shell, contraste dark mode WCAG AA y /login congelado.
 * - Req #4: Contingencias multi-tipo, evidencias privadas, 3 estados, trigger atómico e historial.
 * - Req #5 & #9: Vocacional Demo (n=10>=10), cero falsos positivos en 0/3, radar 0-100 y carreras.
 * - Req #8: Cero mezcla de ejes en exámenes, SPs y simulacros.
 *
 * Garantiza limpieza total en tearDown().
 */
class Pla153AdversarialYIntegridadTotalTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $archivosPrivadosCreados = [];

    /** @var array<int, string> */
    private array $reprogramacionesCreadas = [];

    /** @var array<int, string> */
    private array $reactivosCreados = [];

    /** @var array<int, string> */
    private array $examenesCreados = [];

    /** @var array<int, string> */
    private array $inscripcionesCreadas = [];

    /** @var array<int, array<string, mixed>> */
    private array $ventanasSnapshot = [];

    /** @var array<string, string|null> */
    private array $examenesFechaSnapshot = [];

    /** @var array<string, mixed>|null */
    private ?array $snapshotDocente = null;

    /** @var int|null */
    private ?int $snapshotFase0Activa = null;

    private bool $ejecutoSaneamientoDemo = false;

    protected function tearDown(): void
    {
        try {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        } catch (\Throwable) {
        }

        $disk = Storage::disk('contingencias_privadas');

        // 1. Limpiar archivos físicos en disco privado contingencias_privadas
        try {
            foreach ($this->archivosPrivadosCreados as $rutaRel) {
                $limpia = ltrim(str_replace('\\', '/', $rutaRel), '/');
                if ($limpia !== '' && $disk->exists($limpia)) {
                    $disk->delete($limpia);
                }
                $abs = $disk->path($limpia);
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
        } catch (\Throwable) {
        }

        // 2. Limpiar reprogramaciones creadas y sus hijas (evidencias, tipos, ejes, historial)
        try {
            foreach ($this->reprogramacionesCreadas as $codReprog) {
                $evids = DB::table('reprogramacion_evidencia')
                    ->where('codigo_reprogramacion', $codReprog)
                    ->pluck('ruta_archivo_evidencia')
                    ->all();
                foreach ($evids as $rutaEv) {
                    $limpia = ltrim(str_replace('\\', '/', (string) $rutaEv), '/');
                    if ($limpia !== '' && $disk->exists($limpia)) {
                        $disk->delete($limpia);
                    }
                }
                $dirFolio = $disk->path($codReprog);
                if (is_dir($dirFolio)) {
                    @rmdir($dirFolio);
                }
                DB::table('historial_reprogramacion_ventana')->where('codigo_reprogramacion', $codReprog)->delete();
                DB::table('reprogramacion_evidencia')->where('codigo_reprogramacion', $codReprog)->delete();
                DB::table('reprogramacion_tipo_contingencia')->where('codigo_reprogramacion', $codReprog)->delete();
                DB::table('reprogramacion_eje_afectado')->where('codigo_reprogramacion', $codReprog)->delete();
                DB::table('reprogramacion_ventana')->where('codigo_reprogramacion', $codReprog)->delete();
            }
        } catch (\Throwable) {
        }

        // 3. Restaurar ventanas plantel_ventana_eje y fechas de examenes_hechos modificadas por trigger
        try {
            foreach ($this->ventanasSnapshot as $vSnap) {
                if (($vSnap['existia'] ?? false) === true) {
                    DB::table('plantel_ventana_eje')
                        ->where('codigo_convocatoria', $vSnap['codigo_convocatoria'])
                        ->where('clave_plantel', $vSnap['clave_plantel'])
                        ->where('codigo_eje', $vSnap['codigo_eje'])
                        ->update($vSnap['row']);
                } else {
                    DB::table('plantel_ventana_eje')
                        ->where('codigo_convocatoria', $vSnap['codigo_convocatoria'])
                        ->where('clave_plantel', $vSnap['clave_plantel'])
                        ->where('codigo_eje', $vSnap['codigo_eje'])
                        ->delete();
                }
            }

            foreach ($this->examenesFechaSnapshot as $folio => $fechaPrev) {
                DB::table('examenes_hechos')
                    ->where('folio_examen', $folio)
                    ->update(['fecha_programada' => $fechaPrev]);
            }
        } catch (\Throwable) {
        }

        // 4. Limpiar exámenes e inscripciones temporales creados en prueba
        try {
            foreach ($this->examenesCreados as $folioEx) {
                DB::table('respuestas_alumnos')->where('folio_examen', $folioEx)->delete();
                DB::table('examenes_reactivos')->where('folio_examen', $folioEx)->delete();
                DB::table('examenes_hechos')->where('folio_examen', $folioEx)->delete();
            }
            foreach ($this->inscripcionesCreadas as $folioIns) {
                if (str_contains($folioIns, '|')) {
                    [$fIns, $ejeIns] = explode('|', $folioIns, 2);
                    DB::table('inscripciones_ejes')
                        ->where('folio_inscripcion', $fIns)
                        ->where('codigo_eje', $ejeIns)
                        ->delete();
                    continue;
                }
                DB::table('inscripciones_ejes')->where('folio_inscripcion', $folioIns)->delete();
                DB::table('inscripciones')->where('folio_inscripcion', $folioIns)->delete();
            }
        } catch (\Throwable) {
        }

        // 5. Limpiar reactivos temporales creados en prueba
        try {
            foreach ($this->reactivosCreados as $claveRea) {
                DB::table('reactivo_asignacion_evaluador')->where('clave_reactivo', $claveRea)->delete();
                DB::table('auditoria_eventos_atomicos')->where('registro_id_afectado', $claveRea)->delete();
                DB::table('metricas_reactivos')->where('clave_reactivo', $claveRea)->delete();
                DB::table('imagenes_justificacion')->where('clave_reactivo', $claveRea)->delete();
                DB::table('opciones_respuesta')->where('clave_reactivo', $claveRea)->delete();
                DB::table('sandbox_registros_temporales')->where('clave_registro', $claveRea)->delete();
                DB::table('reactivos')->where('clave_reactivo', $claveRea)->delete();
            }
        } catch (\Throwable) {
        }

        // 6. Restaurar snapshot docente (si SP comprometió roles/ejes)
        try {
            if ($this->snapshotDocente !== null) {
                $snap = $this->snapshotDocente;
                $curp = $snap['curp'];
                DB::table('usuario_roles')->where('curp', $curp)->delete();
                foreach ($snap['roles'] as $rolRow) {
                    DB::table('usuario_roles')->insert($rolRow);
                }
                DB::table('usuario_ejes')->where('curp', $curp)->delete();
                foreach ($snap['ejes'] as $ejeRow) {
                    DB::table('usuario_ejes')->insert($ejeRow);
                }
                DB::table('cuentas_acceso')
                    ->where('curp', $curp)
                    ->update([
                        'codigo_rol' => $snap['cuenta_rol'],
                        'rol_activo' => $snap['cuenta_rol'],
                    ]);
            }
        } catch (\Throwable) {
        }

        // 7. Restaurar estado de FASE0VAL si se conmutó
        try {
            if ($this->snapshotFase0Activa !== null) {
                DB::table('fases_convocatoria')
                    ->where('codigo_convocatoria', 'CONV2027')
                    ->where('codigo_fase', 'FASE0VAL')
                    ->update(['activa' => $this->snapshotFase0Activa]);
            }
        } catch (\Throwable) {
        }

        // 8. Ejecutar saneamiento Demo y limpiar cachés antes de parent::tearDown()
        try {
            if ($this->ejecutoSaneamientoDemo) {
                DB::select('CALL sp_sanear_cuentas_demo()');
            }
            app(PerfilInstitucionalService::class)->invalidarCacheIdentidad();
            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            Cache::flush();
        } catch (\Throwable) {
        }

        parent::tearDown();
    }

    private function usuarioPorCurp(string $curp): User
    {
        return User::where('curp', $curp)->firstOrFail();
    }

    private function usuarioPorRol(string $codigoRol): User
    {
        $user = User::where('codigo_rol', $codigoRol)
            ->where('activo', 1)
            ->where('curp', 'not like', 'DEMO%')
            ->where('curp', 'not like', 'SBX%')
            ->first();

        if (! $user) {
            $user = User::where('codigo_rol', $codigoRol)->where('activo', 1)->firstOrFail();
        }

        return $user;
    }

    private function textoVisibleHtml(string $html): string
    {
        $sinScriptsNiEstilos = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html);
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($sinScriptsNiEstilos)));
    }

    // =========================================================================
    // REQ #1: PERSONAL SIN CÓDIGOS BD, SEPARACIÓN DE EJES Y REPARTO 1 A 1
    // =========================================================================
    public function test_req01_personal_sin_codigos_bd_separacion_ejes_y_reparto_equitativo(): void
    {
        $directorDemo = $this->usuarioPorCurp('DEMO010101HNNSDR02');
        $orientadorDemo = $this->usuarioPorCurp('DEMO010101HNNSOR07');
        $docenteDemo = $this->usuarioPorCurp('DEMO010101HNNSDO05');
        $evaluadorDemo = $this->usuarioPorCurp('DEMO010101HNNSEV04');
        $this->ejecutoSaneamientoDemo = true;

        // Snapshot preventivo de DO05
        $this->snapshotDocente = [
            'curp'       => $docenteDemo->curp,
            'cuenta_rol' => (string) $docenteDemo->codigo_rol,
            'roles'      => DB::table('usuario_roles')->where('curp', $docenteDemo->curp)->get()->map(static fn ($r): array => (array) $r)->all(),
            'ejes'       => DB::table('usuario_ejes')->where('curp', $docenteDemo->curp)->get()->map(static fn ($r): array => (array) $r)->all(),
        ];

        // 1. Cargar docentes-plantel como Director Demo y rubricas-dictamenes como Evaluador Demo: cero códigos BD visibles
        $this->actingAs($directorDemo, 'web');
        $htmlDocentes = (string) $this->get('/dashboard/modulo/docentes-plantel')->assertStatus(200)->getContent();
        $this->actingAs($evaluadorDemo, 'web');
        $htmlRubricas = (string) $this->get('/dashboard/modulo/rubricas-dictamenes')->assertStatus(200)->getContent();

        $codigosProhibidos = ['COORD_EMS', 'DOC_EVAL', 'DOC_EMS', 'DOC_ORIENT', 'DOC_ASESOR', 'CONV2027'];
        foreach ([$htmlDocentes => 'docentes-plantel', $htmlRubricas => 'rubricas-dictamenes'] as $html => $moduloNombre) {
            $visible = $this->textoVisibleHtml($html);
            foreach ($codigosProhibidos as $codigo) {
                $this->assertStringNotContainsString(
                    $codigo,
                    $visible,
                    "El módulo {$moduloNombre} expone el código interno visible '{$codigo}'."
                );
            }
            $this->assertDoesNotMatchRegularExpression(
                '/<[^>]*class="[^"]*\bfont-mono\b[^"]*"[^>]*>\s*(?:COORD_EMS|DOC_EVAL|DOC_EMS|DOC_ORIENT|DOC_ASESOR|CONV2027)\s*</i',
                $html,
                "El módulo {$moduloNombre} muestra un badge .font-mono con código crudo de BD."
            );
        }

        // 2. Intentar asignar ejes a usuario con solo DOC_ORIENT -> usuario_ejes queda vacío y Banco responde 403
        $this->postJson('/dashboard/planteles-ems/docentes/ejes', [
            'curp_objetivo' => $orientadorDemo->curp,
            'ejes'          => ['MAT', 'FIS'],
        ]);
        $ejesOrientador = DB::table('usuario_ejes')
            ->where('curp', $orientadorDemo->curp)
            ->where('activo', 1)
            ->count();
        $this->assertSame(0, $ejesOrientador, 'DOC_ORIENT nunca debe persistir asignaciones en usuario_ejes.');

        $this->actingAs($orientadorDemo, 'web');
        $this->getJson('/dashboard/banco-reactivos/listar?seccion=stem')->assertStatus(403);
        $this->postJson('/dashboard/banco-reactivos/crear', [
            'seccion'           => 'stem',
            'codigo_asignatura' => 'MAT_ALG',
            'planteamiento'     => 'Intento ilegal desde Orientador.',
            'opciones'          => [
                ['letra_opcion' => 'A', 'texto_opcion' => '1', 'es_correcta' => true],
                ['letra_opcion' => 'B', 'texto_opcion' => '2', 'es_correcta' => false],
            ],
        ])->assertStatus(403);

        // 3. Intentar asignar ejes a usuario con solo DOC_ASESOR -> usuario_ejes queda vacío y Banco responde 403
        $this->actingAs($directorDemo, 'web');
        $this->postJson('/dashboard/planteles-ems/docentes/editar', [
            'curp_objetivo'   => $docenteDemo->curp,
            'nombre'          => 'RICARDO',
            'primer_apellido' => 'MENDOZA',
            'correo_acceso'   => (string) $docenteDemo->correo_acceso,
            'roles'           => ['DOC_ASESOR'],
            'ejes'            => ['MAT', 'QUI'],
        ])->assertStatus(200);

        $this->assertSame(
            0,
            DB::table('usuario_ejes')->where('curp', $docenteDemo->curp)->where('activo', 1)->count(),
            'Un usuario con solo DOC_ASESOR debe quedar sin filas activas en usuario_ejes.'
        );

        $docenteAsesor = $docenteDemo->fresh();
        $this->actingAs($docenteAsesor, 'web');
        $this->getJson('/dashboard/banco-reactivos/listar?seccion=stem')->assertStatus(403);
        $this->postJson('/dashboard/banco-reactivos/crear', [
            'seccion'           => 'stem',
            'codigo_asignatura' => 'MAT_ALG',
            'planteamiento'     => 'Intento ilegal desde Asesor STEM.',
            'opciones'          => [
                ['letra_opcion' => 'A', 'texto_opcion' => '1', 'es_correcta' => true],
                ['letra_opcion' => 'B', 'texto_opcion' => '2', 'es_correcta' => false],
            ],
        ])->assertStatus(403);

        // 4. Usuario dual ['DOC_EVAL', 'DOC_ASESOR'] SÍ conserva ejes y solo ve/evalúa sus ejes asignados
        $this->actingAs($directorDemo, 'web');
        $this->postJson('/dashboard/planteles-ems/docentes/editar', [
            'curp_objetivo'   => $docenteDemo->curp,
            'nombre'          => 'RICARDO',
            'primer_apellido' => 'MENDOZA',
            'correo_acceso'   => (string) $docenteDemo->correo_acceso,
            'roles'           => ['DOC_EVAL', 'DOC_ASESOR'],
            'ejes'            => ['MAT'],
        ])->assertStatus(200);

        $ejesDual = DB::table('usuario_ejes')
            ->where('curp', $docenteDemo->curp)
            ->where('activo', 1)
            ->pluck('codigo_eje')
            ->all();
        $this->assertSame(['MAT'], $ejesDual, 'Cuenta dual DOC_EVAL+DOC_ASESOR debe conservar eje MAT.');

        $docenteDual = $docenteDemo->fresh();
        $this->actingAs($docenteDual, 'web');
        $respBancoDual = $this->getJson('/dashboard/banco-reactivos/listar?seccion=stem')->assertStatus(200);
        $reactivosDual = $respBancoDual->json('reactivos') ?? [];
        $this->assertNotEmpty($reactivosDual);
        foreach ($reactivosDual as $rItem) {
            $this->assertSame('MAT', strtoupper((string) ($rItem['codigo_eje'] ?? '')), 'Evaluador dual solo debe ver reactivos de su eje asignado MAT.');
        }

        // Intentar crear reactivo fuera de su eje asignado (FIS) -> 403
        $this->postJson('/dashboard/banco-reactivos/crear', [
            'seccion'           => 'stem',
            'codigo_asignatura' => 'FIS_CIN',
            'planteamiento'     => 'Intento de crear reactivo de Física sin eje asignado.',
            'opciones'          => [
                ['letra_opcion' => 'A', 'texto_opcion' => '10 N', 'es_correcta' => true],
                ['letra_opcion' => 'B', 'texto_opcion' => '20 N', 'es_correcta' => false],
            ],
        ])->assertStatus(403);

        // 5. Reparto equitativo 1:1 en eje MAT (con 2 evaluadores: EV04 y DO05 dual, y reactivos REVI no propios)
        // Creamos 3 reactivos REVI de MAT cuyo autor es DO06 (distinto de EV04 y DO05) para probar 1:1 exacto + no autoasignación
        $this->actingAs($directorDemo, 'web');
        $clavesReviExtra = [];
        for ($i = 1; $i <= 3; $i++) {
            $claveTmp = 'REASBX-TST-' . $i . '-' . substr((string) time(), -4);
            DB::statement('CALL sp_crear_reactivo_stem(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $claveTmp,
                'MAT_ALG',
                'DEMO010101HNNSDO06',
                '18DCT0100F',
                'UEMSTIS',
                "Reactivo de prueba distribución equitativa #{$i}",
                null,
                'Justificación prueba reparto',
                2,
                'OPC_UNI',
                'REVI',
            ]);
            $this->reactivosCreados[] = $claveTmp;
            $clavesReviExtra[] = $claveTmp;
        }

        // Además crear un reactivo REVI cuyo autor sea DO05 para confirmar que NUNCA se auto-asigna a DO05
        $claveAutoPropia = 'REASBX-AUT-' . substr((string) time(), -5);
        DB::statement('CALL sp_crear_reactivo_stem(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $claveAutoPropia,
            'MAT_ALG',
            $docenteDemo->curp,
            '18DCT0100F',
            'UEMSTIS',
            'Reactivo propio de DO05 para validar cero auto-asignación.',
            null,
            'Control anti auto-asignación',
            2,
            'OPC_UNI',
            'REVI',
        ]);
        $this->reactivosCreados[] = $claveAutoPropia;

        $respDist = $this->postJson('/dashboard/banco-reactivos/distribuir-equitativamente', [
            'codigo_eje' => 'MAT',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $resumenDist = $respDist->json('resumen');
        $this->assertGreaterThanOrEqual(4, (int) ($resumenDist['asignados_nuevos'] ?? 0));
        $this->assertLessThanOrEqual(1, (int) ($resumenDist['diferencia_maxima'] ?? 99), 'El reparto 1:1 debe cumplir max - min <= 1.');

        // Verificar en BD: cero auto-asignación (curp_evaluador <> curp_autor)
        $asigPropia = DB::table('vw_reactivo_asignaciones_evaluador')
            ->where('clave_reactivo', $claveAutoPropia)
            ->first();
        $this->assertNotNull($asigPropia);
        $this->assertNotSame(
            $docenteDemo->curp,
            (string) $asigPropia->curp_evaluador,
            'Un reactivo jamás debe asignarse a su propio autor.'
        );
        $this->assertSame($evaluadorDemo->curp, (string) $asigPropia->curp_evaluador);

        // Relajación controlada Sandbox: EV04 (18DCT0100F) revisa y aprueba READEM26 (18DCT0100F, autor DO05)
        // Primero garantizar asignación de READEM26 (debería haber quedado asignado en MAT)
        $asigReadem26 = DB::table('vw_reactivo_asignaciones_evaluador')
            ->where('clave_reactivo', 'READEM26')
            ->first();
        $this->assertNotNull($asigReadem26, 'READEM26 en estado REVI debe recibir asignación en reparto de MAT.');
        $this->assertNotSame('DEMO010101HNNSDO05', (string) $asigReadem26->curp_evaluador);

        $this->actingAs($evaluadorDemo, 'web');
        $this->postJson('/dashboard/banco-reactivos/READEM26/transicionar-estado', [
            'nuevo_estado' => 'APRO',
        ])->assertStatus(200)->assertJson(['success' => true, 'codigo_estado' => 'APRO']);

        // Confirmar cierre de asignación pendiente al aprobar (codigo_estado_revision = APROBADO, fecha_resolucion != null, 0 en ASIGNADO/EN_REVISION)
        $pendientesTrasApro = DB::table('reactivo_asignacion_evaluador')
            ->where('clave_reactivo', 'READEM26')
            ->where('vigente', 1)
            ->whereIn('codigo_estado_revision', ['ASIGNADO', 'EN_REVISION'])
            ->count();
        $this->assertSame(0, $pendientesTrasApro, 'Al aprobar READEM26 no debe quedar ninguna asignación pendiente (ASIGNADO/EN_REVISION).');

        $histAprobado = DB::table('vw_reactivo_asignaciones_evaluador_historial')
            ->where('clave_reactivo', 'READEM26')
            ->orderByDesc('fecha_resolucion')
            ->first();
        $this->assertNotNull($histAprobado);
        $this->assertSame('APROBADO', (string) $histAprobado->codigo_estado_revision);
        $this->assertNotNull($histAprobado->fecha_resolucion);
    }

    // =========================================================================
    // REQ #2 & #6: CONGRUENCIA TOTAL DEMO 18DCT0100F + FASE0VAL AUTOMÁTICO
    // =========================================================================
    public function test_req02_y_req06_congruencia_demo_sin_practica_y_cierre_fase0val(): void
    {
        $directorDemo = $this->usuarioPorCurp('DEMO010101HNNSDR02');
        $this->actingAs($directorDemo, 'web');

        // 1. Congruencia total en /admin/stats
        $stats = $this->getJson('/admin/stats')->assertStatus(200)->json();
        $this->assertSame(11, (int) ($stats['alumnos'] ?? -1));
        $this->assertSame(1, (int) ($stats['evaluadores'] ?? -1));
        $this->assertSame(1, (int) ($stats['coordinadores'] ?? -1));
        $this->assertSame(5, (int) ($stats['finalizados'] ?? -1));
        $this->assertSame(25, (int) ($stats['reactivos'] ?? -1));

        // 2. Dashboard, Estado Situacional, Docentes, Estudiantes y Banco
        $htmlDash = (string) $this->get('/dashboard/modulo/dashboard')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('Preguntas de Práctica', $htmlDash);
        $this->assertStringContainsString('Banco de Reactivos', (string) file_get_contents(resource_path('views/partials/dashboard-sidebar.blade.php')));
        $this->assertStringNotContainsString('Preguntas de Práctica', (string) file_get_contents(resource_path('views/partials/dashboard-sidebar.blade.php')));

        $htmlSituacional = (string) $this->get('/dashboard/modulo/estado-situacional')->assertStatus(200)->getContent();
        $this->assertStringContainsString('11', $htmlSituacional);

        $htmlDocentes = (string) $this->get('/dashboard/modulo/docentes-plantel')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('DOCD850101HNNXXX01', $htmlDocentes, 'No deben filtrarse docentes no-demo en 18DCT0100F.');

        $htmlEstudiantes = (string) $this->get('/dashboard/modulo/estudiantes')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('TEST060515HNLRNS88', $htmlEstudiantes, 'No deben filtrarse registros obsoletos TEST* en estudiantes Demo.');
        $this->assertStringNotContainsString('INS-DEMO-2026-01', $htmlEstudiantes, 'No deben filtrarse inscripciones obsoletas CONV-2026.');

        // 3. Banco STEM: 25 APRO, 0 [DEMO] en READEM*/IQDEM*/VOCDEM*
        $bancoStem = $this->getJson('/dashboard/banco-reactivos/listar?seccion=stem')->assertStatus(200)->json();
        $reactivosStem = collect($bancoStem['reactivos'] ?? []);
        $aproCount = $reactivosStem->where('codigo_estado', 'APRO')->count();
        $this->assertSame(25, $aproCount, 'El banco STEM Demo debe tener exactamente 25 reactivos APRO.');

        $prefijosDemoEnBd = DB::table('reactivos')
            ->where('clave_reactivo', 'like', 'READEM%')
            ->where('planteamiento', 'like', '%[DEMO]%')
            ->count();
        $prefijosPsiDemoEnBd = DB::table('reactivos_psicometricos')
            ->where(function ($q): void {
                $q->where('clave_reactivo_psi', 'like', 'IQDEM%')
                    ->orWhere('clave_reactivo_psi', 'like', 'VOCDEM%');
            })
            ->where('planteamiento', 'like', '%[DEMO]%')
            ->count();
        $this->assertSame(0, $prefijosDemoEnBd, 'READEM* no debe contener el prefijo literal [DEMO].');
        $this->assertSame(0, $prefijosPsiDemoEnBd, 'IQDEM*/VOCDEM* no deben contener el prefijo literal [DEMO].');

        // 4. FASE0VAL presente en CONV2027 con es_fase_examen = 0
        $fase0 = DB::table('vw_fases_convocatoria')
            ->where('codigo_convocatoria', 'CONV2027')
            ->where('codigo_fase', 'FASE0VAL')
            ->first();
        $this->assertNotNull($fase0, 'FASE0VAL debe existir en CONV2027.');
        $this->assertSame(0, (int) ($fase0->es_fase_examen ?? 1));
        $this->snapshotFase0Activa = (int) ($fase0->activa ?? 1);

        // 5. Probar cierre FASE0VAL 1 -> 0 vía conmutarFase (como SUPER_ADMIN) y verificar exclusión en producción + reporte no bloqueante
        $superAdmin = $this->usuarioPorRol('SUPER_ADMIN');
        $this->actingAs($superAdmin, 'web');

        // Asegurar FASE0VAL = 1 antes del disparo para verificar transición 1 -> 0
        DB::table('fases_convocatoria')
            ->where('codigo_convocatoria', 'CONV2027')
            ->where('codigo_fase', 'FASE0VAL')
            ->update(['activa' => 1]);

        $foliosAntesProd = DB::table('examenes_hechos')->pluck('folio_examen')->all();

        $respConmutar = $this->postJson('/institucional/convocatoria/fases/conmutar', [
            'codigo_convocatoria' => 'CONV2027',
            'codigo_fase'         => 'FASE0VAL',
            'activa'              => false,
        ])->assertStatus(200)->assertJson(['success' => true, 'activa' => false]);

        $this->assertArrayHasKey('examenes_generados', $respConmutar->json());
        $this->assertArrayHasKey('pendientes_por_deficit', $respConmutar->json());

        $foliosDespuesProd = DB::table('examenes_hechos')->pluck('folio_examen')->all();
        $nuevosFoliosProd = array_values(array_diff($foliosDespuesProd, $foliosAntesProd));
        foreach ($nuevosFoliosProd as $fNuevo) {
            $this->examenesCreados[] = $fNuevo;
            $exRow = DB::table('examenes_hechos')->where('folio_examen', $fNuevo)->first();
            $this->assertNotNull($exRow);
            $esSbx = str_starts_with((string) $exRow->curp, 'DEMO') || str_starts_with((string) $exRow->curp, 'SBX');
            $this->assertFalse($esSbx, 'conmutarFase en producción no debe mezclar ni generar exámenes Sandbox.');

            // Verificar exclusión estricta por plantel en producción
            $crucesMismoPlantel = DB::table('examenes_reactivos as er')
                ->join('reactivos as r', 'er.clave_reactivo', '=', 'r.clave_reactivo')
                ->where('er.folio_examen', $fNuevo)
                ->where('r.clave_plantel_autor', $exRow->clave_plantel)
                ->count();
            $this->assertSame(0, $crucesMismoPlantel, "En producción el examen {$fNuevo} no puede tener reactivos del mismo plantel {$exRow->clave_plantel}.");
        }

        // 6. Probar generación masiva en Sandbox (excepción controlada de exclusión + reporte no bloqueante ante déficit)
        $this->ejecutoSaneamientoDemo = true;
        $exProgDemo = DB::table('examenes_hechos')
            ->where('curp', 'DEMO010101HNNSAL01')
            ->where('codigo_convocatoria', 'CONV2027')
            ->where('codigo_estado', 'PROG')
            ->first();
        $this->assertNotNull($exProgDemo, 'AL01 debe tener un examen PROG base para probar regeneración Sandbox.');

        $folioInsDemo01 = (string) $exProgDemo->folio_inscripcion;
        $ejeDemo01 = (string) $exProgDemo->codigo_eje;
        DB::table('examenes_reactivos')->where('folio_examen', $exProgDemo->folio_examen)->delete();
        DB::table('examenes_hechos')->where('folio_examen', $exProgDemo->folio_examen)->delete();

        // Quitar APRO temporalmente a FIS (READEM06..10) antes del disparo para probar reporte no bloqueante de déficit junto con regeneración exitosa de MAT
        DB::table('reactivos')
            ->whereIn('clave_reactivo', ['READEM06', 'READEM07', 'READEM08', 'READEM09', 'READEM10'])
            ->update(['codigo_estado' => 'BORR']);

        $this->actingAs($directorDemo, 'web');
        $respGenSbx = $this->postJson('/dashboard/fases/generar-examenes-pendientes', [
            'codigo_convocatoria' => 'CONV2027',
        ])->assertStatus(200)->assertJson(['success' => true, 'sandbox_isolated' => true]);

        $this->assertGreaterThanOrEqual(1, (int) $respGenSbx->json('examenes_generados'));
        $this->assertNotEmpty($respGenSbx->json('pendientes_por_deficit'), 'Debe reportar déficit estructurado no bloqueante cuando FIS carece de banco APRO.');
        $foliosGenSbx = $respGenSbx->json('reporte.folios_generados') ?? [];
        foreach ($foliosGenSbx as $fg) {
            $this->examenesCreados[] = (string) $fg;
        }

        $examenGeneradoSbx = DB::table('examenes_hechos')
            ->where('folio_inscripcion', $folioInsDemo01)
            ->where('codigo_eje', $ejeDemo01)
            ->first();
        $this->assertNotNull($examenGeneradoSbx, 'GeneradorExamenesMasivoService debe generar el examen faltante en Sandbox.');

        // Confirmar excepción Sandbox: recibe reactivos READEM* de 18DCT0100F estrictamente del eje correspondiente
        $reactivosSbx = DB::table('examenes_reactivos as er')
            ->join('reactivos as r', 'er.clave_reactivo', '=', 'r.clave_reactivo')
            ->join('asignaturas as a', 'r.codigo_asignatura', '=', 'a.codigo_asignatura')
            ->where('er.folio_examen', $examenGeneradoSbx->folio_examen)
            ->get(['r.clave_reactivo', 'r.clave_plantel_autor', 'a.codigo_eje']);
        $this->assertNotEmpty($reactivosSbx);
        foreach ($reactivosSbx as $rs) {
            $this->assertSame(strtoupper($ejeDemo01), strtoupper((string) $rs->codigo_eje));
            $this->assertSame('18DCT0100F', (string) $rs->clave_plantel_autor);
        }
    }

    // =========================================================================
    // REQ #3 & #7: MODALES .ri-modal-shell + DARK MODE WCAG AA + /login CONGELADO
    // =========================================================================
    public function test_req03_y_req07_homogeneizacion_modales_darkmode_y_login_congelado(): void
    {
        $vistasIntervenidas = [
            'dashboard/modulos/seccion_reprogramaciones_y_ventanas.blade.php',
            'dashboard/modulos/seccion_fases_convocatoria.blade.php',
            'dashboard/modulos/seccion_usuarios_gestion.blade.php',
            'dashboard/modulos/seccion_tipos_usuario.blade.php',
            'dashboard/modulos/seccion_plantillas_documentos.blade.php',
            'dashboard/modulos/seccion_alumnos.blade.php',
            'dashboard/modulos/seccion_directorio_ems.blade.php',
            'dashboard/modulos/seccion_rubricas_dictamenes.blade.php',
            'dashboard/modulos/seccion_mision_instinto.blade.php',
            'dashboard/modulos/seccion_firmas_oficiales.blade.php',
            'dashboard/evaluador.blade.php',
            'dashboard/modulos/seccion_aplicacion_fase1.blade.php',
            'dashboard/modulos/seccion_departamentos_itnn.blade.php',
            'dashboard/perfil_institucional/formulario.blade.php',
        ];

        foreach ($vistasIntervenidas as $relPath) {
            $fullPath = resource_path('views/' . $relPath);
            $this->assertFileExists($fullPath);
            $contenido = (string) file_get_contents($fullPath);

            $this->assertStringContainsString('ri-modal-shell', $contenido, "Falta .ri-modal-shell en {$relPath}.");
            $this->assertStringContainsString('ri-modal-header', $contenido, "Falta .ri-modal-header en {$relPath}.");
            $this->assertStringContainsString('ri-modal-close', $contenido, "Falta .ri-modal-close en {$relPath}.");

            // Cero degradados oscuros en encabezados modales
            $this->assertDoesNotMatchRegularExpression(
                '/ri-modal-header[^"\']*bg-gradient|ri-modal-header[^"\']*from-(?:slate-9|teal-7|#0|#1)/i',
                $contenido,
                "Se detectó degradado oscuro en .ri-modal-header de {$relPath}."
            );

            // Cero HEX prohibidos o fuentes retiradas
            $this->assertDoesNotMatchRegularExpression(
                '/#(?:142340|0a1122|0b132b|1b396a|0284c7|059669|d97706|14b8a6|fbbf24|162e60)\b/i',
                $contenido,
                "HEX heredado prohibido detectado en {$relPath}."
            );
            $this->assertDoesNotMatchRegularExpression(
                '/Plus\s+Jakarta\s+Sans/i',
                $contenido,
                "Fuente retirada detectada en {$relPath}."
            );
        }

        // Evaluador sin columna legacy Contraseña ni inline onclick/style
        $evaluadorHtml = (string) file_get_contents(resource_path('views/dashboard/evaluador.blade.php'));
        $this->assertDoesNotMatchRegularExpression('/<th[^>]*>\s*Contraseña\s*<\/th>/iu', $evaluadorHtml);
        $this->assertStringNotContainsString('onclick=', $evaluadorHtml);

        // Tokens CSS y Bundle compilado: html.dark + [data-theme="dark"] + tokens WCAG AA + cero .hidden !important
        $tokensCss = (string) file_get_contents(resource_path('css/tokens.css'));
        $appCss = (string) file_get_contents(resource_path('css/app.css'));
        $themePublicCss = (string) file_get_contents(public_path('css/theme-default.css'));

        foreach (['html.dark', '[data-theme="dark"]', '--ri-primary-ink', '--ri-accent-ink', '--ri-danger-ink', '--ri-icon-muted', '--ri-icon-strong'] as $token) {
            $this->assertStringContainsString($token, $tokensCss, "tokens.css debe exponer {$token}.");
            $this->assertStringContainsString($token, $themePublicCss, "public/css/theme-default.css debe exponer {$token}.");
        }
        $this->assertStringContainsString('[data-theme="dark"]', $appCss);

        $this->assertDoesNotMatchRegularExpression(
            '/\.hidden\s*,\s*\[hidden\][^{]*\{[^}]*display\s*:\s*none\s*!important/is',
            $themePublicCss,
            'theme-default.css no debe emitir .hidden, [hidden] { display: none !important }.'
        );

        // /login congelado e intacto
        $loginBlade = (string) file_get_contents(resource_path('views/auth/login_plataforma.blade.php'));
        $this->assertStringContainsString('data-force-light="1"', $loginBlade);
        $this->get('/login')->assertStatus(200)->assertSee('data-force-light="1"', false);
    }

    // =========================================================================
    // REQ #4: CONTINGENCIAS MULTI-TIPO, EVIDENCIAS PRIVADAS, 3 ESTADOS Y TRIGGER
    // =========================================================================
    public function test_req04_contingencias_multitipo_evidencias_3_estados_trigger_e_historial(): void
    {
        $directorDemo = $this->usuarioPorCurp('DEMO010101HNNSDR02');
        $this->actingAs($directorDemo, 'web');
        $this->ejecutoSaneamientoDemo = true;

        // 1. Rechazar archivo falso (.exe / texto disfrazado de .pdf) -> 422
        $fakePdf = UploadedFile::fake()->createWithContent('oficio_falso.pdf', "MZ\x90\x00ESTE_NO_ES_PDF_ES_EJECUTABLE");
        $this->post('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'          => '18DCT0100F',
            'tipos_contingencia'     => ['FALLA_ELECTRICA', 'FALLA_INTERNET'],
            'ejes'                   => ['MAT'],
            'codigo_fase'            => 'FASE1LOC',
            'fecha_incidencia'       => '2027-05-10 09:00:00',
            'fecha_propuesta_inicio' => '2027-05-15 09:00:00',
            'fecha_propuesta_fin'    => '2027-05-17 09:00:00',
            'motivo_solicitud'       => 'Intento de carga con firma mágica inválida en PDF.',
            'desglose_afectacion'    => 'Afectación de prueba con archivo falso.',
            'evidencias'             => [$fakePdf],
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // 2. Enviar multipart/form-data válido con 2+ tipos, eje MAT, fechas, desglose y PDF válido -> 201
        $validPdf = UploadedFile::fake()->createWithContent(
            'oficio_cfe_contingencia.pdf',
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF"
        );

        $respSolicitar = $this->post('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'          => '18DCT0100F',
            'tipos_contingencia'     => ['FALLA_ELECTRICA', 'FALLA_INTERNET'],
            'ejes'                   => ['MAT'],
            'codigo_fase'            => 'FASE1LOC',
            'fecha_incidencia'       => '2027-05-10 09:00:00',
            'fecha_propuesta_inicio' => '2027-05-15 09:00:00',
            'fecha_propuesta_fin'    => '2027-05-17 09:00:00',
            'motivo_solicitud'       => 'Corte prolongado de energía eléctrica e internet en laboratorio.',
            'desglose_afectacion'    => 'Se interrumpió el suministro eléctrico en edificio A durante 4 horas.',
            'evidencias'             => [$validPdf],
        ], ['Accept' => 'application/json']);

        $respSolicitar->assertStatus(201)->assertJson(['success' => true]);
        $folioDemo = (string) $respSolicitar->json('codigo_reprogramacion');
        $this->assertNotSame('', $folioDemo);
        $this->reprogramacionesCreadas[] = $folioDemo;

        $evidenciaDemo = DB::table('vw_reprogramacion_evidencias')
            ->where('codigo_reprogramacion', $folioDemo)
            ->first();
        $this->assertNotNull($evidenciaDemo, 'La evidencia PDF válida debe registrarse en reprogramacion_evidencia.');
        $this->archivosPrivadosCreados[] = (string) $evidenciaDemo->ruta_archivo_evidencia;

        $tiposGuardados = DB::table('vw_reprogramacion_tipos')
            ->where('codigo_reprogramacion', $folioDemo)
            ->pluck('codigo_tipo_contingencia')
            ->all();
        $this->assertCount(2, $tiposGuardados);
        $this->assertContains('FALLA_ELECTRICA', $tiposGuardados);
        $this->assertContains('FALLA_INTERNET', $tiposGuardados);

        // 3. Descarga autorizada por propietario (200, nosniff, attachment, CSP: default-src 'none'; sandbox)
        $respDl = $this->get('/dashboard/contingencias/evidencia/' . $evidenciaDemo->codigo_evidencia);
        $respDl->assertStatus(200);
        $this->assertSame('nosniff', strtolower((string) $respDl->headers->get('X-Content-Type-Options')));
        $this->assertStringContainsString('attachment', strtolower((string) $respDl->headers->get('Content-Disposition')));
        $this->assertSame("default-src 'none'; sandbox", (string) $respDl->headers->get('Content-Security-Policy'));

        // 4. Bloqueo IDOR 403 sobre evidencia e historial (rol no directivo + director de otro plantel)
        $orientadorDemo = $this->usuarioPorCurp('DEMO010101HNNSOR07');
        $this->actingAs($orientadorDemo, 'web');
        $this->getJson('/dashboard/contingencias/evidencia/' . $evidenciaDemo->codigo_evidencia)->assertStatus(403);
        $this->getJson('/dashboard/contingencias/' . $folioDemo . '/historial')->assertStatus(403);

        // Director de otro plantel (plantel distinto a 18DCT0100F) intentando acceder a evidencia/historial de 18DCT0100F -> 403
        $curpIdor = 'TSTI800101HNNIDR01';
        $plantelAjeno = (string) (DB::table('vw_planteles_busqueda_completa')
            ->where('clave_plantel', '<>', '18DCT0100F')
            ->where('clave_plantel', '<>', '18ETC0010X')
            ->value('clave_plantel') ?? '18DCT0157G');
        DB::table('personas')->insertOrIgnore([
            'curp'             => $curpIdor,
            'nombre'           => 'DIRECTOR',
            'primer_apellido'  => 'IDOR',
            'segundo_apellido' => 'PRUEBA',
            'codigo_genero'    => 'M',
            'fecha_nacimiento' => '1980-01-01',
        ]);
        DB::table('cuentas_acceso')->insertOrIgnore([
            'curp'            => $curpIdor,
            'codigo_rol'      => 'DIR_EMS',
            'rol_activo'      => 'DIR_EMS',
            'correo_acceso'   => 'director.idor.test@itnn.edu.mx',
            'contrasena_hash' => bcrypt('Temporal123!'),
            'activo'          => 1,
        ]);
        DB::table('usuario_roles')->insertOrIgnore([
            'curp'         => $curpIdor,
            'codigo_rol'   => 'DIR_EMS',
            'es_principal' => 1,
            'activo'       => 1,
        ]);
        DB::table('usuario_planteles')->insertOrIgnore([
            'curp'          => $curpIdor,
            'clave_plantel' => $plantelAjeno,
            'es_principal'  => 1,
            'activo'        => 1,
        ]);

        $otroDirector = $this->usuarioPorCurp($curpIdor);
        $this->actingAs($otroDirector, 'web');
        $this->getJson('/dashboard/contingencias/evidencia/' . $evidenciaDemo->codigo_evidencia)->assertStatus(403);
        $this->getJson('/dashboard/contingencias/' . $folioDemo . '/historial')->assertStatus(403);

        // 5. Ciclo de 3 estados (SOLICITADA -> EN_REVISION -> APROBADA + rechazo 409) y Trigger atómico en MariaDB
        $examenRealProg = DB::table('examenes_hechos')
            ->where('codigo_convocatoria', 'CONV2027')
            ->where('codigo_estado', 'PROG')
            ->where('curp', 'not like', 'DEMO%')
            ->where('curp', 'not like', 'SBX%')
            ->where('clave_plantel', '<>', '18DCT0100F')
            ->first();

        $convObjetivo = 'CONV2027';
        $plantelObjetivo = $examenRealProg ? (string) $examenRealProg->clave_plantel : '18ETC0010X';
        $ejeObjetivo = $examenRealProg ? (string) $examenRealProg->codigo_eje : 'MAT';

        if (! $examenRealProg) {
            // Crear un examen PROG temporal en CONV2027 para comprobar actualización atómica de examenes_hechos por el trigger
            $insReal = DB::table('inscripciones')
                ->where('codigo_convocatoria', $convObjetivo)
                ->where('curp_alumno', 'not like', 'DEMO%')
                ->where('curp_alumno', 'not like', 'SBX%')
                ->where('clave_plantel', '<>', '18DCT0100F')
                ->orderByDesc('fecha_inscripcion')
                ->first(['folio_inscripcion', 'curp_alumno', 'clave_plantel']);
            if ($insReal) {
                $plantelObjetivo = (string) $insReal->clave_plantel;
                DB::table('plantel_oferta_ejes')->insertOrIgnore([
                    'clave_plantel'       => $plantelObjetivo,
                    'codigo_eje'          => $ejeObjetivo,
                    'codigo_convocatoria' => $convObjetivo,
                ]);
                DB::table('alumno_elegibilidad_eje')->insertOrIgnore([
                    'curp'                => $insReal->curp_alumno,
                    'codigo_eje'          => $ejeObjetivo,
                    'codigo_convocatoria' => $convObjetivo,
                ]);
                $folioExTmpReal = 'EX-TST-TRG-' . substr((string) time(), -6);
                DB::table('examenes_hechos')->insert([
                    'folio_examen'        => $folioExTmpReal,
                    'folio_inscripcion'   => $insReal->folio_inscripcion,
                    'codigo_convocatoria' => $convObjetivo,
                    'curp'                => $insReal->curp_alumno,
                    'clave_plantel'       => $plantelObjetivo,
                    'codigo_eje'          => $ejeObjetivo,
                    'codigo_estado'       => 'PROG',
                    'duracion_minutos'    => 90,
                    'fecha_programada'    => '2027-05-10 08:00:00',
                ]);
                $this->examenesCreados[] = $folioExTmpReal;
            }
        }

        $subAcad = $this->usuarioPorRol('SUB_ACAD');
        $this->actingAs($subAcad, 'web');

        // Snapshot ventana previa y examenes_hechos PROG previos del plantel/eje
        $ventanaPrevia = DB::table('plantel_ventana_eje')
            ->where('codigo_convocatoria', $convObjetivo)
            ->where('clave_plantel', $plantelObjetivo)
            ->where('codigo_eje', $ejeObjetivo)
            ->first();
        $this->ventanasSnapshot[] = [
            'existia'             => $ventanaPrevia !== null,
            'codigo_convocatoria' => $convObjetivo,
            'clave_plantel'       => $plantelObjetivo,
            'codigo_eje'          => $ejeObjetivo,
            'row'                 => $ventanaPrevia ? (array) $ventanaPrevia : [],
        ];

        $examenesPlantelObjetivo = DB::table('examenes_hechos')
            ->where('codigo_convocatoria', $convObjetivo)
            ->where('clave_plantel', $plantelObjetivo)
            ->where('codigo_eje', $ejeObjetivo)
            ->where('codigo_estado', 'PROG')
            ->get(['folio_examen', 'fecha_programada']);
        foreach ($examenesPlantelObjetivo as $exObj) {
            $this->examenesFechaSnapshot[(string) $exObj->folio_examen] = $exObj->fecha_programada;
        }

        // Snapshot de examen de otro plantel para confirmar no-contaminación
        $examenAjeno = DB::table('examenes_hechos')
            ->where('clave_plantel', '<>', $plantelObjetivo)
            ->where('codigo_estado', 'PROG')
            ->first(['folio_examen', 'fecha_programada']);

        $respRealReq = $this->post('/institucional/reprogramaciones/solicitar', [
            'clave_plantel'          => $plantelObjetivo,
            'tipos_contingencia'     => ['FALLA_ELECTRICA', 'CLIMA_EXTREMO'],
            'ejes'                   => [$ejeObjetivo],
            'codigo_fase'            => 'FASE1LOC',
            'fecha_incidencia'       => '2027-05-12 08:30:00',
            'fecha_propuesta_inicio' => '2027-05-18 09:00:00',
            'fecha_propuesta_fin'    => '2027-05-20 18:00:00',
            'motivo_solicitud'       => 'Contingencia hidrometeorológica documentada para validación de trigger.',
            'desglose_afectacion'    => 'Corte eléctrico y lluvia severa en plantel.',
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $folioReal = (string) $respRealReq->json('codigo_reprogramacion');
        $this->reprogramacionesCreadas[] = $folioReal;

        // IDOR 403 entre dos planteles reales distintos sobre historial de $folioReal
        if ($plantelAjeno !== $plantelObjetivo) {
            $this->actingAs($otroDirector, 'web');
            $this->getJson('/dashboard/contingencias/' . $folioReal . '/historial')->assertStatus(403);
            $this->actingAs($subAcad, 'web');
        }

        // Estado 1 -> 2: SOLICITADA -> EN_REVISION
        $this->postJson('/institucional/reprogramaciones/resolver', [
            'codigo_reprogramacion' => $folioReal,
            'codigo_estado'         => 'EN_REVISION',
            'observaciones'         => 'Expediente recibido y en análisis por Subdirección Académica.',
        ])->assertStatus(200)->assertJson(['success' => true, 'codigo_estado' => 'EN_REVISION']);

        // Estado 2 -> 3: EN_REVISION -> APROBADA
        $fechaAprobada = '2027-05-19 10:00:00';
        $this->postJson('/institucional/reprogramaciones/resolver', [
            'codigo_reprogramacion' => $folioReal,
            'codigo_estado'         => 'APROBADA',
            'fecha_nueva_asignada'  => $fechaAprobada,
            'observaciones'         => 'Reprogramación aprobada con actualización automática de ventanas.',
        ])->assertStatus(200)->assertJson(['success' => true, 'codigo_estado' => 'APROBADA']);

        // Intento de re-mutar desde APROBADA -> 409
        $this->postJson('/institucional/reprogramaciones/resolver', [
            'codigo_reprogramacion' => $folioReal,
            'codigo_estado'         => 'RECHAZADA',
            'observaciones'         => 'Intento ilegal de revertir una contingencia ya aprobada.',
        ])->assertStatus(409);

        // Confirmar en MariaDB efectos del trigger trg_reprogramacion_ventana_au_sync_fechas
        $ventanaSync = DB::table('plantel_ventana_eje')
            ->where('codigo_convocatoria', $convObjetivo)
            ->where('clave_plantel', $plantelObjetivo)
            ->where('codigo_eje', $ejeObjetivo)
            ->first();
        $this->assertNotNull($ventanaSync, 'El trigger debe hacer UPSERT en plantel_ventana_eje al aprobar.');
        $this->assertSame($fechaAprobada, (string) $ventanaSync->fecha_apertura);

        foreach ($examenesPlantelObjetivo as $exObj) {
            $fechaSync = DB::table('examenes_hechos')
                ->where('folio_examen', $exObj->folio_examen)
                ->value('fecha_programada');
            $this->assertSame($fechaAprobada, (string) $fechaSync, 'El trigger debe sincronizar examenes_hechos.fecha_programada del plantel/eje afectado.');
        }

        if ($examenAjeno) {
            $fechaAjenoDespues = DB::table('examenes_hechos')
                ->where('folio_examen', $examenAjeno->folio_examen)
                ->value('fecha_programada');
            $this->assertSame((string) $examenAjeno->fecha_programada, (string) $fechaAjenoDespues, 'El trigger NO debe modificar exámenes de otros planteles.');
        }

        $historialRows = DB::table('historial_reprogramacion_ventana')
            ->where('codigo_reprogramacion', $folioReal)
            ->orderBy('fecha_evento')
            ->get();
        $this->assertGreaterThanOrEqual(2, $historialRows->count(), 'Debe existir historial inmutable para EN_REVISION y APROBADA.');
        $this->assertContains('APROBADA', $historialRows->pluck('estado_nuevo')->all());
    }

    // =========================================================================
    // REQ #5 & #9: VOCACIONAL DEMO (n=10>=10), 0/3 HONESTO, RADAR Y CARRERAS
    // =========================================================================
    public function test_req05_y_req09_vocacional_demo_cero_falsos_positivos_radar_y_carreras(): void
    {
        // 1. vw_orientador_arquetipos Demo: exactamente 10 filas únicas (AL02..AL11), cero duplicados
        $filasDemo = DB::table('vw_orientador_arquetipos')
            ->where('es_sandbox', 1)
            ->get();
        $this->assertCount(10, $filasDemo, 'vw_orientador_arquetipos Demo debe devolver exactamente 10 sustentantes únicos.');
        $curpsDemo = $filasDemo->pluck('curp_alumno')->all();
        $this->assertCount(10, array_unique($curpsDemo), 'vw_orientador_arquetipos no debe duplicar CURPs.');
        $this->assertNotContains('DEMO010101HNNSAL01', $curpsDemo);

        // 2. Privacidad en producción cuando n < 10
        $srvIntegral = app(PerfilPsicometricoIntegralService::class);
        $grupoProd = $srvIntegral->obtenerAnaliticaGrupoOrientador(null, false);
        if ((int) ($grupoProd['n_muestra'] ?? 0) < 10) {
            $this->assertTrue((bool) ($grupoProd['privacidad_protegida'] ?? false), 'Con n < 10 en producción debe activarse privacidad_protegida.');
        }

        $grupoSbx = $srvIntegral->obtenerAnaliticaGrupoOrientador('18DCT0100F', true);
        $this->assertFalse((bool) ($grupoSbx['privacidad_protegida'] ?? true));
        $this->assertSame(10, (int) ($grupoSbx['n_muestra'] ?? 0));

        // 3. DOC_ORIENT acotado a su plantel en /institucional/orientador/resumen y /dashboard/modulo/orientador
        $orientadorDemo = $this->usuarioPorCurp('DEMO010101HNNSOR07');
        $this->actingAs($orientadorDemo, 'web');
        $resOrient = $this->getJson('/institucional/orientador/resumen')->assertStatus(200)->json();
        $this->assertSame(10, (int) ($resOrient['grupo']['n_muestra'] ?? 0));
        foreach (($resOrient['perfiles'] ?? []) as $p) {
            $this->assertSame('18DCT0100F', (string) ($p['clave_plantel'] ?? ''));
        }
        $this->get('/dashboard/modulo/orientador')->assertStatus(200);

        // 4. AL01 (0/3 pruebas): estado PENDIENTE honesto, cero arquetipo/macro-área/carreras fabricadas
        $perfilAl01 = $srvIntegral->calcularPerfilIntegral('DEMO010101HNNSAL01');
        $this->assertSame('PENDIENTE', $perfilAl01['estado_diagnostico'] ?? null);
        $this->assertNull($perfilAl01['arquetipo_principal'] ?? ($perfilAl01['arquetipos']['arquetipo_principal'] ?? null));
        $this->assertNull($perfilAl01['macro_area'] ?? null);
        $this->assertSame([], $perfilAl01['carreras_recomendadas'] ?? null);
        $radar01 = array_map(static fn ($v): float => (float) $v, $perfilAl01['radar_normalizado'] ?? []);
        $this->assertSame([0.0, 0.0, 0.0, 0.0, 0.0], $radar01);

        $al01 = $this->usuarioPorCurp('DEMO010101HNNSAL01');
        $this->actingAs($al01, 'web');
        $htmlMapa01 = (string) $this->get('/dashboard/modulo/dashboard')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('Explorador sistemático', $htmlMapa01);
        $this->assertStringNotContainsString('Ciencias Exactas', $htmlMapa01);

        // 5. AL02 y AL06 (evaluados): radar 0..100, resiliencia > 0, top_macro_areas >= 2, carreras_recomendadas reales y sin <script> inline
        foreach (['DEMO010101HNNSAL02', 'DEMO010101HNNSAL06'] as $curpEval) {
            $perfil = $srvIntegral->calcularPerfilIntegral($curpEval);
            $this->assertNotSame('PENDIENTE', $perfil['estado_diagnostico'] ?? 'PENDIENTE');
            $radar = $perfil['radar_normalizado'] ?? [];
            $this->assertCount(5, $radar);
            foreach ($radar as $idx => $val) {
                $this->assertGreaterThanOrEqual(0.0, (float) $val, "Radar índice {$idx} en {$curpEval} debe ser >= 0.");
                $this->assertLessThanOrEqual(100.0, (float) $val, "Radar índice {$idx} en {$curpEval} debe ser <= 100.");
            }
            $this->assertGreaterThan(0.0, (float) ($radar[3] ?? 0.0), "Resiliencia en {$curpEval} no debe estar anclada en 0.");
            $this->assertGreaterThanOrEqual(2, count($perfil['top_macro_areas'] ?? []));
            $this->assertNotEmpty($perfil['carreras_recomendadas'] ?? []);
            foreach ($perfil['carreras_recomendadas'] as $carrera) {
                $this->assertNotEmpty($carrera['nombre_carrera'] ?? null);
            }
        }

        // Vista parcial sin <script> inline ni onclick= y con data-perfil-json
        $partialPath = resource_path('views/partials/perfil-talento-integral-alumno.blade.php');
        $partialSrc = (string) file_get_contents($partialPath);
        $this->assertDoesNotMatchRegularExpression('/<script\b/i', $partialSrc);
        $this->assertStringNotContainsString('onclick=', $partialSrc);
        $this->assertStringContainsString('data-perfil-json', $partialSrc);

        $al06 = $this->usuarioPorCurp('DEMO010101HNNSAL06');
        $this->actingAs($al06, 'web');
        $htmlMapa06 = (string) $this->get('/dashboard/modulo/dashboard')->assertStatus(200)->getContent();
        $this->assertStringContainsString('data-perfil-json', $htmlMapa06);
        $this->assertStringContainsString('Carreras', $htmlMapa06);
    }

    // =========================================================================
    // REQ #8: CERO MEZCLA DE EJES EN EXÁMENES, SP Y SIMULACROS
    // =========================================================================
    public function test_req08_cero_mezcla_de_ejes_en_examenes_sp_y_simulacros(): void
    {
        // 1. TODOS los EX-SIM-DEMO-* tienen 0 reactivos de otro eje
        $crucesDemo = DB::table('examenes_hechos as eh')
            ->join('examenes_reactivos as er', 'eh.folio_examen', '=', 'er.folio_examen')
            ->join('reactivos as r', 'er.clave_reactivo', '=', 'r.clave_reactivo')
            ->join('asignaturas as a', 'r.codigo_asignatura', '=', 'a.codigo_asignatura')
            ->where('eh.folio_examen', 'like', 'EX-SIM-DEMO-%')
            ->whereRaw('UPPER(TRIM(a.codigo_eje)) <> UPPER(TRIM(eh.codigo_eje))')
            ->count();
        $this->assertSame(0, $crucesDemo, 'Ningún examen EX-SIM-DEMO-* debe contener reactivos de otro eje.');

        // 2. Atacar sp_asignar_reactivo_examen intentando insertar READEM06 (FIS) en examen MAT -> SQLSTATE 45000
        $examenMat = DB::table('examenes_hechos')
            ->where('folio_examen', 'like', 'EX-SIM-DEMO-%')
            ->where('codigo_eje', 'MAT')
            ->first();
        $this->assertNotNull($examenMat);

        $lanzo45000 = false;
        try {
            DB::statement('CALL sp_asignar_reactivo_examen(?, ?, ?, ?)', [
                $examenMat->folio_examen,
                'READEM06',
                99,
                1.00,
            ]);
        } catch (QueryException $e) {
            $lanzo45000 = str_contains($e->getMessage(), '45000') || str_contains($e->getMessage(), '1644');
        }
        $this->assertTrue($lanzo45000, 'sp_asignar_reactivo_examen debe rechazar con SQLSTATE 45000 un reactivo FIS en un examen MAT.');

        // 3. Atacar ExamenCronometradoService::obtenerOSincronizarSesion ante reactivo cruzado en BD -> lo filtra y no lo sirve
        $folioTest = 'EX-TST-EJE-' . substr((string) time(), -6);
        DB::table('examenes_hechos')->insert([
            'folio_examen'       => $folioTest,
            'folio_inscripcion'  => $examenMat->folio_inscripcion,
            'codigo_convocatoria'=> $examenMat->codigo_convocatoria,
            'curp'               => $examenMat->curp,
            'clave_plantel'      => $examenMat->clave_plantel,
            'codigo_eje'         => 'MAT',
            'codigo_estado'      => 'PROG',
            'duracion_minutos'   => 90,
            'fecha_programada'   => now()->addDay()->format('Y-m-d H:i:s'),
        ]);
        $this->examenesCreados[] = $folioTest;

        DB::table('examenes_reactivos')->insert([
            [
                'folio_examen'       => $folioTest,
                'clave_reactivo'     => 'READEM01', // MAT válido
                'orden_presentacion' => 1,
            ],
            [
                'folio_examen'       => $folioTest,
                'clave_reactivo'     => 'READEM06', // FIS infiltrado directamente en BD
                'orden_presentacion' => 2,
            ],
        ]);

        $sesion = app(ExamenCronometradoService::class)->obtenerOSincronizarSesion($folioTest, false);
        $clavesServidas = array_column($sesion['reactivos'] ?? [], 'clave_reactivo');
        $this->assertContains('READEM01', $clavesServidas);
        $this->assertNotContains('READEM06', $clavesServidas, 'ExamenCronometradoService debe filtrar cualquier reactivo cruzado heredado en BD.');

        // 4. Verificación estática de simulacros.js y seccion_aplicacion_fase1.blade.php
        $simulacrosJs = (string) file_get_contents(public_path('js/modulos/simulacros.js'));
        $this->assertDoesNotMatchRegularExpression(
            '/delete\s+[^\n;]*filtro|params\.delete\([\'"]filtro[\'"]\)/i',
            $simulacrosJs,
            'simulacros.js no debe eliminar el filtro de eje para hacer fallback mixto.'
        );
        $this->assertStringContainsString('filtro: this.estado.eje', $simulacrosJs);

        $salaBlade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_aplicacion_fase1.blade.php'));
        $this->assertDoesNotMatchRegularExpression(
            '/\$codigoEje\s*=.*\?\?\s*[\'"]MATEMATICAS[\'"]/',
            $salaBlade,
            'seccion_aplicacion_fase1.blade.php no debe usar MATEMATICAS como fallback.'
        );
    }
}
