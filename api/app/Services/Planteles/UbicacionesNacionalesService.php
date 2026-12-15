<?php

declare(strict_types=1);

namespace App\Services\Planteles;

use App\Services\CatalogoPostalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Servicio de dominio para consultas del Catálogo Nacional de Ubicaciones y Códigos Postales (PLA-147).
 * Extraído de PlantelesEmsController respetando arquitectura SP-Only / Vistas 5FN.
 */
final class UbicacionesNacionalesService
{
    public function __construct(
        private readonly CatalogoPostalService $catalogoPostalService
    ) {}

    public function consultarCodigoPostal(Request $request): JsonResponse
    {
        $codigoPostal = trim((string) $request->input('codigo_postal', ''));
        $estado = trim((string) $request->input('estado', ''));
        $municipio = trim((string) $request->input('municipio', ''));
        $localidad = trim((string) $request->input('localidad', ''));
        $termino = trim((string) $request->input('termino', $request->input('busqueda', '')));
        $limite = min(30, max(1, (int) $request->input('limite', 30)));

        if ($codigoPostal !== '' && preg_match('/^\d{5}$/', $codigoPostal) !== 1) {
            return response()->json([
                'success'       => false,
                'codigo_postal' => $codigoPostal,
                'estado'        => null,
                'municipio'     => null,
                'ciudad'        => null,
                'asentamientos' => [],
                'resultados'    => [],
                'sugerido'      => null,
                'total'         => 0,
                'message'       => 'El código postal debe contener exactamente 5 dígitos numéricos.',
            ], 422);
        }

        $query = DB::table('vista_consulta_codigo_postal');
        if ($codigoPostal !== '') {
            $query->where('codigo_postal', $codigoPostal);
        }
        if ($estado !== '') {
            $query->where('estado', $estado);
        }
        if ($municipio !== '') {
            $query->where('municipio', $municipio);
        }
        if ($localidad !== '') {
            $query->where(function ($sub) use ($localidad): void {
                $sub->where('asentamiento', 'LIKE', "%{$localidad}%")
                    ->orWhere('ciudad', 'LIKE', "%{$localidad}%");
            });
        }
        if ($termino !== '') {
            $query->where(function ($sub) use ($termino): void {
                $sub->where('codigo_postal', 'LIKE', "%{$termino}%")
                    ->orWhere('asentamiento', 'LIKE', "%{$termino}%")
                    ->orWhere('ciudad', 'LIKE', "%{$termino}%")
                    ->orWhere('municipio', 'LIKE', "%{$termino}%")
                    ->orWhere('estado', 'LIKE', "%{$termino}%");
            });
        }

        $registros = $query
            ->orderBy('codigo_postal')
            ->orderBy('asentamiento')
            ->limit($limite)
            ->select([
                'id_asentamiento',
                'codigo_postal',
                'asentamiento',
                'tipo_asentamiento',
                'ciudad',
                'municipio',
                'estado',
            ])
            ->get();

        if ($codigoPostal !== '' && $registros->isEmpty()) {
            return response()->json([
                'success'       => false,
                'codigo_postal' => $codigoPostal,
                'estado'        => null,
                'municipio'     => null,
                'ciudad'        => null,
                'asentamientos' => [],
                'resultados'    => [],
                'sugerido'      => null,
                'total'         => 0,
                'message'       => "No se encontraron asentamientos para el código postal {$codigoPostal}.",
            ], 422);
        }

        $resultados = $registros->map(function (object $registro): array {
            $asentamiento = mb_strtoupper(trim((string) $registro->asentamiento), 'UTF-8');
            $tipo = mb_strtoupper(trim((string) $registro->tipo_asentamiento), 'UTF-8');
            $ciudad = mb_strtoupper(trim((string) ($registro->ciudad ?: $registro->municipio)), 'UTF-8');
            $municipio = mb_strtoupper(trim((string) $registro->municipio), 'UTF-8');
            $estado = mb_strtoupper(trim((string) $registro->estado), 'UTF-8');
            $cp = trim((string) $registro->codigo_postal);
            $descripcion = "{$asentamiento} ({$tipo}) · {$ciudad} · {$municipio} · {$estado} · CP {$cp}";

            return [
                'id_asentamiento'      => $registro->id_asentamiento,
                'codigo_postal'        => $cp,
                'asentamiento'         => $asentamiento,
                'tipo_asentamiento'    => $tipo,
                'localidad'            => $ciudad,
                'ciudad'               => $ciudad,
                'municipio'            => $municipio,
                'estado'               => $estado,
                'descripcion_completa' => $descripcion,
            ];
        })->values()->all();

        $primero = $resultados[0] ?? null;
        $asentamientos = collect($resultados)
            ->map(static fn (array $resultado): array => [
                'id'     => $resultado['id_asentamiento'],
                'nombre' => $resultado['asentamiento'],
                'tipo'   => $resultado['tipo_asentamiento'],
            ])
            ->values()
            ->all();

        $sugerido = ($codigoPostal !== '' && count($resultados) === 1)
            ? $resultados[0]['id_asentamiento']
            : null;

        return response()->json([
            'success'       => true,
            'codigo_postal' => $primero['codigo_postal'] ?? ($codigoPostal !== '' ? $codigoPostal : null),
            'estado'        => $primero['estado'] ?? ($estado !== '' ? mb_strtoupper($estado, 'UTF-8') : null),
            'municipio'     => $primero['municipio'] ?? ($municipio !== '' ? mb_strtoupper($municipio, 'UTF-8') : null),
            'ciudad'        => $primero['ciudad'] ?? null,
            'asentamientos' => $asentamientos,
            'resultados'    => $resultados,
            'sugerido'      => $sugerido,
            'total'         => count($resultados),
        ]);
    }

    public function buscarUbicacionesV1(Request $request): JsonResponse
    {
        $q = trim((string) ($request->input('q', $request->input('query', $request->input('termino', $request->input('localidad', $request->input('codigo_postal', '')))))));
        $estado = trim((string) $request->input('estado', ''));
        $municipio = trim((string) $request->input('municipio', ''));
        $limite = min(60, max(1, (int) $request->input('limite', 40)));

        if (mb_strlen($q, 'UTF-8') < 2 && $estado === '' && $municipio === '') {
            return response()->json([
                'success'    => true,
                'total'      => 0,
                'resultados' => [],
                'message'    => 'Ingrese al menos 2 caracteres (C.P., localidad/colonia) o elija estado/municipio.',
            ]);
        }

        $resultados = $this->catalogoPostalService->buscarUbicacionesUnificadas(
            $q !== '' ? $q : null,
            $estado !== '' ? $estado : null,
            $municipio !== '' ? $municipio : null,
            $limite
        );

        return response()->json([
            'success'    => true,
            'total'      => count($resultados),
            'resultados' => $resultados,
        ]);
    }

    public function obtenerEstadosNacionalesV1(): JsonResponse
    {
        $estados = DB::table('vista_consulta_codigo_postal')
            ->distinct()
            ->orderBy('estado')
            ->pluck('estado')
            ->map(static fn ($e): string => mb_strtoupper(trim((string) $e), 'UTF-8'))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'estados' => $estados,
        ]);
    }

    public function obtenerMunicipiosNacionalesV1(Request $request): JsonResponse
    {
        $estado = trim((string) $request->input('estado', ''));
        if ($estado === '' || $estado === 'TODOS') {
            return response()->json(['success' => true, 'municipios' => []]);
        }

        $municipios = DB::table('vista_consulta_codigo_postal')
            ->where('estado', $estado)
            ->distinct()
            ->orderBy('municipio')
            ->pluck('municipio')
            ->map(static fn ($m): string => mb_strtoupper(trim((string) $m), 'UTF-8'))
            ->values()
            ->all();

        return response()->json([
            'success'    => true,
            'estado'     => mb_strtoupper($estado, 'UTF-8'),
            'municipios' => $municipios,
        ]);
    }

    public function obtenerAsentamientosNacionalesV1(Request $request): JsonResponse
    {
        $estado = trim((string) $request->input('estado', ''));
        $municipio = trim((string) $request->input('municipio', ''));
        if ($estado === '' || $municipio === '') {
            return response()->json(['success' => true, 'asentamientos' => []]);
        }

        $registros = DB::table('vista_consulta_codigo_postal')
            ->where('estado', $estado)
            ->where('municipio', $municipio)
            ->orderBy('asentamiento')
            ->limit(100)
            ->get();

        $asentamientos = $registros->map(static function (object $r): array {
            $asentamiento = mb_strtoupper(trim((string) $r->asentamiento), 'UTF-8');
            $tipo = mb_strtoupper(trim((string) $r->tipo_asentamiento), 'UTF-8');
            $ciudad = mb_strtoupper(trim((string) ($r->ciudad ?: $r->municipio)), 'UTF-8');
            $cp = trim((string) $r->codigo_postal);

            return [
                'id_asentamiento'      => $r->id_asentamiento,
                'codigo_postal'        => $cp,
                'asentamiento'         => $asentamiento,
                'tipo_asentamiento'    => $tipo,
                'localidad'            => $ciudad,
                'ciudad'               => $ciudad,
                'municipio'            => mb_strtoupper(trim((string) $r->municipio), 'UTF-8'),
                'estado'               => mb_strtoupper(trim((string) $r->estado), 'UTF-8'),
                'descripcion_completa' => "{$asentamiento} ({$tipo}) · {$ciudad} · {$r->municipio} · {$r->estado} · CP {$cp}",
            ];
        })->values()->all();

        return response()->json([
            'success'       => true,
            'total'         => count($asentamientos),
            'asentamientos' => $asentamientos,
        ]);
    }
}
