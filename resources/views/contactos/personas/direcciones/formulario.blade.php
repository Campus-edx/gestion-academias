{{-- NUEVO (mejora 4): añadir o editar una DIRECCIÓN de una persona (alumno o tutor).
     Mismos campos que el formulario de direcciones de centros de Jerónimo
     (contactos/centros/direcciones), y las mismas validaciones.
     $relacion vacía = añadir; con valor = editar. --}}
@extends('plantillas.principal')

@php
    $editando = $relacion !== null;
    $direccion = $relacion?->direccion;
    $nombrePersona = trim($persona->nombre . ' ' . $persona->apellidos);
@endphp

@section('title', $editando ? 'Editar dirección' : 'Añadir dirección')
@section('topbar', ['tutor' => 'Tutores', 'profesor' => 'Profesores'][$desde] ?? 'Alumnos')

@section('content')

<div class="page-heading">
    <div>
        <h1>{{ $editando ? 'Editar dirección' : 'Añadir dirección' }}</h1>
        <p>{{ $editando ? 'Dirección de' : 'Nueva dirección para' }} {{ $nombrePersona }}.</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST"
              action="{{ $editando
                  ? route('contactos.personas.direcciones.update', ['personaId' => $persona->id, 'relacionId' => $relacion->id])
                  : route('contactos.personas.direcciones.store', ['personaId' => $persona->id]) }}">
            @csrf
            @if($editando)
                @method('PUT')
            @endif
            {{-- Para volver a la ficha de la que se vino (alumno o tutor). --}}
            <input type="hidden" name="desde" value="{{ $desde }}">

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="linea_direccion_1">Dirección</label>
                    <input class="form-control" id="linea_direccion_1" name="linea_direccion_1" type="text" maxlength="220" required
                           value="{{ old('linea_direccion_1', $direccion?->linea_direccion_1) }}" placeholder="Calle, número, piso…">
                    @error('linea_direccion_1')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="linea_direccion_2">Segunda línea de dirección</label>
                    <input class="form-control" id="linea_direccion_2" name="linea_direccion_2" type="text" maxlength="220"
                           value="{{ old('linea_direccion_2', $direccion?->linea_direccion_2) }}">
                    @error('linea_direccion_2')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="codigo_postal">Código postal</label>
                    <input class="form-control" id="codigo_postal" name="codigo_postal" type="text" maxlength="15"
                           value="{{ old('codigo_postal', $direccion?->codigo_postal) }}">
                    @error('codigo_postal')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="municipio_id">Municipio</label>
                    <select class="form-control" id="municipio_id" name="municipio_id" required>
                        <option value="">Selecciona un municipio</option>
                        @foreach($municipios as $municipio)
                            <option value="{{ $municipio->id }}" @selected((string) old('municipio_id', $direccion?->municipio_id) === (string) $municipio->id)>
                                {{ $municipio->nombre }} ({{ $municipio->provincia?->nombre ?? 'Sin provincia' }})
                            </option>
                        @endforeach
                    </select>
                    @error('municipio_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="tipo">Tipo de dirección</label>
                    <select class="form-control" id="tipo" name="tipo">
                        @foreach(['general' => 'General', 'fiscal' => 'Fiscal', 'postal' => 'Postal'] as $valor => $texto)
                            <option value="{{ $valor }}" @selected(old('tipo', $relacion?->tipo ?? 'general') === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                    @error('tipo')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="observaciones">Observaciones de la dirección</label>
                    <textarea class="form-control" id="observaciones" name="observaciones" rows="3">{{ old('observaciones', $direccion?->observaciones) }}</textarea>
                    @error('observaciones')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="observaciones_relacion">Observaciones para esta persona</label>
                    <textarea class="form-control" id="observaciones_relacion" name="observaciones_relacion" rows="3">{{ old('observaciones_relacion', $relacion?->observaciones) }}</textarea>
                    @error('observaciones_relacion')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                {{-- Casillas: el hidden con 0 hace que, si se desmarca, llegue 0 (y no "nada"). --}}
                <div class="form-group">
                    <input type="hidden" name="requiere_revision" value="0">
                    <label class="checkbox-row">
                        <input type="checkbox" name="requiere_revision" value="1" @checked(old('requiere_revision', $direccion?->requiere_revision ?? false))>
                        Requiere revisión
                    </label>
                </div>

                <div class="form-group">
                    <input type="hidden" name="principal" value="0">
                    <label class="checkbox-row">
                        <input type="checkbox" name="principal" value="1" @checked(old('principal', $relacion?->principal ?? false))>
                        Dirección principal
                    </label>
                    @error('principal')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <input type="hidden" name="activo" value="0">
                    <label class="checkbox-row">
                        <input type="checkbox" name="activo" value="1" @checked(old('activo', $relacion?->activo ?? true))>
                        Dirección activa
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="{{ $volver }}">Cancelar</a>
                <button class="btn btn-primary" type="submit">{{ $editando ? 'Guardar cambios' : 'Guardar dirección' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
