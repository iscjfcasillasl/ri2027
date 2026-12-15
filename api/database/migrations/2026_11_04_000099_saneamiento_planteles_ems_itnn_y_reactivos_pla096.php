<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saneamiento de Planteles EMS vs ITNN y Depuración de Reactivos (PLA-096).
     */
    public function up(): void
    {
        // 1. Saneamiento: planteles_configuracion exclusivo para EMS (remover ITNN)
        if (Schema::hasTable('planteles_configuracion')) {
            DB::table('planteles_configuracion')
                ->where('clave_plantel', 'LIKE', '18DIT%')
                ->delete();
        }

        // 2. Garantizar catálogo completo de tipos de pregunta en cat_tipos_pregunta
        if (Schema::hasTable('cat_tipos_pregunta')) {
            $tipos = [
                ['codigo_tipo' => 'OPC_UNI', 'nombre' => 'Opción Múltiple (Respuesta Única)', 'descripcion' => 'Una sola respuesta correcta'],
                ['codigo_tipo' => 'OPC_MUL', 'nombre' => 'Opción Múltiple (Respuestas Múltiples)', 'descripcion' => 'Dos o más opciones correctas simultáneas'],
                ['codigo_tipo' => 'VER_FAL', 'nombre' => 'Verdadero / Falso', 'descripcion' => 'Evaluación dicotómica de una afirmación'],
                ['codigo_tipo' => 'ABI_JUS', 'nombre' => 'Problema con Justificación por Imagen', 'descripcion' => 'Requiere evidencia gráfica o procedimiento'],
            ];

            foreach ($tipos as $t) {
                DB::table('cat_tipos_pregunta')->updateOrInsert(
                    ['codigo_tipo' => $t['codigo_tipo']],
                    $t
                );
            }
        }

        // 3. Depuración de reactivos corruptos o incompletos
        if (Schema::hasTable('reactivos') && Schema::hasTable('opciones_respuesta')) {
            // Desactivar reactivos sin opciones
            $reactivosSinOpciones = DB::table('reactivos')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('opciones_respuesta')
                        ->whereColumn('opciones_respuesta.clave_reactivo', 'reactivos.clave_reactivo');
                })
                ->pluck('clave_reactivo');

            if ($reactivosSinOpciones->isNotEmpty()) {
                DB::table('reactivos')
                    ->whereIn('clave_reactivo', $reactivosSinOpciones)
                    ->update(['codigo_estado' => 'OBSO']);
            }

            // Enriquecer reactivos de muestra con enunciados y fórmulas matemáticas reales
            $reactivosEnriquecer = [
                'REA_AJENO_08' => [
                    'planteamiento' => '¿Cuál de los siguientes organelos celulares es responsable primordialmente de la respiración celular y la producción de ATP mediante la fosforilación oxidativa?',
                    'codigo_asignatura' => 'BIO_CEL',
                ],
                'REA_AJENO_07' => [
                    'planteamiento' => 'Encuentra el valor del límite: $$\lim_{x \to 2} \frac{x^2 - 4}{x - 2}$$',
                    'codigo_asignatura' => 'CALCULO_DIF',
                ],
                'REA_AJENO_02' => [
                    'planteamiento' => 'Determina la derivada de la función con respecto a $x$: $$f(x) = e^{3x^2}$$',
                    'codigo_asignatura' => 'CALCULO_DIF',
                ],
                'REA_AJENO_06' => [
                    'planteamiento' => 'Un automóvil parte del reposo y acelera uniformemente a razón de $a = 4 \, \text{m/s}^2$ durante $t = 5 \, \text{s}$. ¿Cuál es la distancia total recorrida?',
                    'codigo_asignatura' => 'FIS_CIN',
                ],
                'REA_AJENO_05' => [
                    'planteamiento' => 'Halla la ecuación de la recta que pasa por el punto $P(1, 4)$ y tiene una pendiente $m = -2$:',
                    'codigo_asignatura' => 'MAT_ALG',
                ],
            ];

            foreach ($reactivosEnriquecer as $clave => $datos) {
                DB::table('reactivos')
                    ->where('clave_reactivo', $clave)
                    ->update($datos);
            }
        }
    }

    public function down(): void
    {
        // Reversión idempotente
    }
};
