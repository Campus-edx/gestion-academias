@extends('plantillas.principal')

@section('title', $modoEdicion ? 'Editar sesión' : 'Nueva sesión')
@section('topbar', 'Sesiones')

@section('content')

@php
$gruposSeleccionados = old(
'grupo_ids',
$sesion ? $sesion->grupos->pluck('grupo_id')->all() : []
);

$moduloSeleccionado = old(
'curso_modulo_id',
$sesion?->grupos->first()?->curso_modulo_id
);

$docentesSeleccionados = old(
'profesor_empresa_ids',
$sesion ? $sesion->docentes->pluck('profesor_empresa_id')->all() : []
);

$espacioSeleccionado = old(
'espacio_id',
$sesion?->reservaEspacio?->espacio_id
);
@endphp

<div class="page-heading">
    <div>
        <h1>{{ $modoEdicion ? 'Editar sesión' : 'Nueva sesión' }}</h1>
        <p>Completa los datos de la sesión.</p>
    </div>

    <a class="btn btn-secondary"
        href="{{ $modoEdicion ? route('sesiones.show', $sesion->id) : route('sesiones.index') }}">
        Volver
    </a>
</div>

<div class="card">
    <form method="POST"
        action="{{ $modoEdicion ? route('sesiones.update', $sesion->id) : route('sesiones.store') }}">

        @csrf

        @if($modoEdicion)
        @method('PUT')
        @endif

        <input type="hidden" name="estado" value="programada">

        <div class="form-grid">

            <div class="form-group">
                <label for="fecha" class="form-label">Fecha *</label>
                <input type="date" id="fecha" name="fecha"
                    class="form-control"
                    value="{{ old('fecha', $sesion?->fecha?->format('Y-m-d')) }}"
                    required>
                @error('fecha')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="hora_inicio" class="form-label">Hora de inicio *</label>
                <input type="time" id="hora_inicio" name="hora_inicio"
                    class="form-control"
                    value="{{ old('hora_inicio', $sesion ? substr($sesion->hora_inicio, 0, 5) : '') }}"
                    required>
                @error('hora_inicio')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="hora_fin" class="form-label">Hora de fin *</label>
                <input type="time" id="hora_fin" name="hora_fin"
                    class="form-control"
                    value="{{ old('hora_fin', $sesion ? substr($sesion->hora_fin, 0, 5) : '') }}"
                    required>
                @error('hora_fin')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group full">
                <label for="grupo_ids" class="form-label">Grupos *</label>
                <select id="grupo_ids" name="grupo_ids[]" class="form-select"
                    multiple size="6" required>
                    @foreach($grupos as $grupo)
                    <option value="{{ $grupo->id }}"
                        @selected(in_array($grupo->id, $gruposSeleccionados))>
                        {{ $grupo->nombre }} — {{ $grupo->curso_nombre }}
                        ({{ $grupo->centro_nombre }})
                    </option>
                    @endforeach
                </select>
                <small>Mantén pulsada la tecla Ctrl para seleccionar varios grupos.</small>
                @error('grupo_ids')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="curso_modulo_id" class="form-label">Módulo *</label>
                <select id="curso_modulo_id" name="curso_modulo_id"
                    class="form-select" required disabled>
                    <option value="">Selecciona primero los grupos</option>
                </select>
                @error('curso_modulo_id')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group full">
                <label for="profesor_empresa_ids" class="form-label">Docentes *</label>
                <select id="profesor_empresa_ids" name="profesor_empresa_ids[]"
                    class="form-select" multiple size="5" required disabled>
                    <option value="">Selecciona primero el módulo, la fecha y el horario</option>
                </select>
                <small>Puedes seleccionar varios docentes.</small>
                @error('profesor_empresa_ids')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="modalidad" class="form-label">Modalidad *</label>
                <select id="modalidad" name="modalidad" class="form-select" required>
                    <option value="presencial"
                        @selected(old('modalidad', $sesion?->modalidad ?? 'presencial') === 'presencial')>
                        Presencial
                    </option>
                    <option value="online"
                        @selected(old('modalidad', $sesion?->modalidad) === 'online')>
                        Online
                    </option>
                </select>
                @error('modalidad')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group" id="grupo-espacio">
                <label for="espacio_id" class="form-label">Aula *</label>
                <select id="espacio_id" name="espacio_id" class="form-select">
                    <option value="">Selecciona primero los grupos</option>
                </select>
                @error('espacio_id')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group full" id="grupo-enlace">
                <label for="enlace" class="form-label">Enlace de la sesión *</label>
                <input type="url" id="enlace" name="enlace"
                    class="form-control"
                    value="{{ old('enlace', $sesion?->enlace) }}"
                    maxlength="255">
                @error('enlace')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group full">
                <label for="observaciones" class="form-label">Observaciones</label>
                <textarea id="observaciones" name="observaciones"
                    class="form-control" rows="4">{{ old('observaciones', $sesion?->observaciones) }}</textarea>
                @error('observaciones')
                <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                {{ $modoEdicion ? 'Guardar cambios' : 'Crear sesión' }}
            </button>

            <a class="btn btn-secondary"
                href="{{ $modoEdicion ? route('sesiones.show', $sesion->id) : route('sesiones.index') }}">
                Cancelar
            </a>
        </div>

    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const grupos = document.getElementById('grupo_ids');
        const modulo = document.getElementById('curso_modulo_id');
        const docentes = document.getElementById('profesor_empresa_ids');
        const espacios = document.getElementById('espacio_id');
        const fecha = document.getElementById('fecha');
        const horaInicio = document.getElementById('hora_inicio');
        const horaFin = document.getElementById('hora_fin');
        const modalidad = document.getElementById('modalidad');
        const grupoEspacio = document.getElementById('grupo-espacio');
        const grupoEnlace = document.getElementById('grupo-enlace');
        const enlace = document.getElementById('enlace');

        const moduloInicial = @json($moduloSeleccionado);
        const docentesIniciales = @json($docentesSeleccionados);
        const espacioInicial = @json($espacioSeleccionado);

        function gruposIds() {
            return Array.from(grupos.selectedOptions).map(opcion => opcion.value);
        }

        function rellenar(select, elementos, texto, seleccionado = null) {
            select.innerHTML = '';
            select.add(new Option(texto, ''));

            elementos.forEach(elemento => {
                const opcion = new Option(elemento.nombre, elemento.id);
                if (seleccionado && seleccionado.includes(String(elemento.id))) {
                    opcion.selected = true;
                }
                select.add(opcion);
            });

            select.disabled = elementos.length === 0;
        }

        async function cargarModulos(seleccionado = null) {
            modulo.innerHTML = '';
            modulo.add(new Option('Cargando módulos...', ''));
            modulo.disabled = true;
            docentes.innerHTML = '';
            docentes.disabled = true;

            if (!gruposIds().length) {
                modulo.innerHTML = '';
                modulo.add(new Option('Selecciona primero los grupos', ''));
                return;
            }

            const parametros = new URLSearchParams();
            gruposIds().forEach(id => parametros.append('grupo_ids[]', id));

            const respuesta = await fetch('{{ route('sesiones.modulos') }}?' + parametros);
            const datos = await respuesta.json();

            rellenar(modulo, datos.map(item => ({
                id: item.id,
                nombre: item.modulo + ' — ' + item.horas + ' horas'
            })), 'Selecciona un módulo', seleccionado ? [String(seleccionado)] : null);

            if (seleccionado) {
                await cargarDocentes(docentesIniciales);
            }
        }

        async function cargarDocentes(seleccionados = []) {
            docentes.innerHTML = '';
            docentes.add(new Option('Cargando docentes...', ''));
            docentes.disabled = true;

            if (!gruposIds().length || !modulo.value || !fecha.value ||
                !horaInicio.value || !horaFin.value) {
                docentes.innerHTML = '';
                docentes.add(new Option('Completa grupos, módulo, fecha y horario', ''));
                return;
            }

            const parametros = new URLSearchParams();
            gruposIds().forEach(id => parametros.append('grupo_ids[]', id));
            parametros.append('curso_modulo_id', modulo.value);
            parametros.append('fecha', fecha.value);
            parametros.append('hora_inicio', horaInicio.value);
            parametros.append('hora_fin', horaFin.value);

            const respuesta = await fetch('{{ route('sesiones.docentes') }}?' + parametros);
            const datos = await respuesta.json();

            rellenar(docentes, datos, 'Selecciona uno o varios docentes',
                seleccionados.map(String));
        }

        async function cargarEspacios(seleccionado = null) {
            espacios.innerHTML = '';
            espacios.add(new Option('Cargando espacios...', ''));
            espacios.disabled = true;

            if (modalidad.value !== 'presencial' || !gruposIds().length) {
                espacios.innerHTML = '';
                espacios.add(new Option('No se necesita aula', ''));
                return;
            }

            const parametros = new URLSearchParams();
            gruposIds().forEach(id => parametros.append('grupo_ids[]', id));

            const respuesta = await fetch('{{ route('sesiones.espacios') }}?' + parametros);
            const datos = await respuesta.json();

            rellenar(espacios, datos, 'Selecciona un aula',
                seleccionado ? [String(seleccionado)] : null);
        }

        function actualizarModalidad() {
            const presencial = modalidad.value === 'presencial';
            grupoEspacio.hidden = !presencial;
            grupoEnlace.hidden = presencial;
            espacios.required = presencial;
            enlace.required = !presencial;
        }

        grupos.addEventListener('change', async function() {
            await cargarModulos();
            await cargarEspacios();
        });

        modulo.addEventListener('change', () => cargarDocentes());
        [fecha, horaInicio, horaFin].forEach(campo => {
            campo.addEventListener('change', () => cargarDocentes());
        });

        modalidad.addEventListener('change', async function() {
            actualizarModalidad();
            await cargarEspacios();
        });

        actualizarModalidad();

        if (gruposIds().length) {
            cargarModulos(moduloInicial);
            cargarEspacios(espacioInicial);
        }
    });
</script>

@endsection