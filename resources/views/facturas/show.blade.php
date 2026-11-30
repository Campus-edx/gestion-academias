{{-- Ficha de una factura: cabecera, líneas con sus importes y totales (SCRUM-363, 364 y 365). --}}
@extends('plantillas.principal')

@section('title', 'Factura ' . $factura->numero_completo)
@section('topbar', 'Facturas')

@section('content')

<div class="page-heading">
    <div>
        <h1>Factura {{ $factura->numero_completo }} @include('facturas.estado', ['factura' => $factura])</h1>
        {{-- Enlaces entre la factura anulada y su rectificativa. --}}
        @if($rectificativa)
            <p>Anulada por la rectificativa <a href="{{ route('facturas.show', $rectificativa->id) }}">{{ $rectificativa->numero_completo }}</a>.</p>
        @endif
        @if($rectificada)
            <p>Anula la factura <a href="{{ route('facturas.show', $rectificada->id) }}">{{ $rectificada->numero_completo }}</a>.</p>
        @endif
    </div>
    <a class="btn btn-secondary" href="{{ route('facturas.index') }}">Volver al listado</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="form-grid">
            <div><strong>Pagador</strong><div>{{ $factura->pagador_nombre }} · {{ $factura->pagador_documento }}</div></div>
            <div><strong>Emisión</strong><div>{{ \Carbon\Carbon::parse($factura->fecha_emision)->format('d/m/Y') }}</div></div>
            <div><strong>Vencimiento</strong><div>{{ \Carbon\Carbon::parse($factura->fecha_vencimiento)->format('d/m/Y') }}</div></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Concepto</th><th>Cantidad</th><th>Precio</th><th>Descuento</th><th>Base</th><th>IVA</th><th>Total</th></tr>
            </thead>
            <tbody>
                {{-- Base, IVA y total de cada línea los calcula la vista v_lineas_factura. --}}
                @foreach($lineas as $linea)
                    <tr>
                        <td>{{ $linea->concepto }}</td>
                        <td>{{ rtrim(rtrim(number_format((float) $linea->cantidad, 2, ',', '.'), '0'), ',') }}</td>
                        <td>{{ number_format((float) $linea->precio_unitario, 2, ',', '.') }} €</td>
                        <td>{{ number_format((float) $linea->descuento_importe, 2, ',', '.') }} €</td>
                        <td>{{ number_format((float) $linea->base_imponible, 2, ',', '.') }} €</td>
                        <td>{{ number_format((float) $linea->importe_iva, 2, ',', '.') }} € ({{ rtrim(rtrim(number_format((float) $linea->iva_porcentaje, 2, ',', '.'), '0'), ',') }} %)</td>
                        <td>{{ number_format((float) $linea->total_linea, 2, ',', '.') }} €</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4"><strong>Totales</strong></td>
                    <td><strong>{{ number_format((float) $factura->base_imponible, 2, ',', '.') }} €</strong></td>
                    <td><strong>{{ number_format((float) $factura->total_iva, 2, ',', '.') }} €</strong></td>
                    <td><strong>{{ number_format((float) $factura->total, 2, ',', '.') }} €</strong></td></tr>
                @if($factura->tipo_serie === 'ordinaria')
                    <tr><td colspan="6">Cobrado</td><td>{{ number_format((float) $factura->cobrado, 2, ',', '.') }} €</td></tr>
                    <tr><td colspan="6">Pendiente</td><td>{{ number_format((float) $factura->pendiente, 2, ',', '.') }} €</td></tr>
                @endif
            </tfoot>
        </table>
    </div>
</div>

{{-- NUEVO (capítulo de pagos): los cobros de esta factura y un atajo para registrar uno. --}}
@if($factura->tipo_serie === 'ordinaria')
    <div class="card">
        <div class="card-body">
            <h2>Cobros</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Fecha</th><th>Método</th><th>Importe aplicado</th><th></th></tr></thead>
                    <tbody>
                        @forelse($cobros as $cobro)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($cobro->fecha)->format('d/m/Y') }}</td>
                                <td>{{ $cobro->metodo }}</td>
                                <td>{{ number_format((float) $cobro->importe_aplicado, 2, ',', '.') }} €</td>
                                {{-- Los pagos solo se abren desde su empresa. --}}
                                {{-- Route::has: el botón solo sale cuando la pantalla de pagos ya está en el proyecto. --}}
                                <td class="actions">@if($esDeMiEmpresa && Route::has('pagos.show'))<a class="btn btn-secondary btn-sm" href="{{ route('pagos.show', $cobro->pago_id) }}">Ver pago</a>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty-state">Sin cobros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{-- Atajo: registrar un pago con el pagador ya elegido (?pagador_persona_id=…). --}}
            {{-- Route::has: el botón solo sale cuando la pantalla de pagos ya está en el proyecto. --}}
            @if($esDeMiEmpresa && $factura->estado === 'emitida' && (float) $factura->pendiente > 0 && Route::has('pagos.create'))
                @can('pagos.registrar')
                    <div class="form-actions">
                        <a class="btn btn-primary" href="{{ route('pagos.create', ['pagador_persona_id' => $factura->pagador_persona_id]) }}">Registrar cobro</a>
                    </div>
                @endcan
            @endif
        </div>
    </div>
@endif

{{-- Anular: solo facturas ordinarias emitidas y con permiso. Se pide confirmación al navegador. --}}
@if($esDeMiEmpresa && $factura->tipo_serie === 'ordinaria' && $factura->estado === 'emitida')
    @can('facturas.emitir')
        <form method="POST" action="{{ route('facturas.anular', $factura->id) }}"
              onsubmit="return confirm('¿Anular la factura {{ $factura->numero_completo }}? Se emitirá una rectificativa.');">
            @csrf
            @method('PUT')
            <div class="form-actions">
                <button class="btn btn-danger" type="submit">Anular con rectificativa</button>
            </div>
        </form>
    @endcan
@endif
@endsection
