@extends('plantillas.principal')

@section('title', 'Parte de horas')
@section('topbar', 'Detalle parte de horas')

@section('content')
<div class="page-heading">
    <div>
        <h1>Parte de horas — {{ $mes }}/{{ $anyo }}</h1>
        <p>
            {{ $profesorEmpresa->profesor->persona->nombre ?? '' }} {{ $profesorEmpresa->profesor->persona->apellidos ?? '' }}
            — {{ $profesorEmpresa->empresa->nombre_comercial ?: $profesorEmpresa->empresa->razon_social }}
        </p>
    </div>
    <a class="btn btn-secondary" href="{{ route('liquidaciones.horas.index', ['anyo' => $anyo, 'mes' => $mes]) }}">Volver</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="form-grid">
            <div><div class="form-help">Presenciales</div><strong>{{ number_format($totales['presencial'], 2, ',', '.') }} h</strong></div>
            <div><div class="form-help">Virtuales</div><strong>{{ number_format($totales['virtual'], 2, ',', '.') }} h</strong></div>
            <div><div class="form-help">Total</div><strong>{{ number_format($totales['total'], 2, ',', '.') }} h</strong></div>
            <div><div class="form-help">Liquidación</div><strong>{{ $liquidacion->estado ?? 'sin liquidación' }}</strong></div>
        </div>

        @if(!$liquidacion || $liquidacion->estado === 'borrador')
            <form method="POST" action="{{ route('liquidaciones.horas.generar', [$profesorEmpresa->id, $anyo, $mes]) }}" style="margin-top:12px;">
                @csrf
                <button class="btn btn-primary" type="submit">Generar / Regenerar parte</button>
            </form>
        @else
            <div class="alert alert-danger" style="margin-top:12px;">Este mes ya tiene liquidación activa ({{ $liquidacion->estado }}). El parte queda en solo lectura.</div>
        @endif
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Fecha</th><th>Tipo</th><th>Horas</th><th>Incidencia</th><th>Origen</th><th>Observaciones</th><th>Ajuste</th></tr>
            </thead>
            <tbody>
                @forelse($registros as $r)
                    <tr>
                        <td>{{ $r->fecha?->format('d/m/Y') }}</td>
                        <td>{{ $r->tipo_sesion }}</td>
                        <td>{{ number_format((float)$r->horas, 2, ',', '.') }}</td>
                        <td>{{ $r->incidencia }}</td>
                        <td>{{ $r->origen }}</td>
                        <td>{{ $r->observaciones }}</td>
                        <td>
                            @if(!$liquidacion || $liquidacion->estado === 'borrador')
                                <form method="POST" action="{{ route('liquidaciones.horas.ajustar', $r) }}" style="display:flex; gap:4px; flex-wrap:wrap;">
                                    @csrf @method('PUT')
                                    <input class="form-input" type="number" step="0.25" min="0" max="24" name="horas" value="{{ $r->horas }}" style="width:90px;">
                                    <select class="form-select" name="tipo_sesion">
                                        <option value="presencial" @selected($r->tipo_sesion==='presencial')>presencial</option>
                                        <option value="virtual" @selected($r->tipo_sesion==='virtual')>virtual</option>
                                    </select>
                                    <select class="form-select" name="incidencia">
                                        @foreach(['ninguna','ausencia','cancelada','otra'] as $inc)
                                            <option value="{{ $inc }}" @selected($r->incidencia===$inc)>{{ $inc }}</option>
                                        @endforeach
                                    </select>
                                    <input class="form-input" type="text" name="observaciones" value="{{ $r->observaciones }}" placeholder="Observaciones">
                                    <button class="btn btn-secondary btn-sm" type="submit">Guardar</button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">No hay registros. Pulsa "Generar / Regenerar parte".</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection