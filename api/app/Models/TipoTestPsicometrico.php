<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoTestPsicometrico extends Model
{
    protected $table = 'cat_tipos_test_psicometrico';
    protected $primaryKey = 'codigo_tipo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_tipo',
        'nombre',
        'descripcion',
        'es_opcional',
    ];

    protected function casts(): array
    {
        return [
            'es_opcional' => 'boolean',
        ];
    }

    public function reactivos(): HasMany
    {
        return $this->hasMany(ReactivoPsicometrico::class, 'codigo_tipo', 'codigo_tipo');
    }

    public function evaluaciones(): HasMany
    {
        return $this->hasMany(EvaluacionAspirante::class, 'codigo_tipo', 'codigo_tipo');
    }
}
