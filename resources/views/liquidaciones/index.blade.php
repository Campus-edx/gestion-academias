@extends('plantillas.principal')

@section('title', 'Liquidaciones')
@section('topbar', 'Liquidaciones')

@section('content')
<div class="page-heading">
    <div>
        <h1>Liquidaciones de profesores</h1>
        <p>Genera borradores, revisa importes y aprueba.</p>
    </div>
    <div style="display:flex; gap:8px;">
        <a class="btn btn-secondary" href="{{ route('liquidaciones.horas.index') }}">Parte de horas</a>
        <a class="btn btn-primary" href="{{ route('liquidaciones.create') }}">Nueva liquidación</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('liquidaciones.index') }}" class="form-grid">
            @if($empresas->count() > 0)
                <div class="form-group">
                    <label class="form-label">Empresa</label>
                    <select class="form-select" name="empresa_id">
                        <option value="">Todas</option>
                        @foreach($empresas as $empresa)
                            <option value="{{ $empresa->id }}" @selected((string)$empresaId === (string)$empresa->id)>{{ $empresa->nombre_comercial ?: $empresa->razon_social }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="form-group">
                <label class="form-label">Año</label>
                <input class="form-input" type="number" name="anyo" value="{{ $anyo }}">
            </div>
            <div class="form-group">
                <label class="form-label">Mes</label>
                <input class="form-input" type="number" name="mes" min="1" max="12" value="{{ $mes }}">
            </div>
            <div class="form-group">
                <label class="form-label">Estado</label>
                <select class="form-select" name="estado">
                    <option value="">Todos</option>
                    @foreach(['borrador','pendiente_profesor','rechazada_profesor','pendiente_cuentas','rechazada_cuentas','aprobada','pagada','anulada'] as $e)
                        <option value="{{ $e }}" @selected($estado === $e)>{{ $e }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-actions">
                <button class="btn btn-secondary" type="submit">Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="form-grid">
            <div><div class="form-help">Bruto</div><strong>{{ number_format($totales['bruto'], 2, ',', '.') }} €</strong></div>
            <div><div class="form-help">IVA</div><strong>{{ number_format($totales['iva'], 2, ',', '.') }} €</strong></div>
            <div><div class="form-help">IRPF</div><strong>{{ number_format($totales['irpf'], 2, ',', '.') }} €</strong></div>
            <div><div class="form-help">Neto</div><strong>{{ number_format($totales['neto'], 2, ',', '.') }} €</strong></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Periodo</th><th>Profesor</th><th>Empresa</th><th>Modalidad</th>
                    <th>Horas P/V</th><th>Bruto</th><th>Neto</th><th>Estado</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($liquidaciones as $liq)
                    <tr>
                        <td>{{ $liq->mes }}/{{ $liq->anyo }}</td>
                        <td>{{ $liq->vinculacion->profesor->persona->apellidos ?? '' }}, {{ $liq->vinculacion->profesor->persona->nombre ?? '' }}</td>
                        <td>{{ $liq->vinculacion->empresa->nombre_comercial ?: $liq->vinculacion->empresa->razon_social }}</td>
                        <td>{{ $liq->modalidad->nombre ?? '—' }}</td>
                        <td>{{ number_format((float)$liq->horas_presenciales,2,',','.') }} / {{ number_format((float)$liq->horas_virtuales,2,',','.') }}</td>
                        <td>{{ number_format((float)$liq->importe_bruto,2,',','.') }} €</td>
                        <td>{{ number_format((float)$liq->importe_neto,2,',','.') }} €</td>
                        <td>{{ $liq->estado }}</td>
                        <td class="actions"><a class="btn btn-secondary btn-sm" href="{{ route('liquidaciones.show', $liq) }}">Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state">No hay liquidaciones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection