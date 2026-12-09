<?php

namespace App\Models;

use App\Models\Sesiones\SesionesDocentes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrosHorasProfesor extends Model
{
    protected $table = 'registros_horas_profesor';

    protected $fillable = [
        'sesion_docente_id',
        'profesor_empresa_id',
        'fecha',
        'tipo_sesion',
        'horas',
        'origen',
        'incidencia',
        'observaciones',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'horas' => 'decimal:2',
        ];
    }

    public function sesionDocente(): BelongsTo
    {
        return $this->belongsTo(SesionesDocentes::class, 'sesion_docente_id');
    }

    public function vinculacion(): BelongsTo
    {
        return $this->belongsTo(ProfesorEmpresa::class, 'profesor_empresa_id');
    }
}
