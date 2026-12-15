<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatTipoMedioInstitucional extends Model
{
    protected $table = 'cat_tipos_medio_institucional';
    protected $primaryKey = 'cve_tipo_medio';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'cve_tipo_medio',
        'nombre_tipo',
        'es_activo',
    ];

    protected function casts(): array
    {
        return [
            'es_activo' => 'boolean',
        ];
    }
}
