<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatModoTema extends Model
{
    protected $table = 'cat_modos_tema';
    protected $primaryKey = 'codigo_modo_tema';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_modo_tema',
        'nombre_modo',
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
        return $this->hasMany(PreferenciaUsuario::class, 'codigo_modo_tema', 'codigo_modo_tema');
    }
}
