<?php

declare(strict_types=1);

namespace App\Http\Controllers\Grupos;

use App\Http\Controllers\Controlador;
use App\Services\HorariosGrupoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class HorariosGrupoController extends Controlador
{
    public function __construct(
        private readonly HorariosGrupoService $horariosService
    ) {}


    //.................................. index ....................................................
    public function index(int $grupoId): RedirectResponse
    {
        $this->horariosService->listar($grupoId);

        return redirect()->route('grupos.show', $grupoId);
    }


    //.................................. store ....................................................
    public function store(Request $request, int $grupoId): RedirectResponse
    {
        $this->horariosService->crear(
            $grupoId,
            $request->only(['dia_semana', 'hora_inicio', 'hora_fin']),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('grupos.show', $grupoId)
            ->with('success', 'Horario añadido correctamente.');
    }


    //.................................. update ....................................................
    public function update(Request $request, int $grupoId, int $horarioId): RedirectResponse
    {
        $this->horariosService->actualizar(
            $grupoId,
            $horarioId,
            $request->only(['dia_semana', 'hora_inicio', 'hora_fin']),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('grupos.show', $grupoId)
            ->with('success', 'Horario actualizado correctamente.');
    }


    //.................................. destroy ....................................................
    public function destroy(int $grupoId, int $horarioId): RedirectResponse
    {
        $this->horariosService->eliminar($grupoId, $horarioId);

        return redirect()
            ->route('grupos.show', $grupoId)
            ->with('success', 'Horario eliminado correctamente.');
    }

    //.................................. vincular ....................................................
    public function vincular(
        Request $request,
        int $grupoId,
        int $horarioId
    ): RedirectResponse {
        $datos = $request->validate([
            'reserva_periodica_id' => [
                'required',
                'integer',
                'exists:reservas_periodicas,id',
            ],
        ]);

        try {
            $this->horariosService->vincular(
                $grupoId,
                $horarioId,
                (int) $datos['reserva_periodica_id'],
                $this->usuarioRolId()
            );
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();

            if (
                $sqlState === '45000'
                && str_contains(
                    $e->getMessage(),
                    'La reserva periódica no cubre las fechas del grupo.'
                )
            ) {
                throw ValidationException::withMessages([
                    'reserva_periodica_id' =>
                    'La reserva periódica no cubre las fechas del grupo.',
                ]);
            }

            throw $e;
        }

        return redirect()
            ->route('grupos.show', $grupoId)
            ->with('success', 'Reserva vinculada correctamente al horario.');
    }


    //.................................. desvincular ....................................................
    public function desvincular(
        int $grupoId,
        int $horarioId
    ): RedirectResponse {
        $this->horariosService->desvincular(
            $grupoId,
            $horarioId,
            $this->usuarioRolId()
        );

        return redirect()
            ->route('grupos.show', $grupoId)
            ->with('success', 'Reserva desvinculada. El horario se ha conservado.');
    }
}
