<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CatReglaLineamiento extends Model
{
    use SoftDeletes;

    protected $table = 'cat_reglas_lineamientos';
    protected $primaryKey = 'codigo_regla';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_regla',
        'categoria',
        'titulo',
        'descripcion_general',
        'descripcion',
        'activo',
        'deleted_at',
    ];

    public function getDescripcionAttribute(): string
    {
        return $this->attributes['descripcion_general'] ?? '';
    }

    public function setDescripcionAttribute(string $value): void
    {
        $this->attributes['descripcion_general'] = $value;
    }

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function convocatoriaReglas(): HasMany
    {
        return $this->hasMany(ConvocatoriaRegla::class, 'codigo_regla', 'codigo_regla');
    }
}
