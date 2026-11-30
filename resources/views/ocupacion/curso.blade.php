{{-- OCUPACIÓN · 2. Los grupos de un curso, con su horario y su ocupación.
     Al pulsar un grupo se ven sus alumnos. --}}
@extends('plantillas.principal')

@section('title', $curso->nombre . ' · Ocupación')
@section('topbar', 'Ocupación')

@section('content')

<div class="page-heading">
    <div>
        {{-- Ruta de migas: de dónde venimos. --}}
        <p><a href="{{ route('ocupacion.index') }}">Ocupación</a> › {{ $curso->nombre }}</p>
        <h1>{{ $curso->nombre }}</h1>
        <p>Alumnos por grupo: de {{ $curso->min_alumnos }} (mínimo para abrir) a {{ $curso->max_alumnos }}.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('ocupacion.index') }}">Volver</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Grupo</th><th>Centro</th><th>Horario</th><th>Fechas</th><th>Estado</th><th>Inscritos / plazas</th><th>Libres</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($grupos as $grupo)
                    <tr>
                        <td><a href="{{ route('ocupacion.grupo', $grupo->id) }}">{{ $grupo->nombre }}</a></td>
                        <td>{{ $grupo->centro }}</td>
                        <td>@include('ocupacion._horario', ['franjas' => $horarios->get($grupo->id, collect())])</td>
                        <td>{{ \Carbon\Carbon::parse($grupo->fecha_inicio)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($grupo->fecha_fin)->format('d/m/Y') }}</td>
                        {{-- str_replace: en_curso → "en curso". --}}
                        <td><span class="badge badge-muted">{{ str_replace('_', ' ', $grupo->estado) }}</span></td>
                        <td>@include('ocupacion._barra', ['ocupadas' => (int) $grupo->matriculados, 'total' => (int) $grupo->capacidad_maxima])</td>
                        <td>
                            {{ $grupo->plazas_libres }}
                            {{-- El aviso del mínimo solo importa en los grupos que aún no han terminado. --}}
                            @if(! $grupo->alcanza_minimo && in_array($grupo->estado, ['planificado', 'abierto', 'en_curso'], true))
                                <div class="form-help">Faltan {{ $grupo->min_alumnos - $grupo->matriculados }} para el mínimo</div>
                            @endif
                        </td>
                        <td class="actions"><a class="btn btn-secondary btn-sm" href="{{ route('ocupacion.grupo', $grupo->id) }}">Ver alumnos</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state">Este curso todavía no tiene grupos (los crea la Persona 3 en Grupos).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
