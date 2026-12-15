<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatCargoComite extends Model
{
    protected $table = 'cat_cargos_comite';
    protected $primaryKey = 'cve_cargo_comite';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'cve_cargo_comite',
        'nombre_cargo',
        'cve_tipo_comite',
        'aparece_en_constancias',
        'orden_jerarquico',
        'es_activo',
    ];

    protected function casts(): array
    {
        return [
            'aparece_en_constancias' => 'boolean',
            'orden_jerarquico'       => 'integer',
            'es_activo'              => 'boolean',
        ];
    }

    public function tipoComite(): BelongsTo
    {
        return $this->belongsTo(CatTipoComite::class, 'cve_tipo_comite', 'cve_tipo_comite');
    }

    public function integrantes(): HasMany
    {
        return $this->hasMany(DetConvocatoriaComite::class, 'cve_cargo_comite', 'cve_cargo_comite');
    }
}
