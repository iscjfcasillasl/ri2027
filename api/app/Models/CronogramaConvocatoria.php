<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CronogramaConvocatoria extends Model
{
    protected $table = 'cronograma_convocatoria';
    protected $primaryKey = 'codigo_hito';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_hito',
        'codigo_convocatoria',
        'orden',
        'fecha_texto',
        'fecha_inicio',
        'fecha_fin',
        'actividad',
        'sede_canal',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }
}
