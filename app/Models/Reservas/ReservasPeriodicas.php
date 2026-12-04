<?php

namespace App\Models\Reservas;

use App\Models\Espacios;
use App\Models\HorariosGrupo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReservasPeriodicas extends Model
{
    protected $table = 'reservas_periodicas';

    protected $fillable = [
        'espacio_id',
        'tipo',
        'motivo',
        'fecha_inicio',
        'fecha_fin',
        'hora_inicio',
        'hora_fin',
        'estado',
        'observaciones',
        'persona_id_created',
        'persona_id_updated',
    ];

    //.................................. cast ...................................
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    //.................................. espacio ...................................
    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacios::class, 'espacio_id');
    }

    //.................................. dias ...................................
    public function dias(): HasMany
    {
        return $this->hasMany(ReservaPeriodicaDias::class, 'reserva_periodica_id');
    }

    //.................................. horariosGrupo ...................................
    public function horariosGrupo(): HasMany
    {
        return $this->hasMany(
            HorariosGrupo::class,
            'reserva_periodica_id'
        );
    }
}
