<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saneamiento definitivo y permanente de reactivos dummy en el banco STEM — PLA-105.
     */
    public function up(): void
    {
        if (! Schema::hasTable('reactivos') || ! Schema::hasTable('opciones_respuesta')) {
            return;
        }

        $reactivosEnriquecidos = [
            'REA_AJENO_01' => [
                'asignatura' => 'FIS_CIN',
                'planteamiento' => 'Un proyectil es lanzado con una velocidad inicial $$v_0 = 40 \\, \\text{m/s}$$ formando un ángulo $$\\theta = 30^\\circ$$ con respecto a la horizontal. Despreciando la resistencia del aire y considerando $$g = 9.8 \\, \\text{m/s}^2$$, ¿cuál es el alcance horizontal máximo $$R$$ que alcanza el proyectil?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\\(141.39 \\, \\text{m}\\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\\(81.63 \\, \\text{m}\\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\\(163.26 \\, \\text{m}\\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\\(102.04 \\, \\text{m}\\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_02' => [
                'asignatura' => 'CALCULO_DIF',
                'planteamiento' => 'Determina la derivada de la función con respecto a $x$: $$f(x) = e^{3x^2}$$',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\\(6x e^{3x^2}\\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\\(3x e^{3x^2}\\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\\(e^{6x}\\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\\(6x^2 e^{3x}\\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_03' => [
                'asignatura' => 'CALCULO_DIF',
                'planteamiento' => 'Calcula el valor de la integral definida que representa el área bajo la curva de la función cuadrática: $$\\int_{0}^{3} (3x^2 - 2x + 1) \\, dx$$',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\\(21\\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\\(18\\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\\(24\\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\\(15\\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_04' => [
                'asignatura' => 'BIO_CEL',
                'planteamiento' => 'Durante el proceso de replicación del ADN celular, ¿cuál es la enzima responsable de sintetizar la nueva cadena de nucleótidos agregando bases nitrogenadas complementarias en dirección $$5\' \\to 3\'$$?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'ADN Polimerasa III', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => 'ARN Primasa', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => 'ADN Helicasa', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => 'ADN Ligasa', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_05' => [
                'asignatura' => 'MAT_ALG',
                'planteamiento' => 'Halla la ecuación de la recta que pasa por el punto $P(1, 4)$ y tiene una pendiente $m = -2$:',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\\(2x + y - 6 = 0\\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\\(2x - y + 2 = 0\\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\\(x + 2y - 9 = 0\\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\\(2x + y + 6 = 0\\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_06' => [
                'asignatura' => 'FIS_CIN',
                'planteamiento' => 'Un automóvil parte del reposo y acelera uniformemente a razón de $a = 4 \\, \\text{m/s}^2$ durante $t = 5 \\, \\text{s}$. ¿Cuál es la distancia total recorrida?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\\(50 \\, \\text{m}\\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\\(20 \\, \\text{m}\\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\\(100 \\, \\text{m}\\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\\(40 \\, \\text{m}\\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_07' => [
                'asignatura' => 'CALCULO_DIF',
                'planteamiento' => 'Encuentra el valor del límite: $$\\lim_{x \\to 2} \\frac{x^2 - 4}{x - 2}$$',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\\(4\\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\\(2\\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\\(0\\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => 'No existe', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_08' => [
                'asignatura' => 'BIO_CEL',
                'planteamiento' => '¿Cuál de los siguientes organelos celulares es responsable primordialmente de la respiración celular y la producción de ATP mediante la fosforilación oxidativa?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Mitocondria', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => 'Aparato de Golgi', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => 'Lisosoma', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => 'Retículo endoplásmico rugoso', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_09' => [
                'asignatura' => 'MAT_ALG',
                'planteamiento' => 'Determina la ecuación en su forma canónica de la circunferencia con centro en el punto $$C(3, -2)$$ y que posee un radio de longitud $$r = 5$$:',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\\((x - 3)^2 + (y + 2)^2 = 25\\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\\((x + 3)^2 + (y - 2)^2 = 25\\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\\((x - 3)^2 + (y + 2)^2 = 5\\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\\((x - 2)^2 + (y + 3)^2 = 25\\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_010' => [
                'asignatura' => 'BIO_CEL',
                'planteamiento' => 'En la respiración celular aeróbica, ¿en qué compartimento específico de la mitocondria ocurre el ciclo de Krebs (ciclo del ácido cítrico)?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Matriz mitocondrial', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => 'Crestas mitocondriales', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => 'Espacio intermembrana', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => 'Membrana mitocondrial externa', 'correcta' => 0],
                ],
            ],
        ];

        foreach ($reactivosEnriquecidos as $clave => $datos) {
            DB::table('reactivos')
                ->where('clave_reactivo', $clave)
                ->update([
                    'codigo_asignatura' => $datos['asignatura'],
                    'planteamiento' => $datos['planteamiento'],
                    'codigo_estado' => 'APRO',
                ]);

            DB::table('opciones_respuesta')->where('clave_reactivo', $clave)->delete();

            foreach ($datos['opciones'] as $op) {
                DB::table('opciones_respuesta')->insert([
                    'clave_reactivo' => $clave,
                    'letra_opcion' => $op['letra'],
                    'texto_opcion' => $op['texto'],
                    'es_correcta' => $op['correcta'],
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};
