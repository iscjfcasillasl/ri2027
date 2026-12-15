<?php

declare(strict_types=1);

namespace App\Models\Vistas;

use App\Models\ReadOnlyViewModel;

class VwPreregistroDetalle extends ReadOnlyViewModel
{
    protected $table = 'vw_preregistros_detalle';
    protected $primaryKey = 'folio_preregistro';
    public $incrementing = false;
    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'fecha_registro' => 'datetime',
        ];
    }
}
