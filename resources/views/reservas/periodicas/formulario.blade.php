@extends('plantillas.principal')

@section('title', $modoEdicion ? 'Editar reserva periódica' : 'Nueva reserva periódica')
@section('topbar', 'Reservas')

@section('content')

@php
    $diasSeleccionados = old(
        'dias',
        $reserva ? $reserva->dias->pluck('dia_semana')->all() : []
    );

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
        <h1>{{ $modoEdicion ? 'Editar reserva periódica' : 'Nueva reserva periódica' }}</h1>
        <p>
            {{ $modoEdicion
                ? 'Modifica los datos de la reserva recurrente.'
                : 'Registra una reserva recurrente de un espacio.' }}
        </p>
    </div>
</div>

<div class="card">
    <div class="card-body">

        <form method="POST"
            action="{{ $modoEdicion
                ? route('reservas.periodicas.update', $reserva->id)
                : route('reservas.periodicas.store') }}">

            @csrf

            @if($modoEdicion)
                @method('PUT')
            @endif

            <div class="form-grid">

                {{-- Espacio --}}
                <div class="form-group">
                    <label class="form-label" for="espacio_id">
                        Espacio
                    </label>

                    <select class="form-select"
                        id="espacio_id"
                        name="espacio_id"
                        required>

                        <option value="">Seleccionar espacio</option>

                        @foreach($espacios as $espacio)
                            <option value="{{ $espacio->id }}"
                                @selected(old('espacio_id', $reserva->espacio_id ?? '') == $espacio->id)>
                                {{ $espacio->nombre }} — {{ $espacio->centro_nombre }}
                            </option>
                        @endforeach

                    </select>

                    @error('espacio_id')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Tipo --}}
                <div class="form-group">
                    <label class="form-label" for="tipo">
                        Tipo de reserva
                    </label>

                    <select class="form-select"
                        id="tipo"
                        name="tipo"
                        required>

                        @foreach([
                            'clase' => 'Clase',
                            'reunion' => 'Reunión',
                            'examen' => 'Examen',
                            'evento' => 'Evento',
                            'mantenimiento' => 'Mantenimiento',
                            'externa' => 'Externa',
                            'otro' => 'Otro',
                        ] as $valor => $texto)

                            <option value="{{ $valor }}"
                                @selected(old('tipo', $reserva->tipo ?? '') == $valor)>
                                {{ $texto }}
                            </option>

                        @endforeach

                    </select>

                    @error('tipo')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Motivo --}}
                <div class="form-group">
                    <label class="form-label" for="motivo">
                        Motivo
                    </label>

                    <input
                        class="form-control"
                        id="motivo"
                        name="motivo"
                        type="text"
                        maxlength="150"
                        value="{{ old('motivo', $reserva->motivo ?? '') }}"
                        required>

                    @error('motivo')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Fecha inicio --}}
                <div class="form-group">
                    <label class="form-label" for="fecha_inicio">
                        Fecha de inicio
                    </label>

                    <input
                        class="form-control"
                        id="fecha_inicio"
                        name="fecha_inicio"
                        type="date"
                        value="{{ old('fecha_inicio', $reserva?->fecha_inicio?->format('Y-m-d')) }}"
                        required>

                    @error('fecha_inicio')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Fecha fin --}}
                <div class="form-group">
                    <label class="form-label" for="fecha_fin">
                        Fecha de finalización
                    </label>

                    <input
                        class="form-control"
                        id="fecha_fin"
                        name="fecha_fin"
                        type="date"
                        value="{{ old('fecha_fin', $reserva?->fecha_fin?->format('Y-m-d')) }}"
                        required>

                    @error('fecha_fin')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Hora inicio --}}
                <div class="form-group">
                    <label class="form-label" for="hora_inicio">
                        Hora de inicio
                    </label>

                    <input
                        class="form-control"
                        id="hora_inicio"
                        name="hora_inicio"
                        type="time"
                        value="{{ old('hora_inicio', $reserva->hora_inicio ?? '') }}"
                        required>

                    @error('hora_inicio')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Hora fin --}}
                <div class="form-group">
                    <label class="form-label" for="hora_fin">
                        Hora de finalización
                    </label>

                    <input
                        class="form-control"
                        id="hora_fin"
                        name="hora_fin"
                        type="time"
                        value="{{ old('hora_fin', $reserva->hora_fin ?? '') }}"
                        required>

                    @error('hora_fin')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            {{-- Días de la semana --}}
            <div class="form-group">
                <label class="form-label">
                    Días de repetición
                </label>

                <p>Selecciona al menos un día de la semana.</p>

                <div class="form-grid">
                    @foreach($diasSemana as $numero => $dia)
                        <div class="form-group">
                            <label>
                                <input
                                    type="checkbox"
                                    name="dias[]"
                                    value="{{ $numero }}"
                                    @checked(in_array($numero, $diasSeleccionados))>
                                {{ $dia }}
                            </label>
                        </div>
                    @endforeach
                </div>

                @error('dias')
                    <div class="form-error">{{ $message }}</div>
                @enderror

                @error('dias.*')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            {{-- Observaciones --}}
            <div class="form-group">
                <label class="form-label" for="observaciones">
                    Observaciones
                </label>

                <textarea
                    class="form-control"
                    id="observaciones"
                    name="observaciones"
                    rows="4">{{ old('observaciones', $reserva->observaciones ?? '') }}</textarea>

                @error('observaciones')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            {{-- Botones --}}
            <div class="form-actions">

                <a href="{{ route('reservas.periodicas.index') }}"
                    class="btn btn-secondary">
                    Cancelar
                </a>

                <button type="submit" class="btn btn-primary">
                    {{ $modoEdicion ? 'Guardar cambios' : 'Guardar reserva' }}
                </button>

            </div>

        </form>

    </div>
</div>

@endsection