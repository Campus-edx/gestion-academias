{{-- NUEVO (mejora 4): campos IMPRESCINDIBLES del curso. Se usan al crear y en la pestaña "Datos".
     Los mismos que antes, solo que separados para no repetirlos. --}}

{{-- Empresa: solo sale al crear si el usuario no tiene empresa (administrador general).
     Si la tiene, el curso es de su empresa y no se pregunta. --}}
@if($empresas->isNotEmpty())
    <div class="form-group">
        <label class="form-label" for="empresa_id">Empresa</label>
        <select class="form-select" id="empresa_id" name="empresa_id">
            <option value="">Elige…</option>
            @foreach($empresas as $empresa)
                <option value="{{ $empresa->id }}" @selected((string) old('empresa_id') === (string) $empresa->id)>{{ $empresa->nombre_comercial ?: $empresa->razon_social }}</option>
            @endforeach
        </select>
        @error('empresa_id')<div class="form-error">{{ $message }}</div>@enderror
    </div>
@endif

<div class="form-group">
    <label class="form-label" for="nombre">Nombre</label>
    <input class="form-control" id="nombre" name="nombre" type="text" value="{{ old('nombre', $curso->nombre) }}">
    @error('nombre')<div class="form-error">{{ $message }}</div>@enderror
</div>

<div class="form-group">
    <label class="form-label" for="categoria_curso_id">Categoría</label>
    <select class="form-select" id="categoria_curso_id" name="categoria_curso_id">
        <option value="">Elige…</option>
        @foreach($categorias as $categoria)
            <option value="{{ $categoria->id }}" @selected((string) old('categoria_curso_id', $curso->categoria_curso_id) === (string) $categoria->id)>{{ $categoria->nombre }}</option>
        @endforeach
    </select>
    @error('categoria_curso_id')<div class="form-error">{{ $message }}</div>@enderror
</div>

<div class="form-group">
    <label class="form-label" for="modalidad">Modalidad</label>
    <select class="form-select" id="modalidad" name="modalidad">
        @foreach(['presencial' => 'Presencial', 'online' => 'Online', 'mixta' => 'Mixta'] as $valor => $texto)
            <option value="{{ $valor }}" @selected(old('modalidad', $curso->modalidad) === $valor)>{{ $texto }}</option>
        @endforeach
    </select>
    @error('modalidad')<div class="form-error">{{ $message }}</div>@enderror
</div>

{{-- Alumnos por grupo: obligatorios (los usa la Persona 3 al abrir grupos). --}}
@foreach([
    'min_alumnos' => 'Mínimo de alumnos para abrir un grupo',
    'max_alumnos' => 'Máximo de alumnos por grupo',
] as $campo => $etiqueta)
    <div class="form-group">
        <label class="form-label" for="{{ $campo }}">{{ $etiqueta }}</label>
        <input class="form-control" id="{{ $campo }}" name="{{ $campo }}" type="number" min="1" max="255"
               value="{{ old($campo, $curso->$campo) }}">
        @error($campo)<div class="form-error">{{ $message }}</div>@enderror
    </div>
@endforeach
