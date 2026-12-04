{{-- NUEVO (SCRUM-514): corregir el colegio y el nivel de un alumno en un curso académico.
     Se llega con "Editar" desde la tarjeta "Colegio y nivel" de la ficha del alumno. --}}
@extends('plantillas.principal')

@section('title', 'Colegio y nivel')
@section('topbar', 'Alumnos')

@section('content')

<div class="page-heading">
    <div>
        <h1>Colegio y nivel · {{ $relacion->curso_academico }}</h1>
        <p>{{ $alumno->persona->nombreCompleto() }}</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('alumnos.colegios.update', [$alumno, $relacion]) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="curso_academico">Curso académico *</label>
                    <input class="form-control" id="curso_academico" name="curso_academico" type="text" maxlength="9"
                           placeholder="2025-2026" value="{{ old('curso_academico', $relacion->curso_academico) }}">
                    @error('curso_academico')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="colegio_id">Colegio *</label>
                    {{-- NUEVO (mejora): casilla para escribir y buscar el colegio. --}}
                    @include('colegios._buscar_colegio', ['selectId' => 'colegio_id'])
                    <select class="form-select" id="colegio_id" name="colegio_id">
                        <option value="">— Elige —</option>
                        @foreach($colegios as $colegio)
                            <option value="{{ $colegio->id }}" @selected((string) old('colegio_id', $relacion->colegio_id) === (string) $colegio->id)>
                                {{ $colegio->nombreConMunicipio() }}@unless($colegio->activo) (inactivo)@endunless
                            </option>
                        @endforeach
                    </select>
                    @error('colegio_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="nivel_id">Nivel</label>
                    <select class="form-select" id="nivel_id" name="nivel_id">
                        <option value="">— Sin indicar —</option>
                        @foreach($niveles as $nivel)
                            <option value="{{ $nivel->id }}" @selected((string) old('nivel_id', $relacion->nivel_id) === (string) $nivel->id)>{{ $nivel->nombre }}</option>
                        @endforeach
                    </select>
                    @error('nivel_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="{{ route('alumnos.edit', $alumno) }}#colegios">Cancelar</a>
                <button class="btn btn-primary" type="submit">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection
