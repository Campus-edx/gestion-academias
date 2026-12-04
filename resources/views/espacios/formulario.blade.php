@extends('plantillas.principal')

@section('title', $modoEdicion ? 'Editar espacio' : 'Nuevo espacio')
@section('topbar', 'Espacios')

@section('content')

<div class="page-heading">
    <div>
        <h1>{{ $modoEdicion ? 'Editar espacio' : 'Nuevo espacio' }}</h1>
        <p>Completa los datos del espacio.</p>
    </div>

    <a class="btn btn-secondary" href="{{ $modoEdicion
        ? route('espacios.show', $espacio->id)
        : route('espacios.index') }}">
        Volver
    </a>
</div>

<div class="card">
    <form method="POST" action="{{ $modoEdicion
        ? route('espacios.update', $espacio->id)
        : route('espacios.store') }}">

        @csrf

        @if($modoEdicion)
        @method('PUT')
        @endif

        <div class="form-grid">

            @if(!$modoEdicion)
            <div class="form-group">
                <label for="centro_id" class="form-label">Centro *</label>
                <select id="centro_id" name="centro_id" class="form-select" required>
                    <option value="">Selecciona un centro</option>
                    @foreach($centros as $centro)
                    <option value="{{ $centro->id }}"
                        @selected(old('centro_id', $espacio->centro_id) == $centro->id)>
                        {{ $centro->nombre }}
                    </option>
                    @endforeach
                </select>
                @error('centro_id')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>
            @else
            <div class="form-group">
                <label class="form-label">Centro</label>
                <input type="text" class="form-control"
                    value="{{ $espacio->centro?->nombre }}" disabled>
            </div>
            @endif

            <div class="form-group">
                <label for="tipo_espacio_id" class="form-label">Tipo de espacio *</label>
                <select id="tipo_espacio_id" name="tipo_espacio_id"
                    class="form-select" required>
                    <option value="">Selecciona un tipo</option>
                    @foreach($tipos as $tipo)
                    <option value="{{ $tipo->id }}"
                        @selected(old('tipo_espacio_id', $espacio->tipo_espacio_id) == $tipo->id)>
                        {{ $tipo->nombre }}
                    </option>
                    @endforeach
                </select>
                @error('tipo_espacio_id')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="nombre" class="form-label">Nombre *</label>
                <input type="text" id="nombre" name="nombre"
                    class="form-control" maxlength="80"
                    value="{{ old('nombre', $espacio->nombre) }}" required>
                @error('nombre')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="ubicacion" class="form-label">Ubicación</label>
                <input type="text" id="ubicacion" name="ubicacion"
                    class="form-control" maxlength="120"
                    value="{{ old('ubicacion', $espacio->ubicacion) }}">
                @error('ubicacion')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="capacidad" class="form-label">Capacidad (personas) *</label>
                <input type="number" id="capacidad" name="capacidad"
                    class="form-control" min="1" max="65535"
                    value="{{ old('capacidad', $espacio->capacidad) }}" required>
                @error('capacidad')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="superficie_m2" class="form-label">Superficie (m²)</label>
                <input type="number" id="superficie_m2" name="superficie_m2"
                    class="form-control" min="0" max="99999.99" step="0.01"
                    value="{{ old('superficie_m2', $espacio->superficie_m2) }}">
                @error('superficie_m2')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="reservable" class="form-label">Reservable</label>
                <select id="reservable" name="reservable" class="form-select">
                    <option value="1"
                        @selected(old('reservable', $espacio->reservable ?? true) == 1)>
                        Sí
                    </option>
                    <option value="0"
                        @selected(old('reservable', $espacio->reservable ?? true) == 0)>
                        No
                    </option>
                </select>
                @error('reservable')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="requiere_aprobacion" class="form-label">
                    Requiere aprobación
                </label>
                <select id="requiere_aprobacion" name="requiere_aprobacion"
                    class="form-select">
                    <option value="0"
                        @selected(old('requiere_aprobacion', $espacio->requiere_aprobacion ?? false) == 0)>
                        No
                    </option>
                    <option value="1"
                        @selected(old('requiere_aprobacion', $espacio->requiere_aprobacion ?? false) == 1)>
                        Sí
                    </option>
                </select>
                @error('requiere_aprobacion')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="activo" class="form-label">Estado</label>
                <select id="activo" name="activo" class="form-select">
                    <option value="1"
                        @selected(old('activo', $espacio->activo ?? true) == 1)>
                        Activo
                    </option>
                    <option value="0"
                        @selected(old('activo', $espacio->activo ?? true) == 0)>
                        Inactivo
                    </option>
                </select>
                @error('activo')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group full">
                <label for="observaciones" class="form-label">Observaciones</label>
                <textarea id="observaciones" name="observaciones"
                    class="form-control" rows="4">{{ old('observaciones', $espacio->observaciones) }}</textarea>
                @error('observaciones')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                {{ $modoEdicion ? 'Guardar cambios' : 'Crear espacio' }}
            </button>

            <a class="btn btn-secondary"
                href="{{ $modoEdicion
                    ? route('espacios.show', $espacio->id)
                    : route('espacios.index') }}">
                Cancelar
            </a>
        </div>

    </form>
</div>

@endsection