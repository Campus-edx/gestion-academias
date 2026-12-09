<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiposVinculacion extends Model
{
    protected $table = 'tipos_vinculacion';

    protected $fillable = [
        'codigo', 'nombre', 'activo', 'persona_id_created', 'persona_id_updated',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
