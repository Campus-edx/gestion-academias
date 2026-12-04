<?php

namespace App\Models\Reservas;

use App\Models\Espacios;
use App\Models\Sesiones\Sesiones;
use App\Models\UsuarioRol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservasEspacios extends Model
{
    protected $table = 'reservas_espacios';

    protected $fillable = [
        'espacio_id',
        'sesion_id',
        'reserva_periodica_id',
        'tipo',
        'motivo',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'asistentes_previstos',
        'estado',
        'resuelta_por_usuario_rol_id',
        'fecha_resolucion',
        'motivo_rechazo',
        'motivo_cancelacion',
        'observaciones',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'asistentes_previstos' => 'integer',
            'fecha_resolucion' => 'datetime',
        ];
    }

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacios::class, 'espacio_id');
    }

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(Sesiones::class, 'sesion_id');
    }

    public function reservaPeriodica(): BelongsTo
    {
        return $this->belongsTo(
            ReservasPeriodicas::class,
            'reserva_periodica_id'
        );
    }

    public function resueltaPor(): BelongsTo
    {
        return $this->belongsTo(
            UsuarioRol::class,
            'resuelta_por_usuario_rol_id'
        );
    }
}
