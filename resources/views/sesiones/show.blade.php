@extends('plantillas.principal')

@section('title', 'Detalle de sesión')
@section('topbar', 'Sesiones')

@section('content')

<div class="page-heading">
    <div>
        <h1>Sesión del {{ $sesion->fecha?->format('d/m/Y') }}</h1>
        <p>Detalle de la sesión y sus grupos asociados.</p>
    </div>

    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('sesiones.index') }}">
            Volver
        </a>

        @if($sesionEditable && $sesion->estado === 'programada')
        <a class="btn btn-primary" href="{{ route('sesiones.edit', $sesion->id) }}">
            Editar
        </a>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2>Datos de la sesión</h2>

        <p><strong>Fecha:</strong> {{ $sesion->fecha?->format('d/m/Y') }}</p>
        <p><strong>Horario:</strong> {{ substr($sesion->hora_inicio, 0, 5) }} - {{ substr($sesion->hora_fin, 0, 5) }}</p>
        <p><strong>Estado:</strong> {{ ucfirst($sesion->estado) }}</p>
        <p><strong>Modalidad:</strong> {{ ucfirst($sesion->modalidad) }}</p>

        @if($sesion->modalidad === 'online')
        <p>
            <strong>Enlace:</strong>
            @if($sesion->enlace)
            <a href="{{ $sesion->enlace }}" target="_blank" rel="noopener noreferrer">
                {{ $sesion->enlace }}
            </a>
            @else
            Sin enlace
            @endif
        </p>
        @endif

        @if($sesion->reservaEspacio)
        <p><strong>Espacio:</strong> {{ $sesion->reservaEspacio->espacio?->nombre ?? 'Sin espacio' }}</p>
        @endif

        <p><strong>Observaciones:</strong> {{ $sesion->observaciones ?: 'Sin observaciones' }}</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2>Grupos y módulos</h2>

        @foreach($sesion->grupos as $sesionGrupo)
        <p>
            <strong>Grupo:</strong> {{ $sesionGrupo->grupo?->nombre ?? 'Sin grupo' }}
            <br>
            <strong>Curso:</strong> {{ $sesionGrupo->grupo?->curso?->nombre ?? 'Sin curso' }}
            <br>
            <strong>Módulo:</strong> {{ $sesionGrupo->cursoModulo?->modulo?->nombre ?? 'Sin módulo' }}
            <br>
            <strong>Horas del módulo:</strong> {{ $sesionGrupo->cursoModulo?->horas ?? '—' }}
        </p>
        <hr>
        @endforeach
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2>Docentes</h2>

        @forelse($sesion->docentes as $sesionDocente)
        <p>
            {{ $sesionDocente->profesorEmpresa?->profesor?->persona?->nombre ?? 'Docente no disponible' }}
        </p>
        @empty
        <p>No hay docentes asignados.</p>
        @endforelse
    </div>
</div>

@endsection