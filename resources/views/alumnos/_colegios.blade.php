{{-- NUEVO (SCRUM-514): tarjeta "Colegio y nivel" de la ficha del alumno = su HISTORIAL ACADÉMICO.
     Un curso académico por fila (el más reciente, arriba). Se incluye en alumnos/formulario.blade.php:
         @include('alumnos._colegios')
     Necesita: $alumno, $historialAcademico, $colegiosParaElegir, $nivelesParaElegir, $cursoActual
     (los manda AlumnosController::edit). Los errores del formulario de abajo van en la "bolsa" colegio. --}}
<div class="card" id="colegios">
    <div class="card-body">
        <div class="page-heading">
            <div>
                <h2>Colegio y nivel</h2>
                <p class="form-help">En qué colegio y en qué curso estaba cada año. Los colegios se dan de alta en
                    <a href="{{ route('colegios.index') }}">Colegios</a>.</p>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Curso académico</th><th>Colegio</th><th>Nivel</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($historialAcademico as $fila)
                        <tr>
                            <td>
                                {{ $fila->curso_academico }}
                                @if($fila->curso_academico === $cursoActual) <span class="badge badge-success">Actual</span> @endif
                            </td>
                            <td>{{ $fila->colegio?->nombreConMunicipio() ?? '—' }}</td>
                            <td>{{ $fila->nivel?->nombre ?? '—' }}</td>
                            <td class="actions">
                                @can('alumnos.editar')
                                    <a class="btn btn-secondary btn-sm" href="{{ route('alumnos.colegios.edit', [$alumno, $fila]) }}">Editar</a>
                                    <form method="POST" style="display:inline;"
                                          action="{{ route('alumnos.colegios.destroy', [$alumno, $fila]) }}"
                                          onsubmit="return confirm('¿Quitar el curso {{ $fila->curso_academico }} de su historial?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">Quitar</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty-state">Todavía no se ha indicado su colegio.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Añadir un curso académico. Por defecto sale el curso actual. --}}
        @can('alumnos.editar')
            <form method="POST" action="{{ route('alumnos.colegios.store', $alumno) }}" style="margin-top:1rem;">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="col_curso_academico">Curso académico *</label>
                        <input class="form-control" id="col_curso_academico" name="curso_academico" type="text" maxlength="9"
                               placeholder="2025-2026" value="{{ old('curso_academico', $cursoActual) }}">
                        @error('curso_academico', 'colegio')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="col_colegio_id">Colegio *</label>
                        {{-- NUEVO (mejora): casilla para escribir y buscar el colegio. --}}
                        @include('colegios._buscar_colegio', ['selectId' => 'col_colegio_id'])
                        <select class="form-select" id="col_colegio_id" name="colegio_id">
                            <option value="">— Elige —</option>
                            @foreach($colegiosParaElegir as $colegio)
                                <option value="{{ $colegio->id }}" @selected((string) old('colegio_id') === (string) $colegio->id)>{{ $colegio->nombreConMunicipio() }}</option>
                            @endforeach
                        </select>
                        @error('colegio_id', 'colegio')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="col_nivel_id">Nivel</label>
                        <select class="form-select" id="col_nivel_id" name="nivel_id">
                            <option value="">— Sin indicar —</option>
                            @foreach($nivelesParaElegir as $nivel)
                                <option value="{{ $nivel->id }}" @selected((string) old('nivel_id') === (string) $nivel->id)>{{ $nivel->nombre }}</option>
                            @endforeach
                        </select>
                        @error('nivel_id', 'colegio')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Añadir curso</button>
                </div>
            </form>
        @endcan
    </div>
</div>
