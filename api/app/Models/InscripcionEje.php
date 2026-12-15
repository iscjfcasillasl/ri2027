<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InscripcionEje extends Model
{
    protected $table = 'inscripciones_ejes';
    protected $primaryKey = 'folio_inscripcion';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'folio_inscripcion',
        'codigo_eje',
        'curp_docente_asesor',
    ];

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'folio_inscripcion', 'folio_inscripcion');
    }
}
