{{-- Ficha del curso. Sirve para crear y para editar.
     NUEVO (mejora 4):
       · Al CREAR: solo lo imprescindible (nombre, categoría, modalidad y alumnos por grupo).
         Lo demás va plegado en "Más opciones" (etiqueta <details> de HTML: sin JavaScript).
       · Al EDITAR: la ficha va en pestañas (Datos · Módulos · Equipamiento · Grupos).
         Cada pestaña es un enlace (?pestana=...) y solo se dibuja la abierta. --}}
@extends('plantillas.principal')

@section('title', $curso->exists ? 'Ficha del curso' : 'Nuevo curso')
@section('topbar', 'Cursos')

@section('content')

<div class="page-heading">
    <div>
        <h1>{{ $curso->exists ? $curso->nombre : 'Nuevo curso' }}</h1>
        @if($curso->exists)
            <p>Duración total: {{ $horasTotales }} horas (suma de sus módulos).</p>
        @else
            <p>Rellena lo básico. Los módulos y el equipamiento se añaden después, en la ficha.</p>
        @endif
    </div>
    <a class="btn btn-secondary" href="{{ route('cursos.index') }}">Volver al listado</a>
</div>

@if(! $curso->exists)

{{-- ═══════════ ALTA: lo mínimo + "Más opciones" ═══════════ --}}
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('cursos.store') }}">
            @csrf

            <div class="form-grid">
                @include('cursos._campos_basicos')
            </div>

            {{-- Se abre sola si alguno de sus campos trae un error. --}}
            <details class="mas-opciones" @if($errors->hasAny(['tipo_espacio_id', 'edad_minima', 'edad_maxima', 'descripcion'])) open @endif>
                <summary>Más opciones: tipo de aula, edades, descripción</summary>
                <div class="form-grid">
                    @include('cursos._campos_mas')
                </div>
            </details>

            <div class="form-actions">
                <a class="btn btn-secondary" href="{{ route('cursos.index') }}">Cancelar</a>
                <button class="btn btn-primary" type="submit">Crear curso</button>
            </div>
        </form>
    </div>
</div>

@else

{{-- ═══════════ FICHA: pestañas ═══════════ --}}
@php
    // Número que sale al lado de cada pestaña (vacío = ninguno).
    $contadores = [
        'modulos' => $modulosDelCurso->count(),
        'equipamiento' => $equipamientoDelCurso->count(),
        'grupos' => $gruposDelCurso->count(),
    ];
@endphp
<nav class="pestanas" aria-label="Secciones del curso">
    @foreach($pestanas as $clave => $texto)
        <a class="pestana {{ $pestana === $clave ? 'activa' : '' }}"
           href="{{ route('cursos.edit', [$curso, 'pestana' => $clave]) }}"
           @if($pestana === $clave) aria-current="page" @endif>
            {{ $texto }}
            @isset($contadores[$clave])<span class="pestana-numero">{{ $contadores[$clave] }}</span>@endisset
        </a>
    @endforeach
</nav>

@if($pestana === 'datos')
{{-- ── DATOS DEL CURSO ── --}}
<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('cursos.update', $curso) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                @include('cursos._campos_basicos')
                @include('cursos._campos_mas')
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="{{ route('cursos.index') }}">Cancelar</a>
                <button class="btn btn-primary" type="submit">Guardar datos</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($pestana === 'modulos')
{{-- ── MÓDULOS DEL CURSO ── --}}
<div class="card" id="modulos">
    <div class="card-body">
        {{-- Errores de esta tarjeta (saco "modulo"). --}}
        @if($errors->modulo->any())
            <div class="alert alert-danger">
                @foreach($errors->modulo->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Orden</th><th>Módulo</th><th>Horas</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($modulosDelCurso as $cursoModulo)
                        <tr>
                            <td>{{ $cursoModulo->orden }}</td>
                            <td>{{ $cursoModulo->modulo->nombre }}</td>
                            <td>{{ $cursoModulo->horas }} h</td>
                            <td class="actions">
                                <form method="POST" action="{{ route('cursos.modulos.destroy', [$curso, $cursoModulo]) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Quitar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Este curso todavía no tiene módulos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('cursos.modulos.store', $curso) }}">
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="modulo_id">Módulo</label>
                    <select class="form-select" id="modulo_id" name="modulo_id">
                        <option value="">Elige…</option>
                        @foreach($modulos as $modulo)
                            <option value="{{ $modulo->id }}" @selected((string) old('modulo_id') === (string) $modulo->id)>{{ $modulo->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- Orden propuesto: el siguiente al último. --}}
                <div class="form-group">
                    <label class="form-label" for="orden">Orden</label>
                    <input class="form-control" id="orden" name="orden" type="number" min="1" max="255"
                           value="{{ old('orden', $modulosDelCurso->count() + 1) }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="horas">Horas</label>
                    <input class="form-control" id="horas" name="horas" type="number" min="1" value="{{ old('horas') }}">
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Añadir módulo</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($pestana === 'equipamiento')
{{-- ── EQUIPAMIENTO QUE NECESITA SU AULA ── --}}
<div class="card" id="equipamiento">
    <div class="card-body">
        <p class="form-help">Lo usa la búsqueda de aulas: solo se proponen aulas que lo tengan.</p>

        @if($errors->equipamiento->any())
            <div class="alert alert-danger">
                @foreach($errors->equipamiento->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Equipamiento</th><th>Cantidad</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($equipamientoDelCurso as $fila)
                        <tr>
                            <td>{{ $fila->nombre }}</td>
                            <td>{{ $fila->cantidad }}</td>
                            <td class="actions">
                                {{-- $fila->id es el id de curso_equipamiento. --}}
                                <form method="POST" action="{{ route('cursos.equipamiento.destroy', [$curso, $fila->id]) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Quitar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty-state">No necesita nada especial.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('cursos.equipamiento.store', $curso) }}">
            @csrf
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="equipamiento_id">Equipamiento</label>
                    <select class="form-select" id="equipamiento_id" name="equipamiento_id">
                        <option value="">Elige…</option>
                        @foreach($equipamientos as $equipamiento)
                            <option value="{{ $equipamiento->id }}" @selected((string) old('equipamiento_id') === (string) $equipamiento->id)>{{ $equipamiento->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="cantidad">Cantidad</label>
                    <input class="form-control" id="cantidad" name="cantidad" type="number" min="1" value="{{ old('cantidad', 1) }}">
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Añadir equipamiento</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($pestana === 'grupos')
{{-- ── GRUPOS DE ESTE CURSO (solo consulta; los grupos los crea la Persona 3) ── --}}
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Grupo</th><th>Centro</th><th>Estado</th><th>Matriculados</th><th>Libres</th><th></th></tr></thead>
            <tbody>
                @forelse($gruposDelCurso as $grupo)
                    <tr>
                        <td>{{ $grupo->nombre }}</td>
                        <td>{{ $grupo->centro }}</td>
                        <td>{{ str_replace('_', ' ', $grupo->estado) }}</td>
                        <td>{{ $grupo->matriculados }} / {{ $grupo->capacidad_maxima }}</td>
                        <td>{{ max(0, (int) $grupo->plazas_libres) }}</td>
                        <td class="actions">
                            <a class="btn btn-secondary btn-sm" href="{{ route('ocupacion.grupo', $grupo->id) }}">Ver alumnos</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Este curso todavía no tiene grupos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@endif
@endsection
