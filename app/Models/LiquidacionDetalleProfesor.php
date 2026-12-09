<?php

namespace App\Models\Liquidaciones;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiquidacionDetalleProfesor extends Model
{
    protected $table = 'liquidacion_detalles_profesor';

    protected $fillable = [
        'liquidacion_profesor_id',
        'tipo_concepto',
        'concepto',
        'cantidad',
        'precio_unitario',
        'importe',
        'orden',
        'persona_id_created',
        'persona_id_updated',
    ];

    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(LiquidacionProfesor::class, 'liquidacion_profesor_id');
    }
}
