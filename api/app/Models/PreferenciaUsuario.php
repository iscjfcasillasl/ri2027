<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreferenciaUsuario extends Model
{
    protected $table = 'preferencias_usuario';
    protected $primaryKey = 'curp';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'curp',
        'codigo_modo_tema',
        'sidebar_colapsado',
        'codigo_estilo_avatar',
        'ultimo_modulo',
        'fecha_creacion',
        'fecha_actualizacion',
    ];

    protected function casts(): array
    {
        return [
            'sidebar_colapsado' => 'boolean',
            'fecha_creacion' => 'datetime',
            'fecha_actualizacion' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curp', 'curp');
    }

    public function modoTema(): BelongsTo
    {
        return $this->belongsTo(CatModoTema::class, 'codigo_modo_tema', 'codigo_modo_tema');
    }

    public function estiloAvatar(): BelongsTo
    {
        return $this->belongsTo(CatEstiloAvatar::class, 'codigo_estilo_avatar', 'codigo_estilo_avatar');
    }

    // Accessors para interoperabilidad de nombres en frontend y JSON
    public function getThemeModeAttribute(): string
    {
        return (string) ($this->attributes['codigo_modo_tema'] ?? 'system');
    }

    public function setThemeModeAttribute(string $value): void
    {
        $this->attributes['codigo_modo_tema'] = in_array($value, ['light', 'dark', 'system'], true) ? $value : 'system';
    }

    public function getSidebarCollapsedAttribute(): bool
    {
        return (bool) ($this->attributes['sidebar_colapsado'] ?? false);
    }

    public function setSidebarCollapsedAttribute($value): void
    {
        $this->attributes['sidebar_colapsado'] = (bool) $value ? 1 : 0;
    }

    public function getAvatarStyleAttribute(): string
    {
        return (string) ($this->attributes['codigo_estilo_avatar'] ?? 'auto');
    }

    public function setAvatarStyleAttribute(string $value): void
    {
        $this->attributes['codigo_estilo_avatar'] = in_array($value, ['auto', 'genero', 'iniciales', 'imagen', 'teki'], true) ? $value : 'auto';
    }

    public function getLastModuleAttribute(): string
    {
        return (string) ($this->attributes['ultimo_modulo'] ?? 'dashboard');
    }

    public function setLastModuleAttribute(?string $value): void
    {
        $this->attributes['ultimo_modulo'] = $value ?: 'dashboard';
    }
}
