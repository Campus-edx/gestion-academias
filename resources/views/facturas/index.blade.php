{{-- Listado y consultas de facturas (SCRUM-359, 365 y 376). Los importes y estados salen de v_facturas. --}}
@extends('plantillas.principal')

@section('title', 'Facturas')
@section('topbar', 'Facturas')

@section('content')

<div class="page-heading">
    <div>
        <h1>Facturas</h1>
        <p>Una factura por pagador y mes. No se borran: se anulan con una rectificativa.</p>
    </div>
    @can('facturas.emitir')
        <a class="btn btn-primary" href="{{ route('facturas.create') }}">Generar factura</a>
    @endcan
</div>

{{-- Filtros (SCRUM-376). Formulario GET: los filtros viajan en la dirección. --}}
<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('facturas.index') }}" class="form-grid">
            {{-- Empresa: solo si puede ver más de una (administrador general). --}}
            @if($empresasVisibles->count() > 1)
                <div class="form-group">
                    <label class="form-label" for="empresa_id">Empresa</label>
                    <select class="form-select" id="empresa_id" name="empresa_id">
                        @foreach($empresasVisibles as $empresa)
                            <option value="{{ $empresa->id }}" @selected((int) $empresaId === (int) $empresa->id)>{{ $empresa->nombre_comercial ?: $empresa->razon_social }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="form-group">
                <label class="form-label" for="pagador_persona_id">Pagador</label>
                <select class="form-select" id="pagador_persona_id" name="pagador_persona_id">
                    <option value="">Todos</option>
                    @foreach($pagadoresConFacturas as $pagador)
                        <option value="{{ $pagador->id }}" @selected((string) $pagadorId === (string) $pagador->id)>{{ $pagador->apellidos }}, {{ $pagador->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="estado">Estado de cobro</label>
                <select class="form-select" id="estado" name="estado">
                    @foreach(['' => 'Todas', 'pendiente' => 'Pendientes', 'pagada_parcial' => 'Pagadas en parte', 'pagada' => 'Pagadas', 'anulada' => 'Anuladas'] as $valor => $texto)
                        <option value="{{ $valor }}" @selected($estado === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="vencidas" value="1" @checked($soloVencidas)>
                    Solo vencidas
                </label>
            </div>
            <div class="form-actions">
                <button class="btn btn-secondary" type="submit">Filtrar</button>
                <a class="btn btn-secondary" href="{{ route('facturas.index') }}">Quitar filtros</a>
            </div>
        </form>
    </div>
</div>

{{-- Totales de lo filtrado (sin anuladas ni rectificativas, que se compensan). --}}
<div class="card">
    <div class="card-body">
        <div class="form-grid">
            @foreach(['facturado' => 'Facturado', 'cobrado' => 'Cobrado', 'pendiente' => 'Pendiente', 'vencido' => 'Pendiente y vencido'] as $clave => $texto)
                <div>
                    <div class="form-help">{{ $texto }}</div>
                    <strong>{{ number_format((float) $totales[$clave], 2, ',', '.') }} €</strong>
                    
                    @if($clave === 'facturado')
                    {{-- Línea informativa: el total de arriba lleva IVA; aquí se abre en base + IVA. --}}
                        <div class="form-help">
                        Base {{ number_format((float) $totales['base'], 2, ',', '.') }} €
                        + IVA {{ number_format((float) $totales['iva'], 2, ',', '.') }} €
                        </div>
                    @endif

                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Número</th><th>Pagador</th><th>Emisión</th><th>Vence</th><th>Total</th><th>Cobrado</th><th>Pendiente</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($facturas as $factura)
                    {{-- En las anuladas y las rectificativas, cobrado y pendiente no tienen sentido: raya. --}}
                    @php($cuenta = $factura->tipo_serie === 'ordinaria' && $factura->estado === 'emitida')
                    <tr>
                        <td>{{ $factura->numero_completo }}</td>
                        <td>{{ $factura->pagador_nombre }}</td>
                        <td>{{ \Carbon\Carbon::parse($factura->fecha_emision)->format('d/m/Y') }}</td>
                        <td>{{ \Carbon\Carbon::parse($factura->fecha_vencimiento)->format('d/m/Y') }}</td>
                        <td>{{ number_format((float) $factura->total, 2, ',', '.') }} €</td>
                        <td>{{ $cuenta ? number_format((float) $factura->cobrado, 2, ',', '.') . ' €' : '—' }}</td>
                        <td>{{ $cuenta ? number_format((float) $factura->pendiente, 2, ',', '.') . ' €' : '—' }}</td>
                        <td>@include('facturas.estado', ['factura' => $factura])</td>
                        <td class="actions">
                            <a class="btn btn-secondary btn-sm" href="{{ route('facturas.show', $factura->id) }}">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state">No hay facturas con estos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
