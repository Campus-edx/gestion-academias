{{-- NUEVO (mejora 4): bloque "Dirección" dentro de "Datos" (alumno, tutor y profesor).
     Va DENTRO del <div class="form-grid"> del formulario de la persona y se guarda con el mismo
     botón Guardar, como su dirección PRINCIPAL. Se incluye así:
         @include('contactos.personas._direccion_datos')
     Usa dos variables que le pasa el controlador:
         $direccionPrincipal → la dirección principal de la persona (null si no tiene o es un alta)
         $municipios         → los municipios para el desplegable
     Los campos llevan el prefijo dir_ para no mezclarse con los de la persona
     (por ejemplo, "observaciones"). --}}
@php
    $dirActual = $direccionPrincipal?->direccion;
@endphp

<div class="form-group full">
    <h3>Dirección</h3>
    <p class="form-help">
        @if($direccionPrincipal)
            Es su dirección principal. Si la comparte con otra persona (por ejemplo, madre e hija) y la cambias,
            solo cambia la suya. Las demás direcciones están en la tarjeta "Direcciones", más abajo.
        @else
            Opcional. Si la escribes, la dirección y el municipio son obligatorios y quedará como su dirección principal.
        @endif
    </p>
</div>

<div class="form-group">
    <label class="form-label" for="dir_linea_direccion_1">Dirección</label>
    <input class="form-control" id="dir_linea_direccion_1" name="dir_linea_direccion_1" type="text" maxlength="220"
           value="{{ old('dir_linea_direccion_1', $dirActual?->linea_direccion_1) }}" placeholder="Calle, número, piso…">
    @error('dir_linea_direccion_1')<div class="form-error">{{ $message }}</div>@enderror
</div>

<div class="form-group">
    <label class="form-label" for="dir_linea_direccion_2">Segunda línea de dirección</label>
    <input class="form-control" id="dir_linea_direccion_2" name="dir_linea_direccion_2" type="text" maxlength="220"
           value="{{ old('dir_linea_direccion_2', $dirActual?->linea_direccion_2) }}">
    @error('dir_linea_direccion_2')<div class="form-error">{{ $message }}</div>@enderror
</div>

<div class="form-group">
    <label class="form-label" for="dir_codigo_postal">Código postal</label>
    <input class="form-control" id="dir_codigo_postal" name="dir_codigo_postal" type="text" maxlength="15"
           value="{{ old('dir_codigo_postal', $dirActual?->codigo_postal) }}">
    @error('dir_codigo_postal')<div class="form-error">{{ $message }}</div>@enderror
</div>

<div class="form-group">
    <label class="form-label" for="dir_municipio_id">Municipio</label>
    <select class="form-select" id="dir_municipio_id" name="dir_municipio_id">
        <option value="">Selecciona un municipio</option>
        @foreach($municipios as $municipio)
            <option value="{{ $municipio->id }}" @selected((string) old('dir_municipio_id', $dirActual?->municipio_id) === (string) $municipio->id)>
                {{ $municipio->nombre }} ({{ $municipio->provincia?->nombre ?? 'Sin provincia' }})
            </option>
        @endforeach
    </select>
    @error('dir_municipio_id')<div class="form-error">{{ $message }}</div>@enderror
</div>
