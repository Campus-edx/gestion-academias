<?php

// Dirección del archivo: carpeta app/Http/Controllers/Colegios (subcarpeta del módulo).
namespace App\Http\Controllers\Colegios;

use App\Http\Controllers\Controlador;
use App\Models\AlumnoColegio;
use App\Models\Alumnos;
use App\Models\Colegios;
use App\Models\Niveles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// NUEVO (SCRUM-514, subtareas SCRUM-577 y SCRUM-578): colegio y nivel del alumno por curso académico.
// Se maneja desde la tarjeta "Colegio y nivel" de la ficha del alumno:
//   - añadir un curso (formulario dentro de la propia tarjeta),
//   - corregir uno (pantalla pequeña aparte),
//   - quitar uno que se metió por error.
// Permiso: "alumnos.editar" (el mismo que para cambiar la ficha del alumno).
class AlumnoColegioController extends Controlador
{
    // AÑADIR un curso académico al historial (ruta POST /alumnos/{alumno}/colegios).
    public function store(Request $request, Alumnos $alumno): RedirectResponse
    {
        $this->authorize('alumnos.editar');

        // validateWithBag('colegio'): los errores van a la tarjeta, no al formulario de Datos.
        $datos = $request->validateWithBag('colegio', $this->reglas($alumno), $this->mensajes());

        AlumnoColegio::create($datos + [
            'alumno_id' => $alumno->id,
            'persona_id_created' => $this->usuarioRolId(),
        ]);

        return $this->volverALaFicha($alumno, 'Colegio y nivel guardados para el curso ' . $datos['curso_academico'] . '.');
    }

    // FORMULARIO para corregir un curso (ruta GET /alumnos/{alumno}/colegios/{relacion}/editar).
    public function edit(Alumnos $alumno, AlumnoColegio $relacion): View
    {
        $this->authorize('alumnos.editar');
        $this->comprobarQueEsDelAlumno($alumno, $relacion);

        return view('colegios.alumno_formulario', [
            'alumno' => $alumno,
            'relacion' => $relacion,
            'colegios' => $this->colegiosParaElegir($relacion->colegio_id),
            'niveles' => $this->nivelesParaElegir($relacion->nivel_id),
        ]);
    }

    // GUARDAR la corrección (ruta PUT /alumnos/{alumno}/colegios/{relacion}).
    public function update(Request $request, Alumnos $alumno, AlumnoColegio $relacion): RedirectResponse
    {
        $this->authorize('alumnos.editar');
        $this->comprobarQueEsDelAlumno($alumno, $relacion);

        $datos = $request->validate($this->reglas($alumno, $relacion), $this->mensajes());

        $relacion->update($datos + ['persona_id_updated' => $this->usuarioRolId()]);

        return $this->volverALaFicha($alumno, 'Curso ' . $datos['curso_academico'] . ' actualizado.');
    }

    // QUITAR un curso metido por error (ruta DELETE /alumnos/{alumno}/colegios/{relacion}).
    // Solo se borra esa fila del historial; el alumno y el colegio siguen existiendo.
    public function destroy(Alumnos $alumno, AlumnoColegio $relacion): RedirectResponse
    {
        $this->authorize('alumnos.editar');
        $this->comprobarQueEsDelAlumno($alumno, $relacion);

        $curso = $relacion->curso_academico;
        $relacion->delete();

        return $this->volverALaFicha($alumno, 'Curso ' . $curso . ' quitado del historial.');
    }

    // ── Para la ficha del alumno (lo llama AlumnosController::edit) ──

    // El historial del alumno: el curso más reciente, el primero.
    public static function historialDe(Alumnos $alumno)
    {
        return AlumnoColegio::query()
            ->with(['colegio.municipio', 'nivel'])
            ->where('alumno_id', $alumno->id)
            ->orderByDesc('curso_academico')
            ->get();
    }

    // Colegios activos para el desplegable (+ el que ya tenga elegido, aunque esté inactivo).
    public static function colegiosParaElegir(?int $yaElegido = null)
    {
        return Colegios::query()
            ->with('municipio')
            ->where(fn ($q) => $q->where('activo', true)->when($yaElegido, fn ($q2) => $q2->orWhere('id', $yaElegido)))
            ->orderBy('nombre')
            ->get();
    }

    // Niveles activos en su orden lógico (1º, 2º, 3º...), + el ya elegido aunque esté inactivo.
    public static function nivelesParaElegir(?int $yaElegido = null)
    {
        return Niveles::query()
            ->where(fn ($q) => $q->where('activo', true)->when($yaElegido, fn ($q2) => $q2->orWhere('id', $yaElegido)))
            ->orderBy('orden')
            ->get();
    }

    // ── Privadas ──

    private function reglas(Alumnos $alumno, ?AlumnoColegio $relacion = null): array
    {
        return [
            'curso_academico' => ['required', 'string', 'regex:/^\d{4}-\d{4}$/',
                // El segundo año tiene que ser el siguiente al primero: 2025-2026 sí, 2025-2027 no.
                function (string $campo, $valor, $fallo) {
                    [$desde, $hasta] = array_map('intval', explode('-', (string) $valor) + [1 => 0]);
                    if ($hasta !== $desde + 1) {
                        $fallo('El curso académico tiene que ser de dos años seguidos, por ejemplo 2025-2026.');
                    }
                },
                // Un solo colegio por alumno y curso académico (la base de datos tampoco deja dos).
                Rule::unique('alumno_colegio', 'curso_academico')
                    ->where('alumno_id', $alumno->id)
                    ->ignore($relacion?->id)],
            // Solo colegios activos (al corregir, también vale el que ya tenía aunque se haya desactivado).
            'colegio_id' => ['required', 'integer',
                Rule::exists('colegios', 'id')->where(fn ($q) => $q->where('activo', true)
                    ->orWhere('id', $relacion?->colegio_id ?? 0))],
            'nivel_id' => ['nullable', 'integer', 'exists:niveles,id'],
        ];
    }

    private function mensajes(): array
    {
        return [
            'curso_academico.required' => 'Escribe el curso académico (por ejemplo 2025-2026).',
            'curso_academico.regex' => 'Escribe el curso académico así: 2025-2026.',
            'curso_academico.unique' => 'Ese curso académico ya está en su historial. Corrígelo con "Editar".',
            'colegio_id.required' => 'Elige el colegio.',
            'colegio_id.exists' => 'Elige un colegio de la lista.',
            'nivel_id.exists' => 'Elige un nivel de la lista.',
        ];
    }

    // Seguridad: la fila tiene que ser de ESTE alumno (si no, 404).
    private function comprobarQueEsDelAlumno(Alumnos $alumno, AlumnoColegio $relacion): void
    {
        abort_if((int) $relacion->alumno_id !== (int) $alumno->id, 404);
    }

    // Vuelve a la ficha del alumno, directamente a la tarjeta "Colegio y nivel".
    private function volverALaFicha(Alumnos $alumno, string $mensaje): RedirectResponse
    {
        return redirect()->to(route('alumnos.edit', $alumno) . '#colegios')->with('success', $mensaje);
    }
}
