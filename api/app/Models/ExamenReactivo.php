<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamenReactivo extends Model
{
    protected $table = 'examenes_reactivos';
    protected $primaryKey = 'folio_examen';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'folio_examen',
        'clave_reactivo',
        'orden_presentacion',
    ];

    protected function casts(): array
    {
        return [
            'orden_presentacion' => 'integer',
        ];
    }

    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'folio_examen', 'folio_examen');
    }

    public function reactivo(): BelongsTo
    {
        return $this->belongsTo(Reactivo::class, 'clave_reactivo', 'clave_reactivo');
    }
}
