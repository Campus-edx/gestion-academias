{{-- OCUPACIÓN · 1. Los cursos, con sus grupos, plazas, inscritos y plazas libres.
     Al pulsar un curso se ven sus grupos. --}}
@extends('plantillas.principal')

@section('title', 'Ocupación')
@section('topbar', 'Ocupación')

@section('content')

<div class="page-heading">
    <div>
        <h1>Ocupación de los cursos</h1>
        <p>Plazas e inscritos de los grupos que están en marcha (planificados, abiertos o en curso). Pulsa un curso para ver sus grupos.</p>
    </div>
</div>

{{-- Buscador por nombre del curso. --}}
<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route('ocupacion.index') }}" class="form-grid">
            <div class="form-group">
                <label class="form-label" for="buscar">Curso</label>
                <input class="form-control" id="buscar" name="buscar" type="text" value="{{ $buscar }}" placeholder="Escribe parte del nombre">
            </div>
            <div class="form-actions">
                <button class="btn btn-secondary" type="submit">Buscar</button>
                @if($buscar !== '')
                    <a class="btn btn-secondary" href="{{ route('ocupacion.index') }}">Quitar filtro</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Curso</th>
                    @if($verEmpresa)<th>Empresa</th>@endif
                    <th>Grupos</th>
                    <th>Inscritos / plazas</th>
                    <th>Plazas libres</th>
                    <th>Aviso</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($cursos as $curso)
                    <tr>
                        <td><a href="{{ route('ocupacion.curso', $curso->id) }}">{{ $curso->nombre }}</a></td>
                        @if($verEmpresa)<td>{{ $curso->nombre_comercial ?: $curso->razon_social }}</td>@endif
                        <td>{{ $curso->grupos }}</td>
                        <td>
                            @if($curso->grupos > 0)
                                @include('ocupacion._barra', ['ocupadas' => (int) $curso->inscritos, 'total' => (int) $curso->plazas])
                            @else
                                <span class="form-help">Sin grupos</span>
                            @endif
                        </td>
                        <td>{{ $curso->libres }}</td>
                        <td>
                            @if($curso->grupos > 0 && (int) $curso->libres === 0)
                                <span class="badge badge-muted">Todo lleno</span>
                            @endif
                            @if($curso->sin_minimo > 0)
                                {{-- Grupos que aún no tienen los alumnos mínimos para abrir. --}}
                                <span class="badge badge-muted">{{ $curso->sin_minimo }} sin el mínimo</span>
                            @endif
                        </td>
                        <td class="actions"><a class="btn btn-secondary btn-sm" href="{{ route('ocupacion.curso', $curso->id) }}">Ver grupos</a></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $verEmpresa ? 7 : 6 }}" class="empty-state">No hay cursos activos{{ $buscar !== '' ? ' con ese nombre' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
