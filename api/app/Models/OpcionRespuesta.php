<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpcionRespuesta extends Model
{
    protected $table = 'opciones_respuesta';
    protected $primaryKey = 'clave_reactivo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'clave_reactivo',
        'letra_opcion',
        'texto_opcion',
        'ruta_imagen',
        'es_correcta',
    ];

    protected function casts(): array
    {
        return [
            'es_correcta' => 'boolean',
        ];
    }

    public function reactivo(): BelongsTo
    {
        return $this->belongsTo(Reactivo::class, 'clave_reactivo', 'clave_reactivo');
    }
}
