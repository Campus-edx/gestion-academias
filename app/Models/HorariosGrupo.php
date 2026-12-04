<?php

namespace App\Models;

use App\Models\Reservas\ReservasPeriodicas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HorariosGrupo extends Model
{
    protected $table = 'horarios_grupo';

    protected $fillable = [
        'grupo_id',
        'reserva_periodica_id',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
        ];
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupos::class, 'grupo_id');
    }

    public function reservaPeriodica(): BelongsTo
    {
        return $this->belongsTo(
            ReservasPeriodicas::class,
            'reserva_periodica_id'
        );
    }
}
