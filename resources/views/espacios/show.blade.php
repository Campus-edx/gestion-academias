@extends('plantillas.principal')

@section('title', 'Ficha del espacio')
@section('topbar', 'Espacios')

@section('content')

<div class="page-heading">
    <div>
        <h1>{{ $espacio->nombre }}</h1>
        <p>Ficha del espacio y sus características.</p>
    </div>

    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('espacios.index') }}">
            Volver
        </a>

        @if($puedeEditar)
        <a class="btn btn-primary" href="{{ route('espacios.edit', $espacio->id) }}">
            Editar espacio
        </a>
        @endif
    </div>
</div>

<nav class="pestanas" aria-label="Secciones del espacio">
    <a class="pestana {{ $pestana === 'datos' ? 'activa' : '' }}"
        href="{{ route('espacios.show', [$espacio->id, 'pestana' => 'datos']) }}"
        @if($pestana==='datos' ) aria-current="page" @endif>
        Datos
    </a>

    @if($puedeVerReservas)
    <a class="pestana {{ $pestana === 'calendario' ? 'activa' : '' }}"
        href="{{ route('espacios.show', [$espacio->id, 'pestana' => 'calendario']) }}"
        @if($pestana==='calendario' ) aria-current="page" @endif>
        Calendario
    </a>

    <a class="pestana {{ $pestana === 'reservas' ? 'activa' : '' }}"
        href="{{ route('espacios.show', [$espacio->id, 'pestana' => 'reservas']) }}"
        @if($pestana==='reservas' ) aria-current="page" @endif>
        Reservas
    </a>
    @endif

    <a class="pestana {{ $pestana === 'centro' ? 'activa' : '' }}"
        href="{{ route('espacios.show', [$espacio->id, 'pestana' => 'centro']) }}"
        @if($pestana==='centro' ) aria-current="page" @endif>
        Centro
    </a>
</nav>

@if($pestana === 'datos')
<div class="card">
    <div class="card-body">
        <h2>Datos generales</h2>

        <div class="form-grid espacio-datos-grid">
            <div>
                <strong>Nombre</strong>
                <p>{{ $espacio->nombre }}</p>
            </div>

            <div>
                <strong>Centro</strong>
                <p>
                    @if($espacio->centro)
                    <a href="{{ route('contactos.centros.show', $espacio->centro->id) }}">
                        {{ $espacio->centro->nombre }}
                    </a>
                    @else
                    Sin centro
                    @endif
                </p>
            </div>

            <div>
                <strong>Empresa</strong>
                <p>
                    {{ $espacio->centro?->empresa?->nombre_comercial
                        ?: $espacio->centro?->empresa?->razon_social
                        ?: 'Sin empresa' }}
                </p>
            </div>

            <div>
                <strong>Tipo de espacio</strong>
                <p>{{ $espacio->tipoEspacio?->nombre ?? 'Sin tipo' }}</p>
            </div>

            <div>
                <strong>Ubicación</strong>
                <p>{{ $espacio->ubicacion ?: 'No especificada' }}</p>
            </div>

            <div>
                <strong>Capacidad</strong>
                <p>{{ $espacio->capacidad }} personas</p>
            </div>

            <div>
                <strong>Superficie</strong>
                <p>
                    {{ $espacio->superficie_m2 !== null
                        ? $espacio->superficie_m2 . ' m²'
                        : 'No especificada' }}
                </p>
            </div>

            <div>
                <strong>Reservable</strong>
                <p>{{ $espacio->reservable ? 'Sí' : 'No' }}</p>
            </div>

            <div>
                <strong>Requiere aprobación</strong>
                <p>{{ $espacio->requiere_aprobacion ? 'Sí' : 'No' }}</p>
            </div>

            <div>
                <strong>Estado</strong>
                <p>
                    @if($espacio->activo)
                    <span class="badge badge-success">Activo</span>
                    @else
                    <span class="badge badge-muted">Inactivo</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="form-group full">
            <strong class="form-label">Observaciones</strong>
            <p>{{ $espacio->observaciones ?: 'Sin observaciones.' }}</p>
        </div>
    </div>
</div>

@endif


@php
$nombresDias = [
1 => 'Lunes',
2 => 'Martes',
3 => 'Miércoles',
4 => 'Jueves',
5 => 'Viernes',
6 => 'Sábado',
7 => 'Domingo',
];

$hayGruposAsignados = false;
@endphp


@if($pestana === 'reservas')
<div class="card">
    <div class="card-body">
        <h2>Reservas periódicas</h2>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Motivo</th>
                        <th>Días</th>
                        <th>Horario</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reservasPeriodicas as $reserva)
                    <tr>
                        <td>{{ ucfirst($reserva->tipo) }}</td>
                        <td>{{ $reserva->motivo ?: '—' }}</td>
                        <td>
                            {{ $reserva->dias->map(fn($dia) => $nombresDias[$dia->dia_semana] ?? '—')->implode(', ') ?: '—' }}
                        </td>
                        <td>
                            {{ substr($reserva->hora_inicio, 0, 5) }}
                            -
                            {{ substr($reserva->hora_fin, 0, 5) }}
                        </td>
                        <td>{{ $reserva->fecha_inicio->format('d/m/Y') }}</td>
                        <td>{{ $reserva->fecha_fin->format('d/m/Y') }}</td>
                        <td>{{ ucfirst($reserva->estado) }}</td>
                        <td>
                            @if($puedeEditarReservas && $reserva->estado === 'activa')
                            <div class="form-actions reserva-acciones">
                                <a href="{{ route('reservas.periodicas.edit', [
                                    'id' => $reserva->id,
                                    'return_to' => route('espacios.show', [
                                        $espacio->id,
                                        'pestana' => 'reservas'
                                    ])
                                ]) }}" class="btn btn-secondary">
                                    Editar
                                </a>

                                <a href="{{ route('reservas.periodicas.show', $reserva->id) }}"
                                    class="btn btn-secondary">
                                    Ver reserva
                                </a>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8">
                            No hay reservas periódicas para este espacio.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>



<div class="card">
    <div class="card-body">
        <h2>Reservas puntuales</h2>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Motivo</th>
                        <th>Horario</th>
                        <th>Asistentes</th>
                        <th>Estado</th>
                        <th>Observaciones</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reservasPuntuales as $reserva)
                    <tr>
                        <td>{{ $reserva->fecha->format('d/m/Y') }}</td>
                        <td>{{ ucfirst($reserva->tipo) }}</td>
                        <td>{{ $reserva->motivo ?: '—' }}</td>
                        <td>
                            {{ substr($reserva->hora_inicio, 0, 5) }}
                            -
                            {{ substr($reserva->hora_fin, 0, 5) }}
                        </td>
                        <td>{{ $reserva->asistentes_previstos ?? '—' }}</td>
                        <td>{{ ucfirst($reserva->estado) }}</td>
                        <td>
                            @if($reserva->motivo_cancelacion)
                            {{ $reserva->motivo_cancelacion }}
                            @elseif($reserva->motivo_rechazo)
                            {{ $reserva->motivo_rechazo }}
                            @else
                            {{ $reserva->observaciones ?: '—' }}
                            @endif
                        </td>
                        <td>
                            @if($puedeEditarReservas)
                            <div class="form-actions reserva-acciones">
                                <a href="{{ route('reservas.puntuales.edit', [
                                    'id' => $reserva->id,
                                    'return_to' => route('espacios.show', [
                                        $espacio->id,
                                        'pestana' => 'reservas'
                                    ])
                                ]) }}" class="btn btn-secondary">
                                    Editar
                                </a>

                                <details>
                                    <summary class="btn btn-secondary">Cancelar</summary>

                                    <form method="POST"
                                        action="{{ route('reservas.puntuales.cancelar', $reserva->id) }}">
                                        @csrf
                                        @method('PATCH')

                                        <label for="motivo_cancelacion_{{ $reserva->id }}">
                                            Motivo de cancelación
                                        </label>

                                        <input
                                            type="text"
                                            id="motivo_cancelacion_{{ $reserva->id }}"
                                            name="motivo_cancelacion"
                                            maxlength="255"
                                            placeholder="Motivo (opcional)">

                                        <button type="submit" class="btn btn-danger">
                                            Confirmar cancelación
                                        </button>
                                    </form>
                                </details>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8">
                            No hay reservas puntuales para este espacio.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>



<div class="card">
    <div class="card-body">
        <div class="section-heading">
            <h2>Grupos que utilizan este espacio</h2>

            @can('grupos.ver', $espacio->centro_id)
            <a href="{{ route('contactos.centros.show', [
                $espacio->centro_id,
                'pestana' => 'grupos'
            ]) }}" class="btn btn-secondary">
                Ver grupos del centro
            </a>
            @endcan
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Grupo</th>
                        <th>Día</th>
                        <th>Horario</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($espacio->reservasPeriodicas as $reserva)
                    @if($reserva->estado === 'activa')
                    @foreach($reserva->horariosGrupo as $horario)
                    @if($horario->grupo)
                    @php
                    $hayGruposAsignados = true;
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('grupos.show', [
                                $horario->grupo->id,
                                'return_to' => route('espacios.show', [
                                $espacio->id,
                                'pestana' => 'reservas'
                                ])
                            ]) }}">
                                {{ $horario->grupo->nombre }}
                            </a>
                        </td>
                        <td>
                            {{ $nombresDias[$horario->dia_semana] ?? 'Sin día' }}
                        </td>
                        <td>
                            {{ substr($horario->hora_inicio, 0, 5) }}
                            -
                            {{ substr($horario->hora_fin, 0, 5) }}
                        </td>
                        <td>{{ $reserva->fecha_inicio->format('d/m/Y') }}</td>
                        <td>{{ $reserva->fecha_fin->format('d/m/Y') }}</td>
                    </tr>
                    @endif
                    @endforeach
                    @endif
                    @endforeach

                    @if(!$hayGruposAsignados)
                    <tr>
                        <td colspan="5">
                            Este espacio todavía no tiene grupos asignados.
                        </td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

@endif

@if($pestana === 'calendario' && $puedeVerCalendario && $calendario)
@php
$meses = [
1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo',
4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre',
10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
];

$primerDia = \Carbon\Carbon::create(
$calendario['anio'],
$calendario['mes'],
1
);

$desfase = $primerDia->dayOfWeekIso - 1;
$diasMes = $primerDia->daysInMonth;

$fechaActual = now();

$diaSolicitado = request()->query('dia');

if (
$diaSolicitado
&& preg_match('/^\d{4}-\d{2}-\d{2}$/', $diaSolicitado)
&& \Carbon\Carbon::hasFormat($diaSolicitado, 'Y-m-d')
&& substr($diaSolicitado, 0, 7) === $primerDia->format('Y-m')
) {
$fechaSeleccionada = $diaSolicitado;
} elseif (
$fechaActual->year === $calendario['anio']
&& $fechaActual->month === $calendario['mes']
) {
$fechaSeleccionada = $fechaActual->toDateString();
} else {
$fechaSeleccionada = $primerDia->toDateString();
}

$detalleDia = $calendario['dias'][$fechaSeleccionada] ?? null;

$mesAnterior = $primerDia->copy()->subMonth();
$mesSiguiente = $primerDia->copy()->addMonth();
@endphp

<div class="card calendario-ocupacion">
    <div class="card-body">
        <div class="calendario-cabecera">
            <div>
                <h2>Calendario de ocupación</h2>
                <p class="card-subtitle">
                    Consulta las reservas y disponibilidad de este espacio.
                </p>
            </div>

            <div class="calendario-navegacion">
                <a class="btn btn-secondary"
                    href="{{ route('espacios.show', [$espacio->id, 'pestana' => 'calendario', 'mes' => $mesAnterior->month, 'anio' => $mesAnterior->year]) }}">
                    &larr;
                </a>

                <strong>
                    {{ $meses[$calendario['mes']] }} {{ $calendario['anio'] }}
                </strong>

                <a class="btn btn-secondary"
                    href="{{ route('espacios.show', [$espacio->id, 'pestana' => 'calendario', 'mes' => $mesSiguiente->month, 'anio' => $mesSiguiente->year]) }}">
                    &rarr;
                </a>
            </div>
        </div>

        <form method="GET"
            action="{{ route('espacios.show', $espacio->id) }}"
            class="calendario-navegacion">
            <input type="hidden" name="pestana" value="calendario">
            <input type="hidden" name="mes" value="{{ $calendario['mes'] }}">

            <label for="anio-calendario">Año:</label>

            <select name="anio" id="anio-calendario">
                @for($anio = now()->year - 5; $anio <= now()->year + 5; $anio++)
                    <option value="{{ $anio }}"
                        @selected($anio==$calendario['anio'])>
                        {{ $anio }}
                    </option>
                    @endfor
            </select>

            <button type="submit" class="btn btn-secondary">
                Ir
            </button>
        </form>

        <div class="calendario-leyenda">
            <div class="calendario-leyenda-item">
                <span class="calendario-color" style="background:#fee2e2"></span>
                Ocupado
            </div>

            <div class="calendario-leyenda-item">
                <span class="calendario-color" style="background:#fce7f3"></span>
                Pendiente
            </div>

            <div class="calendario-leyenda-item">
                <span class="calendario-color" style="background:#dcfce7"></span>
                Disponible
            </div>

            <div class="calendario-leyenda-item">
                <span class="calendario-color" style="background:#f3f4f6"></span>
                Cerrado o sin horario
            </div>
        </div>

        <div class="calendario-cuadricula">
            @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $nombreDia)
            <div class="calendario-dia-semana">
                {{ $nombreDia }}
            </div>
            @endforeach

            @for($i = 0; $i < $desfase; $i++)
                <div>
        </div>
        @endfor

        @for($numeroDia = 1; $numeroDia <= $diasMes; $numeroDia++)
            @php
            $fecha=$primerDia->copy()->day($numeroDia);
            $fechaTexto = $fecha->toDateString();
            $datosDia = $calendario['dias'][$fechaTexto];

            $claseEstado = match($datosDia['estado']) {
            'ocupado' => 'ocupado',
            'pendiente' => 'pendiente',
            'disponible' => 'disponible',
            'no_lectivo' => 'no-lectivo',
            'cerrado' => 'cerrado',
            default => 'sin-horario',
            };

            $textoEstado = match($datosDia['estado']) {
            'ocupado' => 'Ocupado',
            'pendiente' => 'Pendiente',
            'disponible' => 'Disponible',
            'no_lectivo' => 'No lectivo',
            'cerrado' => 'Cerrado',
            default => 'Sin horario',
            };
            @endphp

            <a class="calendario-dia {{ $claseEstado }} {{ $fechaTexto === $fechaSeleccionada ? 'seleccionado' : '' }}"
                href="{{ route('espacios.show', [$espacio->id, 'pestana' => 'calendario', 'mes' => $calendario['mes'], 'anio' => $calendario['anio'], 'dia' => $fechaTexto]) }}">

                <span class="calendario-dia-numero">
                    {{ $numeroDia }}
                </span>

                <span class="calendario-dia-estado">
                    {{ $textoEstado }}
                </span>
            </a>
            @endfor
    </div>

    @if($detalleDia)
    <div class="calendario-detalle">
        <h3>
            Ocupación del {{ \Carbon\Carbon::parse($fechaSeleccionada)->format('d/m/Y') }}
        </h3>

        @if($detalleDia['dia_no_lectivo'])
        <p>
            <strong>Día no lectivo:</strong>
            {{ $detalleDia['descripcion_dia_no_lectivo'] }}
        </p>
        @endif

        <h4>Horario de apertura</h4>

        @if(!$calendario['horarios_definidos'])
        <p>No hay horarios de apertura configurados para este centro.</p>
        @elseif($detalleDia['horarios_apertura']->isEmpty())
        <p>El centro permanece cerrado este día.</p>
        @else
        @foreach($detalleDia['horarios_apertura'] as $tramo)
        <div class="calendario-tramo">
            {{ substr($tramo->hora_apertura, 0, 5) }}
            -
            {{ substr($tramo->hora_cierre, 0, 5) }}
        </div>
        @endforeach
        @endif

        <h4>Disponibilidad por horas (intervalos de 30 minutos)</h4>

        @if($detalleDia['franjas_horarias']->isEmpty())
        <p>No hay franjas horarias disponibles para este día.</p>
        @else
        <div class="calendario-franjas">
            @foreach($detalleDia['franjas_horarias'] as $franja)
            @if($puedeEditarReservas && $franja['estado'] === 'disponible' && !($detalleDia['dia_no_lectivo'] ?? false))
            <a
                href="{{ route('reservas.puntuales.create', [
            'espacio_id' => $espacio->id,
            'fecha' => $detalleDia['fecha'],
            'hora_inicio' => $franja['hora_inicio'],
            'hora_fin' => $franja['hora_fin'],
        ]) }}"
                class="calendario-franja disponible"
                title="Crear una reserva para esta franja">
                @else
                <div class="calendario-franja {{ $franja['estado'] }}">
                    @endif
                    <strong>
                        {{ $franja['hora_inicio'] }} - {{ $franja['hora_fin'] }}
                    </strong>

                    <span>
                        @if($franja['estado'] === 'confirmada')
                        Ocupado
                        @elseif($franja['estado'] === 'pendiente')
                        Pendiente de aprobación
                        @else
                        Disponible
                        @endif
                    </span>

                    @php
                    $ocupacion = $franja['ocupacion'] ?? null;
                    @endphp

                    @if($ocupacion && in_array($ocupacion['origen'] ?? null, ['periodica', 'puntual'], true))
                    <div class="calendario-franja-detalle">
                        <span>Grupos: {{ $ocupacion['numero_grupos'] }}</span>

                        @if(($ocupacion['tipo_conteo'] ?? 'alumnos') === 'asistentes_previstos')
                        <span>Asistentes previstos: {{ $ocupacion['alumnos_distintos'] }}</span>
                        @else
                        <span>Alumnos: {{ $ocupacion['alumnos_distintos'] }}</span>
                        @endif

                        <span>Capacidad: {{ $ocupacion['capacidad'] }}</span>
                        <strong>Plazas libres: {{ $ocupacion['plazas_libres'] }}</strong>
                    </div>
                    @endif
                    @if($franja['estado'] === 'disponible' && !($detalleDia['dia_no_lectivo'] ?? false))
            </a>
            @else
        </div>
        @endif
        @endforeach
    </div>
    @endif
    <h4>Reservas</h4>


    @forelse($detalleDia['ocupaciones'] as $ocupacion)

    <div class="calendario-tramo {{ $ocupacion['estado'] === 'pendiente' ? 'pendiente' : 'confirmada' }}">

        <strong>
            {{ substr($ocupacion['hora_inicio'], 0, 5) }}
            -
            {{ substr($ocupacion['hora_fin'], 0, 5) }}
        </strong>

        <span>
            {{ ucfirst($ocupacion['tipo']) }}
            — {{ $ocupacion['motivo'] ?: 'Sin motivo indicado' }}
        </span>

        <span>
            {{ $ocupacion['estado'] === 'pendiente' ? 'Pendiente de aprobación' : 'Confirmada' }}
        </span>

        @if($puedeEditarReservas && ($ocupacion['origen'] ?? null) === 'puntual')

        <div class="form-actions reserva-acciones">

            <a
                href="{{ route('reservas.puntuales.edit', $ocupacion['reserva_id']) }}"
                class="btn btn-secondary">
                Editar
            </a>

            <form
                method="POST"
                action="{{ route('reservas.puntuales.cancelar', $ocupacion['reserva_id']) }}"
                onsubmit="return confirm('¿Estás seguro de que deseas cancelar esta reserva?');">

                @csrf
                @method('PATCH')

                <button type="submit" class="btn btn-secondary">
                    Cancelar reserva
                </button>

                <input
                    type="text"
                    name="motivo_cancelacion"
                    class="form-control"
                    maxlength="255"
                    placeholder="Motivo de cancelación (opcional)">

            </form>

        </div>

        @endif

    </div>

    @empty
    <p>No hay reservas para este día.</p>
    @endforelse

</div>
@endif
</div>
</div>
@endif

@if($pestana === 'centro')
<div class="card">
    <h2>Centro asociado</h2>

    @if($espacio->centro)
    <p>
        **Centro:** {{ $espacio->centro->nombre }}
    </p>

    <a href="{{ route('contactos.centros.show', $espacio->centro->id) }}"
        class="btn btn-secondary">
        Ver ficha del centro
    </a>
    @else
    <p>Este espacio no tiene un centro asociado.</p>
    @endif
</div>
@endif

@endsection