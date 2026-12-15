<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentoExpedido extends Model
{
    protected $table = 'documentos_expedidos';
    protected $primaryKey = 'folio_documento';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'folio_documento',
        'codigo_plantilla',
        'codigo_convocatoria',
        'codigo_tipo_documento',
        'tipo_destinatario',
        'curp_destinatario',
        'clave_plantel_destinatario',
        'nombre_impreso_destinatario',
        'texto_distincion',
        'sello_digital_hash',
        'cadena_original_firma',
        'codigo_qr_contenido',
        'fecha_expedicion',
        'expedido_por_curp',
        'codigo_estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_expedicion' => 'datetime',
        ];
    }

    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(PlantillaReconocimiento::class, 'codigo_plantilla', 'codigo_plantilla');
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(CatTipoDocumentoExpedido::class, 'codigo_tipo_documento', 'codigo_tipo_documento');
    }

    public function destinatarioPersona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp_destinatario', 'curp');
    }

    public function destinatarioPlantel(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel_destinatario', 'clave_plantel');
    }

    public function expedidor(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'expedido_por_curp', 'curp');
    }
}
