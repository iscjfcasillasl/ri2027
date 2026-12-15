<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CatTipoActividad extends Model
{
    use SoftDeletes;

    protected $table = 'cat_tipos_actividad';
    protected $primaryKey = 'codigo_tipo_actividad';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_tipo_actividad',
        'nombre',
        'nombre_actividad',
        'descripcion',
        'activo',
        'deleted_at',
    ];

    public function getNombreActividadAttribute(): string
    {
        return $this->attributes['nombre'] ?? '';
    }

    public function setNombreActividadAttribute(string $value): void
    {
        $this->attributes['nombre'] = $value;
    }

    protected function casts(): array
    {
        return [
            'es_hito_critico_defecto' => 'boolean',
            'activo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function cronogramas(): HasMany
    {
        return $this->hasMany(ConvocatoriaCronograma::class, 'codigo_tipo_actividad', 'codigo_tipo_actividad');
    }
}
