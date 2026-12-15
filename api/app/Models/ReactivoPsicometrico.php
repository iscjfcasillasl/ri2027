<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReactivoPsicometrico extends Model
{
    protected $table = 'reactivos_psicometricos';
    protected $primaryKey = 'clave_reactivo_psi';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'clave_reactivo_psi',
        'codigo_tipo',
        'codigo_area',
        'planteamiento',
        'instrucciones',
        'orden',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoTestPsicometrico::class, 'codigo_tipo', 'codigo_tipo');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(AreaVocacional::class, 'codigo_area', 'codigo_area');
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(OpcionPsicometrica::class, 'clave_reactivo_psi', 'clave_reactivo_psi');
    }
}
