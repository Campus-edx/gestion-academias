@extends('plantillas.principal')

@section('title', 'Espacios')
@section('topbar', 'Espacios')

@section('content')

<div class="page-heading">
    <div>
        <h1>Espacios</h1>
        <p>Gestión de los espacios asociados a los centros.</p>
    </div>

    @if($puedeCrear)
    <a class="btn btn-primary" href="{{ route('espacios.create') }}">
        Nuevo espacio
    </a>
    @endif
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Centro</th>
                    <th>Empresa</th>
                    <th>Tipo</th>
                    <th>Capacidad</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @forelse($espacios as $espacio)
                <tr>
                    <td>{{ $espacio->nombre }}</td>

                    <td>
                        @if($espacio->centro)
                        <a href="{{ route('contactos.centros.show', $espacio->centro->id) }}">
                            {{ $espacio->centro->nombre }}
                        </a>
                        @else
                        Sin centro
                        @endif
                    </td>

                    <td>
                        {{ $espacio->centro?->empresa?->nombre_comercial
                            ?: $espacio->centro?->empresa?->razon_social
                            ?: 'Sin empresa' }}
                    </td>

                    <td>{{ $espacio->tipoEspacio?->nombre ?? 'Sin tipo' }}</td>

                    <td>{{ $espacio->capacidad }}</td>

                    <td>
                        @if($espacio->activo)
                        <span class="badge badge-success">Activo</span>
                        @else
                        <span class="badge badge-muted">Inactivo</span>
                        @endif
                    </td>

                    <td class="actions">
                        <a class="btn btn-secondary btn-sm"
                            href="{{ route('espacios.show', $espacio->id) }}">
                            Ver
                        </a>

                        @if($espaciosEditables[$espacio->id] ?? false)
                        <a class="btn btn-secondary btn-sm"
                            href="{{ route('espacios.edit', $espacio->id) }}">
                            Editar
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty-state">
                        Todavía no hay espacios registrados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection