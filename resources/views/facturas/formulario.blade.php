{{-- Generar la factura de un mes para un pagador (SCRUM-362). --}}
@extends('plantillas.principal')

@section('title', 'Generar factura')
@section('topbar', 'Facturas')

@section('content')

<div class="page-heading">
    <div>
        <h1>Generar factura</h1>
        <p>Se crea una línea por cada matrícula activa que paga esta persona y que toque cobrar ese mes, con su tarifa y su descuento.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('facturas.index') }}">Volver al listado</a>
</div>

{{-- Solo el administrador general (sin empresa): elige con qué empresa factura.
     Es un formulario GET: al pulsar "Cambiar" se recarga la página con los pagadores de esa empresa. --}}
@if($empresasParaFacturar->isNotEmpty())
    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('facturas.create') }}" class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="empresa_elegida">Empresa que factura</label>
                    <select class="form-select" id="empresa_elegida" name="empresa_id">
                        @foreach($empresasParaFacturar as $empresa)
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
        <form method="POST" action="{{ route('facturas.store') }}">
            @csrf
            {{-- La empresa que factura (para el administrador general; a los demás se les ignora y se usa la suya). --}}
            <input type="hidden" name="empresa_id" value="{{ $empresaId }}">

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="pagador_persona_id">Pagador</label>
                    <select class="form-select" id="pagador_persona_id" name="pagador_persona_id">
                        <option value="">Elige…</option>
                        @foreach($pagadores as $pagador)
                            <option value="{{ $pagador->id }}" @selected((string) old('pagador_persona_id') === (string) $pagador->id)>
                                {{ $pagador->apellidos }}, {{ $pagador->nombre }}{{ $pagador->numero_documento ? '' : ' (sin documento)' }}
                            </option>
                        @endforeach
                    </select>
                    @error('pagador_persona_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                {{-- type="month" deja elegir un mes y envía "2026-11". --}}
                <div class="form-group">
                    <label class="form-label" for="mes">Mes que se factura</label>
                    <input class="form-control" id="mes" name="mes" type="month" value="{{ old('mes', now()->format('Y-m')) }}">
                    @error('mes')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="fecha_emision">Fecha de emisión</label>
                    <input class="form-control" id="fecha_emision" name="fecha_emision" type="date" value="{{ old('fecha_emision', now()->format('Y-m-d')) }}">
                    @error('fecha_emision')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                {{-- Por defecto, 15 días después de hoy. --}}
                <div class="form-group">
                    <label class="form-label" for="fecha_vencimiento">Vencimiento</label>
                    <input class="form-control" id="fecha_vencimiento" name="fecha_vencimiento" type="date" value="{{ old('fecha_vencimiento', now()->addDays(15)->format('Y-m-d')) }}">
                    @error('fecha_vencimiento')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Emitir factura</button>
            </div>
        </form>
    </div>
</div>
@endsection
