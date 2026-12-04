<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HorariosCentro extends Model
{
    protected $table = 'horarios_centro';

    protected $fillable = [
        'centro_id',
        'dia_semana',
        'hora_apertura',
        'hora_cierre',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
        ];
    }

    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centros::class, 'centro_id');
    }
}
