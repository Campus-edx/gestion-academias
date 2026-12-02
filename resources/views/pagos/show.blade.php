{{-- Ficha de un pago: a qué facturas va y repartir lo que queda (SCRUM-371). --}}
@extends('plantillas.principal')

@section('title', 'Pago')
@section('topbar', 'Pagos')

@section('content')

<div class="page-heading">
    <div>
        <h1>Pago de {{ $pagador->nombre }} {{ $pagador->apellidos }}</h1>
        <p>{{ number_format((float) $pago->importe, 2, ',', '.') }} € · {{ $metodo }} · {{ $pago->fecha->format('d/m/Y') }}{{ $pago->referencia ? ' · ' . $pago->referencia : '' }}</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('pagos.index') }}">Volver al listado</a>
</div>

{{-- ═══════════ 1. A QUÉ FACTURAS VA ═══════════ --}}
<div class="card">
    <div class="card-body">
        <h2>Aplicado a facturas</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Factura</th><th>Total factura</th><th>De este pago</th><th>Le queda por pagar</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($aplicaciones as $aplicacion)
                        <tr>
                            <td><a href="{{ route('facturas.show', $aplicacion->factura_id) }}">{{ $aplicacion->numero_completo }}</a></td>
                            <td>{{ number_format((float) $aplicacion->total, 2, ',', '.') }} €</td>
                            <td>{{ number_format((float) $aplicacion->importe_aplicado, 2, ',', '.') }} €</td>
                            <td>{{ number_format((float) $aplicacion->pendiente, 2, ',', '.') }} €</td>
                            <td class="actions">
                                @can('pagos.registrar')
                                    <form method="POST" action="{{ route('pagos.aplicaciones.quitar', [$pago, $aplicacion->id]) }}" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Quitar</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">Todavía no se ha aplicado a ninguna factura.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p><strong>Sin aplicar:</strong> {{ number_format($sinAplicar, 2, ',', '.') }} €</p>
    </div>
</div>

{{-- ═══════════ 2. REPARTIR LO QUE QUEDA ═══════════ --}}
@can('pagos.registrar')
    @if($sinAplicar > 0)
        <div class="card">
            <div class="card-body">
                <h2>Repartir entre sus facturas pendientes</h2>
                <p class="form-help">Escribe cuánto va a cada una. Se propone pagar las más antiguas primero; cámbialo si hace falta.</p>

                @if($pendientes->isEmpty())
                    <p class="empty-state">Este pagador no tiene facturas pendientes. El importe se queda sin aplicar hasta que tenga una.</p>
                @else
                    <form method="POST" action="{{ route('pagos.aplicaciones.store', $pago) }}">
                        @csrf
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr><th>Factura</th><th>Emisión</th><th>Total</th><th>Pendiente</th><th>Aplicar (€)</th></tr>
                                </thead>
                                <tbody>
                                    {{-- Propuesta: se va llenando de la más antigua a la más nueva con lo que queda del pago. --}}
                                    @php($resto = $sinAplicar)
                                    @foreach($pendientes as $factura)
                                        @php($propuesta = min($resto, (float) $factura->pendiente))
                                        @php($resto -= $propuesta)
                                        <tr>
                                            <td>{{ $factura->numero_completo }}</td>
                                            <td>{{ \Carbon\Carbon::parse($factura->fecha_emision)->format('d/m/Y') }}</td>
                                            <td>{{ number_format((float) $factura->total, 2, ',', '.') }} €</td>
                                            <td>{{ number_format((float) $factura->pendiente, 2, ',', '.') }} €</td>
                                            {{-- name="importes[12]": llega una lista [id de factura => importe]. --}}
                                            <td><input class="form-control" type="number" step="0.01" min="0" name="importes[{{ $factura->id }}]"
                                                       aria-label="Aplicar a {{ $factura->numero_completo }}"
                                                       value="{{ old('importes.' . $factura->id, $propuesta > 0 ? number_format($propuesta, 2, '.', '') : '') }}"></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="form-actions">
                            <button class="btn btn-primary" type="submit">Aplicar</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
@endcan
@endsection
