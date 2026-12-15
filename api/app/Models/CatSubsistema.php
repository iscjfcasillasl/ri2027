<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CatSubsistema extends Model
{
    use SoftDeletes;

    protected $table = 'cat_subsistemas';
    protected $primaryKey = 'cve_subsistema';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'cve_subsistema',
        'nombre_subsistema',
        'siglas',
        'ruta_logotipo',
        'tipo_sostenimiento',
        'activo',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function planteles(): HasMany
    {
        return $this->hasMany(PlantelMedioSuperior::class, 'cve_subsistema', 'cve_subsistema');
    }
}
