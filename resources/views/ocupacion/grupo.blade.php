{{-- OCUPACIÓN · 3. Los alumnos de un grupo, y un buscador para matricular a otro en este grupo.
     Se puede imprimir (botón "Imprimir"): sale solo el listado, sin el menú. --}}
@extends('plantillas.principal')

@section('title', $grupo->curso . ' · ' . $grupo->nombre)
@section('topbar', 'Ocupación')

@section('content')

{{-- Al imprimir se esconde todo lo que no es el listado (menú, barra de arriba, botones y buscador). --}}
<style>
    @media print {
        .sidebar, .topbar, .no-print { display: none !important; }
        .main { margin: 0 !important; }
    }
</style>

<div class="page-heading">
    <div>
        <p class="no-print">
            <a href="{{ route('ocupacion.index') }}">Ocupación</a> ›
            <a href="{{ route('ocupacion.curso', $grupo->curso_id) }}">{{ $grupo->curso }}</a> › {{ $grupo->nombre }}
        </p>
        <h1>{{ $grupo->curso }} · {{ $grupo->nombre }}</h1>
        <p>
            {{ $grupo->centro }} ·
            del {{ \Carbon\Carbon::parse($grupo->fecha_inicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($grupo->fecha_fin)->format('d/m/Y') }} ·
            @include('ocupacion._horario', ['franjas' => $horario])
        </p>
    </div>
    <div class="no-print">
        {{-- window.print(): abre la ventana de imprimir del navegador (también sirve para guardar en PDF). --}}
        <button class="btn btn-secondary" type="button" onclick="window.print()">Imprimir</button>
        <a class="btn btn-secondary" href="{{ route('ocupacion.curso', $grupo->curso_id) }}">Volver</a>
    </div>
</div>

{{-- Resumen del grupo. --}}
<div class="card">
    <div class="card-body form-grid">
        <div>
            <div class="form-label">Inscritos / plazas</div>
            @include('ocupacion._barra', ['ocupadas' => (int) $grupo->matriculados, 'total' => (int) $grupo->capacidad_maxima])
        </div>
        <div>
            <div class="form-label">Plazas libres</div>
            <div>{{ $grupo->plazas_libres }}</div>
        </div>
        <div>
            <div class="form-label">Mínimo para abrir</div>
            <div>
                {{ $grupo->min_alumnos }}
                @if($grupo->alcanza_minimo)
                    <span class="badge badge-success">Alcanzado</span>
                @elseif(in_array($grupo->estado, ['planificado', 'abierto', 'en_curso'], true))
                    <span class="badge badge-muted">Faltan {{ $grupo->min_alumnos - $grupo->matriculados }}</span>
                @endif
            </div>
        </div>
        <div>
            <div class="form-label">Estado</div>
            <span class="badge badge-muted">{{ str_replace('_', ' ', $grupo->estado) }}</span>
        </div>
    </div>
</div>

{{-- MATRICULAR AQUÍ: buscar un alumno y llevarlo al formulario de matrícula con este grupo ya elegido. --}}
<div class="card no-print">
    <div class="card-body">
        <h2>Matricular a un alumno en este grupo</h2>
        @if(! $admite)
            <p class="form-help">Este grupo no admite matrículas: está lleno, finalizado o cancelado.</p>
        @else
            <form method="GET" action="{{ route('ocupacion.grupo', $grupo->id) }}" class="form-grid">
                {{-- Para no perder el filtro de la lista al buscar. --}}
                <input type="hidden" name="estado" value="{{ $estado }}">
                <div class="form-group">
                    <label class="form-label" for="alumno">Alumno (nombre, apellidos, DNI o teléfono)</label>
                    <input class="form-control" id="alumno" name="alumno" type="text" value="{{ $buscarAlumno }}" placeholder="Al menos 2 letras o números">
                </div>
                <div class="form-actions">
                    <button class="btn btn-secondary" type="submit">Buscar</button>
                </div>
            </form>

            @if(mb_strlen($buscarAlumno) >= 2)
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Alumno</th><th>DNI</th><th>Teléfono</th><th></th></tr></thead>
                        <tbody>
                            @forelse($candidatos as $candidato)
                                <tr>
                                    <td>{{ $candidato->apellidos }}, {{ $candidato->nombre }}</td>
                                    <td>{{ $candidato->numero_documento ?? '—' }}</td>
                                    <td>{{ $candidato->telefono ?? '—' }}</td>
                                    <td class="actions">
                                        {{-- Abre el formulario de siempre con el alumno y este grupo ya elegidos. --}}
                                        <a class="btn btn-primary btn-sm" href="{{ route('inscripciones.create', ['alumno_id' => $candidato->id, 'grupo_id' => $grupo->id]) }}">Matricular</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="empty-state">Ningún alumno activo coincide (o ya están en este grupo).</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </div>
</div>

{{-- LISTADO DE ALUMNOS DEL GRUPO. --}}
<div class="card">
    <div class="card-body">
        <div class="page-heading">
            <h2>Alumnos ({{ $alumnos->count() }})</h2>
            {{-- Activos (por defecto) o también las bajas. --}}
            <div class="no-print">
                @if($estado === 'activas')
                    <a class="btn btn-secondary btn-sm" href="{{ route('ocupacion.grupo', ['grupo' => $grupo->id, 'estado' => 'todas']) }}">Ver también las bajas</a>
                @else
                    <a class="btn btn-secondary btn-sm" href="{{ route('ocupacion.grupo', $grupo->id) }}">Ver solo los activos</a>
                @endif
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Alumno</th><th>DNI</th><th>Teléfono</th><th>Correo</th><th>Paga</th><th>Alta</th><th>Estado</th></tr>
                </thead>
                <tbody>
                    @forelse($alumnos as $alumno)
                        <tr>
                            <td><a href="{{ route('alumnos.edit', $alumno->alumno_id) }}">{{ $alumno->apellidos }}, {{ $alumno->nombre }}</a></td>
                            <td>{{ $alumno->numero_documento ?? '—' }}</td>
                            <td>{{ $alumno->telefono ?? '—' }}</td>
                            <td>{{ $alumno->correo_electronico ?? '—' }}</td>
                            <td>{{ $alumno->pagador_nombre }} {{ $alumno->pagador_apellidos }}</td>
                            <td>{{ \Carbon\Carbon::parse($alumno->fecha_alta)->format('d/m/Y') }}</td>
                            <td>
                                @if($alumno->estado === 'activa')
                                    <span class="badge badge-success">Activa</span>
                                @else
                                    <span class="badge badge-muted">{{ ucfirst($alumno->estado) }}{{ $alumno->fecha_baja ? ' (' . \Carbon\Carbon::parse($alumno->fecha_baja)->format('d/m/Y') . ')' : '' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Todavía no hay alumnos en este grupo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
