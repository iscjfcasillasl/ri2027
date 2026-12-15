<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MedioInstitucional extends Model
{
    protected $table = 'medios_institucionales';
    protected $primaryKey = 'id_medio';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = true;

    protected $fillable = [
        'id_medio',
        'clave_plantel',
        'cve_tipo_medio',
        'nombre_archivo',
        'ruta_archivo',
        'tipo_mime',
        'peso_bytes',
        'texto_alternativo',
        'es_principal',
        'cve_estatus_perfil',
        'curp_creador',
    ];

    protected function casts(): array
    {
        return [
            'es_principal' => 'boolean',
            'peso_bytes'   => 'integer',
            'created_at'   => 'datetime',
            'updated_at'   => 'datetime',
        ];
    }

    public function tipoMedio(): BelongsTo
    {
        return $this->belongsTo(CatTipoMedioInstitucional::class, 'cve_tipo_medio', 'cve_tipo_medio');
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(PerfilInstitucionalItnn::class, 'clave_plantel', 'clave_plantel');
    }

    public function getUrlAttribute(): string
    {
        if (str_starts_with($this->ruta_archivo, 'http://') || str_starts_with($this->ruta_archivo, 'https://')) {
            return $this->ruta_archivo;
        }

        if (Storage::disk('public')->exists($this->ruta_archivo)) {
            return asset('storage/' . $this->ruta_archivo);
        }

        return asset($this->ruta_archivo);
    }
}
