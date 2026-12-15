<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackConvocatoria extends Model
{
    protected $table = 'tracks_convocatoria';
    protected $primaryKey = 'codigo_track';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_track',
        'codigo_convocatoria',
        'nombre',
        'carrera_alineada',
        'color_hex',
        'icono',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }
}
