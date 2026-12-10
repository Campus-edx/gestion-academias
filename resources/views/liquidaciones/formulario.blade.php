@extends('plantillas.principal')

@section('title', 'Nueva liquidación')
@section('topbar', 'Nueva liquidación')

@section('content')
<div class="page-heading">
    <div>
        <h1>Nueva liquidación</h1>
        <p>Elige el profesor autónomo y el mes. Se generará un borrador con el cálculo.</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('liquidaciones.index') }}">Volver</a>
</div>

<div class="card">
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('liquidaciones.store') }}" class="form-grid">
            @csrf
            <div class="form-group" style="grid-column: span 2;">
                <label class="form-label">Profesor (vinculación autónoma)</label>
                <select class="form-select" name="profesor_empresa_id" required>
                    <option value="">Selecciona...</option>
                    @foreach($vinculaciones as $v)
                        <option value="{{ $v->id }}" @selected((string)$profesorEmpresaId === (string)$v->id)>
                            {{ $v->profesor->persona->apellidos ?? '' }}, {{ $v->profesor->persona->nombre ?? '' }}
                            — {{ $v->empresa->nombre_comercial ?: $v->empresa->razon_social }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Año</label>
                <input class="form-input" type="number" name="anyo" value="{{ old('anyo', $anyo) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Mes</label>
                <input class="form-input" type="number" name="mes" min="1" max="12" value="{{ old('mes', $mes) }}" required>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Generar borrador</button>
            </div>
        </form>
    </div>
</div>
@endsection