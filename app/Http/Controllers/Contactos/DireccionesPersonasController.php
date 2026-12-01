<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contactos;

use App\Http\Controllers\Controlador;
use App\Http\Requests\StoreDireccionRequest;
use App\Http\Requests\UpdateDireccionRequest;
use App\Models\Geografias\Municipios;
use App\Models\Personas;
use App\Services\DireccionesPersonasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * NUEVO (mejora 4): DIRECCIONES DE PERSONAS (alumnos, tutores y profesores).
 *
 * Es el hermano del DireccionesController de centros. Usa su propio servicio
 * (DireccionesPersonasService, con las mismas reglas que el de centros) y las mismas
 * validaciones (StoreDireccionRequest y
 * UpdateDireccionRequest), así que las reglas son idénticas para centros y personas.
 *
 * Desde dónde se llega: la ficha del alumno, del tutor o del profesor. Ese origen viaja en
 * "desde" (alumno | tutor | profesor) para volver a la ficha correcta al guardar.
 */
class DireccionesPersonasController extends Controlador
{
    public function __construct(
        private readonly DireccionesPersonasService $direccionesService
    ) {}

    /**
     * Formulario para añadir una dirección a la persona.
     */
    public function create(Request $request, int $personaId): View
    {
        $persona = $this->persona($personaId);

        return view('contactos.personas.direcciones.formulario', [
            'persona' => $persona,
            'relacion' => null,
            'municipios' => $this->municipios(),
            'desde' => $this->desde($request, $persona),
            'volver' => $this->urlFicha($persona, $this->desde($request, $persona)),
        ]);
    }

    /**
     * Guardar la dirección nueva.
     */
    public function store(StoreDireccionRequest $request, int $personaId): RedirectResponse
    {
        $persona = $this->persona($personaId);

        $this->direccionesService->crearParaPersona($persona->id, $request->validated(), $this->usuarioRolId());

        return redirect($this->urlFicha($persona, $this->desde($request, $persona)))
            ->with('success', 'La dirección se ha añadido correctamente.');
    }

    /**
     * Formulario para editar una dirección de la persona.
     */
    public function edit(Request $request, int $personaId, int $relacionId): View
    {
        $persona = $this->persona($personaId);

        return view('contactos.personas.direcciones.formulario', [
            'persona' => $persona,
            'relacion' => $this->direccionesService->relacionDePersona($persona->id, $relacionId),
            'municipios' => $this->municipios(),
            'desde' => $this->desde($request, $persona),
            'volver' => $this->urlFicha($persona, $this->desde($request, $persona)),
        ]);
    }

    /**
     * Guardar los cambios.
     */
    public function update(UpdateDireccionRequest $request, int $personaId, int $relacionId): RedirectResponse
    {
        $persona = $this->persona($personaId);

        $this->direccionesService->actualizarDePersona($persona->id, $relacionId, $request->validated(), $this->usuarioRolId());

        return redirect($this->urlFicha($persona, $this->desde($request, $persona)))
            ->with('success', 'La dirección se ha actualizado correctamente.');
    }

    /**
     * Marcar una dirección como principal.
     */
    public function marcarPrincipal(Request $request, int $personaId, int $relacionId): RedirectResponse
    {
        $persona = $this->persona($personaId);

        $this->direccionesService->marcarPrincipalDePersona($persona->id, $relacionId, $this->usuarioRolId());

        return redirect($this->urlFicha($persona, $this->desde($request, $persona)))
            ->with('success', 'La dirección principal se ha actualizado.');
    }

    /**
     * Desvincular una dirección de la persona (la dirección no se borra de la base de datos).
     */
    public function destroy(Request $request, int $personaId, int $relacionId): RedirectResponse
    {
        $persona = $this->persona($personaId);

        $this->direccionesService->desvincularDePersona($persona->id, $relacionId);

        return redirect($this->urlFicha($persona, $this->desde($request, $persona)))
            ->with('success', 'La dirección se ha quitado.');
    }

    // ─────────────────────────────────────────────────────────────────────

    /**
     * La persona, solo si es alumno, tutor o profesor (si no, "no encontrado").
     * Son fichas únicas compartidas, igual que en sus pantallas.
     */
    private function persona(int $personaId): Personas
    {
        $persona = Personas::query()->with(['alumno', 'tutor', 'profesor'])->findOrFail($personaId);

        abort_unless($persona->alumno || $persona->tutor || $persona->profesor, 404);

        return $persona;
    }

    /**
     * De qué ficha viene: 'alumno', 'tutor' o 'profesor'. Si no llega (o la persona no es
     * eso), la primera que tenga. Una misma persona puede ser, por ejemplo, tutor y profesor.
     */
    private function desde(Request $request, Personas $persona): string
    {
        $desde = $request->input('desde', $request->query('desde'));

        if ($desde === 'tutor' && $persona->tutor) {
            return 'tutor';
        }
        if ($desde === 'profesor' && $persona->profesor) {
            return 'profesor';
        }

        return match (true) {
            (bool) $persona->alumno => 'alumno',
            (bool) $persona->tutor => 'tutor',
            default => 'profesor',
        };
    }

    /**
     * La ficha a la que se vuelve, con el ancla #direcciones para caer en la tarjeta.
     */
    private function urlFicha(Personas $persona, string $desde): string
    {
        return match ($desde) {
            'tutor' => route('tutores.edit', $persona->tutor->id),
            'profesor' => route('profesores.edit', $persona->profesor->id),
            default => route('alumnos.edit', $persona->alumno->id),
        } . '#direcciones';
    }

    /**
     * Municipios para el desplegable (como en el formulario de centros).
     */
    private function municipios()
    {
        return Municipios::query()->with('provincia')->orderBy('nombre')->get();
    }
}
