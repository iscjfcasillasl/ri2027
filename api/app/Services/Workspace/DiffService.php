<?php

declare(strict_types=1);

namespace App\Services\Workspace;

/**
 * Motor de comparación de texto (diff unificado) sin dependencias externas.
 *
 * Genera las líneas de un diff estilo `git diff` a partir de dos cadenas.
 * Se limita el tamaño de entrada y el producto de líneas para acotar memoria
 * (herramienta de desarrollo local, no un motor de diff de propósito general).
 */
class DiffService
{
    /** Número máximo de operaciones evaluadas (filas × columnas) para el LCS. */
    private const MAX_PRODUCTO_LCS = 1_200_000;

    /**
     * @return array{
     *     lineas: array<int, array{tipo: string, texto: string, numero_anterior: ?int, numero_actual: ?int}>,
     *     agregadas: int,
     *     eliminadas: int,
     *     truncado: bool
     * }
     */
    public function unificado(string $anterior, string $actual, int $contexto = 3, ?int $maxLineas = null): array
    {
        $maxLineas = $maxLineas ?? (int) config('workspace.max_lineas_diff', 1200);
        $contexto = max(0, $contexto);

        $lineasAnterior = $this->dividirLineas($anterior);
        $lineasActual = $this->dividirLineas($actual);

        $truncado = false;
        if (count($lineasAnterior) > $maxLineas) {
            $lineasAnterior = array_slice($lineasAnterior, 0, $maxLineas);
            $truncado = true;
        }
        if (count($lineasActual) > $maxLineas) {
            $lineasActual = array_slice($lineasActual, 0, $maxLineas);
            $truncado = true;
        }

        $operaciones = $this->operaciones($lineasAnterior, $lineasActual);
        if ($operaciones === null) {
            // Archivo demasiado grande para el LCS: comparación simplificada.
            $truncado = true;
            $operaciones = [];
            foreach ($lineasAnterior as $linea) {
                $operaciones[] = ['-', $linea];
            }
            foreach ($lineasActual as $linea) {
                $operaciones[] = ['+', $linea];
            }
        }

        $lineas = $this->construirHunks($operaciones, $contexto);

        $agregadas = 0;
        $eliminadas = 0;
        foreach ($operaciones as [$tipo]) {
            if ($tipo === '+') {
                $agregadas++;
            } elseif ($tipo === '-') {
                $eliminadas++;
            }
        }

        return [
            'lineas' => $lineas,
            'agregadas' => $agregadas,
            'eliminadas' => $eliminadas,
            'truncado' => $truncado,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function dividirLineas(string $texto): array
    {
        if ($texto === '') {
            return [];
        }

        return preg_split("/\r\n|\n|\r/", $texto) ?: [];
    }

    /**
     * Calcula las operaciones ('=', '-', '+') mediante LCS con matriz de
     * direcciones empaquetada en un string (bajo consumo de memoria).
     *
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     * @return array<int, array{0: string, 1: string}>|null
     */
    private function operaciones(array $a, array $b): ?array
    {
        $n = count($a);
        $m = count($b);

        if ($n === 0 && $m === 0) {
            return [];
        }
        if ($n === 0) {
            return array_map(fn (string $linea) => ['+', $linea], $b);
        }
        if ($m === 0) {
            return array_map(fn (string $linea) => ['-', $linea], $a);
        }
        if (($n + 1) * ($m + 1) > self::MAX_PRODUCTO_LCS) {
            return null;
        }

        $ancho = $m + 1;
        $direcciones = str_repeat(' ', ($n + 1) * $ancho);
        $previo = array_fill(0, $ancho, 0);

        for ($i = 1; $i <= $n; $i++) {
            $actual = array_fill(0, $ancho, 0);
            $lineaA = $a[$i - 1];
            for ($j = 1; $j <= $m; $j++) {
                if ($lineaA === $b[$j - 1]) {
                    $actual[$j] = $previo[$j - 1] + 1;
                    $direcciones[$i * $ancho + $j] = 'd';
                } elseif ($previo[$j] >= $actual[$j - 1]) {
                    $actual[$j] = $previo[$j];
                    $direcciones[$i * $ancho + $j] = 'u';
                } else {
                    $actual[$j] = $actual[$j - 1];
                    $direcciones[$i * $ancho + $j] = 'l';
                }
            }
            $previo = $actual;
        }

        $operaciones = [];
        $i = $n;
        $j = $m;
        while ($i > 0 || $j > 0) {
            if ($i > 0 && $j > 0 && $direcciones[$i * $ancho + $j] === 'd') {
                $operaciones[] = ['=', $a[$i - 1]];
                $i--;
                $j--;
            } elseif ($i > 0 && ($j === 0 || $direcciones[$i * $ancho + $j] === 'u')) {
                $operaciones[] = ['-', $a[$i - 1]];
                $i--;
            } else {
                $operaciones[] = ['+', $b[$j - 1]];
                $j--;
            }
        }

        return array_reverse($operaciones);
    }

    /**
     * Construye los hunks (@@) unificados con contexto alrededor de los cambios.
     *
     * @param  array<int, array{0: string, 1: string}>  $operaciones
     * @return array<int, array{tipo: string, texto: string, numero_anterior: ?int, numero_actual: ?int}>
     */
    private function construirHunks(array $operaciones, int $contexto): array
    {
        $total = count($operaciones);
        $esCambio = [];
        foreach ($operaciones as $indice => [$tipo]) {
            $esCambio[$indice] = $tipo !== '=';
        }

        // Rangos de líneas a mostrar: cambios expandidos por contexto y fusionados.
        $rangos = [];
        foreach ($operaciones as $indice => [$tipo]) {
            if ($tipo === '=') {
                continue;
            }
            $desde = max(0, $indice - $contexto);
            $hasta = min($total - 1, $indice + $contexto);
            if ($rangos !== []) {
                $ultimo = $rangos[count($rangos) - 1];
                if ($desde <= $ultimo[1] + 1) {
                    $rangos[count($rangos) - 1][1] = max($ultimo[1], $hasta);
                    continue;
                }
            }
            $rangos[] = [$desde, $hasta];
        }

        if ($rangos === []) {
            return [];
        }

        // Numeración de líneas original/nueva por operación.
        $numeracion = [];
        $numAnterior = 1;
        $numActual = 1;
        foreach ($operaciones as $indice => [$tipo]) {
            $numeracion[$indice] = match ($tipo) {
                '-' => [$numAnterior++, null],
                '+' => [null, $numActual++],
                default => [$numAnterior++, $numActual++],
            };
        }

        $salida = [];
        foreach ($rangos as [$desde, $hasta]) {
            $bloque = array_slice($operaciones, $desde, $hasta - $desde + 1, true);
            $lineasAnteriores = 0;
            $lineasActuales = 0;
            $inicioAnterior = null;
            $inicioActual = null;
            foreach ($bloque as $indice => [$tipo]) {
                [$na, $nb] = $numeracion[$indice];
                if ($tipo !== '+') {
                    $lineasAnteriores++;
                    $inicioAnterior ??= $na;
                }
                if ($tipo !== '-') {
                    $lineasActuales++;
                    $inicioActual ??= $nb;
                }
            }

            $salida[] = [
                'tipo' => 'hunk',
                'texto' => sprintf(
                    '@@ -%d,%d +%d,%d @@',
                    $inicioAnterior ?? 0,
                    $lineasAnteriores,
                    $inicioActual ?? 0,
                    $lineasActuales
                ),
                'numero_anterior' => null,
                'numero_actual' => null,
            ];

            foreach ($bloque as $indice => [$tipo, $texto]) {
                [$na, $nb] = $numeracion[$indice];
                $salida[] = [
                    'tipo' => match ($tipo) {
                        '+' => 'add',
                        '-' => 'del',
                        default => 'ctx',
                    },
                    'texto' => $texto,
                    'numero_anterior' => $na,
                    'numero_actual' => $nb,
                ];
            }
        }

        return $salida;
    }
}
