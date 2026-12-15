<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConvocatoriaRegla extends Model
{
    use SoftDeletes;

    protected $table = 'convocatoria_reglas';
    protected $primaryKey = 'codigo_convocatoria';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_convocatoria',
        'codigo_regla',
        'orden',
        'es_obligatoria',
        'parametro_especifico',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'es_obligatoria' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }

    public function regla(): BelongsTo
    {
        return $this->belongsTo(CatReglaLineamiento::class, 'codigo_regla', 'codigo_regla');
    }
}
