<?php

// Dirección del archivo: carpeta app/Http/Controllers/Ausencias.
namespace App\Http\Controllers\Ausencias;

// La clase base de todos los controladores está en la carpeta de arriba: hay que traerla con "use".
use App\Http\Controllers\Controlador;
// Modelos que usa (siguen en app/Models).
use App\Models\AusenciasProfesores;
use App\Models\Profesores;
// Piezas de Laravel.
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Controlador de las AUSENCIAS de un profesor (tabla ausencias_profesores).
// Jira: SCRUM-339 Ausencias de profesores (subtareas 340 a 343).
// Se usa desde la ficha del profesor: añadir una ausencia y quitarla.
class AusenciasProfesoresController extends Controlador
{
    // AÑADIR una ausencia (ruta POST /profesores/{profesor}/ausencias).
    public function store(Request $request, Profesores $profesor): RedirectResponse
    {
        // validateWithBag('ausencias', …): los errores van a su propia "bolsa", para que salgan
        // en la tarjeta de ausencias y no en la de datos del profesor.
        $datos = $request->validateWithBag('ausencias', [
            // El motivo tiene que existir en el catálogo y estar activo.
            'motivo_ausencia_id' => ['required', Rule::exists('motivos_ausencia', 'id')->where('activo', 1)],
            'primer_dia' => ['required', 'date'],
            // Puede ser el mismo día: una ausencia de un solo día.
            'ultimo_dia' => ['required', 'date', 'after_or_equal:primer_dia'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ], [
            'motivo_ausencia_id.required' => 'Elige el motivo.',
            'motivo_ausencia_id.exists' => 'Ese motivo no existe o está desactivado.',
            'primer_dia.required' => 'Indica el primer día de la ausencia.',
            'ultimo_dia.required' => 'Indica el último día de la ausencia.',
            'ultimo_dia.after_or_equal' => 'El último día no puede ser anterior al primero.',
        ]);

        // Regla que no comprueba la base de datos: dos ausencias del mismo profesor no pueden pisarse.
        // Dos periodos se pisan si uno empieza antes de que acabe el otro y acaba después de que empiece.
        $pisaOtra = AusenciasProfesores::query()
            ->where('profesor_id', $profesor->id)
            ->where('fecha_inicio', '<=', $datos['ultimo_dia'])
            ->where('fecha_fin', '>=', $datos['primer_dia'])
            ->exists();

        if ($pisaOtra) {
            return back()->withInput()->withErrors([
                'primer_dia' => 'Esas fechas se pisan con otra ausencia de este profesor. Quita la otra o cambia las fechas.',
            ], 'ausencias');
        }

        AusenciasProfesores::create([
            'profesor_id' => $profesor->id,
            'motivo_ausencia_id' => $datos['motivo_ausencia_id'],
            'fecha_inicio' => $datos['primer_dia'],
            'fecha_fin' => $datos['ultimo_dia'],
            'observaciones' => $datos['observaciones'] ?? null,
            'persona_id_created' => $this->usuarioRolId(),
        ]);

        // AVISO DE SESIONES AFECTADAS: la ausencia se guarda igual, pero si el profesor ya tenía
        // clases programadas esos días, se avisa para que la Persona 3 las pase a otro profesor.
        $afectadas = AusenciasProfesores::sesionesAfectadas($profesor->id, $datos['primer_dia'], $datos['ultimo_dia'])
            ->get()
            ->count();

        $redireccion = redirect()->route('profesores.edit', $profesor)->with('success', 'Ausencia registrada.');

        if ($afectadas > 0) {
            // with('warning', …): un segundo mensaje, en amarillo.
            $redireccion->with('warning', "Atención: tenía {$afectadas} sesión(es) programada(s) esos días. "
                . 'Están en la lista de la ausencia: hay que asignarlas a otro profesor.');
        }

        return $redireccion;
    }

    // QUITAR una ausencia (ruta DELETE /profesores/{profesor}/ausencias/{ausencia}).
    // Sirve para corregir una ausencia mal puesta o que al final no se cogió.
    public function destroy(Profesores $profesor, AusenciasProfesores $ausencia): RedirectResponse
    {
        // Seguridad: la ausencia tiene que ser de ESTE profesor.
        abort_if((int) $ausencia->profesor_id !== (int) $profesor->id, 404);

        $ausencia->delete();

        return redirect()->route('profesores.edit', $profesor)->with('success', 'Ausencia quitada.');
    }
}
