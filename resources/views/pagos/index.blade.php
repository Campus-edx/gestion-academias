{{-- Listado de pagos cobrados por la empresa (SCRUM-370). --}}
@extends('plantillas.principal')

@section('title', 'Pagos')
@section('topbar', 'Pagos')

@section('content')

<div class="page-heading">
    <div>
        <h1>Pagos</h1>
        <p>Lo cobrado a cada pagador. En la ficha de cada pago se reparte entre sus facturas.</p>
    </div>
    @can('pagos.registrar')
        <a class="btn btn-primary" href="{{ route('pagos.create') }}">Registrar pago</a>
    @endcan
</div>

<div class="card">
    <div class="card-body">
        {{-- <formmethod="GET"action="route('pagos.index') " class="form-grid">
            <div class="form-group">
                <label class="form-label" for="pagador_persona_id">Pagador</label>
                <select class="form-select" id="pagador_persona_id" name="pagador_persona_id">
                    <option value="">Todos</option>
                    @foreach($pagadores as $pagador)
                        <option value="{{ $pagador->id }}" @selected((string) $pagadorId === (string) $pagador->id)>{{ $pagador->apellidos }}, {{ $pagador->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-actions">
                <button class="btn btn-secondary" type="submit">Filtrar</button>
            </div>
        </form> --}}

        <form method="GET" action="{{ route('pagos.index') }}" class="form-grid">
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
                @foreach($pagadores as $pagador)
                    <option value="{{ $pagador->id }}" @selected((string) $pagadorId === (string) $pagador->id)>{{ $pagador->apellidos }}, {{ $pagador->nombre }}</option>
                @endforeach
                </select>
            </div>
            <div class="form-actions">
                <button class="btn btn-secondary" type="submit">Filtrar</button>
                <a class="btn btn-secondary" href="{{ route('pagos.index') }}">Quitar filtros</a>
            </div>
        </form>
        {{-- el filtro de pagador ahora depende de la empresa seleccionada; sin este selector el admin general no puede elegir el contexto. --}}

    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Fecha</th><th>Pagador</th><th>Método</th><th>Referencia</th><th>Importe</th><th>Sin aplicar</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($pagos as $pago)
                    {{-- "aplicado" lo añade withSum en el controlador (vacío si no hay aplicaciones). --}}
                    @php($sinAplicar = (float) $pago->importe - (float) ($pago->aplicado ?? 0))
                    <tr>
                        <td>{{ $pago->fecha->format('d/m/Y') }}</td>
                        <td>{{ $pago->apellidos }}, {{ $pago->nombre }}</td>
                        <td>{{ $pago->metodo }}</td>
                        <td>{{ $pago->referencia ?: '—' }}</td>
                        <td>{{ number_format((float) $pago->importe, 2, ',', '.') }} €</td>
                        <td>
                            @if($sinAplicar > 0)
                                <span class="badge badge-primary">{{ number_format($sinAplicar, 2, ',', '.') }} €</span>
                            @else
                                <span class="badge badge-success">Todo aplicado</span>
                            @endif
                        </td>
                        <td class="actions">
                            <a class="btn btn-secondary btn-sm" href="{{ route('pagos.show', $pago) }}">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state">No hay pagos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection