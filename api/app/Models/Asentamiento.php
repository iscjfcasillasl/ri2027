<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asentamiento extends Model
{
    protected $table = 'asentamientos';
    protected $primaryKey = 'id_asentamiento';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_asentamiento',
        'codigo_postal',
        'id_municipio',
        'id_ciudad',
        'id_tipo_asenta',
        'nombre_asentamiento',
    ];

    public function getIdCpAttribute(): ?string
    {
        return $this->attributes['codigo_postal'] ?? null;
    }

    public function codigoPostal(): BelongsTo
    {
        return $this->belongsTo(CodigoPostal::class, 'codigo_postal', 'codigo_postal');
    }

    public function personas(): HasMany
    {
        return $this->hasMany(Persona::class, 'id_asentamiento', 'id_asentamiento');
    }

    public function planteles(): HasMany
    {
        return $this->hasMany(PlantelMedioSuperior::class, 'id_asentamiento', 'id_asentamiento');
    }
}
