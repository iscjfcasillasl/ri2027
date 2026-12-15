<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdentidadInstitucional extends Model
{
    protected $table = 'identidad_institucional';
    protected $primaryKey = 'codigo_institucion';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'codigo_institucion',
        'nombre_oficial',
        'siglas',
        'lema',
        'ruta_logotipo_svg',
        'ruta_logotipo_webp',
        'ruta_logotipo_png',
        'dimension_ancho',
        'dimension_alto',
        'direccion_fiscal',
        'telefono_contacto',
        'correo_contacto',
        'enlace_portal_oficial',
        'enlace_transparencia',
        'redes_sociales_usuario',
        'texto_legal_derechos',
        'vigencia_anio',
        'activo',
    ];

    protected $casts = [
        'dimension_ancho' => 'integer',
        'dimension_alto' => 'integer',
        'vigencia_anio' => 'integer',
        'activo' => 'boolean',
    ];
}
