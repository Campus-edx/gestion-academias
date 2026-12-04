@extends('plantillas.principal')

@section('title', 'Ficha del centro')
@section('topbar', 'Centros')

@section('content')

<div class="page-heading">
    <div>
        <h1>{{ $centro->nombre }}</h1>
        <p>Información general y direcciones del centro.</p>
    </div>

    <a class="btn btn-secondary"
        href="{{ route('contactos.centros.index') }}">
        Volver
    </a>
</div>

<nav class="pestanas" aria-label="Secciones del centro">
    @foreach($pestanas as $clave => $texto)
    <a class="pestana {{ $pestana === $clave ? 'activa' : '' }}"
        href="{{ route('contactos.centros.show', [$centro->id, 'pestana' => $clave]) }}"
        @if($pestana===$clave) aria-current="page" @endif>
        {{ $texto }}
    </a>
    @endforeach
</nav>

@if($pestana === 'datos')
<div class="card">
    <div class="card-body">
        <h2>Datos generales</h2>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Nombre</label>
                <p>{{ $centro->nombre }}</p>
            </div>

            <div class="form-group">
                <label class="form-label">Empresa</label>
                <p>
                    {{ $centro->empresa?->nombre_comercial
                        ?: $centro->empresa?->razon_social
                        ?: 'Sin empresa' }}
                </p>
            </div>

            <div class="form-group">
                <label class="form-label">Estado</label>

                @if($centro->activo)
                <span class="badge badge-success">Activo</span>
                @else
                <span class="badge badge-muted">Inactivo</span>
                @endif
            </div>
        </div>

        @can('centros.editar', $centro->id)
        <div class="form-actions">
            <a class="btn btn-primary"
                href="{{ route('contactos.centros.edit', $centro->id) }}">
                Editar centro
            </a>
        </div>
        @endcan
    </div>
</div>
@endif

@if($pestana === 'contactos')
<div class="page-heading">
    <div>
        <h2>Direcciones</h2>
        <p>Direcciones físicas asociadas a este centro.</p>
    </div>

    @can('centros.editar', $centro->id)
    <a class="btn btn-primary"
        href="{{ route('contactos.centros.direcciones.create', [
               'centroId' => $centro->id
           ]) }}">
        Añadir dirección
    </a>
    @endcan
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Dirección</th>
                    <th>Municipio</th>
                    <th>Código postal</th>
                    <th>Tipo</th>
                    <th>Principal</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>
                @forelse($centro->direcciones as $relacion)
                <tr>
                    <td>
                        {{ $relacion->direccion?->linea_direccion_1 }}

                        @if($relacion->direccion?->linea_direccion_2)
                        <br>
                        {{ $relacion->direccion->linea_direccion_2 }}
                        @endif
                    </td>

                    <td>
                        {{ $relacion->direccion?->municipio?->nombre ?? '—' }}

                        @if($relacion->direccion?->municipio?->provincia)
                        ({{ $relacion->direccion->municipio->provincia->nombre }})
                        @endif
                    </td>

                    <td>
                        {{ $relacion->direccion?->codigo_postal ?: '—' }}
                    </td>

                    <td>{{ ucfirst($relacion->tipo) }}</td>

                    <td>
                        @if($relacion->principal)
                        <span class="badge badge-success">Sí</span>
                        @else
                        No
                        @endif
                    </td>

                    <td>
                        @if($relacion->activo)
                        <span class="badge badge-success">Activa</span>
                        @else
                        <span class="badge badge-muted">Inactiva</span>
                        @endif
                    </td>

                    <td>
                        @can('centros.editar', $centro->id)
                        <div class="form-actions">
                            <a class="btn btn-secondary"
                                href="{{ route('contactos.centros.direcciones.edit', [
                                           'centroId' => $centro->id,
                                           'relacionId' => $relacion->id
                                       ]) }}">
                                Editar
                            </a>

                            @if($relacion->activo && !$relacion->principal)
                            <form method="POST"
                                action="{{ route('contactos.centros.direcciones.principal', [
                                                  'centroId' => $centro->id,
                                                  'relacionId' => $relacion->id
                                              ]) }}">
                                @csrf

                                <button class="btn btn-secondary" type="submit">
                                    Hacer principal
                                </button>
                            </form>
                            @endif

                            <form method="POST"
                                action="{{ route('contactos.centros.direcciones.destroy', [
                                              'centroId' => $centro->id,
                                              'relacionId' => $relacion->id
                                          ]) }}"
                                onsubmit="return confirm('¿Quieres desvincular esta dirección del centro? La dirección no se eliminará de la base de datos.');">
                                @csrf
                                @method('DELETE')

                                <button class="btn btn-secondary" type="submit">
                                    Desvincular
                                </button>
                            </form>
                        </div>
                        @else
                        —
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-state">
                        Este centro todavía no tiene direcciones asociadas.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="page-heading">
    <div>
        <h2>Teléfonos</h2>
        <p>Teléfonos asociados a este centro.</p>
    </div>

    @can('centros.editar', $centro->id)
    <a class="btn btn-primary"
        href="{{ route('contactos.centros.telefonos.create', ['centroId' => $centro->id]) }}">
        Añadir teléfono
    </a>
    @endcan
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Teléfono</th>
                    <th>Extensión</th>
                    <th>Tipo</th>
                    <th>Principal</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>
                @forelse($centro->telefonos as $relacion)
                <tr>
                    <td>
                        {{ $relacion->telefono?->prefijo_internacional }}
                        {{ $relacion->telefono?->numero }}
                    </td>

                    <td>
                        {{ $relacion->telefono?->extension ?: '—' }}
                    </td>

                    <td>{{ ucfirst($relacion->tipo) }}</td>

                    <td>
                        @if($relacion->principal)
                        <span class="badge badge-success">Sí</span>
                        @else
                        No
                        @endif
                    </td>

                    <td>
                        @if($relacion->activo)
                        <span class="badge badge-success">Activo</span>
                        @else
                        <span class="badge badge-muted">Inactivo</span>
                        @endif
                    </td>

                    <td>
                        @can('centros.editar', $centro->id)
                        <div class="form-actions">
                            <a class="btn btn-secondary"
                                href="{{ route('contactos.centros.telefonos.edit', [
                                           'centroId' => $centro->id,
                                           'relacionId' => $relacion->id
                                       ]) }}">
                                Editar
                            </a>

                            @if($relacion->activo && !$relacion->principal)
                            <form method="POST"
                                action="{{ route('contactos.centros.telefonos.principal', [
                                                  'centroId' => $centro->id,
                                                  'relacionId' => $relacion->id
                                              ]) }}">
                                @csrf

                                <button class="btn btn-secondary" type="submit">
                                    Hacer principal
                                </button>
                            </form>
                            @endif

                            <form method="POST"
                                action="{{ route('contactos.centros.telefonos.destroy', [
                                              'centroId' => $centro->id,
                                              'relacionId' => $relacion->id
                                          ]) }}"
                                onsubmit="return confirm('¿Quieres desvincular este teléfono del centro? El teléfono no se eliminará de la base de datos.');">
                                @csrf
                                @method('DELETE')

                                <button class="btn btn-secondary" type="submit">
                                    Desvincular
                                </button>
                            </form>
                        </div>
                        @else
                        —
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty-state">
                        Este centro todavía no tiene teléfonos asociados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>


<div class="page-heading">
    <div>
        <h2>Correos electrónicos</h2>
        <p>Correos electrónicos asociados a este centro.</p>
    </div>
    @can('centros.editar', $centro->id)
    <a class="btn btn-primary"
        href="{{ route('contactos.centros.correos.create', ['centroId' => $centro->id]) }}">
        Añadir correo
    </a>
    @endcan
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Correo electrónico</th>
                    <th>Tipo</th>
                    <th>Principal</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($centro->correos as $relacion)
                <tr>
                    <td>{{ $relacion->correoElectronico?->email }}</td>
                    <td>{{ ucfirst($relacion->tipo) }}</td>
                    <td>
                        @if($relacion->principal)
                        <span class="badge badge-success">Sí</span>
                        @else
                        No
                        @endif
                    </td>
                    <td>
                        @if($relacion->activo)
                        <span class="badge badge-success">Activo</span>
                        @else
                        <span class="badge badge-muted">Inactivo</span>
                        @endif
                    </td>
                    <td>
                        @can('centros.editar', $centro->id)
                        <div class="form-actions">
                            <a class="btn btn-secondary"
                                href="{{ route('contactos.centros.correos.edit', ['centroId' => $centro->id, 'relacionId' => $relacion->id]) }}">
                                Editar
                            </a>

                            @if($relacion->activo && !$relacion->principal)
                            <form method="POST"
                                action="{{ route('contactos.centros.correos.principal', ['centroId' => $centro->id, 'relacionId' => $relacion->id]) }}">
                                @csrf
                                <button class="btn btn-secondary" type="submit">
                                    Hacer principal
                                </button>
                            </form>
                            @endif

                            <form method="POST"
                                action="{{ route('contactos.centros.correos.destroy', ['centroId' => $centro->id, 'relacionId' => $relacion->id]) }}"
                                onsubmit="return confirm('¿Quieres desvincular este correo electrónico del centro? El correo no se eliminará de la base de datos.');">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-secondary" type="submit">
                                    Desvincular
                                </button>
                            </form>
                        </div>
                        @else
                        —
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="empty-state">
                        Este centro todavía no tiene correos electrónicos asociados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@if($pestana === 'horarios')
<div class="page-heading">
    <div>
        <h2>Horarios de apertura</h2>
        <p>Configura los tramos de apertura de este centro.</p>
    </div>
</div>

@can('centros.editar', $centro->id)
<div class="card">
    <div class="card-body">
        <h3>Añadir tramo de apertura</h3>


        <form method="POST"
            action="{{ route('contactos.centros.horarios.store', ['centroId' => $centro->id]) }}">
            @csrf

            <div class="horarios-form-row">
                <div class="form-group">
                    <label for="dia_semana">Día de la semana</label>
                    <select name="dia_semana" id="dia_semana" required>
                        <option value="">Selecciona un día</option>
                        <option value="1">Lunes</option>
                        <option value="2">Martes</option>
                        <option value="3">Miércoles</option>
                        <option value="4">Jueves</option>
                        <option value="5">Viernes</option>
                        <option value="6">Sábado</option>
                        <option value="7">Domingo</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="hora_apertura">Hora de apertura</label>
                    <input type="time" name="hora_apertura"
                        id="hora_apertura" required>
                </div>

                <div class="form-group">
                    <label for="hora_cierre">Hora de cierre</label>
                    <input type="time" name="hora_cierre"
                        id="hora_cierre" required>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        Añadir horario
                    </button>
                </div>
            </div>
        </form>

    </div>
</div>
@endcan

<div class="card">
    <div class="card-body">
        <h3>Tramos de apertura configurados</h3>


        @if($horarios->isEmpty())
        <p class="empty-state">
            Este centro todavía no tiene horarios de apertura.
        </p>
        @else
        @foreach($horarios as $horario)
        <div class="horarios-form-row">
            @can('centros.editar', $centro->id)
            <form method="POST"
                class="horarios-inline-edit"
                action="{{ route('contactos.centros.horarios.update', [
                        'centroId' => $centro->id,
                        'horarioId' => $horario->id,
                    ]) }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>Día de la semana</label>
                    <select name="dia_semana" required>
                        <option value="1" @selected($horario->dia_semana == 1)>Lunes</option>
                        <option value="2" @selected($horario->dia_semana == 2)>Martes</option>
                        <option value="3" @selected($horario->dia_semana == 3)>Miércoles</option>
                        <option value="4" @selected($horario->dia_semana == 4)>Jueves</option>
                        <option value="5" @selected($horario->dia_semana == 5)>Viernes</option>
                        <option value="6" @selected($horario->dia_semana == 6)>Sábado</option>
                        <option value="7" @selected($horario->dia_semana == 7)>Domingo</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Hora de apertura</label>
                    <input type="time" name="hora_apertura"
                        value="{{ substr($horario->hora_apertura, 0, 5) }}"
                        required>
                </div>

                <div class="form-group">
                    <label>Hora de cierre</label>
                    <input type="time" name="hora_cierre"
                        value="{{ substr($horario->hora_cierre, 0, 5) }}"
                        required>
                </div>

                <button type="submit" class="btn btn-primary">
                    Actualizar
                </button>
            </form>

            <form method="POST"
                class="horarios-inline-delete"
                action="{{ route('contactos.centros.horarios.destroy', [
                        'centroId' => $centro->id,
                        'horarioId' => $horario->id,
                    ]) }}"
                onsubmit="return confirm('¿Quieres eliminar este tramo de apertura?');">
                @csrf
                @method('DELETE')

                <button type="submit" class="btn btn-secondary">
                    Eliminar
                </button>
            </form>
            @else
            <div class="form-group">
                <label>Día</label>
                @switch($horario->dia_semana)
                @case(1) Lunes @break
                @case(2) Martes @break
                @case(3) Miércoles @break
                @case(4) Jueves @break
                @case(5) Viernes @break
                @case(6) Sábado @break
                @case(7) Domingo @break
                @endswitch
            </div>
            <div class="form-group">
                <label>Apertura</label>
                {{ substr($horario->hora_apertura, 0, 5) }}
            </div>
            <div class="form-group">
                <label>Cierre</label>
                {{ substr($horario->hora_cierre, 0, 5) }}
            </div>
            @endcan
        </div>
        @endforeach
        @endif

    </div>
</div>

@endif


@if($pestana === 'espacios')
<div class="page-heading">
    <div>
        <h2>Espacios del centro</h2>
        <p>Consulta y gestiona las aulas y espacios disponibles en este centro.</p>
    </div>

    @can('centros.editar', $centro->id)
    <a href="{{ route('espacios.create', ['centro_id' => $centro->id]) }}"
        class="btn btn-primary">
        Nuevo espacio
    </a>
    @endcan
</div>

<div class="card">
    <div class="card-body">
        @if($espacios->isEmpty())
        <p class="empty-state">
            Este centro todavía no tiene espacios registrados.
        </p>
        @else
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Ubicación</th>
                        <th>Capacidad</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($espacios as $espacio)
                    <tr>
                        <td>{{ $espacio->nombre }}</td>
                        <td>{{ $espacio->tipoEspacio?->nombre ?? '—' }}</td>
                        <td>{{ $espacio->ubicacion ?: '—' }}</td>
                        <td>{{ $espacio->capacidad }}</td>
                        <td>
                            @if($espacio->activo)
                            <span class="badge badge-success">Activo</span>
                            @else
                            <span class="badge badge-secondary">Inactivo</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('espacios.show', $espacio->id) }}"
                                class="btn btn-secondary">
                                Ver espacio
                            </a>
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

{{-- GRUPOS DEL CENTRO --}}
@if($pestana === 'grupos')
<div class="page-heading">
    <div>
        <h2>Grupos del centro</h2>
        <p>Consulta los grupos asociados a este centro.</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        @if($grupos->isEmpty())
        <p class="empty-state">
            Este centro todavía no tiene grupos registrados.
        </p>
        @else
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Grupo</th>
                        <th>Temporada</th>
                        <th>Curso</th>
                        <th>Plataforma</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($grupos as $grupo)
                    <tr>
                        <td>{{ $grupo->nombre }}</td>
                        <td>{{ $grupo->temporada_nombre }}</td>
                        <td>{{ $grupo->curso_nombre }}</td>
                        <td>{{ $grupo->plataforma_nombre ?? '—' }}</td>
                        <td>
                            <a href="{{ route('grupos.show', [
                                $grupo->id,
                                'return_to' => route('contactos.centros.show', [
                                $centro->id,
                                    'pestana' => 'grupos'
                                    ])
                                ]) }}" class="btn btn-secondary">
                                Ver grupo
                            </a>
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

@endsection