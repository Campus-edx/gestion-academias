<?php

namespace App\Models;

use App\Models\Reservas\ReservasEspacios;
use App\Models\Reservas\ReservasPeriodicas;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Espacios extends Model
{
    protected $table = 'espacios';

    protected $fillable = [
        'centro_id',
        'tipo_espacio_id',
        'nombre',
        'ubicacion',
        'capacidad',
        'superficie_m2',
        'reservable',
        'requiere_aprobacion',
        'observaciones',
        'activo',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'capacidad' => 'integer',
            'superficie_m2' => 'decimal:2',
            'reservable' => 'boolean',
            'requiere_aprobacion' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centros::class, 'centro_id');
    }

    public function tipoEspacio(): BelongsTo
    {
        return $this->belongsTo(TiposEspacio::class, 'tipo_espacio_id');
    }

    public function reservasPeriodicas(): HasMany
    {
        return $this->hasMany(ReservasPeriodicas::class, 'espacio_id');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(ReservasEspacios::class, 'espacio_id');
    }
}
