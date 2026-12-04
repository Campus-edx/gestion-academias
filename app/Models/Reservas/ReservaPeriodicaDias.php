<?php

namespace App\Models\Reservas;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservaPeriodicaDias extends Model
{
    protected $table = 'reserva_periodica_dias';

    protected $fillable = [
        'reserva_periodica_id',
        'dia_semana',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
        ];
    }

    public function reservaPeriodica(): BelongsTo
    {
        return $this->belongsTo(
            ReservasPeriodicas::class,
            'reserva_periodica_id'
        );
    }
}
