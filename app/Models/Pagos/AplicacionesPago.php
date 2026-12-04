<?php

// Dirección del archivo dentro del proyecto: carpeta app/Models.
namespace App\Models\Pagos;

// Piezas de Laravel que usa este modelo.
use Illuminate\Database\Eloquent\Model;

// Modelo AplicacionesPago: representa la tabla "aplicaciones_pago".
// Cada fila dice "de este pago, tantos euros van a esta factura".
// Lo cobrado de cada factura es la suma de sus aplicaciones: lo calcula v_facturas
// (cobrado, pendiente y estado_cobro). Por eso, al aplicar un pago, el estado de la factura
// cambia solo (SCRUM-375), sin tocar la tabla facturas.
// Único: (pago_id, factura_id): un pago aparece una sola vez en cada factura.
// Jira: SCRUM-371 Aplicar pagos a facturas (372 a 375).
class AplicacionesPago extends Model
{
    // Nombre de la tabla en la base de datos.
    protected $table = 'aplicaciones_pago';

    protected $fillable = [
        'pago_id',
        'factura_id',
        'importe_aplicado',   // Mayor que cero (la base de datos lo exige).
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'importe_aplicado' => 'decimal:2',
        ];
    }
}