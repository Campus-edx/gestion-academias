<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TiposEspacio extends Model
{
    protected $table = 'tipos_espacio';

    protected $fillable = [
        'codigo',
        'nombre',
        'activo',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function espacios(): HasMany
    {
        return $this->hasMany(Espacios::class, 'tipo_espacio_id');
    }
}