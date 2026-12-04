{{-- Registrar un pago (SCRUM-368 y 369). --}}
@extends('plantillas.principal')

@section('title', 'Registrar pago')
@section('topbar', 'Pagos')

@section('content')

<div class="page-heading">
    <div>
        <h1>Registrar pago</h1>
        <p>Primero se apunta lo cobrado. Después, en la ficha del pago, se reparte entre sus facturas.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('pagos.index') }}">Volver al listado</a>
</div>

{{-- Solo el administrador general (sin empresa): elige con qué empresa cobra.
     Es un formulario GET: al pulsar "Cambiar" se recarga con los pagadores de esa empresa. --}}
@if($empresasParaCobrar->isNotEmpty())
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('pagos.create') }}" class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="empresa_elegida">Empresa que cobra</label>
                    <select class="form-select" id="empresa_elegida" name="empresa_id">
                        @foreach($empresasParaCobrar as $empresa)
                            <option value="{{ $empresa->id }}" @selected((int) $empresaId === (int) $empresa->id)>{{ $empresa->nombre_comercial ?: $empresa->razon_social }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-actions">
                    <button class="btn btn-secondary" type="submit">Cambiar</button>
                </div>
            </form>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('pagos.store') }}">
            @csrf

            {{-- La empresa que cobra (para el administrador general; a los demás se les ignora). --}}
            <input type="hidden" name="empresa_id" value="{{ $empresaId }}">

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="pagador_persona_id">Pagador</label>
                    <select class="form-select" id="pagador_persona_id" name="pagador_persona_id">
                        <option value="">Elige…</option>
                        @foreach($pagadores as $pagador)
                            <option value="{{ $pagador->id }}" @selected((string) old('pagador_persona_id', $pagadorElegido) === (string) $pagador->id)>
                                {{ $pagador->apellidos }}, {{ $pagador->nombre }}
                            </option>
                        @endforeach
                    </select>
                    @error('pagador_persona_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="metodo_pago_id">Cómo ha pagado</label>
                    <select class="form-select" id="metodo_pago_id" name="metodo_pago_id">
                        <option value="">Elige…</option>
                        @foreach($metodos as $metodo)
                            <option value="{{ $metodo->id }}" @selected((string) old('metodo_pago_id') === (string) $metodo->id)>{{ $metodo->nombre }}</option>
                        @endforeach
                    </select>
                    @error('metodo_pago_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="fecha">Fecha del cobro</label>
                    <input class="form-control" id="fecha" name="fecha" type="date" value="{{ old('fecha', now()->format('Y-m-d')) }}">
                    @error('fecha')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="importe">Importe (€)</label>
                    <input class="form-control" id="importe" name="importe" type="number" step="0.01" min="0.01" value="{{ old('importe') }}">
                    @error('importe')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group full">
                    <label class="form-label" for="referencia">Referencia (opcional)</label>
                    <input class="form-control" id="referencia" name="referencia" type="text" maxlength="100" value="{{ old('referencia') }}" placeholder="Nº de transferencia, de recibo…">
                    @error('referencia')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Registrar pago</button>
            </div>
        </form>
    </div>
</div>
@endsection
