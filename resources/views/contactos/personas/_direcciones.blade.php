{{-- NUEVO (mejora 4): tarjeta "Direcciones" de una persona. Se incluye en la ficha del alumno,
     del tutor y del profesor:
         @include('contactos.personas._direcciones', ['persona' => $persona, 'direcciones' => $direcciones, 'desde' => 'alumno'])
     $desde = 'alumno', 'tutor' o 'profesor': a qué ficha se vuelve después de guardar.
     La principal también se ve y se cambia arriba, en el bloque "Dirección" de Datos. --}}
<div class="card" id="direcciones">
    <div class="card-body">
        <div class="page-heading">
            <div>
                <h2>Direcciones</h2>
                <p>Todas sus direcciones. La principal sale la primera y se cambia arriba, en Datos.
                   Aquí se añaden otras (postal, fiscal…). Quitar una dirección no la borra de la base de datos.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('contactos.personas.direcciones.create', ['personaId' => $persona->id, 'desde' => $desde]) }}">
                Añadir dirección
            </a>
        </div>

        {{-- Error de "Hacer principal" (por ejemplo, si la dirección está inactiva). --}}
        @error('principal')<div class="alert alert-danger">{{ $message }}</div>@enderror

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Dirección</th><th>Municipio</th><th>C. P.</th><th>Tipo</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($direcciones as $relacion)
                        <tr>
                            <td>
                                {{ $relacion->direccion?->linea_direccion_1 }}
                                @if($relacion->direccion?->linea_direccion_2)<br>{{ $relacion->direccion->linea_direccion_2 }}@endif
                                @if($relacion->principal) <span class="badge badge-success">Principal</span> @endif
                                @if($relacion->direccion?->requiere_revision) <span class="badge badge-muted">Revisar</span> @endif
                            </td>
                            <td>
                                {{ $relacion->direccion?->municipio?->nombre ?? '—' }}
                                @if($relacion->direccion?->municipio?->provincia)
                                    ({{ $relacion->direccion->municipio->provincia->nombre }})
                                @endif
                            </td>
                            <td>{{ $relacion->direccion?->codigo_postal ?: '—' }}</td>
                            <td>{{ ucfirst($relacion->tipo) }}</td>
                            <td>
                                @if($relacion->activo)
                                    <span class="badge badge-success">Activa</span>
                                @else
                                    <span class="badge badge-muted">Inactiva</span>
                                @endif
                            </td>
                            <td class="actions">
                                <a class="btn btn-secondary btn-sm"
                                   href="{{ route('contactos.personas.direcciones.edit', ['personaId' => $persona->id, 'relacionId' => $relacion->id, 'desde' => $desde]) }}">Editar</a>

                                @if($relacion->activo && ! $relacion->principal)
                                    <form method="POST" style="display:inline;"
                                          action="{{ route('contactos.personas.direcciones.principal', ['personaId' => $persona->id, 'relacionId' => $relacion->id]) }}">
                                        @csrf
                                        <input type="hidden" name="desde" value="{{ $desde }}">
                                        <button class="btn btn-secondary btn-sm" type="submit">Hacer principal</button>
                                    </form>
                                @endif

                                <form method="POST" style="display:inline;"
                                      action="{{ route('contactos.personas.direcciones.destroy', ['personaId' => $persona->id, 'relacionId' => $relacion->id]) }}"
                                      onsubmit="return confirm('¿Quitar esta dirección? No se borra de la base de datos.');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="desde" value="{{ $desde }}">
                                    <button class="btn btn-danger btn-sm" type="submit">Quitar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-state">Todavía no tiene ninguna dirección.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
