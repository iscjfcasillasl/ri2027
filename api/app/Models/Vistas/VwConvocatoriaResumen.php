<?php

declare(strict_types=1);

namespace App\Models\Vistas;

use App\Models\ReadOnlyViewModel;

class VwConvocatoriaResumen extends ReadOnlyViewModel
{
    protected $table = 'vw_convocatorias_resumen';
    protected $primaryKey = 'cve_convocatoria';
    public $incrementing = false;
    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'fecha_apertura' => 'date',
            'fecha_cierre' => 'date',
            'fecha_evento' => 'date',
            'es_gratuita' => 'boolean',
            'es_activa' => 'boolean',
            'es_vigente' => 'boolean',
            'total_registros' => 'integer',
        ];
    }
}
