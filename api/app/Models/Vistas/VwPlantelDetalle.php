<?php

declare(strict_types=1);

namespace App\Models\Vistas;

use App\Models\ReadOnlyViewModel;

class VwPlantelDetalle extends ReadOnlyViewModel
{
    protected $table = 'vw_planteles_medio_superior_detalle';
    protected $primaryKey = 'clave_plantel';
    public $incrementing = false;
    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }
}
