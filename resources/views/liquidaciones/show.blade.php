@extends('plantillas.principal')

@section('title', 'Liquidación')
@section('topbar', 'Detalle de liquidación')

@section('content')
<div class="page-heading">
    <div>
        <h1>Liquidación {{ $liquidacion->mes }}/{{ $liquidacion->anyo }}</h1>
        <p>
            {{ $liquidacion->vinculacion->profesor->persona->nombre ?? '' }}
            {{ $liquidacion->vinculacion->profesor->persona->apellidos ?? '' }}
            — {{ $liquidacion->vinculacion->empresa->nombre_comercial ?: $liquidacion->vinculacion->empresa->razon_social }}
        </p>
    </div>
    <a class="btn btn-secondary" href="{{ route('liquidaciones.index') }}">Volver</a>
</div>

<div class="card">
    <div class="card-body">
        <div class="form-grid">
            <div><div class="form-help">Estado</div><strong>{{ $liquidacion->estado }}</strong></div>
            <div><div class="form-help">Modalidad</div><strong>{{ $liquidacion->modalidad->nombre ?? '—' }}</strong></div>
            <div><div class="form-help">Horas P / V / Total</div><strong>{{ number_format((float)$liquidacion->horas_presenciales,2,',','.') }} / {{ number_format((float)$liquidacion->horas_virtuales,2,',','.') }} / {{ number_format((float)$liquidacion->horas_totales,2,',','.') }}</strong></div>
            <div><div class="form-help">Bruto</div><strong>{{ number_format((float)$liquidacion->importe_bruto,2,',','.') }} €</strong></div>
            <div><div class="form-help">IVA</div><strong>{{ number_format((float)$liquidacion->iva_importe,2,',','.') }} € ({{ number_format((float)$liquidacion->iva_porcentaje,2,',','.') }}%)</strong></div>
            <div><div class="form-help">IRPF</div><strong>{{ number_format((float)$liquidacion->irpf_importe,2,',','.') }} € ({{ number_format((float)$liquidacion->irpf_porcentaje,2,',','.') }}%)</strong></div>
            <div><div class="form-help">Neto</div><strong>{{ number_format((float)$liquidacion->importe_neto,2,',','.') }} €</strong></div>
        </div>

        @if($liquidacion->motivo_rechazo)
            <div class="alert alert-danger" style="margin-top:12px;">
                <strong>Motivo rechazo:</strong> {{ $liquidacion->motivo_rechazo }}
            </div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2>Detalle</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Concepto</th><th>Cantidad</th><th>Precio</th><th>Importe</th></tr></thead>
                <tbody>
                    @foreach($liquidacion->detalles as $d)
                        <tr>
                            <td>{{ $d->concepto }}</td>
                            <td>{{ number_format((float)$d->cantidad,2,',','.') }}</td>
                            <td>{{ number_format((float)$d->precio_unitario,2,',','.') }} €</td>
                            <td>{{ number_format((float)$d->importe,2,',','.') }} €</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2>Sesiones incluidas</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Fecha</th><th>Tipo</th><th>Horas</th><th>Incidencia</th><th>Origen</th></tr></thead>
                <tbody>
                    @forelse($sesiones as $s)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($s->fecha)->format('d/m/Y') }}</td>
                            <td>{{ $s->tipo_sesion }}</td>
                            <td>{{ number_format((float)$s->horas,2,',','.') }}</td>
                            <td>{{ $s->incidencia }}</td>
                            <td>{{ $s->origen }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty-state">No hay sesiones vinculadas (modalidad fija o sin parte).</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2>Acciones</h2>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end;">

            @if($liquidacion->estado === 'borrador')
                <form method="POST" action="{{ route('liquidaciones.enviar-profesor', $liquidacion) }}">
                    @csrf @method('PUT')
                    <button class="btn btn-primary" type="submit">Enviar al profesor</button>
                </form>
            @endif

            @if(in_array($liquidacion->estado, ['pendiente_profesor', 'rechazada_cuentas']))
                <form method="POST" action="{{ route('liquidaciones.aprobar-profesor', $liquidacion) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="observaciones" value="Visto bueno registrado manualmente.">
                    <button class="btn btn-primary" type="submit">Registrar visto bueno profesor (manual)</button>
                </form>

                <form method="POST" action="{{ route('liquidaciones.rechazar-profesor', $liquidacion) }}">
                    @csrf @method('PUT')
                    <input class="form-input" type="text" name="motivo" placeholder="Motivo rechazo profesor" required>
                    <button class="btn btn-secondary" type="submit">Rechazar profesor</button>
                </form>
            @endif

            @can('liquidaciones.aprobar')
                @if($liquidacion->estado === 'pendiente_cuentas')
                    <form method="POST" action="{{ route('liquidaciones.aprobar-cuentas', $liquidacion) }}">
                        @csrf @method('PUT')
                        <button class="btn btn-primary" type="submit">Aprobar cuentas</button>
                    </form>

                    <form method="POST" action="{{ route('liquidaciones.rechazar-cuentas', $liquidacion) }}">
                        @csrf @method('PUT')
                        <input class="form-input" type="text" name="motivo" placeholder="Motivo rechazo cuentas" required>
                        <label class="checkbox-row"><input type="checkbox" name="cambia_importe" value="1"> Cambia importe (vuelve al profesor)</label>
                        <button class="btn btn-secondary" type="submit">Rechazar cuentas</button>
                    </form>
                @endif

                @if($liquidacion->estado === 'aprobada')
                    <form method="POST" action="{{ route('liquidaciones.pagar', $liquidacion) }}" class="form-grid">
                        @csrf @method('PUT')
                        <input class="form-input" type="text" name="numero_factura_profesor" placeholder="Nº factura profesor" required>
                        <input class="form-input" type="date" name="fecha_pago" value="{{ now()->toDateString() }}" required>
                        <button class="btn btn-primary" type="submit">Marcar pagada</button>
                    </form>
                @endif

                @if($liquidacion->estado !== 'pagada' && $liquidacion->estado !== 'anulada')
                    <form method="POST" action="{{ route('liquidaciones.anular', $liquidacion) }}">
                        @csrf @method('PUT')
                        <input class="form-input" type="text" name="motivo" placeholder="Motivo anulación" required>
                        <button class="btn btn-secondary" type="submit">Anular</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>
</div>
@endsection