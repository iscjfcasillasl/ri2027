<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EstimuloConvocatoria extends Model
{
    protected $table = 'estimulos_convocatoria';
    protected $primaryKey = 'codigo_estimulo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_estimulo',
        'codigo_convocatoria',
        'tipo_destinatario',
        'titulo',
        'descripcion',
    ];

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }
}
