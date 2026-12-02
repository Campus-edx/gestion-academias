{{-- NUEVO (SCRUM-514): formulario de colegio. Sirve para crear y para editar ($colegio->exists). --}}
@extends('plantillas.principal')

@section('title', $colegio->exists ? 'Editar colegio' : 'Nuevo colegio')
@section('topbar', 'Colegios')

@section('content')

<div class="page-heading">
    <div>
        <h1>{{ $colegio->exists ? 'Editar colegio' : 'Nuevo colegio' }}</h1>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ $colegio->exists ? route('colegios.update', $colegio) : route('colegios.store') }}">
            @csrf
            @if($colegio->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="nombre">Nombre *</label>
                    <input class="form-control" id="nombre" name="nombre" type="text" maxlength="150"
                           value="{{ old('nombre', $colegio->nombre) }}">
                    @error('nombre')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="municipio_id">Municipio</label>
                    <select class="form-select" id="municipio_id" name="municipio_id">
                        <option value="">— Sin indicar —</option>
                        @foreach($municipios as $municipio)
                            <option value="{{ $municipio->id }}" @selected((string) old('municipio_id', $colegio->municipio_id) === (string) $municipio->id)>
                                {{ $municipio->nombre }}@if($municipio->provincia) ({{ $municipio->provincia->nombre }})@endif
                            </option>
                        @endforeach
                    </select>
                    @error('municipio_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                {{-- Desactivarlo = deja de salir en el desplegable de la ficha del alumno.
                     Los alumnos que ya lo tienen en su historial lo siguen viendo. --}}
                <div class="form-group">
                    <label class="checkbox-row">
                        <input type="checkbox" name="activo" value="1" @checked(old('activo', $colegio->activo))>
                        Activo
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="{{ route('colegios.index') }}">Cancelar</a>
                <button class="btn btn-primary" type="submit">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
