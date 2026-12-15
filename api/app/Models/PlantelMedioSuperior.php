<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlantelMedioSuperior extends Model
{
    use SoftDeletes;

    protected $table = 'planteles_medio_superior';
    protected $primaryKey = 'clave_plantel';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'clave_plantel',
        'codigo_subsistema',
        'nombre',
        'nombre_corto',
        'codigo_postal',
        'id_asentamiento',
        'calle_y_numero',
        'telefono_contacto',
        'correo_contacto',
        'activo',
        'participa_evento',
        'tipo_sostenimiento',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'participa_evento' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function asentamiento(): BelongsTo
    {
        return $this->belongsTo(Asentamiento::class, 'id_asentamiento', 'id_asentamiento');
    }

    public function codigoPostal(): BelongsTo
    {
        return $this->belongsTo(CodigoPostal::class, 'codigo_postal', 'codigo_postal');
    }

    public function catSubsistema(): BelongsTo
    {
        return $this->belongsTo(CatSubsistema::class, 'codigo_subsistema', 'codigo_subsistema');
    }

    public function subsistema(): BelongsTo
    {
        return $this->catSubsistema();
    }

    public function configuracion(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PlantelConfiguracion::class, 'clave_plantel', 'clave_plantel');
    }

    public function historicoDirectores(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(HistorialDirectorPlantel::class, 'clave_plantel', 'clave_plantel');
    }

    public function directorActivo(): ?Director
    {
        return $this->historicoDirectores()
            ->where('codigo_estado', 'ACT')
            ->first()?->director;
    }
}
