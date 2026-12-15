<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatTipoDocumentoExpedido extends Model
{
    protected $table = 'cat_tipos_documento_expedido';
    protected $primaryKey = 'codigo_tipo_documento';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'codigo_tipo_documento',
        'nombre',
        'descripcion',
        'destinatario_tipo',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function plantillas(): HasMany
    {
        return $this->hasMany(PlantillaReconocimiento::class, 'codigo_tipo_documento', 'codigo_tipo_documento');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoExpedido::class, 'codigo_tipo_documento', 'codigo_tipo_documento');
    }
}
