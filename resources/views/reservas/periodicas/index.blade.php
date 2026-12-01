@extends('plantillas.principal')

@section('title', 'Reservas periódicas')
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
        <h1>Reservas periódicas</h1>
        <p>Consulta y gestiona las reservas recurrentes de espacios.</p>
    </div>
</div>

<div class="card">
    <div class="card-body">

        <div class="form-actions">

            @if($puedeCrear)
                <a href="{{ route('reservas.periodicas.create') }}"
                    class="btn btn-primary">
                    + Nueva reserva
                </a>
            @endif

        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Espacio</th>
                        <th>Tipo</th>
                        <th>Motivo</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                        <th>Días</th>
                        <th>Horario</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($reservas as $reserva)
                        <tr>
                            <td>{{ $reserva->espacio->nombre ?? 'Sin espacio' }}</td>

                            <td>{{ ucfirst($reserva->tipo) }}</td>

                            <td>{{ $reserva->motivo }}</td>

                            <td>{{ $reserva->fecha_inicio->format('d/m/Y') }}</td>

                            <td>{{ $reserva->fecha_fin->format('d/m/Y') }}</td>

                            <td>
                                {{ $reserva->dias
                                    ->pluck('dia_semana')
                                    ->map(fn ($dia) => $diasSemana[$dia] ?? '')
                                    ->filter()
                                    ->implode(', ') }}
                            </td>

                            <td>
                                {{ substr($reserva->hora_inicio, 0, 5) }}
                                -
                                {{ substr($reserva->hora_fin, 0, 5) }}
                            </td>

                            <td>{{ ucfirst($reserva->estado) }}</td>

                            <td>
                                <div class="form-actions">

                                    <a href="{{ route('reservas.periodicas.show', $reserva->id) }}"
                                        class="btn btn-secondary">
                                        Ver
                                    </a>

                                    @if($reservasEditables[$reserva->id] ?? false)
                                        <a href="{{ route('reservas.periodicas.edit', $reserva->id) }}"
                                            class="btn btn-primary">
                                            Editar
                                        </a>
                                    @endif

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                No hay reservas periódicas registradas.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

    </div>
</div>

@endsection