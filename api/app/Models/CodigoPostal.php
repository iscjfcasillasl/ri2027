<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CodigoPostal extends Model
{
    protected $table = 'codigos_postales';
    protected $primaryKey = 'codigo_postal';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_postal',
        'cp_oficial',
        'oficina_cp',
        'zona',
    ];

    public function getIdCpAttribute(): ?string
    {
        return $this->attributes['codigo_postal'] ?? null;
    }

    public function asentamientos(): HasMany
    {
        return $this->hasMany(Asentamiento::class, 'codigo_postal', 'codigo_postal');
    }
}
