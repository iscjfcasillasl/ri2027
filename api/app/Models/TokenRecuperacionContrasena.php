<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenRecuperacionContrasena extends Model
{
    protected $table = 'tokens_recuperacion_contrasena';
    protected $primaryKey = 'id_token';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_token',
        'curp',
        'correo_acceso',
        'token_hash',
        'fecha_expiracion',
        'utilizado',
        'fecha_creacion',
    ];

    protected function casts(): array
    {
        return [
            'utilizado' => 'boolean',
            'fecha_expiracion' => 'datetime',
            'fecha_creacion' => 'datetime',
        ];
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'curp', 'curp');
    }
}
