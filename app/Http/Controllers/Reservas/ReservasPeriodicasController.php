<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reservas;

use App\Http\Controllers\Controlador;
use App\Http\Requests\StoreReservaPeriodicaRequest;
use App\Http\Requests\UpdateReservaPeriodicaRequest;
use App\Services\ReservasPeriodicasService;
use Illuminate\Auth\Access\AuthorizationException;

class ReservasPeriodicasController extends Controlador
{
    protected ReservasPeriodicasService $reservasService;

    public function __construct(ReservasPeriodicasService $reservasService)
    {
        $this->reservasService = $reservasService;
    }

    //.................................. index ....................................................
    public function index()
    {
        $reservas = $this->reservasService->listar();

        $puedeCrear = true;

        try {
            $this->reservasService->autorizarCreacion();
        } catch (AuthorizationException $e) {
            $puedeCrear = false;
        }

        $reservasEditables = [];

        foreach ($reservas as $reserva) {
            try {
                $this->reservasService->obtenerParaEditar(
                    (int) $reserva->id
                );

                $reservasEditables[$reserva->id] = true;
            } catch (AuthorizationException $e) {
                $reservasEditables[$reserva->id] = false;
            }
        }

        return view('reservas.periodicas.index', compact(
            'reservas',
            'puedeCrear',
            'reservasEditables'
        ));
    }


    //.................................. show ....................................................
    public function show(int $id)
    {
        $reserva = $this->reservasService->obtener($id);

        $puedeEditar = true;

        try {
            $this->reservasService->obtenerParaEditar($id);
        } catch (AuthorizationException $e) {
            $puedeEditar = false;
        }

        return view('reservas.periodicas.show', compact(
            'reserva',
            'puedeEditar'
        ));
    }


    //.................................. create ....................................................
    public function create()
    {
        $this->reservasService->autorizarCreacion();

        $espacios = $this->reservasService->espaciosDisponibles();

        return view('reservas.periodicas.formulario', [
            'reserva' => null,
            'espacios' => $espacios,
            'modoEdicion' => false,
        ]);
    }


    //.................................. store ....................................................
    public function store(StoreReservaPeriodicaRequest $request)
    {
        $this->reservasService->autorizarCreacion();

        $this->reservasService->crear(
            $request->validated(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('reservas.periodicas.index')
            ->with('success', 'La reserva periódica se ha creado correctamente.');
    }


    //.................................. edit ....................................................
    public function edit(int $id)
    {
        $reserva = $this->reservasService->obtenerParaEditar($id);

        $espacios = $this->reservasService->espaciosDisponibles();

        return view('reservas.periodicas.formulario', [
            'reserva' => $reserva,
            'espacios' => $espacios,
            'modoEdicion' => true,
        ]);
    }


    //.................................. update ....................................................
    public function update(
        UpdateReservaPeriodicaRequest $request,
        int $id
    ) {
        $this->reservasService->actualizar(
            $id,
            $request->validated(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('reservas.periodicas.index')
            ->with('success', 'La reserva periódica se ha actualizado correctamente.');
    }


    //.................................. cancelar ....................................................
    public function cancelar(\Illuminate\Http\Request $request, int $id)
    {
        $datos = $request->validate([
            'confirmar_horarios' => ['nullable', 'boolean'],
        ]);

        $this->reservasService->cancelar(
            $id,
            $this->usuarioRolId(),
            (bool) ($datos['confirmar_horarios'] ?? false)
        );

        return redirect()
            ->route('reservas.periodicas.show', $id)
            ->with('success', 'La reserva periódica se ha cancelado correctamente.');
    }
}
