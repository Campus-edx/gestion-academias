@extends('plantillas.principal')

@section('title', 'Ficha del grupo')
@section('topbar', 'Grupos')

@section('content')

@php
$diasSemana = [
1 => 'Lunes',
2 => 'Martes',
3 => 'Miércoles',
4 => 'Jueves',
5 => 'Viernes',
6 => 'Sábado',
7 => 'Domingo',
];
@endphp

<div class="page-heading">
    <div>
        <h1>Grupo: {{ $grupo->nombre }}</h1>
    </div>
</div>

<nav class="pestanas" aria-label="Secciones del grupo">
    <a class="pestana {{ $pestana === 'datos' ? 'activa' : '' }}"
        href="{{ route('grupos.show', [$grupo->id, 'pestana' => 'datos', 'return_to' => request('return_to')]) }}"
        @if($pestana==='datos' ) aria-current="page" @endif>
        Datos
    </a>

    <a class="pestana {{ $pestana === 'horarios' ? 'activa' : '' }}"
        href="{{ route('grupos.show', [$grupo->id, 'pestana' => 'horarios', 'return_to' => request('return_to')]) }}"
        @if($pestana==='horarios' ) aria-current="page" @endif>
        Horarios
    </a>

    <a class="pestana {{ $pestana === 'alumnos' ? 'activa' : '' }}"
        href="{{ route('grupos.show', [
        $grupo->id,
        'pestana' => 'alumnos',
        'return_to' => request('return_to')
    ]) }}"
        @if($pestana==='alumnos' ) aria-current="page" @endif>
        Alumnos
    </a>

    <a class="pestana {{ $pestana === 'centro' ? 'activa' : '' }}"
        href="{{ route('grupos.show', [$grupo->id, 'pestana' => 'centro', 'return_to' => request('return_to')]) }}"
        @if($pestana==='centro' ) aria-current="page" @endif>
        Centro
    </a>
</nav>

@if($pestana === 'datos')
<div class="card">
    <div class="card-body">
        <div class="grupo-datos-grid">

            <div class="form-group">
                <label class="form-label">Nombre del grupo</label>
                <p>{{ $grupo->nombre }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Temporada</label>
                <p>{{ $grupo->temporada_nombre }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Curso</label>
                <p>{{ $grupo->curso_nombre }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Plataforma</label>
                <p>{{ $grupo->plataforma_nombre ?? 'Sin plataforma' }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Fecha de inicio</label>
                <p>{{ \Carbon\Carbon::parse($grupo->fecha_inicio)->format('d/m/Y') }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Fecha de fin</label>
                <p>{{ \Carbon\Carbon::parse($grupo->fecha_fin)->format('d/m/Y') }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Capacidad máxima</label>
                <p>
                    {{ $grupo->capacidad_maxima }}
                    ({{ $totalAlumnosInscritos }} alumnos inscritos)
                </p>
            </div>

            <div class="form-group">
                <label class="form-label">Estado</label>
                <p>{{ ucfirst(str_replace('_', ' ', $grupo->estado)) }}</p>
            </div>

        </div>

        <div class="form-actions">
            <a href="{{ request('return_to', route('grupos.index')) }}"
                class="btn btn-secondary">
                Volver
            </a>

            @if($puedeEditar)
            <a href="{{ route('grupos.edit', $grupo->id) }}" class="btn btn-primary">
                Editar grupo
            </a>
            @endif
        </div>
    </div>
</div>
@endif
{{-- HORARIOS DEL GRUPO --}}
@if($pestana === 'horarios')
<div class="card">
    <div class="card-header">
        <h3>Horarios del grupo</h3>
    </div>

    <div class="card-body">

        @if($errors->has('reserva_periodica_id'))
        <p class="text-danger">
            {{ $errors->first('reserva_periodica_id') }}
        </p>
        @endif

        @if($horarios->isEmpty())
        <p>Este grupo todavía no tiene horarios asignados.</p>
        @else

        <div class="form-grid">
            @foreach($horarios as $horario)

            @php
            $horarioBloqueado = !is_null($horario->reserva_periodica_id);

            $reservasDisponibles =
            $reservasDisponiblesPorHorario[$horario->id] ?? collect();

            // No ofrecer como alternativa la reserva que ya está vinculada.
            if ($horarioBloqueado) {
            $reservasDisponibles = $reservasDisponibles
            ->where('id', '!=', $horario->reserva_periodica_id);
            }
            @endphp

            <div class="form-group">
                <strong>
                    {{ $diasSemana[$horario->dia_semana] ?? 'Día no válido' }}
                </strong>

                <span>
                    {{ substr($horario->hora_inicio, 0, 5) }}
                    -
                    {{ substr($horario->hora_fin, 0, 5) }}
                </span>
            </div>

            {{-- EDICIÓN DEL HORARIO --}}
            @if($horarioBloqueado)

            <p>
                Este horario está vinculado a una reserva periódica.
                Desvincúlala antes de modificarlo o eliminarlo.
            </p>

            @elseif($puedeEditar)

            <div class="horarios-form-row">
                <form
                    class="horarios-inline-edit"
                    method="POST"
                    action="{{ route('grupos.horarios.update', [$grupo->id, $horario->id]) }}">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label class="form-label">Día</label>
                        <select name="dia_semana" class="form-select" required>
                            @foreach($diasSemana as $numero => $dia)
                            <option
                                value="{{ $numero }}"
                                @selected($horario->dia_semana == $numero)>
                                {{ $dia }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Hora de inicio</label>
                        <input
                            type="time"
                            name="hora_inicio"
                            class="form-control"
                            value="{{ substr($horario->hora_inicio, 0, 5) }}"
                            required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Hora de fin</label>
                        <input
                            type="time"
                            name="hora_fin"
                            class="form-control"
                            value="{{ substr($horario->hora_fin, 0, 5) }}"
                            required>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        Guardar
                    </button>
                </form>

                <form
                    class="horarios-inline-delete"
                    method="POST"
                    action="{{ route('grupos.horarios.destroy', [$grupo->id, $horario->id]) }}"
                    onsubmit="return confirm('¿Eliminar este horario?');">
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-danger">
                        Eliminar
                    </button>
                </form>
            </div>

            @endif

            {{-- RESERVA VINCULADA --}}
            @if($horarioBloqueado)

            @if($horario->reservaPeriodica)
            <div class="form-group">
                <strong>Reserva vinculada</strong>

                <p>
                    {{ $horario->reservaPeriodica->motivo }}
                </p>

                <p>
                    Espacio:
                    @if($horario->reservaPeriodica->espacio)
                    <a href="{{ route('espacios.show', $horario->reservaPeriodica->espacio->id) }}">
                        {{ $horario->reservaPeriodica->espacio->nombre }}
                    </a>
                    @else
                    No disponible
                    @endif
                </p>

                <p>
                    Periodo:
                    {{ \Carbon\Carbon::parse($horario->reservaPeriodica->fecha_inicio)->format('d/m/Y') }}
                    -
                    {{ \Carbon\Carbon::parse($horario->reservaPeriodica->fecha_fin)->format('d/m/Y') }}
                </p>

                <p>
                    Reserva:
                    <a href="{{ route('reservas.periodicas.show', $horario->reserva_periodica_id) }}">
                        Ver reserva
                    </a>
                </p>
            </div>
            @else
            <p>
                La reserva vinculada ya no está disponible.
            </p>
            @endif

            @if($puedeEditar)

            @if($reservasDisponibles->isNotEmpty())
            <form
                method="POST"
                action="{{ route('grupos.horarios.vincular', [$grupo->id, $horario->id]) }}"
                class="form-grid">
                @csrf

                <div class="form-group">
                    <label class="form-label">
                        Cambiar reserva
                    </label>

                    <select
                        name="reserva_periodica_id"
                        class="form-select"
                        required>
                        <option value="">Selecciona una reserva</option>

                        @foreach($reservasDisponibles as $reserva)
                        <option value="{{ $reserva->id }}">
                            {{ $reserva->motivo }}
                            — {{ $reserva->espacio_nombre }}
                            — {{ \Carbon\Carbon::parse($reserva->fecha_inicio)->format('d/m/Y') }}
                            a {{ \Carbon\Carbon::parse($reserva->fecha_fin)->format('d/m/Y') }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Cambiar reserva
                </button>
            </form>
            @else
            <p>
                No hay otras reservas compatibles disponibles
                para este horario.
            </p>
            @endif

            <form
                method="POST"
                action="{{ route('grupos.horarios.desvincular', [$grupo->id, $horario->id]) }}"
                onsubmit="return confirm('¿Desvincular la reserva? El horario se conservará.');">
                @csrf
                @method('DELETE')

                <button type="submit" class="btn btn-secondary">
                    Desvincular reserva
                </button>
            </form>

            @endif

            {{-- VINCULAR UNA RESERVA NUEVA --}}
            @elseif($puedeEditar)

            @if($reservasDisponibles->isNotEmpty())

            <form
                method="POST"
                action="{{ route('grupos.horarios.vincular', [$grupo->id, $horario->id]) }}"
                class="form-grid">
                @csrf

                <div class="form-group">
                    <label class="form-label">
                        Reserva periódica compatible
                    </label>

                    <select
                        name="reserva_periodica_id"
                        class="form-select"
                        required>
                        <option value="">Selecciona una reserva</option>

                        @foreach($reservasDisponibles as $reserva)
                        <option value="{{ $reserva->id }}">
                            {{ $reserva->motivo }}
                            — {{ $reserva->espacio_nombre }}
                            — {{ \Carbon\Carbon::parse($reserva->fecha_inicio)->format('d/m/Y') }}
                            a {{ \Carbon\Carbon::parse($reserva->fecha_fin)->format('d/m/Y') }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Vincular reserva
                </button>
            </form>

            @else
            <p>
                No hay reservas compatibles disponibles para vincular.
                Comprueba que existan reservas activas de clase
                en este centro y con los mismos días, horas y fechas.
            </p>
            @endif

            @endif

            <div class="divider"></div>

            @endforeach
        </div>

        @endif

        {{-- AÑADIR HORARIO --}}
        @if($puedeEditar)

        <div class="divider"></div>

        <h4>Añadir horario</h4>

        <form
            method="POST"
            action="{{ route('grupos.horarios.store', $grupo->id) }}"
            class="horarios-form-row">
            @csrf

            <div class="form-group">
                <label class="form-label" for="dia_semana">Día</label>
                <select
                    name="dia_semana"
                    id="dia_semana"
                    class="form-select"
                    required>
                    @foreach($diasSemana as $numero => $dia)
                    <option value="{{ $numero }}">{{ $dia }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="hora_inicio">Hora de inicio</label>
                <input
                    type="time"
                    name="hora_inicio"
                    id="hora_inicio"
                    class="form-control"
                    required>
            </div>

            <div class="form-group">
                <label class="form-label" for="hora_fin">Hora de fin</label>
                <input
                    type="time"
                    name="hora_fin"
                    id="hora_fin"
                    class="form-control"
                    required>
            </div>

            <button type="submit" class="btn btn-primary">
                Añadir
            </button>
        </form>

        @endif

    </div>
</div>
@endif


{{-- ALUMNOS DEL GRUPO --}}
@if($pestana === 'alumnos')
<div class="page-heading">
    <div>
        <h2>Alumnos del grupo</h2>
        <p>Alumnos con inscripción activa en este grupo.</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        @if($alumnos->isEmpty())
        <p>No hay alumnos con inscripción activa en este grupo.</p>
        @else
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Alumno</th>
                        <th>Fecha de alta</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($alumnos as $alumno)
                    <tr>
                        <td>
                            {{ trim($alumno->alumno_nombre . ' ' . $alumno->alumno_apellidos) }}
                        </td>
                        <td>
                            {{ $alumno->fecha_alta
                                            ? \Carbon\Carbon::parse($alumno->fecha_alta)->format('d/m/Y')
                                            : '—' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endif

{{-- CENTRO DEL GRUPO --}}
@if($pestana === 'centro')
<div class="page-heading">
    <div>
        <h2>Centro asociado</h2>
        <p>Centro al que pertenece este grupo.</p>
    </div>
</div>

<div class="card">
    <div class="card-body">


        <div class="form-actions">
            @can('centros.ver', $grupo->centro_id)
            <a href="{{ route('contactos.centros.show', $grupo->centro_id) }}"
                class="btn btn-secondary">
                Ver ficha del centro
            </a>
            @endcan
        </div>
    </div>
</div>
@endif

@endsection