@extends('plantillas.principal')

@section('title', 'Ficha de reserva periódica')
@section('topbar', 'Reservas')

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
        <h1>{{ $reserva->motivo }}</h1>
        <p>Ficha de la reserva periódica.</p>
    </div>
</div>

<div class="card">
    <div class="card-body">

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="form-grid">

            <div class="form-group">
                <label class="form-label">Espacio</label>
                <p>{{ $reserva->espacio->nombre ?? 'Sin espacio' }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Centro</label>
                <p>{{ $reserva->espacio->centro->nombre ?? 'Sin centro' }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Tipo de reserva</label>
                <p>{{ ucfirst($reserva->tipo) }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Motivo</label>
                <p>{{ $reserva->motivo }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Fecha de inicio</label>
                <p>{{ $reserva->fecha_inicio->format('d/m/Y') }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Fecha de finalización</label>
                <p>{{ $reserva->fecha_fin->format('d/m/Y') }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Días de repetición</label>
                <p>
                    {{ $reserva->dias
                        ->pluck('dia_semana')
                        ->map(fn ($dia) => $diasSemana[$dia] ?? '')
                        ->filter()
                        ->implode(', ') }}
                </p>
            </div>

            <div class="form-group">
                <label class="form-label">Horario</label>
                <p>
                    {{ substr($reserva->hora_inicio, 0, 5) }}
                    -
                    {{ substr($reserva->hora_fin, 0, 5) }}
                </p>
            </div>

            <div class="form-group">
                <label class="form-label">Estado</label>
                <p>{{ ucfirst($reserva->estado) }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Observaciones</label>
                <p>{{ $reserva->observaciones ?: 'Sin observaciones' }}</p>
            </div>

        </div>

        <div class="form-actions">

            <a href="{{ route('reservas.periodicas.index') }}"
                class="btn btn-secondary">
                Volver al listado
            </a>

            @if($puedeEditar)
                <a href="{{ route('reservas.periodicas.edit', $reserva->id) }}"
                    class="btn btn-primary">
                    Editar reserva
                </a>
            @endif

        </div>

        @if($puedeEditar && $reserva->estado === 'activa')
            <hr>

            <h3>Cancelar reserva periódica</h3>

            <p>
                Si existen horarios de grupo vinculados, deberás confirmar
                expresamente la cancelación. Los horarios de los grupos
                no se eliminarán.
            </p>

            <form method="POST"
                action="{{ route('reservas.periodicas.cancelar', $reserva->id) }}">
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label>
                        <input type="checkbox"
                            name="confirmar_horarios"
                            value="1"
                            @checked(old('confirmar_horarios'))>
                        Confirmo la cancelación aunque existan horarios
                        de grupo vinculados.
                    </label>

                    @error('confirmar_horarios')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-secondary">
                    Cancelar reserva
                </button>
            </form>
        @endif

    </div>
</div>

@endsection