<?php

declare(strict_types=1);

namespace App\Services\Workspace;

use Illuminate\Support\Str;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Throwable;

/**
 * Explorador del Workspace (PLA-042).
 *
 * Inventaría el proyecto (sólo lectura), guarda instantáneas del estado de los
 * archivos y calcula cambios (nuevo/modificado/eliminado) y diffs unificados
 * respecto a una instantánea, al estilo del panel de control de código fuente
 * de VS Code.
 *
 * Seguridad:
 *  - Nunca escribe en los archivos del proyecto; sólo en su almacén interno
 *    (`storage/app/workspace`).
 *  - Excluye dependencias (vendor/node_modules), build, storage y respaldos.
 *  - Los archivos `.env*` se enmascaran antes de almacenarse o mostrarse.
 */
class ExploradorWorkspaceService
{
    private const TIPO_ARCHIVO = 'archivo';

    private string $raiz;

    private string $almacen;

    /** @var array<string, array<string, mixed>>|null */
    private static array $manifiestos = [];

    /** @var array<string, string>|null */
    private ?array $escaneo = null;

    /** @var array<string, string>|null */
    private ?array $indiceCambios = null;

    public function __construct(
        ?string $raiz = null,
        ?string $almacen = null,
        private ?DiffService $diff = null,
    ) {
        $this->raiz = rtrim(str_replace('\\', '/', $raiz ?? (string) config('workspace.raiz', dirname(base_path()))), '/');
        $this->almacen = rtrim(str_replace('\\', '/', $almacen ?? (string) config('workspace.almacen', storage_path('app/workspace'))), '/');
        $this->diff ??= new DiffService();
    }

    // ---------------------------------------------------------------------
    // Rutas e inventario
    // ---------------------------------------------------------------------

    public function raiz(): string
    {
        return $this->raiz;
    }

    public function almacen(): string
    {
        return $this->almacen;
    }

    /**
     * Resuelve una ruta relativa de forma segura (sin salir de la raíz).
     */
    public function resolver(string $rutaRelativa): string
    {
        $relativa = $this->normalizar($rutaRelativa);
        if ($relativa === '') {
            return $this->raiz;
        }

        $absoluta = $this->raiz . '/' . $relativa;

        return $absoluta;
    }

    public function normalizar(string $ruta): string
    {
        $ruta = str_replace('\\', '/', trim($ruta));
        $ruta = preg_replace('#/+#', '/', $ruta) ?? $ruta;

        if (str_contains($ruta, "\0") || str_contains($ruta, '..')) {
            throw new RuntimeException('Ruta no válida.');
        }

        return trim($ruta, '/');
    }

    public function esExcluido(string $rutaRelativa): bool
    {
        $relativa = $this->normalizar($rutaRelativa);
        if ($relativa === '') {
            return false;
        }

        foreach ((array) config('workspace.exclusiones', []) as $exclusion) {
            $exclusion = $this->normalizar((string) $exclusion);
            if ($exclusion === '') {
                continue;
            }
            if ($relativa === $exclusion || str_starts_with($relativa, $exclusion . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lista el contenido inmediato de un directorio con su estado frente a una
     * instantánea (o frente al estado actual si no se indica instantánea).
     *
     * @return array<int, array{ruta: string, nombre: string, tipo: string, estado: string, sz: int, m: int, extension: string}>
     */
    public function listar(string $rutaRelativa = '', ?string $instantaneaId = null): array
    {
        $relativa = $this->normalizar($rutaRelativa);
        $absoluta = $this->resolver($relativa);
        if (! is_dir($absoluta)) {
            return [];
        }

        $escaneo = $this->escanear();
        $manifiesto = $instantaneaId ? $this->manifiesto($instantaneaId) : null;
        $indiceCambios = $instantaneaId ? $this->indiceCambios($instantaneaId) : [];

        $entradas = [];
        $nombresVistos = [];

        $items = @scandir($absoluta) ?: [];
        foreach ($items as $nombre) {
            if ($nombre === '.' || $nombre === '..') {
                continue;
            }
            $hijoRel = $relativa === '' ? $nombre : $relativa . '/' . $nombre;
            if ($this->esExcluido($hijoRel)) {
                continue;
            }
            $absolutoHijo = $absoluta . '/' . $nombre;
            if (is_link($absolutoHijo)) {
                continue;
            }

            $nombresVistos[$hijoRel] = true;

            if (is_dir($absolutoHijo)) {
                $entradas[] = [
                    'ruta' => $hijoRel,
                    'nombre' => $nombre,
                    'tipo' => 'directorio',
                    'estado' => $this->estadoDirectorio($hijoRel, $indiceCambios),
                    'sz' => 0,
                    'm' => @filemtime($absolutoHijo) ?: 0,
                    'extension' => '',
                ];
                continue;
            }

            $info = $escaneo[$hijoRel] ?? null;
            $entradas[] = [
                'ruta' => $hijoRel,
                'nombre' => $nombre,
                'tipo' => self::TIPO_ARCHIVO,
                'estado' => $info ? $this->estadoDesdeEscaneo($hijoRel, $info, $manifiesto) : 'nuevo',
                'sz' => (int) ($info['sz'] ?? (@filesize($absolutoHijo) ?: 0)),
                'm' => (int) ($info['m'] ?? (@filemtime($absolutoHijo) ?: 0)),
                'extension' => strtolower(pathinfo($nombre, PATHINFO_EXTENSION)),
            ];
        }

        // Archivos eliminados que pertenecen a este directorio.
        if ($manifiesto) {
            foreach (array_keys($manifiesto['archivos'] ?? []) as $rutaManifiesto) {
                if (isset($nombresVistos[$rutaManifiesto])) {
                    continue;
                }
                $padre = strrpos($rutaManifiesto, '/') === false
                    ? ''
                    : substr($rutaManifiesto, 0, (int) strrpos($rutaManifiesto, '/'));
                if ($padre !== $relativa) {
                    continue;
                }
                $entrada = $manifiesto['archivos'][$rutaManifiesto];
                $entradas[] = [
                    'ruta' => $rutaManifiesto,
                    'nombre' => basename($rutaManifiesto),
                    'tipo' => self::TIPO_ARCHIVO,
                    'estado' => 'eliminado',
                    'sz' => (int) ($entrada['sz'] ?? 0),
                    'm' => (int) ($entrada['m'] ?? 0),
                    'extension' => strtolower(pathinfo($rutaManifiesto, PATHINFO_EXTENSION)),
                ];
            }
        }

        usort($entradas, function (array $a, array $b): int {
            if ($a['tipo'] !== $b['tipo']) {
                return $a['tipo'] === 'directorio' ? -1 : 1;
            }

            return strcasecmp($a['nombre'], $b['nombre']);
        });

        return $entradas;
    }

    /**
     * @param  array<string, string>  $indiceCambios
     */
    private function estadoDirectorio(string $ruta, array $indiceCambios): string
    {
        foreach ($indiceCambios as $cambiada => $estado) {
            if (str_starts_with($cambiada, $ruta . '/')) {
                return $estado === 'eliminado' ? 'modificado' : $estado;
            }
        }

        return 'igual';
    }

    // ---------------------------------------------------------------------
    // Instantáneas
    // ---------------------------------------------------------------------

    /**
     * @return array<int, array{id: string, etiqueta: string, creada_en: string, origen: string, archivos: int, bytes: int, duracion_ms: int}>
     */
    public function instantaneas(): array
    {
        $directorio = $this->almacen . '/snapshots';
        if (! is_dir($directorio)) {
            return [];
        }

        $lista = [];
        foreach (glob($directorio . '/*/meta.json') ?: [] as $rutaMeta) {
            try {
                $meta = json_decode((string) file_get_contents($rutaMeta), true);
            } catch (Throwable) {
                continue;
            }
            if (is_array($meta) && isset($meta['id'])) {
                $lista[] = $meta;
            }
        }

        usort($lista, fn (array $a, array $b) => strcmp((string) ($b['creada_en'] ?? ''), (string) ($a['creada_en'] ?? '')));

        return $lista;
    }

    /**
     * @return array{id: string, etiqueta: string, creada_en: string, origen: string, archivos: int, bytes: int, duracion_ms: int}|null
     */
    public function ultimaInstantanea(): ?array
    {
        $lista = $this->instantaneas();

        return $lista[0] ?? null;
    }

    /**
     * Crea una instantánea del estado actual del workspace.
     *
     * @return array{id: string, etiqueta: string, creada_en: string, origen: string, archivos: int, bytes: int, duracion_ms: int}
     */
    public function crearInstantanea(?string $etiqueta = null, string $origen = 'manual'): array
    {
        $inicio = microtime(true);
        $etiqueta = trim((string) ($etiqueta ?? '')) ?: 'Instantánea ' . now()->format('d/m/Y H:i');

        $slug = Str::slug($etiqueta);
        if ($slug === '') {
            $slug = 'instantanea';
        }
        $slug = Str::limit($slug, 40, '');
        $idBase = now()->format('Ymd_His') . '_' . $slug;
        $id = $idBase;
        $contador = 2;
        while (is_dir($this->almacen . '/snapshots/' . $id)) {
            $id = $idBase . '_' . $contador;
            $contador++;
        }

        $directorioSnapshot = $this->almacen . '/snapshots/' . $id;
        @mkdir($directorioSnapshot, 0775, true);

        $escaneo = $this->escanear(true);
        $archivos = [];
        $bytesTotales = 0;

        foreach ($escaneo as $ruta => $info) {
            $bytesTotales += (int) $info['sz'];
            $entrada = [
                'sz' => (int) $info['sz'],
                'm' => (int) $info['m'],
                'h' => null,
                'b' => false,
            ];

            if ((int) $info['sz'] <= (int) config('workspace.max_bytes_hash', 2 * 1024 * 1024)) {
                $absoluta = $this->raiz . '/' . $ruta;
                $contenido = @file_get_contents($absoluta, false, null, 0, (int) config('workspace.max_bytes_hash', 2 * 1024 * 1024));
                if (is_string($contenido)) {
                    $entrada['h'] = hash('sha256', $contenido);
                    if ((int) $info['sz'] <= (int) config('workspace.max_bytes_contenido', 512 * 1024)
                        && $this->esTexto($contenido, $ruta)
                    ) {
                        $blob = $this->esArchivoEnv($ruta) ? $this->enmascararEnv($contenido) : $contenido;
                        $entrada['b'] = $this->guardarBlob($entrada['h'], $blob);
                    }
                }
            }

            $archivos[$ruta] = $entrada;
        }

        $duracion = (int) round((microtime(true) - $inicio) * 1000);
        $meta = [
            'id' => $id,
            'etiqueta' => $etiqueta,
            'creada_en' => now()->toIso8601String(),
            'origen' => $origen,
            'archivos' => count($archivos),
            'bytes' => $bytesTotales,
            'duracion_ms' => $duracion,
            'raiz' => $this->raiz,
        ];

        $this->escribirJson($directorioSnapshot . '/manifest.json', ['archivos' => $archivos]);
        $this->escribirJson($directorioSnapshot . '/meta.json', $meta);

        self::$manifiestos = [];
        $this->escaneo = null;
        $this->indiceCambios = null;

        return $meta;
    }

    public function manifiesto(string $instantaneaId): ?array
    {
        if (isset(self::$manifiestos[$instantaneaId])) {
            return self::$manifiestos[$instantaneaId];
        }

        $ruta = $this->almacen . '/snapshots/' . $instantaneaId . '/manifest.json';
        if (! is_file($ruta)) {
            return null;
        }

        $datos = json_decode((string) file_get_contents($ruta), true);
        if (! is_array($datos)) {
            return null;
        }

        return self::$manifiestos[$instantaneaId] = $datos;
    }

    // ---------------------------------------------------------------------
    // Cambios, búsqueda y archivos recientes
    // ---------------------------------------------------------------------

    /**
     * @return array<int, array{ruta: string, estado: string, sz: int, m: int, anterior_sz: int, anterior_m: int}>
     */
    public function cambios(?string $instantaneaId = null): array
    {
        $camino = $this->indiceCambios($instantaneaId);

        $escaneo = $this->escanear();
        $manifiesto = $instantaneaId ? $this->manifiesto($instantaneaId) : null;
        $resultado = [];

        foreach ($camino as $ruta => $estado) {
            if ($estado === 'eliminado') {
                $anterior = $manifiesto['archivos'][$ruta] ?? [];
                $resultado[] = [
                    'ruta' => $ruta,
                    'estado' => $estado,
                    'sz' => 0,
                    'm' => (int) ($anterior['m'] ?? 0),
                    'anterior_sz' => (int) ($anterior['sz'] ?? 0),
                    'anterior_m' => (int) ($anterior['m'] ?? 0),
                ];
                continue;
            }

            $actual = $escaneo[$ruta] ?? ['sz' => 0, 'm' => 0];
            $anterior = $manifiesto['archivos'][$ruta] ?? [];
            $resultado[] = [
                'ruta' => $ruta,
                'estado' => $estado,
                'sz' => (int) ($actual['sz'] ?? 0),
                'm' => (int) ($actual['m'] ?? 0),
                'anterior_sz' => (int) ($anterior['sz'] ?? 0),
                'anterior_m' => (int) ($anterior['m'] ?? 0),
            ];
        }

        usort($resultado, fn (array $a, array $b) => strcmp($a['ruta'], $b['ruta']));

        return $resultado;
    }

    /**
     * @return array<string, string>
     */
    public function indiceCambios(?string $instantaneaId = null): array
    {
        if ($instantaneaId === null) {
            return [];
        }

        if ($this->indiceCambios !== null) {
            return $this->indiceCambios;
        }

        $manifiesto = $this->manifiesto($instantaneaId);
        if (! $manifiesto) {
            return $this->indiceCambios = [];
        }

        $escaneo = $this->escanear();
        $cambios = [];

        foreach ($manifiesto['archivos'] ?? [] as $ruta => $anterior) {
            if (! isset($escaneo[$ruta])) {
                $cambios[$ruta] = 'eliminado';
                continue;
            }
            $estado = $this->estadoDesdeEscaneo($ruta, $escaneo[$ruta], $manifiesto);
            if ($estado !== 'igual') {
                $cambios[$ruta] = $estado;
            }
        }

        foreach ($escaneo as $ruta => $info) {
            if (! isset($manifiesto['archivos'][$ruta])) {
                $cambios[$ruta] = 'nuevo';
            }
        }

        return $this->indiceCambios = $cambios;
    }

    /**
     * @return array<int, array{ruta: string, estado: string, sz: int, m: int}>
     */
    public function recientes(?string $instantaneaId = null, ?int $horas = null): array
    {
        $horas ??= (int) config('workspace.horas_recientes', 72);
        $desde = time() - ($horas * 3600);
        $manifiesto = $instantaneaId ? $this->manifiesto($instantaneaId) : null;
        $escaneo = $this->escanear();

        $recientes = [];
        foreach ($escaneo as $ruta => $info) {
            if ((int) $info['m'] < $desde) {
                continue;
            }
            $recientes[] = [
                'ruta' => $ruta,
                'estado' => $manifiesto ? $this->estadoDesdeEscaneo($ruta, $info, $manifiesto) : 'sin-instantanea',
                'sz' => (int) $info['sz'],
                'm' => (int) $info['m'],
            ];
        }

        usort($recientes, fn (array $a, array $b) => $b['m'] <=> $a['m']);

        return array_slice($recientes, 0, 100);
    }

    /**
     * @return array<int, array{ruta: string, estado: string, tipo: string, sz: int, m: int}>
     */
    public function buscar(string $termino, ?string $instantaneaId = null): array
    {
        $termino = mb_strtolower(trim($termino), 'UTF-8');
        if (mb_strlen($termino) < 2) {
            return [];
        }

        $limite = max(1, (int) config('workspace.max_resultados_busqueda', 200));
        $manifiesto = $instantaneaId ? $this->manifiesto($instantaneaId) : null;
        $escaneo = $this->escanear();
        $resultados = [];

        foreach ($escaneo as $ruta => $info) {
            if (! str_contains(mb_strtolower($ruta, 'UTF-8'), $termino)) {
                continue;
            }
            $resultados[] = [
                'ruta' => $ruta,
                'estado' => $manifiesto ? $this->estadoDesdeEscaneo($ruta, $info, $manifiesto) : 'sin-instantanea',
                'tipo' => self::TIPO_ARCHIVO,
                'sz' => (int) $info['sz'],
                'm' => (int) $info['m'],
            ];
            if (count($resultados) >= $limite) {
                break;
            }
        }

        return $resultados;
    }

    /**
     * @return array{total: int, iguales: int, modificados: int, nuevos: int, eliminados: int}
     */
    public function resumen(?string $instantaneaId = null): array
    {
        $resumen = ['total' => count($this->escanear()), 'iguales' => 0, 'modificados' => 0, 'nuevos' => 0, 'eliminados' => 0];
        foreach ($this->indiceCambios($instantaneaId) as $estado) {
            $clave = match ($estado) {
                'modificado' => 'modificados',
                'nuevo' => 'nuevos',
                'eliminado' => 'eliminados',
                default => 'iguales',
            };
            $resumen[$clave]++;
        }

        $resumen['iguales'] = max(0, $resumen['total'] - $resumen['modificados'] - $resumen['nuevos'] - $resumen['eliminados']);

        return $resumen;
    }

    // ---------------------------------------------------------------------
    // Lectura de archivos y diffs
    // ---------------------------------------------------------------------

    /**
     * @return array{
     *     ruta: string, existe: bool, binario: bool, truncado: bool, bytes: int,
     *     m: int, contenido: string, estado: string, tamano_max: int
     * }
     */
    public function archivo(string $rutaRelativa, ?string $instantaneaId = null): array
    {
        $relativa = $this->normalizar($rutaRelativa);
        $manifiesto = $instantaneaId ? $this->manifiesto($instantaneaId) : null;
        $escaneo = $this->escanear();
        $info = $escaneo[$relativa] ?? null;
        $max = (int) config('workspace.max_bytes_contenido', 512 * 1024);

        $binario = $this->esExtensionBinaria($relativa);
        $truncado = false;
        $contenido = '';

        if ($info !== null) {
            $absoluta = $this->raiz . '/' . $relativa;
            if (! $binario && (int) $info['sz'] <= $max) {
                $crudo = @file_get_contents($absoluta);
                if (is_string($crudo)) {
                    $binario = ! $this->esTexto($crudo, $relativa);
                    $contenido = $this->esArchivoEnv($relativa) ? $this->enmascararEnv($crudo) : $crudo;
                }
            } elseif ((int) $info['sz'] > $max) {
                $truncado = true;
            }
        } else {
            // Archivo eliminado: se recupera el contenido de la instantánea.
            $anterior = $manifiesto['archivos'][$relativa] ?? null;
            if ($anterior && ! empty($anterior['b']) && ! empty($anterior['h'])) {
                $contenido = (string) $this->leerBlob((string) $anterior['h']);
            }
            $truncado = true;
        }

        return [
            'ruta' => $relativa,
            'existe' => $info !== null,
            'binario' => $binario,
            'truncado' => $truncado,
            'bytes' => (int) ($info['sz'] ?? ($manifiesto['archivos'][$relativa]['sz'] ?? 0)),
            'm' => (int) ($info['m'] ?? ($manifiesto['archivos'][$relativa]['m'] ?? 0)),
            'contenido' => $contenido,
            'estado' => $info ? ($manifiesto ? $this->estadoDesdeEscaneo($relativa, $info, $manifiesto) : 'sin-instantanea') : 'eliminado',
            'tamano_max' => $max,
        ];
    }

    /**
     * @return array{
     *     disponible: bool, motivo: string, lineas: array<int, array<string, mixed>>,
     *     agregadas: int, eliminadas: int, truncado: bool, estado: string
     * }
     */
    public function diffArchivo(string $rutaRelativa, string $instantaneaId): array
    {
        $relativa = $this->normalizar($rutaRelativa);
        $manifiesto = $this->manifiesto($instantaneaId);
        $vacio = [
            'disponible' => false,
            'motivo' => '',
            'lineas' => [],
            'agregadas' => 0,
            'eliminadas' => 0,
            'truncado' => false,
            'estado' => 'sin-instantanea',
        ];

        if (! $manifiesto) {
            return [...$vacio, 'motivo' => 'No existe la instantánea seleccionada.'];
        }

        $anterior = $manifiesto['archivos'][$relativa] ?? null;
        if ($anterior === null) {
            $actual = $this->archivo($relativa, $instantaneaId);
            if (! $actual['existe']) {
                return [...$vacio, 'motivo' => 'El archivo no existe en la instantánea ni en el workspace.'];
            }
            if ($actual['binario'] || $actual['contenido'] === '') {
                return [...$vacio, 'motivo' => 'Archivo nuevo binario o vacío: no hay diff de texto.'];
            }

            return [
                'disponible' => true,
                'motivo' => 'Archivo nuevo (no existía en la instantánea).',
                'lineas' => array_map(
                    fn (string $linea, int $i) => ['tipo' => 'add', 'texto' => $linea, 'numero_anterior' => null, 'numero_actual' => $i + 1],
                    preg_split("/\r\n|\n|\r/", $actual['contenido']) ?: [],
                    array_keys(preg_split("/\r\n|\n|\r/", $actual['contenido']) ?: [])
                ),
                'agregadas' => count(preg_split("/\r\n|\n|\r/", $actual['contenido']) ?: []),
                'eliminadas' => 0,
                'truncado' => $actual['truncado'],
                'estado' => 'nuevo',
            ];
        }

        if (empty($anterior['b']) || empty($anterior['h'])) {
            return [...$vacio, 'motivo' => 'Sin contenido de texto almacenado para este archivo (binario o demasiado grande).'];
        }

        $viejo = (string) $this->leerBlob((string) $anterior['h']);
        $infoActual = $this->escanear()[$relativa] ?? null;
        $nuevo = $infoActual !== null ? $this->archivo($relativa, $instantaneaId)['contenido'] : '';
        $estado = $infoActual !== null
            ? $this->estadoDesdeEscaneo($relativa, $infoActual, $manifiesto)
            : 'eliminado';

        $resultado = $this->diff->unificado($viejo, $nuevo);

        return [
            'disponible' => true,
            'motivo' => $resultado['lineas'] === [] ? 'Sin diferencias de texto.' : '',
            'lineas' => $resultado['lineas'],
            'agregadas' => $resultado['agregadas'],
            'eliminadas' => $resultado['eliminadas'],
            'truncado' => $resultado['truncado'],
            'estado' => $estado,
        ];
    }

    // ---------------------------------------------------------------------
    // Internos
    // ---------------------------------------------------------------------

    /**
     * Invalida las cachés internas de inventario y cambios (tras ediciones en disco).
     */
    public function limpiarCache(): void
    {
        $this->escaneo = null;
        $this->indiceCambios = null;
    }

    /**
     * Escanea el árbol de archivos (sin hashes) con caché por instancia.
     *
     * @return array<string, array{sz: int, m: int}>
     */
    public function escanear(bool $forzar = false): array
    {
        if ($forzar) {
            $this->limpiarCache();
        }

        if ($this->escaneo !== null) {
            return $this->escaneo;
        }

        $archivos = [];
        if (! is_dir($this->raiz)) {
            return $this->escaneo = [];
        }

        $directoriosExcluidos = [];
        foreach ((array) config('workspace.exclusiones', []) as $exclusion) {
            $directoriosExcluidos[] = rtrim($this->normalizar((string) $exclusion), '/');
        }

        $iterador = new RecursiveIteratorIterator(
            new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator($this->raiz, RecursiveDirectoryIterator::SKIP_DOTS),
                function (SplFileInfo $archivo) use ($directoriosExcluidos): bool {
                    $relativa = str_replace('\\', '/', substr($archivo->getPathname(), strlen($this->raiz) + 1));
                    if ($archivo->isLink()) {
                        return false;
                    }
                    if ($archivo->isDir()) {
                        foreach ($directoriosExcluidos as $excluido) {
                            if ($relativa === $excluido || str_starts_with($relativa, $excluido . '/')) {
                                return false;
                            }
                        }

                        return true;
                    }
                    foreach ($directoriosExcluidos as $excluido) {
                        if ($relativa === $excluido || str_starts_with($relativa, $excluido . '/')) {
                            return false;
                        }
                    }

                    return true;
                }
            ),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterador as $archivo) {
            /** @var SplFileInfo $archivo */
            if (! $archivo->isFile()) {
                continue;
            }
            $relativa = str_replace('\\', '/', substr($archivo->getPathname(), strlen($this->raiz) + 1));
            $archivos[$relativa] = [
                'sz' => (int) $archivo->getSize(),
                'm' => (int) $archivo->getMTime(),
            ];
        }

        ksort($archivos);

        return $this->escaneo = $archivos;
    }

    /**
     * @param  array{sz: int, m: int}  $info
     * @param  array<string, mixed>|null  $manifiesto
     */
    public function estadoDesdeEscaneo(string $ruta, array $info, ?array $manifiesto): string
    {
        if ($manifiesto === null) {
            return 'sin-instantanea';
        }

        $anterior = $manifiesto['archivos'][$ruta] ?? null;
        if ($anterior === null) {
            return 'nuevo';
        }

        if ((int) $anterior['sz'] !== (int) $info['sz']) {
            return 'modificado';
        }

        if ((int) $anterior['m'] === (int) $info['m']) {
            return 'igual';
        }

        // Mismo tamaño pero distinta fecha: confirmar con hash si es posible.
        if (! empty($anterior['h']) && (int) $info['sz'] <= (int) config('workspace.max_bytes_hash', 2 * 1024 * 1024)) {
            $hash = @hash_file('sha256', $this->raiz . '/' . $ruta);
            if (is_string($hash) && hash_equals((string) $anterior['h'], $hash)) {
                return 'igual';
            }
        }

        return 'modificado';
    }

    private function esTexto(string $contenido, string $ruta): bool
    {
        if ($this->esExtensionBinaria($ruta)) {
            return false;
        }
        if (str_contains($contenido, "\0")) {
            return false;
        }

        return mb_check_encoding($contenido, 'UTF-8');
    }

    public function esExtensionBinaria(string $ruta): bool
    {
        $extension = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        if ($extension === '') {
            return false;
        }

        return in_array($extension, (array) config('workspace.extensiones_binarias', []), true);
    }

    public function esArchivoEnv(string $ruta): bool
    {
        return (bool) preg_match('/^\.env/i', basename($ruta));
    }

    /**
     * Enmascara los valores de claves sensibles en archivos .env.
     */
    public function enmascararEnv(string $contenido): string
    {
        $patronClaves = (string) config('workspace.claves_sensibles', '/(PASS|SECRET|TOKEN|KEY|CREDENTIAL|AUTH)/i');

        return (string) preg_replace_callback(
            '/^([A-Z0-9_]+)\s*=\s*(.*)$/mi',
            function (array $coincidencia) use ($patronClaves): string {
                $clave = $coincidencia[1];
                $valor = trim($coincidencia[2]);
                if ($valor === '' || ! preg_match($patronClaves, $clave)) {
                    return $coincidencia[0];
                }

                return $clave . '="••••••••"';
            },
            $contenido
        );
    }

    private function guardarBlob(string $hash, string $contenido): bool
    {
        $directorio = $this->almacen . '/blobs/' . substr($hash, 0, 2);
        if (! is_dir($directorio) && ! @mkdir($directorio, 0775, true) && ! is_dir($directorio)) {
            return false;
        }

        $ruta = $directorio . '/' . $hash . '.txt';
        if (is_file($ruta)) {
            return true;
        }

        return @file_put_contents($ruta, $contenido) !== false;
    }

    private function leerBlob(string $hash): ?string
    {
        $ruta = $this->almacen . '/blobs/' . substr($hash, 0, 2) . '/' . $hash . '.txt';
        if (! is_file($ruta)) {
            return null;
        }

        return @file_get_contents($ruta) ?: '';
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function escribirJson(string $ruta, array $datos): void
    {
        $json = json_encode($datos, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('No fue posible serializar la instantánea.');
        }

        $temporal = $ruta . '.tmp';
        file_put_contents($temporal, $json);
        if (! @rename($temporal, $ruta)) {
            @unlink($temporal);
            throw new RuntimeException('No fue posible escribir la instantánea en el almacén.');
        }
    }
}
