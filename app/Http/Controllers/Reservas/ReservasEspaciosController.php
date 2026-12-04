<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reservas;

use App\Http\Controllers\Controlador;
use App\Http\Requests\StoreReservaPuntualRequest;
use App\Services\ReservasEspaciosService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReservasEspaciosController extends Controlador
{
    protected ReservasEspaciosService $reservasEspaciosService;

    public function __construct(
        ReservasEspaciosService $reservasEspaciosService
    ) {
        $this->reservasEspaciosService = $reservasEspaciosService;
    }

    //.................................. create ....................................................
    public function create(Request $request)
    {
        $datos = $request->validate([
            'espacio_id' => ['required', 'integer', 'min:1'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ]);

        $espacio = $this->reservasEspaciosService->obtenerEspacioParaCrear(
            (int) $datos['espacio_id']
        );

        return view('reservas.puntuales.formulario', [
            'espacio' => $espacio,
            'fecha' => $datos['fecha'],
            'horaInicio' => $datos['hora_inicio'],
            'horaFin' => $datos['hora_fin'],
        ]);
    }

    //.................................. store ....................................................
    public function store(StoreReservaPuntualRequest $request)
    {
        $reserva = $this->reservasEspaciosService->crear(
            $request->validated(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('espacios.show', $reserva->espacio_id)
            ->with(
                'success',
                $reserva->estado === 'pendiente'
                    ? 'La reserva se ha registrado y est├í pendiente de aprobaci├│n.'
                    : 'La reserva se ha creado correctamente.'
            );
    }

    //.................................. edit ....................................................
    public function edit(int $id)
    {
        $reserva = $this->reservasEspaciosService->obtenerReservaParaEditar($id);

        $espacio = $reserva->espacio->load('centro');

        return view('reservas.puntuales.formulario', [
            'reserva' => $reserva,
            'espacio' => $espacio,
            'fecha' => $reserva->fecha->format('Y-m-d'),
            'horaInicio' => substr((string) $reserva->hora_inicio, 0, 5),
            'horaFin' => substr((string) $reserva->hora_fin, 0, 5),
        ]);
    }

    //.................................. update ....................................................
    public function update(
        StoreReservaPuntualRequest $request,
        int $id
    ) {
        $reserva = $this->reservasEspaciosService->actualizar(
            $id,
            $request->validated(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('espacios.show', $reserva->espacio_id)
            ->with('success', 'La reserva se ha actualizado correctamente.');
    }

    //.................................. cancelar ....................................................
    public function cancelar(Request $request, int $id)
    {
        $datos = $request->validate([
            'motivo_cancelacion' => ['nullable', 'string', 'max:255'],
        ]);

        $reserva = $this->reservasEspaciosService->cancelar(
            $id,
            $datos['motivo_cancelacion'] ?? null,
            $this->usuarioRolId()
        );

        return redirect()
            ->route('espacios.show', $reserva->espacio_id)
            ->with('success', 'La reserva puntual se ha cancelado correctamente.');
    }
}
