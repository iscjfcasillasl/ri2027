<?php

declare(strict_types=1);

namespace App\Livewire\Workspace;

use App\Services\Workspace\ExploradorWorkspaceService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * Explorador del Workspace (PLA-042).
 *
 * Componente de desarrollo (sólo lectura) que muestra el árbol del proyecto y
 * permite analizar los cambios de los archivos respecto a una instantánea,
 * con visor de código y diff unificado al estilo de VS Code.
 */
#[Layout('components.layouts.workspace')]
#[Title('Explorador del Workspace — Reto Iguana ITNN')]
class ExploradorWorkspace extends Component
{
    public ?string $instantaneaId = null;

    /** @var array<int, string> */
    public array $expandidos = [];

    public ?string $seleccion = null;

    public string $vista = 'codigo';

    public string $panel = 'arbol';

    public string $busqueda = '';

    public ?string $nuevaEtiqueta = null;

    public string $mensaje = '';

    public string $tipoMensaje = 'info';

    private ?ExploradorWorkspaceService $servicio = null;

    public function mount(): void
    {
        $this->autorizar();

        $this->instantaneaId = $this->servicio()->ultimaInstantanea()['id'] ?? null;
    }

    public function servicio(): ExploradorWorkspaceService
    {
        return $this->servicio ??= app(ExploradorWorkspaceService::class);
    }

    private function autorizar(): void
    {
        abort_unless((bool) config('workspace.habilitado', false) && app()->environment(['local', 'testing']), 404);

        $usuario = auth()->user();
        abort_unless(
            $usuario !== null && in_array((string) $usuario->codigo_rol, (array) config('workspace.roles', []), true),
            403
        );
    }

    public function refrescar(): void
    {
        $this->autorizar();
        $this->servicio()->escanear(true);
        $this->mensaje = 'Inventario actualizado desde el disco.';
        $this->tipoMensaje = 'ok';
    }

    public function crearInstantanea(): void
    {
        $this->autorizar();

        try {
            $meta = $this->servicio()->crearInstantanea($this->nuevaEtiqueta, 'web');
            $this->instantaneaId = $meta['id'];
            $this->nuevaEtiqueta = null;
            $this->mensaje = sprintf(
                'Instantánea «%s» creada con %s archivos en %d ms.',
                $meta['etiqueta'],
                number_format((int) $meta['archivos']),
                (int) $meta['duracion_ms']
            );
            $this->tipoMensaje = 'ok';
        } catch (Throwable $e) {
            $this->mensaje = 'No fue posible crear la instantánea: ' . $e->getMessage();
            $this->tipoMensaje = 'error';
        }
    }

    public function alternar(string $ruta): void
    {
        $this->autorizar();
        $ruta = trim($ruta, '/');

        if (in_array($ruta, $this->expandidos, true)) {
            $this->expandidos = array_values(array_filter(
                $this->expandidos,
                fn (string $item) => $item !== $ruta && ! str_starts_with($item, $ruta . '/')
            ));

            return;
        }

        $this->expandidos[] = $ruta;
    }

    public function seleccionar(string $ruta): void
    {
        $this->autorizar();
        $this->seleccion = trim($ruta, '/');

        try {
            $archivo = $this->servicio()->archivo($this->seleccion, $this->instantaneaId);
            $this->vista = $archivo['estado'] === 'igual' ? 'codigo' : 'diff';
        } catch (Throwable) {
            $this->vista = 'codigo';
        }
    }

    public function verVista(string $vista): void
    {
        $this->vista = in_array($vista, ['codigo', 'diff'], true) ? $vista : 'codigo';
    }

    public function verPanel(string $panel): void
    {
        $this->panel = in_array($panel, ['arbol', 'cambios', 'recientes'], true) ? $panel : 'arbol';
    }

    public function updatedBusqueda(): void
    {
        $this->panel = 'arbol';
    }

    public function render()
    {
        $this->autorizar();
        $explorador = $this->servicio();

        $instantaneas = $explorador->instantaneas();
        if ($instantaneas !== [] && ! $this->existeInstantanea($instantaneas, $this->instantaneaId)) {
            $this->instantaneaId = $instantaneas[0]['id'];
        }

        $arbol = $this->busqueda === '' ? $this->construirNodos('') : [];
        $resultadosBusqueda = mb_strlen(trim($this->busqueda)) >= 2
            ? $explorador->buscar($this->busqueda, $this->instantaneaId)
            : [];
        $cambios = $this->panel === 'cambios' ? $explorador->cambios($this->instantaneaId) : [];
        $recientes = $this->panel === 'recientes' ? $explorador->recientes($this->instantaneaId) : [];

        $archivo = null;
        $diff = null;
        if ($this->seleccion !== null && $this->seleccion !== '') {
            try {
                if ($this->vista === 'diff' && $this->instantaneaId !== null) {
                    $diff = $explorador->diffArchivo($this->seleccion, $this->instantaneaId);
                } else {
                    $archivo = $explorador->archivo($this->seleccion, $this->instantaneaId);
                }
            } catch (Throwable) {
                $archivo = null;
                $diff = null;
            }
        }

        return view('livewire.workspace.explorador-workspace', [
            'instantaneas' => $instantaneas,
            'instantaneaActual' => $this->instantaneaActual($instantaneas),
            'resumen' => $explorador->resumen($this->instantaneaId),
            'arbol' => $arbol,
            'resultadosBusqueda' => $resultadosBusqueda,
            'cambios' => $cambios,
            'recientes' => $recientes,
            'archivo' => $archivo,
            'diff' => $diff,
            'raiz' => $explorador->raiz(),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $instantaneas
     */
    private function existeInstantanea(array $instantaneas, ?string $id): bool
    {
        if ($id === null) {
            return false;
        }

        foreach ($instantaneas as $instantanea) {
            if (($instantanea['id'] ?? null) === $id) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $instantaneas
     * @return array<string, mixed>|null
     */
    private function instantaneaActual(array $instantaneas): ?array
    {
        foreach ($instantaneas as $instantanea) {
            if (($instantanea['id'] ?? null) === $this->instantaneaId) {
                return $instantanea;
            }
        }

        return $instantaneas[0] ?? null;
    }

    /**
     * Construye el árbol visible (sólo expande las carpetas abiertas).
     *
     * @return array<int, array<string, mixed>>
     */
    private function construirNodos(string $ruta, int $profundidad = 0): array
    {
        if ($profundidad > 12) {
            return [];
        }

        $nodos = [];
        foreach ($this->servicio()->listar($ruta, $this->instantaneaId) as $item) {
            $abierto = $item['tipo'] === 'directorio' && in_array($item['ruta'], $this->expandidos, true);
            $item['abierto'] = $abierto;
            $item['hijos'] = $abierto ? $this->construirNodos($item['ruta'], $profundidad + 1) : [];
            $nodos[] = $item;
        }

        return $nodos;
    }
}
