<?php

// Dirección del archivo dentro del proyecto: carpeta app/Models.
namespace App\Models\Pagos;

// Piezas de Laravel que usa este modelo.
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Modelo Pagos: representa la tabla "pagos".
// Un pago es dinero que se ha COBRADO a un pagador: 150 € por transferencia el 20/11.
// No dice a qué factura va: eso es la tabla aplicaciones_pago. Así un pago puede repartirse
// entre varias facturas, y una factura pagarse con varios pagos.
// Jira: SCRUM-366 Gestionar pagos (367 a 370).
class Pagos extends Model
{
    // Nombre de la tabla en la base de datos.
    protected $table = 'pagos';

    protected $fillable = [
        'empresa_id',          // La empresa que cobra.
        'pagador_persona_id',  // Quién paga (el mismo que en sus facturas).
        'metodo_pago_id',      // Domiciliación, transferencia, efectivo, tarjeta (catálogo metodos_pago).
        'fecha',
        'importe',             // Mayor que cero (la base de datos lo exige).
        'referencia',          // Opcional: nº de transferencia, recibo...
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'importe' => 'decimal:2',
        ];
    }

    // A qué facturas se ha aplicado: $pago->aplicaciones
    public function aplicaciones(): HasMany
    {
        return $this->hasMany(AplicacionesPago::class, 'pago_id');
    }

    // Lo que queda del pago sin aplicar a ninguna factura.
    public function sinAplicar(): float
    {
        return round((float) $this->importe - (float) $this->aplicaciones()->sum('importe_aplicado'), 2);
    }
}