<?php

declare(strict_types=1);

namespace App\Http\Controllers\Centros;

use App\Http\Controllers\Controlador;
use App\Http\Requests\StoreHorarioCentroRequest;
use App\Http\Requests\UpdateHorarioCentroRequest;
use App\Services\HorariosCentroService;
use Illuminate\Http\RedirectResponse;

class HorariosCentroController extends Controlador
{
    public function __construct(
        private readonly HorariosCentroService $horariosService
    ) {}


    //.................................. store ....................................................
    public function store(
        StoreHorarioCentroRequest $request,
        int $centroId
    ): RedirectResponse {
        $this->horariosService->crear(
            $centroId,
            $request->validated(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('contactos.centros.show', [
                'id' => $centroId,
                'pestana' => 'horarios',
            ])
            ->with('success', 'Horario de apertura a├▒adido correctamente.');
    }


    //.................................. update ....................................................
    public function update(
        UpdateHorarioCentroRequest $request,
        int $centroId,
        int $horarioId
    ): RedirectResponse {
        $this->horariosService->actualizar(
            $centroId,
            $horarioId,
            $request->validated(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('contactos.centros.show', [
                'id' => $centroId,
                'pestana' => 'horarios',
            ])
            ->with('success', 'Horario de apertura actualizado correctamente.');
    }


    //.................................. destroy ....................................................
    public function destroy(
        int $centroId,
        int $horarioId
    ): RedirectResponse {
        $this->horariosService->eliminar(
            $centroId,
            $horarioId
        );

        return redirect()
            ->route('contactos.centros.show', [
                'id' => $centroId,
                'pestana' => 'horarios',
            ])
            ->with('success', 'Horario de apertura eliminado correctamente.');
    }
}
