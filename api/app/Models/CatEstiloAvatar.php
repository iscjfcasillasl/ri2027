<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatEstiloAvatar extends Model
{
    protected $table = 'cat_estilos_avatar';
    protected $primaryKey = 'codigo_estilo_avatar';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_estilo_avatar',
        'nombre_estilo',
        'descripcion',
        'es_activo',
    ];

    protected function casts(): array
    {
        return [
            'es_activo' => 'boolean',
        ];
    }

    public function preferencias(): HasMany
    {
        return $this->hasMany(PreferenciaUsuario::class, 'codigo_estilo_avatar', 'codigo_estilo_avatar');
    }
}
