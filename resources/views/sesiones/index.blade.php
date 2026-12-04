@extends('plantillas.principal')

@section('title', 'Sesiones')
@section('topbar', 'Sesiones')

@section('content')

<div class="page-heading">
    <div>
        <h1>Sesiones</h1>
        <p>Gestión de las sesiones programadas para los grupos.</p>
    </div>

    @can('sesiones.editar')
    <a class="btn btn-primary" href="{{ route('sesiones.create') }}">
        Nueva sesión
    </a>
    @endcan
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Horario</th>
                    <th>Grupos</th>
                    <th>Módulo</th>
                    <th>Docentes</th>
                    <th>Modalidad</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @forelse($sesiones as $sesion)
                <tr>
                    <td>{{ $sesion->fecha?->format('d/m/Y') }}</td>

                    <td>
                        {{ substr($sesion->hora_inicio, 0, 5) }}
                        -
                        {{ substr($sesion->hora_fin, 0, 5) }}
                    </td>

                    <td>
                        @foreach($sesion->grupos as $sesionGrupo)
                        <div>{{ $sesionGrupo->grupo?->nombre ?? 'Sin grupo' }}</div>
                        @endforeach
                    </td>

                    <td>
                        {{ $sesion->grupos->first()?->cursoModulo?->modulo?->nombre ?? 'Sin módulo' }}
                    </td>

                    <td>
                        @foreach($sesion->docentes as $sesionDocente)
                        <div>
                            {{ $sesionDocente->profesorEmpresa?->profesor?->persona?->nombre ?? 'Sin docente' }}
                        </div>
                        @endforeach
                    </td>

                    <td>{{ ucfirst($sesion->modalidad) }}</td>

                    <td>
                        @if($sesion->estado === 'programada')
                        <span class="badge badge-success">Programada</span>
                        @elseif($sesion->estado === 'impartida')
                        <span class="badge badge-muted">Impartida</span>
                        @else
                        <span class="badge badge-muted">Cancelada</span>
                        @endif
                    </td>

                    <td class="actions">
                        <a class="btn btn-secondary btn-sm"
                            href="{{ route('sesiones.show', $sesion->id) }}">
                            Ver
                        </a>

                        @if(in_array($sesion->id, $sesionesEditables) && $sesion->estado === 'programada')
                        <a class="btn btn-secondary btn-sm"
                            href="{{ route('sesiones.edit', $sesion->id) }}">
                            Editar
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="empty-state">
                        Todavía no hay sesiones registradas.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection