<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpcionPsicometrica extends Model
{
    protected $table = 'opciones_psicometricas';
    protected $primaryKey = 'clave_reactivo_psi'; // Composite PK handled by queries
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'clave_reactivo_psi',
        'letra_opcion',
        'texto_opcion',
        'es_correcta',
        'valor_ponderacion',
    ];

    protected function casts(): array
    {
        return [
            'es_correcta' => 'boolean',
            'valor_ponderacion' => 'integer',
        ];
    }

    public function reactivo(): BelongsTo
    {
        return $this->belongsTo(ReactivoPsicometrico::class, 'clave_reactivo_psi', 'clave_reactivo_psi');
    }
}
