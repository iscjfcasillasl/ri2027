<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Docente extends Model
{
    protected $table = 'docentes';
    protected $primaryKey = 'curp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'curp',
        'clave_plantel_adscripcion',
        'cedula_profesional',
        'especialidad',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp', 'curp');
    }

    public function plantel(): BelongsTo
    {
        return $this->belongsTo(PlantelMedioSuperior::class, 'clave_plantel_adscripcion', 'clave_plantel');
    }

    public function cuentaAcceso(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curp', 'curp');
    }

    public function reactivos(): HasMany
    {
        return $this->hasMany(Reactivo::class, 'curp_autor', 'curp');
    }
}
