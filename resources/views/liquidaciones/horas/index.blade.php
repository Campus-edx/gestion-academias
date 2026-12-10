@extends('plantillas.principal')

@section('title', 'Parte de horas')
@section('topbar', 'Parte de horas')

@section('content')
<div class="page-heading">
    <div>
        <h1>Parte mensual de horas</h1>
        <p>Genera el parte desde las sesiones y revísalo antes de liquidar.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('liquidaciones.index') }}">Volver a liquidaciones</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('liquidaciones.horas.index') }}" class="form-grid">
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
            <div class="form-actions">
                <button class="btn btn-secondary" type="submit">Filtrar</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Profesor</th><th>Empresa</th><th>Presenciales</th><th>Virtuales</th><th>Total</th><th>Sesiones</th><th>Ausencias</th><th>Liquidación</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($vinculaciones as $v)
                    @php($r = $resumen[$v->id] ?? null)
                    @php($liq = $liquidaciones[$v->id] ?? null)
                    <tr>
                        <td>{{ $v->profesor->persona->apellidos ?? '' }}, {{ $v->profesor->persona->nombre ?? '' }}</td>
                        <td>{{ $v->empresa->nombre_comercial ?: $v->empresa->razon_social }}</td>
                        <td>{{ number_format((float)($r->horas_presenciales ?? 0), 2, ',', '.') }}</td>
                        <td>{{ number_format((float)($r->horas_virtuales ?? 0), 2, ',', '.') }}</td>
                        <td><strong>{{ number_format((float)($r->horas_totales ?? 0), 2, ',', '.') }}</strong></td>
                        <td>{{ $r->sesiones ?? 0 }}</td>
                        <td>{{ $r->ausencias ?? 0 }}</td>
                        <td>{{ $liq->estado ?? 'sin generar/liquidar' }}</td>
                        <td class="actions" style="display:flex; gap:6px;">
                            <a class="btn btn-secondary btn-sm" href="{{ route('liquidaciones.horas.show', [$v->id, $anyo, $mes]) }}">Ver</a>
                            @if(!$liq || $liq->estado === 'borrador')
                                <form method="POST" action="{{ route('liquidaciones.horas.generar', [$v->id, $anyo, $mes]) }}">
                                    @csrf
                                    <button class="btn btn-secondary btn-sm" type="submit">Generar</button>
                                </form>
                            @endif
                            <a class="btn btn-primary btn-sm" href="{{ route('liquidaciones.create', ['profesor_empresa_id' => $v->id, 'anyo' => $anyo, 'mes' => $mes]) }}">Liquidar</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state">No hay vinculaciones autónomas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection