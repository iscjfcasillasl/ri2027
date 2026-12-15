<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConvocatoriaObjetivoEspecifico extends Model
{
    use SoftDeletes;

    protected $table = 'convocatoria_objetivos_especificos';
    protected $primaryKey = 'codigo_convocatoria';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_convocatoria',
        'orden',
        'objetivo_especifico',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }
}
