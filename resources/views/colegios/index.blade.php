{{-- NUEVO (SCRUM-514): listado de colegios. Se usan en la ficha del alumno (tarjeta "Colegio y nivel"). --}}
@extends('plantillas.principal')

@section('title', 'Colegios')
@section('topbar', 'Colegios')

@section('content')

<div class="page-heading">
    <div>
        <h1>Colegios</h1>
        <p>Los colegios a los que van los alumnos. Son comunes a todas las empresas. No se borran: se desactivan.</p>
    </div>
    @can('alumnos.editar')
        <a class="btn btn-primary" href="{{ route('colegios.create') }}">Nuevo colegio</a>
    @endcan
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Nombre</th><th>Municipio</th><th>Alumnos {{ $cursoActual }}</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($colegios as $colegio)
                    <tr>
                        <td>{{ $colegio->nombre }}</td>
                        <td>
                            {{ $colegio->municipio?->nombre ?? '—' }}
                        </td>
                        <td>{{ $colegio->alumnos_este_curso }}</td>
                        <td>
                            @if($colegio->activo)
                                <span class="badge badge-success">Activo</span>
                            @else
                                <span class="badge badge-muted">Inactivo</span>
                            @endif
                        </td>
                        <td class="actions">
                            @can('alumnos.editar')
                                <a class="btn btn-secondary btn-sm" href="{{ route('colegios.edit', $colegio) }}">Editar</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state">Todavía no hay colegios. Crea uno para poder indicarlo en la ficha del alumno.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
