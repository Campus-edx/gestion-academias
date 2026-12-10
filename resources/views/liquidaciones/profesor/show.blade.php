@extends('plantillas.principal')

@section('title', 'Mi liquidación')
@section('topbar', 'Mi liquidación')

@section('content')
<div class="page-heading">
    <div>
        <h1>Liquidación {{ $liquidacion->mes }}/{{ $liquidacion->anyo }}</h1>
        <p>{{ $liquidacion->vinculacion->empresa->nombre_comercial ?: $liquidacion->vinculacion->empresa->razon_social }}</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('liquidaciones.profesor.index') }}">Volver</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="form-grid">
            <div><div class="form-help">Estado</div><strong>{{ $liquidacion->estado }}</strong></div>
            <div><div class="form-help">Horas</div><strong>{{ number_format((float)$liquidacion->horas_totales,2,',','.') }}</strong></div>
            <div><div class="form-help">Bruto</div><strong>{{ number_format((float)$liquidacion->importe_bruto,2,',','.') }} €</strong></div>
            <div><div class="form-help">Neto</div><strong>{{ number_format((float)$liquidacion->importe_neto,2,',','.') }} €</strong></div>
        </div>

        @if($liquidacion->motivo_rechazo)
            <div class="alert alert-danger" style="margin-top:12px;"><strong>Motivo:</strong> {{ $liquidacion->motivo_rechazo }}</div>
        @endif

        @if($liquidacion->estado === 'pendiente_profesor')
            <div style="display:flex; gap:8px; margin-top:12px;">
                <form method="POST" action="{{ route('liquidaciones.profesor.aprobar', $liquidacion) }}">
                    @csrf @method('PUT')
                    <button class="btn btn-primary" type="submit">Dar visto bueno</button>
                </form>
                <form method="POST" action="{{ route('liquidaciones.profesor.rechazar', $liquidacion) }}">
                    @csrf @method('PUT')
                    <input class="form-input" type="text" name="motivo" placeholder="Motivo" required>
                    <button class="btn btn-secondary" type="submit">Rechazar</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection