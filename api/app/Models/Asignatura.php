<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asignatura extends Model
{
    protected $table = 'asignaturas';
    protected $primaryKey = 'codigo_asignatura';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_asignatura',
        'codigo_eje',
        'nombre',
        'ponderacion_defecto',
    ];

    protected function casts(): array
    {
        return [
            'ponderacion_defecto' => 'decimal:2',
        ];
    }

    public function reactivos(): HasMany
    {
        return $this->hasMany(Reactivo::class, 'codigo_asignatura', 'codigo_asignatura');
    }
}
