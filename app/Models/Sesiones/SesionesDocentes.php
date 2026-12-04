<?php

namespace App\Models\Sesiones;

use App\Models\ProfesorEmpresa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesionesDocentes extends Model
{
    protected $table = 'sesion_docente';

    protected $fillable = [
        'sesion_id',
        'profesor_empresa_id',
        'persona_id_created',
        'persona_id_updated',
    ];

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(Sesiones::class, 'sesion_id');
    }

    public function profesorEmpresa(): BelongsTo
    {
        return $this->belongsTo(ProfesorEmpresa::class, 'profesor_empresa_id');
    }
}
