<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatEstatusPerfil extends Model
{
    protected $table = 'cat_estatus_perfil';
    protected $primaryKey = 'cve_estatus_perfil';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'cve_estatus_perfil',
        'nombre_estatus',
        'es_activo',
    ];

    protected function casts(): array
    {
        return [
            'es_activo' => 'boolean',
        ];
    }
}
