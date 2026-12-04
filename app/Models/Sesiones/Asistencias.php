<?php

namespace App\Models\Sesiones;

use App\Models\Inscripciones\Inscripciones;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asistencias extends Model
{
    protected $table = 'asistencias';

    protected $fillable = [
        'sesion_id',
        'inscripcion_id',
        'estado',
        'hora_llegada',
        'origen',
        'observaciones',
        'persona_id_created',
        'persona_id_updated',
    ];

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(Sesiones::class, 'sesion_id');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripciones::class, 'inscripcion_id');
    }
}
