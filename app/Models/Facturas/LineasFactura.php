<?php

namespace App\Models\Facturas;

// Piezas de Laravel que usa este modelo.
use Illuminate\Database\Eloquent\Model;

// Modelo LineasFactura: representa la tabla "lineas_factura".
// Cada línea es un concepto de la factura: "Inglés B1 · G1 (11/2026)".
// Se COPIAN el precio, el descuento y el IVA del momento: si mañana cambia la tarifa,
// la factura de hoy no cambia. Base, IVA y total de cada línea los calcula la vista v_lineas_factura:
//   base = cantidad × precio_unitario − descuento_importe
//   IVA  = base × iva_porcentaje / 100
class LineasFactura extends Model
{
    // Nombre de la tabla en la base de datos.
    protected $table = 'lineas_factura';

    protected $fillable = [
        'factura_id',
        'inscripcion_id',     // De qué matrícula sale (vacía si es un concepto suelto).
        'concepto',
        'cantidad',           // 1 normalmente; -1 en una rectificativa.
        'precio_unitario',    // El importe de la tarifa, sin IVA.
        'descuento_importe',  // Euros que se descuentan (ya calculados si el descuento era un %).
        'iva_porcentaje',
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio_unitario' => 'decimal:2',
            'descuento_importe' => 'decimal:2',
            'iva_porcentaje' => 'decimal:2',
        ];
    }
}