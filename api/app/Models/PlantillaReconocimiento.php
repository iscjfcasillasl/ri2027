<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlantillaReconocimiento extends Model
{
    protected $table = 'plantillas_reconocimientos';
    protected $primaryKey = 'codigo_plantilla';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'codigo_plantilla',
        'nombre_plantilla',
        'codigo_tipo_documento',
        'codigo_convocatoria',
        'ruta_encabezado',
        'ruta_fondo',
        'ruta_pie_pagina',
        'color_texto_principal',
        'color_texto_acento',
        'fuente_familia',
        'orientacion',
        'texto_introductorio',
        'texto_motivo',
        'texto_legal_acreditacion',
        'nombre_firmante_1',
        'cargo_firmante_1',
        'ruta_sello_o_firma_1',
        'nombre_firmante_2',
        'cargo_firmante_2',
        'ruta_sello_o_firma_2',
        'algoritmo_firma',
        'incluye_codigo_qr',
        'url_validacion_base',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'incluye_codigo_qr' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(CatTipoDocumentoExpedido::class, 'codigo_tipo_documento', 'codigo_tipo_documento');
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class, 'codigo_convocatoria', 'codigo_convocatoria');
    }

    public function documentosExpedidos(): HasMany
    {
        return $this->hasMany(DocumentoExpedido::class, 'codigo_plantilla', 'codigo_plantilla');
    }
}
