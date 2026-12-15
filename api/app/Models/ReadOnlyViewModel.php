<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

abstract class ReadOnlyViewModel extends Model
{
    /**
     * Las vistas SQL no manejan timestamps directos administrados por Eloquent.
     */
    public $timestamps = false;

    /**
     * Bloquear cualquier intento de inserción directa desde el ORM.
     */
    public static function create(array $attributes = [])
    {
        throw new RuntimeException("Acceso Denegado (Zero-Trust Data Layer): Las vistas SQL son de solo lectura. Invoque el Action Service correspondiente mediante procedimientos almacenados.");
    }

    /**
     * Bloquear guardado directo.
     */
    public function save(array $options = []): bool
    {
        throw new RuntimeException("Acceso Denegado (Zero-Trust Data Layer): Prohibido guardar directamente en la vista [{$this->getTable()}].");
    }

    /**
     * Bloquear actualización directa.
     */
    public function update(array $attributes = [], array $options = []): bool
    {
        throw new RuntimeException("Acceso Denegado (Zero-Trust Data Layer): Prohibido actualizar directamente en la vista [{$this->getTable()}].");
    }

    /**
     * Bloquear eliminación directa (Regla de Inmutabilidad: No se borra desde plataforma web).
     */
    public function delete(): ?bool
    {
        throw new RuntimeException("Acceso Denegado (Zero-Trust Data Layer): Prohibido eliminar registros desde la plataforma web. Operación reservada exclusivamente para DBA en motor MySQL.");
    }
}
