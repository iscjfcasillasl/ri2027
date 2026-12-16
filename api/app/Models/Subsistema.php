<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subsistema extends Model
{
    protected $table = 'cat_subsistemas';
    protected $primaryKey = 'cve_subsistema';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_subsistema',
        'nombre',
        'siglas',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function planteles(): HasMany
    {
        return $this->hasMany(PlantelMedioSuperior::class, 'codigo_subsistema', 'codigo_subsistema');
    }
}
