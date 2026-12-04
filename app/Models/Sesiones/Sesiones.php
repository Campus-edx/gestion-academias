<?php

namespace App\Models\Sesiones;

use App\Models\Reservas\ReservasEspacios;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function grupos(): HasMany
    {
        return $this->hasMany(SesionesGrupos::class, 'sesion_id');
    }

    public function docentes(): HasMany
    {
        return $this->hasMany(SesionesDocentes::class, 'sesion_id');
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(Asistencias::class, 'sesion_id');
    }
}
