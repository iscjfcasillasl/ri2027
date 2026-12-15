<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatTipoComite extends Model
{
    protected $table = 'cat_tipos_comite';
    protected $primaryKey = 'cve_tipo_comite';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'cve_tipo_comite',
        'nombre_tipo',
        'es_activo',
    ];

    protected function casts(): array
    {
        return [
            'es_activo' => 'boolean',
        ];
    }

    public function cargos(): HasMany
    {
        return $this->hasMany(CatCargoComite::class, 'cve_tipo_comite', 'cve_tipo_comite');
    }
}
