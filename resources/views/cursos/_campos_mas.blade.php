{{-- NUEVO (mejora 4): campos OPCIONALES del curso. Al crear van escondidos en "Más opciones";
     en la pestaña "Datos" de la ficha se ven siempre. --}}

{{-- Tipo de aula que necesita. Vacío = cualquiera. Si el curso es online, se ignora. --}}
<div class="form-group">
    <label class="form-label" for="tipo_espacio_id">Tipo de aula que necesita</label>
    <select class="form-select" id="tipo_espacio_id" name="tipo_espacio_id">
        <option value="">Cualquiera</option>
        @foreach($tiposEspacio as $tipo)
            <option value="{{ $tipo->id }}" @selected((string) old('tipo_espacio_id', $curso->tipo_espacio_id) === (string) $tipo->id)>{{ $tipo->nombre }}</option>
        @endforeach
    </select>
    @error('tipo_espacio_id')<div class="form-error">{{ $message }}</div>@enderror
</div>

@foreach([
    'edad_minima' => 'Edad mínima (opcional)',
    'edad_maxima' => 'Edad máxima (opcional)',
] as $campo => $etiqueta)
    <div class="form-group">
        <label class="form-label" for="{{ $campo }}">{{ $etiqueta }}</label>
        <input class="form-control" id="{{ $campo }}" name="{{ $campo }}" type="number" min="0" max="120"
               value="{{ old($campo, $curso->$campo) }}">
        @error($campo)<div class="form-error">{{ $message }}</div>@enderror
    </div>
@endforeach

<div class="form-group full">
    <label class="form-label" for="descripcion">Descripción</label>
    <textarea class="form-control" id="descripcion" name="descripcion" rows="3">{{ old('descripcion', $curso->descripcion) }}</textarea>
    @error('descripcion')<div class="form-error">{{ $message }}</div>@enderror
</div>

{{-- Desmarcar = el curso deja de ofrecerse (no se borra). --}}
<div class="form-group">
    <label class="checkbox-row">
        <input type="checkbox" name="activo" value="1" @checked(old('activo', $curso->activo))>
        Activo
    </label>
</div>
