<?php

namespace App\Models\Facturas;

// Piezas de Laravel que usa este modelo.
use Illuminate\Database\Eloquent\Model;

// Modelo SeriesFactura: representa la tabla "series_factura".
// Una serie es un contador de números de factura: uno por empresa, año y tipo.
//   · tipo 'ordinaria'     → código 'F' → F2026-00001, F2026-00002...
//   · tipo 'rectificativa' → código 'R' → R2026-00001... (las que anulan otra)
// ultimo_numero es el último número usado. Para sacar el siguiente se suma 1 DENTRO de una
// transacción con lockForUpdate(), para que dos personas facturando a la vez no saquen el mismo.
// No hay pantalla: la serie de cada año se crea sola con su primera factura (FacturasController).
class SeriesFactura extends Model
{
    // Nombre de la tabla en la base de datos.
    protected $table = 'series_factura';

    protected $fillable = [
        'empresa_id',
        'codigo',             // 'F' o 'R'.
        'tipo',               // 'ordinaria' o 'rectificativa'.
        'anio',
        'ultimo_numero',
        'persona_id_created',
        'persona_id_updated',
    ];

    // Código de cada tipo de serie.
    public const CODIGOS = ['ordinaria' => 'F', 'rectificativa' => 'R'];
}
