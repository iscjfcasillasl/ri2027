<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SaneamientoCuentasDemoService
{
    /**
     * Purga y resetea todos los registros transaccionales generados por las cuentas demo
     * (respuestas de examen, exámenes temporales, evaluaciones psicométricas y caché),
     * restaurando los exámenes al estado programado 'PROG' para nuevas pruebas de inducción
     * EXCLUSIVAMENTE mediante Stored Procedure atómico (5FN SP-Only PLA-108).
     */
    public function ejecutarSaneamientoDemos(): array
    {
        return DB::transaction(function () {
            $foliosCache = [
                'EX-SIM-DEMO-01',
                'EXMATEAL02261106102858443',
                'EXMATEAL03261106102858264',
                'EXMATEAL042611061028589F3',
                'EXMATEAL0526110610285827A',
            ];

            $rutasEvidenciaSandbox = [];
            $foliosContingenciaSandbox = [];

            try {
                $foliosDinamicos = DB::table('vw_sandbox_registros_temporales')
                    ->where('tipo_entidad', 'EXAMEN')
                    ->pluck('clave_registro')
                    ->all();

                $foliosDemoVista = DB::table('vw_examenes_asignados')
                    ->where('curp_alumno', 'like', 'DEMO%')
                    ->pluck('folio_examen')
                    ->all();

                $foliosCache = array_values(array_unique(array_merge($foliosCache, $foliosDinamicos, $foliosDemoVista)));

                $evidenciasSandbox = DB::table('vw_reprogramacion_evidencias')
                    ->where(function ($q): void {
                        $q->where('clave_plantel', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                            ->orWhere('clave_plantel', 'like', '18DEMO%')
                            ->orWhere('clave_plantel', 'like', 'DEMO%')
                            ->orWhere('clave_plantel', 'like', 'SBX%')
                            ->orWhere('curp_alumno', 'like', 'DEMO%')
                            ->orWhere('curp_alumno', 'like', 'SBX%')
                            ->orWhere('curp_solicitante', 'like', 'DEMO%')
                            ->orWhere('curp_solicitante', 'like', 'SBX%');
                    })
                    ->get(['codigo_reprogramacion', 'ruta_archivo_evidencia']);

                foreach ($evidenciasSandbox as $ev) {
                    if (! empty($ev->ruta_archivo_evidencia)) {
                        $rutasEvidenciaSandbox[] = (string) $ev->ruta_archivo_evidencia;
                    }
                    if (! empty($ev->codigo_reprogramacion)) {
                        $foliosContingenciaSandbox[] = (string) $ev->codigo_reprogramacion;
                    }
                }

                $foliosReprogSandbox = DB::table('vw_reprogramaciones_ventana')
                    ->where('es_sandbox', 1)
                    ->pluck('codigo_reprogramacion')
                    ->all();
                $foliosContingenciaSandbox = array_values(array_unique(array_merge($foliosContingenciaSandbox, $foliosReprogSandbox)));
            } catch (\Throwable) {
                // La limpieza sigue ejecutando el SP aunque una vista previa falte.
            }

            // 1. Ejecutar Stored Procedure de purga atómica
            DB::statement('CALL sp_sanear_cuentas_demo()');

            // 2. Limpiar archivos físicos de evidencias Sandbox en disco privado
            $evidenciasPurgadas = $this->purgarArchivosContingenciasSandbox($rutasEvidenciaSandbox, $foliosContingenciaSandbox, true);

            // 3. Limpiar claves de caché de sesión para folios demo conocidos y temporales
            foreach ($foliosCache as $folio) {
                Cache::forget("examen:sesion:{$folio}:fin");
            }

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);

            Log::info('Saneamiento de Cuentas Demo ejecutado con éxito mediante sp_sanear_cuentas_demo');

            return [
                'success'             => true,
                'respuestas_purgadas' => count($foliosCache),
                'examenes_reseteados' => count($foliosCache),
                'evaluaciones_psico'  => 0,
                'documentos_purgados' => $evidenciasPurgadas,
                'total_cuentas_demo'  => 18,
                'mensaje'             => 'Saneamiento exitoso: Se restauraron las cuentas, exámenes y reactivos Demo del entorno Sandbox sin afectar registros oficiales.',
            ];
        });
    }

    /**
     * Reinicia de forma atómica el avance completo (exámenes, tests psicométricos, Misión Instinto,
     * documentos e historial de arcade) para una cuenta demo estudiantil específica vía SP-Only.
     */
    public function reiniciarAlumnoDemo(string $curp): array
    {
        $curpLimpia = strtoupper(trim($curp));
        if (!str_starts_with($curpLimpia, 'DEMO') && !str_starts_with($curpLimpia, 'SBX')) {
            return ['success' => false, 'mensaje' => 'Solo aplica para cuentas de práctica.'];
        }

        return DB::transaction(function () use ($curpLimpia): array {
            $foliosCache = [];
            $rutasEvidencia = [];
            $foliosReprog = [];
            try {
                $foliosCache = DB::table('vw_examenes_asignados')
                    ->where('curp_alumno', $curpLimpia)
                    ->pluck('folio_examen')
                    ->all();

                $evs = DB::table('vw_reprogramacion_evidencias')
                    ->where(function ($q) use ($curpLimpia): void {
                        $q->where('curp_alumno', $curpLimpia)
                            ->orWhere('curp_solicitante', $curpLimpia);
                    })
                    ->get(['codigo_reprogramacion', 'ruta_archivo_evidencia']);

                foreach ($evs as $ev) {
                    if (! empty($ev->ruta_archivo_evidencia)) {
                        $rutasEvidencia[] = (string) $ev->ruta_archivo_evidencia;
                    }
                    if (! empty($ev->codigo_reprogramacion)) {
                        $foliosReprog[] = (string) $ev->codigo_reprogramacion;
                    }
                }
            } catch (\Throwable) {
                $foliosCache = [];
            }

            DB::statement('CALL sp_reiniciar_alumno_sandbox(?)', [$curpLimpia]);

            $this->purgarArchivosContingenciasSandbox($rutasEvidencia, array_values(array_unique($foliosReprog)), false);

            foreach (array_unique($foliosCache) as $folio) {
                Cache::forget("examen:sesion:{$folio}:fin");
            }

            return [
                'success' => true,
                'curp'    => $curpLimpia,
                'mensaje' => 'Perfil y respuestas de prueba reiniciados al estado inicial.',
            ];
        });
    }

    /**
     * Elimina archivos físicos y carpetas de evidencias Sandbox en el disco privado `contingencias_privadas`.
     *
     * @param list<string> $rutasRelativas
     * @param list<string> $foliosConocidos
     */
    private function purgarArchivosContingenciasSandbox(
        array $rutasRelativas,
        array $foliosConocidos,
        bool $escanearCarpetasSandbox
    ): int {
        $purgados = 0;

        try {
            $disk = Storage::disk('contingencias_privadas');
            $jailReal = realpath($disk->path(''));
            if ($jailReal === false) {
                return 0;
            }
            $jailPrefix = rtrim($jailReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

            foreach (array_unique($rutasRelativas) as $ruta) {
                $rel = ltrim(str_replace('\\', '/', $ruta), '/');
                if ($rel === '' || str_contains($rel, '..')) {
                    continue;
                }
                $abs = realpath($disk->path($rel));
                if ($abs !== false && str_starts_with($abs, $jailPrefix) && is_file($abs)) {
                    if ($disk->delete($rel)) {
                        $purgados++;
                    }
                }
            }

            $carpetasObjetivo = [];
            foreach ($foliosConocidos as $folio) {
                $folioNorm = strtoupper(trim($folio));
                if ($folioNorm !== '' && preg_match('/^[A-Z0-9_-]{4,50}$/', $folioNorm)) {
                    $carpetasObjetivo[] = $folioNorm;
                }
            }

            if ($escanearCarpetasSandbox) {
                foreach ($disk->directories() as $dir) {
                    $baseDir = strtoupper(basename((string) $dir));
                    if (
                        str_contains($baseDir, SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                        || str_contains($baseDir, '18DEMO')
                        || str_contains($baseDir, 'DEMO')
                        || str_contains($baseDir, 'SBX')
                    ) {
                        $carpetasObjetivo[] = (string) $dir;
                    }
                }
            }

            foreach (array_unique($carpetasObjetivo) as $carpeta) {
                $relDir = ltrim(str_replace('\\', '/', $carpeta), '/');
                if ($relDir === '' || str_contains($relDir, '..')) {
                    continue;
                }
                $absDir = realpath($disk->path($relDir));
                if ($absDir !== false && str_starts_with($absDir, $jailPrefix) && is_dir($absDir)) {
                    $archivosEnDir = count($disk->files($relDir));
                    if ($disk->deleteDirectory($relDir)) {
                        $purgados += $archivosEnDir;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('No fue posible purgar evidencias físicas Sandbox: ' . $e->getMessage());
        }

        return $purgados;
    }
}
