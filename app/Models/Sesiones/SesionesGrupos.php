<?php

namespace App\Models\Sesiones;

use App\Models\Grupos;
use App\Models\CursoModulo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesionesGrupos extends Model
{
    protected $table = 'sesion_grupo';

    protected $fillable = [
        'sesion_id',
        'grupo_id',
        'curso_modulo_id',
        'persona_id_created',
        'persona_id_updated',
    ];

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(Sesiones::class, 'sesion_id');
    }

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(Grupos::class, 'grupo_id');
    }

    public function cursoModulo(): BelongsTo
    {
        return $this->belongsTo(CursoModulo::class, 'curso_modulo_id');
    }
}
