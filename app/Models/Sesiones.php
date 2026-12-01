<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sesiones extends Model
{
    protected $table = 'sesiones';

    protected $fillable = [
        'fecha',
        'hora_inicio',
        'hora_fin',
        'modalidad',
        'enlace',
        'estado',
        'observaciones',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }

    public function reservaEspacio(): HasOne
    {
        return $this->hasOne(ReservasEspacios::class, 'sesion_id');
    }
}