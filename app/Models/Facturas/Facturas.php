<?php

namespace App\Models\Facturas;

// Piezas de Laravel que usa este modelo.
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Modelo Facturas: representa la tabla "facturas".
// Una factura es a UN pagador (el alumno o un tutor) y agrupa todo lo que paga en un periodo
// (por ejemplo, las matrículas de dos hermanos). Sus líneas están en lineas_factura.
// La tabla NO guarda totales, ni lo cobrado, ni si está vencida: todo eso lo calcula la vista
// v_facturas. Los datos del pagador SÍ se copian (nombre, documento): una factura no cambia
// aunque luego cambie la ficha de la persona.
// Una factura no se borra: se ANULA y se emite una rectificativa con los importes en negativo.
// Jira: SCRUM-359 Generar facturas (360 a 365).
class Facturas extends Model
{
    // Nombre de la tabla en la base de datos.
    protected $table = 'facturas';

    protected $fillable = [
        'serie_factura_id',
        'numero',                 // Número dentro de su serie: 1, 2, 3...
        'pagador_persona_id',
        'pagador_nombre',         // Copia: "Pablo Sanz".
        'pagador_documento',      // Copia: su DNI/NIE. Obligatorio en una factura.
        'pagador_direccion',      // Copia (opcional hasta que existan las direcciones).
        'fecha_emision',
        'fecha_vencimiento',      // Hasta cuándo se puede pagar sin estar vencida.
        'estado',                 // 'emitida' o 'anulada'.
        'factura_rectificada_id', // Solo en las rectificativas: la factura que anulan.
        'persona_id_created',
        'persona_id_updated',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
        ];
    }

    // Su serie: $factura->serie->codigo
    public function serie(): BelongsTo
    {
        return $this->belongsTo(SeriesFactura::class, 'serie_factura_id');
    }

    // Sus líneas: $factura->lineas
    public function lineas(): HasMany
    {
        return $this->hasMany(LineasFactura::class, 'factura_id');
    }
}
