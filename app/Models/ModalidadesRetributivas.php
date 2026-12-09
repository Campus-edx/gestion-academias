<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModalidadesRetributivas extends Model
{
   protected $table = 'modalidades_retributivas';

    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'activo',
        'persona_id_created', 'persona_id_updated',
    ];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }
}
