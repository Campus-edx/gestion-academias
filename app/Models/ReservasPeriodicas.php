<?php

namespace App\Models;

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

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacios::class, 'espacio_id');
    }

    public function dias(): HasMany
    {
        return $this->hasMany(ReservaPeriodicaDias::class, 'reserva_periodica_id');
    }
}