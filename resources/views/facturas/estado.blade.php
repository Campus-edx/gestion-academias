{{-- Trozo de vista reutilizable: la etiqueta de estado de una factura (fila de v_facturas).
     Se usa en el listado y en la ficha con: @include('facturas.estado', ['factura' => $factura]) --}}
@if($factura->tipo_serie === 'rectificativa')
    <span class="badge badge-muted">Rectificativa</span>
@elseif($factura->estado_cobro === 'anulada')
    <span class="badge badge-muted">Anulada</span>
@elseif($factura->estado_cobro === 'pagada')
    <span class="badge badge-success">Pagada</span>
@elseif($factura->estado_cobro === 'pagada_parcial')
    <span class="badge badge-primary">Pagada en parte</span>
@else
    <span class="badge badge-primary">Pendiente</span>
@endif
{{-- vencida = 1: emitida, no pagada del todo y con la fecha de vencimiento pasada. --}}
@if($factura->vencida)
    <span class="badge badge-primary">Vencida</span>
@endif
