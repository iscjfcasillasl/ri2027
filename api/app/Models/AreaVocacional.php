<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AreaVocacional extends Model
{
    protected $table = 'cat_areas_vocacionales';
    protected $primaryKey = 'codigo_area';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'codigo_area',
        'nombre',
        'descripcion',
        'perfil_ocupacional_general',
    ];

    public function reactivos(): HasMany
    {
        return $this->hasMany(ReactivoPsicometrico::class, 'codigo_area', 'codigo_area');
    }
}
