{{-- Resultados del BUSCADOR GLOBAL (mejora 2 · SCRUM-386). --}}
@extends('plantillas.principal')

@section('title', $texto !== '' ? 'Buscar: ' . $texto : 'Buscar')
@section('topbar', 'Buscar')

@section('content')

<div class="page-heading">
    <div>
        <h1>Buscar</h1>
        <p>Alumnos y tutores por nombre, apellidos, DNI, teléfono o correo; cursos y grupos por nombre.</p>
    </div>
</div>

{{-- Formulario GET (sin @csrf): el mismo texto que la barra de arriba, más el filtro por empresa. --}}
<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('buscar') }}" class="form-grid">
            <div class="form-group">
                <label class="form-label" for="q_pagina">Texto</label>
                <input class="form-control" id="q_pagina" name="q" type="search" value="{{ $texto }}" autofocus>
            </div>
            @if($veTodas)
                <div class="form-group">
                    <label class="form-label" for="empresa">Alumnos y tutores de la empresa</label>
                    <select class="form-control" id="empresa" name="empresa">
                        <option value="">Todas</option>
                        @foreach($empresas as $empresaOpcion)
                            <option value="{{ $empresaOpcion->id }}" @selected($empresaFiltro === $empresaOpcion->id)>
                                {{ $empresaOpcion->nombre_comercial ?: $empresaOpcion->razon_social }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="form-group">
                    <label class="form-label">&nbsp;</label>
                    <label>
                        <input type="checkbox" name="solo_mi_empresa" value="1" @checked($empresaFiltro !== null)>
                        Solo alumnos y tutores con matrícula en mi empresa
                    </label>
                </div>
            @endif
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Buscar</button>
            </div>
        </form>
    </div>
</div>

@if(mb_strlen($texto) < 2)
    <div class="card"><div class="card-body empty-state">Escribe al menos 2 letras o números.</div></div>
@elseif($alumnos->isEmpty() && $tutores->isEmpty() && $cursos->isEmpty() && $grupos->isEmpty())
    <div class="card"><div class="card-body empty-state">
        No se ha encontrado nada con «{{ $texto }}».
        <a href="{{ route('alumnos.create') }}">Dar de alta un alumno nuevo</a>
    </div></div>
@else

    {{-- ALUMNOS --}}
    @if($alumnos->isNotEmpty())
        <h2>Alumnos ({{ $alumnos->count() }}{{ $alumnos->count() === $maximo ? '+' : '' }})</h2>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Alumno</th><th>DNI</th><th>Edad</th><th>Teléfono</th><th>Matriculado en</th><th></th></tr></thead>
                    <tbody>
                        @foreach($alumnos as $alumno)
                            <tr>
                                <td>
                                    {{ $alumno->apellidos }}, {{ $alumno->nombre }}
                                    @unless($alumno->activo) <span class="badge badge-muted">De baja</span> @endunless
                                    @if($alumno->edad !== null && $alumno->edad < 18) <span class="badge badge-primary">Menor</span> @endif
                                </td>
                                <td>{{ $alumno->numero_documento ?? '—' }}</td>
                                <td>{{ $alumno->edad ?? '—' }}</td>
                                <td>{{ $alumno->telefono ?? '—' }}</td>
                                <td>
                                    @forelse($alumno->grupos as $matricula)
                                        <a href="{{ route('ocupacion.grupo', $matricula->grupo_id) }}">{{ $matricula->curso }} · {{ $matricula->grupo }}</a><br>
                                    @empty
                                        <span class="badge badge-muted">Sin matrícula activa</span>
                                    @endforelse
                                </td>
                                <td class="actions">
                                    <a class="btn btn-secondary btn-sm" href="{{ route('alumnos.edit', $alumno->id) }}">Ficha</a>
                                    <a class="btn btn-primary btn-sm" href="{{ route('inscripciones.create', ['alumno_id' => $alumno->id]) }}">Matricular</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TUTORES --}}
    @if($tutores->isNotEmpty())
        <h2>Tutores ({{ $tutores->count() }}{{ $tutores->count() === $maximo ? '+' : '' }})</h2>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Tutor</th><th>DNI</th><th>Teléfono</th><th>Sus alumnos</th><th></th></tr></thead>
                    <tbody>
                        @foreach($tutores as $tutor)
                            <tr>
                                <td>{{ $tutor->apellidos }}, {{ $tutor->nombre }}</td>
                                <td>{{ $tutor->numero_documento ?? '—' }}</td>
                                <td>{{ $tutor->telefono ?? '—' }}</td>
                                <td>
                                    @forelse($tutor->alumnos as $suAlumno)
                                        <a href="{{ route('alumnos.edit', $suAlumno->alumno_id) }}">{{ $suAlumno->nombre }} {{ $suAlumno->apellidos }}</a><br>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                                <td class="actions">
                                    <a class="btn btn-secondary btn-sm" href="{{ route('tutores.edit', $tutor->id) }}">Ficha</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- CURSOS --}}
    @if($cursos->isNotEmpty())
        <h2>Cursos ({{ $cursos->count() }})</h2>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Curso</th><th>Grupos abiertos</th><th>Plazas libres</th><th></th></tr></thead>
                    <tbody>
                        @foreach($cursos as $curso)
                            <tr>
                                <td>{{ $curso->nombre }} @unless($curso->activo) <span class="badge badge-muted">Inactivo</span> @endunless</td>
                                <td>{{ $curso->grupos_vivos }}</td>
                                <td>{{ $curso->plazas_libres }}</td>
                                <td class="actions">
                                    <a class="btn btn-secondary btn-sm" href="{{ route('ocupacion.curso', $curso->id) }}">Ver grupos</a>
                                    <a class="btn btn-secondary btn-sm" href="{{ route('cursos.edit', $curso->id) }}">Ficha</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- GRUPOS --}}
    @if($grupos->isNotEmpty())
        <h2>Grupos ({{ $grupos->count() }})</h2>
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Grupo</th><th>Centro</th><th>Estado</th><th>Matriculados</th><th>Libres</th><th></th></tr></thead>
                    <tbody>
                        @foreach($grupos as $grupo)
                            <tr>
                                <td>{{ $grupo->curso }} · {{ $grupo->nombre }}</td>
                                <td>{{ $grupo->centro }}</td>
                                <td>{{ str_replace('_', ' ', $grupo->estado) }}</td>
                                <td>{{ $grupo->matriculados }} / {{ $grupo->capacidad_maxima }}</td>
                                <td>{{ max(0, (int) $grupo->plazas_libres) }}</td>
                                <td class="actions">
                                    <a class="btn btn-secondary btn-sm" href="{{ route('ocupacion.grupo', $grupo->id) }}">Ver alumnos</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
@endsection
