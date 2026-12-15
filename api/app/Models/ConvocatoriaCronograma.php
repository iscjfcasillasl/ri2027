<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConvocatoriaCronograma extends Model
{
    use SoftDeletes;

    protected $table = 'convocatoria_cronograma';
    protected $primaryKey = 'codigo_cronograma';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_cronograma',
        'codigo_convocatoria',
        'codigo_tipo_actividad',
        'titulo_actividad',
        'fecha_inicio',
        'fecha_fin',
        'modalidad',
        'sede_o_enlace',
        'es_hito_critico',
        'orden',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'es_hito_critico' => 'boolean',
            'orden' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }

    public function tipoActividad(): BelongsTo
    {
        return $this->belongsTo(CatTipoActividad::class, 'codigo_tipo_actividad', 'codigo_tipo_actividad');
    }
}
