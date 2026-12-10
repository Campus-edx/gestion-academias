@extends('plantillas.principal')

@section('title', 'Mis liquidaciones')
@section('topbar', 'Mis liquidaciones')

@section('content')
<div class="page-heading">
    <div>
        <h1>Mis liquidaciones</h1>
        <p>Revisa y da tu visto bueno.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Periodo</th><th>Empresa</th><th>Bruto</th><th>Neto</th><th>Estado</th><th></th></tr></thead>
            <tbody>
                @forelse($liquidaciones as $liq)
                    <tr>
                        <td>{{ $liq->mes }}/{{ $liq->anyo }}</td>
                        <td>{{ $liq->vinculacion->empresa->nombre_comercial ?: $liq->vinculacion->empresa->razon_social }}</td>
                        <td>{{ number_format((float)$liq->importe_bruto,2,',','.') }} €</td>
                        <td>{{ number_format((float)$liq->importe_neto,2,',','.') }} €</td>
                        <td>{{ $liq->estado }}</td>
                        <td><a class="btn btn-secondary btn-sm" href="{{ route('liquidaciones.profesor.show', $liq) }}">Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">No tienes liquidaciones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection