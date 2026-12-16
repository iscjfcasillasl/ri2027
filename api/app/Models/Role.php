<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $table = 'cat_roles';
    protected $primaryKey = 'codigo_rol';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_rol',
        'nombre',
        'descripcion',
    ];

    public function getNameAttribute(): string
    {
        return (string) ($this->attributes['nombre'] ?? $this->attributes['codigo_rol'] ?? '');
    }

    public function getIdAttribute(): string
    {
        return (string) ($this->attributes['codigo_rol'] ?? '');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'codigo_rol', 'codigo_rol');
    }
}
