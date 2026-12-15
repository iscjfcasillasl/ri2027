<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AuditoriaPerfilUsuario extends Model
{
    protected $table = 'auditoria_perfil_usuario';
    protected $primaryKey = 'id_auditoria';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_auditoria',
        'curp_usuario',
        'curp_modificador',
        'campo_modificado',
        'valor_anterior',
        'valor_nuevo',
        'fecha_cambio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cambio' => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id_auditoria)) {
                $model->id_auditoria = (string) Str::uuid();
            }
        });
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curp_usuario', 'curp');
    }

    public function modificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curp_modificador', 'curp');
    }
}
