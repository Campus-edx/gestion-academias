@extends('plantillas.principal')

@section('title', isset($reserva) ? 'Editar reserva puntual' : 'Nueva reserva puntual')
@section('topbar', 'Reservas')

@section('content')

<div class="page-heading">
    <div>
        <h1>{{ isset($reserva) ? 'Editar reserva puntual' : 'Nueva reserva puntual' }}</h1>
        <p>{{ isset($reserva) ? 'Modifica los datos de la reserva.' : 'Completa los datos de la reserva del espacio.' }}</p>
    </div>
</div>

<div class="card">
    <div class="card-body">

        <form
            method="POST"
            action="{{ isset($reserva) ? route('reservas.puntuales.update', $reserva->id) : route('reservas.puntuales.store') }}">

            @csrf

            @isset($reserva)
            @method('PUT')
            @endisset

            <input type="hidden" name="espacio_id" value="{{ $espacio->id }}">

            <div class="form-grid">

                <div class="form-group">
                    <label class="form-label">Centro</label>
                    <input
                        type="text"
                        class="form-control"
                        value="{{ $espacio->centro->nombre ?? '' }}"
                        readonly>
                </div>

                <div class="form-group">
                    <label class="form-label">Espacio</label>
                    <input
                        type="text"
                        class="form-control"
                        value="{{ $espacio->nombre }}"
                        readonly>
                </div>

                <div class="form-group">
                    <label class="form-label">Fecha</label>
                    <input
                        type="date"
                        name="fecha"
                        class="form-control"
                        value="{{ old('fecha', $fecha) }}">
                    @error('fecha')
                    <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Hora de inicio</label>
                    <input
                        type="time"
                        name="hora_inicio"
                        class="form-control"
                        value="{{ old('hora_inicio', $horaInicio) }}">
                    @error('hora_inicio')
                    <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Hora de fin</label>
                    <input
                        type="time"
                        name="hora_fin"
                        class="form-control"
                        value="{{ old('hora_fin', $horaFin) }}">
                    @error('hora_fin')
                    <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="tipo" class="form-label">Tipo de reserva</label>
                    <select
                        name="tipo"
                        id="tipo"
                        class="form-select"
                        required>

                        <option value="">Selecciona un tipo</option>

                        @foreach([
                        'clase' => 'Clase',
                        'reunion' => 'Reunión',
                        'examen' => 'Examen',
                        'evento' => 'Evento',
                        'mantenimiento' => 'Mantenimiento',
                        'externa' => 'Actividad externa',
                        'otro' => 'Otro',
                        ] as $valor => $etiqueta)

                        <option
                            value="{{ $valor }}"
                            @selected(old('tipo', $reserva->tipo ?? '') === $valor)>
                            {{ $etiqueta }}
                        </option>

                        @endforeach

                    </select>
                    @error('tipo')
                    <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="motivo" class="form-label">Motivo</label>
                    <input
                        type="text"
                        name="motivo"
                        id="motivo"
                        class="form-control"
                        maxlength="150"
                        value="{{ old('motivo', $reserva->motivo ?? '') }}"
                        required>
                    @error('motivo')
                    <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="asistentes_previstos" class="form-label">
                        Asistentes previstos
                    </label>
                    <input
                        type="number"
                        name="asistentes_previstos"
                        id="asistentes_previstos"
                        class="form-control"
                        min="0"
                        max="{{ $espacio->capacidad }}"
                        value="{{ old('asistentes_previstos', $reserva->asistentes_previstos ?? '') }}">

                    <small>
                        Capacidad máxima del espacio: {{ $espacio->capacidad }}
                    </small>

                    @error('asistentes_previstos')
                    <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="observaciones" class="form-label">Observaciones</label>
                    <textarea
                        name="observaciones"
                        id="observaciones"
                        class="form-control"
                        rows="3">{{ old('observaciones', $reserva->observaciones ?? '') }}</textarea>
                    @error('observaciones')
                    <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

            </div>

            {{-- Botones --}}
            <div class="form-actions">

                <a href="{{ request('return_to', route('espacios.show', $reserva->espacio_id ?? old('espacio_id'))) }}"
                    class="btn btn-secondary">
                    Volver
                </a>

                <button type="submit" class="btn btn-primary">
                    {{ isset($reserva) ? 'Guardar cambios' : 'Guardar reserva' }}
                </button>

            </div>

        </form>

    </div>
</div>

@endsection