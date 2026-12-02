<?php

// Dirección del archivo: carpeta app/Http/Controllers/Colegios (subcarpeta del módulo).
namespace App\Http\Controllers\Colegios;

use App\Http\Controllers\Controlador;
use App\Models\AlumnoColegio;
use App\Models\Colegios;
use App\Models\Geografias\Municipios;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// NUEVO (SCRUM-514): controlador del catálogo de COLEGIOS (listado, alta y modificación).
// Es como Categorías de curso: no hay borrado; el colegio que ya no se usa se desactiva.
// Permisos: verlos con "alumnos.ver"; crearlos y cambiarlos con "alumnos.editar"
// (los mismos que la ficha del alumno, que es donde se usan).
class ColegiosController extends Controlador
{
    // LISTADO (ruta GET /colegios).
    public function index(): View
    {
        $this->authorize('alumnos.ver');

        $curso = AlumnoColegio::cursoActual();

        return view('colegios.index', [
            'colegios' => Colegios::query()
                ->with('municipio')
                // Cuántos alumnos tiene apuntados en el curso académico actual.
                ->withCount(['alumnosPorCurso as alumnos_este_curso' => fn ($q) => $q->where('curso_academico', $curso)])
                ->orderBy('nombre')
                ->get(),
            'cursoActual' => $curso,
        ]);
    }

    // FORMULARIO VACÍO (ruta GET /colegios/crear).
    public function create(): View
    {
        $this->authorize('alumnos.editar');

        return view('colegios.formulario', [
            'colegio' => new Colegios(['activo' => true]),
            'municipios' => $this->municipios(),
        ]);
    }

    // GUARDAR uno nuevo (ruta POST /colegios).
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('alumnos.editar');

        $datos = $this->validar($request);

        Colegios::create($datos + ['persona_id_created' => $this->usuarioRolId()]);

        return redirect()->route('colegios.index')->with('success', 'Colegio creado.');
    }

    // FORMULARIO para modificar (ruta GET /colegios/{colegio}/editar).
    public function edit(Colegios $colegio): View
    {
        $this->authorize('alumnos.editar');

        return view('colegios.formulario', [
            'colegio' => $colegio,
            'municipios' => $this->municipios(),
        ]);
    }

    // GUARDAR los cambios (ruta PUT /colegios/{colegio}).
    public function update(Request $request, Colegios $colegio): RedirectResponse
    {
        $this->authorize('alumnos.editar');

        $datos = $this->validar($request, $colegio);

        $colegio->update($datos + ['persona_id_updated' => $this->usuarioRolId()]);

        return redirect()->route('colegios.index')->with('success', 'Colegio actualizado.');
    }

    // COMPROBAR el formulario. $colegio: el que se edita (vacío al crear).
    private function validar(Request $request, ?Colegios $colegio = null): array
    {
        $datos = $request->validate([
            // No puede haber dos colegios con el mismo nombre en el mismo municipio
            // (la base de datos tampoco lo deja: UNIQUE nombre + municipio_id).
            'nombre' => ['required', 'string', 'max:150',
                Rule::unique('colegios', 'nombre')
                    ->where('municipio_id', $request->input('municipio_id') ?: null)
                    ->ignore($colegio?->id)],
            'municipio_id' => ['nullable', 'integer', 'exists:municipios,id'],
        ], [
            'nombre.required' => 'Introduce el nombre del colegio.',
            'nombre.unique' => 'Ya hay un colegio con ese nombre en ese municipio.',
            'municipio_id.exists' => 'Elige un municipio de la lista.',
        ]);

        $datos['municipio_id'] = $datos['municipio_id'] ?? null;
        // La casilla "Activo": si no se marca, no llega y vale false.
        $datos['activo'] = $request->boolean('activo');

        return $datos;
    }

    // Municipios para el desplegable, con su provincia.
    private function municipios()
    {
        return Municipios::query()->with('provincia')->orderBy('nombre')->get();
    }
}
