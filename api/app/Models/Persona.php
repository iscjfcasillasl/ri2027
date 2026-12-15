<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Persona extends Model
{
    protected $table = 'personas';
    protected $primaryKey = 'curp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'curp',
        'nombre',
        'primer_apellido',
        'segundo_apellido',
        'codigo_genero',
        'fecha_nacimiento',
        'telefono',
        'correo_electronico',
        'codigo_postal',
        'id_asentamiento',
        'calle',
        'numero_exterior',
        'numero_interior',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'fecha_registro' => 'datetime',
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

    public function alumno(): HasOne
    {
        return $this->hasOne(Alumno::class, 'curp', 'curp');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombre} {$this->primer_apellido} {$this->segundo_apellido}");
    }
}
