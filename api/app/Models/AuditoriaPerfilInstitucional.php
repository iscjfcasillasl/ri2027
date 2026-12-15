<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriaPerfilInstitucional extends Model
{
    protected $table = 'auditoria_perfil_institucional';
    protected $primaryKey = 'id_auditoria';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'id_auditoria',
        'clave_plantel',
        'curp_usuario',
        'accion',
        'campo_modificado',
        'valor_anterior',
        'valor_nuevo',
        'direccion_ip',
        'agente_usuario',
        'fecha_cambio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cambio' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curp_usuario', 'curp');
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(PerfilInstitucionalItnn::class, 'clave_plantel', 'clave_plantel');
    }
}
