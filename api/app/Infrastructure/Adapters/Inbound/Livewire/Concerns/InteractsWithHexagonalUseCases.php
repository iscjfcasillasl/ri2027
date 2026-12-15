<?php

namespace App\Infrastructure\Adapters\Inbound\Livewire\Concerns;

use App\Application\DTOs\Pagination\PaginatedResult;
use App\Domain\Exceptions\DomainPersistenceException;
use App\Domain\Exceptions\UnauthorizedDomainActionException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Log;
use Throwable;

trait InteractsWithHexagonalUseCases
{
    /**
     * Ejecuta una acción de caso de uso capturando excepciones de dominio y emitiendo SweetAlert2.
     */
    protected function executeUseCaseSafely(callable $action, ?string $successMessage = null): mixed
    {
        try {
            $result = $action();

            if ($successMessage && method_exists($this, 'dispatch')) {
                $this->dispatch('swal:notify', [
                    'title' => 'Operación Exitosa',
                    'text'  => $successMessage,
                    'icon'  => 'success',
                ]);
            }

            return $result;
        } catch (DomainPersistenceException $e) {
            if (method_exists($this, 'dispatch')) {
                $this->dispatch('swal:notify', [
                    'title' => $e->alertType === 'warning' ? 'Aviso' : 'Error en Datos',
                    'text'  => $e->getMessage(),
                    'icon'  => $e->alertType,
                ]);
            }
            return null;
        } catch (UnauthorizedDomainActionException $e) {
            if (method_exists($this, 'dispatch')) {
                $this->dispatch('swal:notify', [
                    'title' => 'Acceso Denegado',
                    'text'  => $e->getMessage(),
                    'icon'  => 'warning',
                ]);
            }
            return null;
        } catch (Throwable $e) {
            Log::error('Excepción no controlada en componente Livewire Hexagonal: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            if (method_exists($this, 'dispatch')) {
                $this->dispatch('swal:notify', [
                    'title' => 'Error Inesperado',
                    'text'  => 'Ocurrió un problema temporal al procesar la operación.',
                    'icon'  => 'error',
                ]);
            }
            return null;
        }
    }

    /**
     * Transforma un PaginatedResult del Dominio en un LengthAwarePaginator consumible por Blade y Livewire.
     */
    protected function toLivewirePaginator(PaginatedResult $result): LengthAwarePaginator
    {
        return new LengthAwarePaginator(
            items: $result->items,
            total: $result->total,
            perPage: $result->perPage,
            currentPage: $result->currentPage,
            options: [
                'path'     => Paginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
    }
}
