<?php

declare(strict_types=1);

namespace App\Http\Controllers\Espacios;

use App\Http\Controllers\Controlador;
use App\Http\Requests\StoreEspacioRequest;
use App\Http\Requests\UpdateEspacioRequest;
use App\Models\Espacios;
use App\Services\EspaciosService;
use App\Services\ReservasPeriodicasService;
use App\Services\ReservasEspaciosService;
use App\Services\CalendarioOcupacionService;
use Illuminate\Auth\Access\AuthorizationException;

class EspaciosController extends Controlador
{
    protected EspaciosService $espaciosService;
    protected CalendarioOcupacionService $calendarioOcupacionService;
    protected ReservasPeriodicasService $reservasPeriodicasService;
    protected ReservasEspaciosService $reservasEspaciosService;


    //.................................. CONSTRUCTOR ....................................................
    public function __construct(
        EspaciosService $espaciosService,
        CalendarioOcupacionService $calendarioOcupacionService,
        ReservasPeriodicasService $reservasPeriodicasService,
        ReservasEspaciosService $reservasEspaciosService
    ) {
        $this->espaciosService = $espaciosService;
        $this->calendarioOcupacionService = $calendarioOcupacionService;
        $this->reservasPeriodicasService = $reservasPeriodicasService;
        $this->reservasEspaciosService = $reservasEspaciosService;
    }

    //.................................. index ....................................................
    public function index()
    {
        $espacios = $this->espaciosService->listar();

        $puedeCrear = $this->espaciosService->puedeCrear();

        $espaciosEditables = [];

        foreach ($espacios as $espacio) {
            try {
                $this->espaciosService->obtenerParaEditar(
                    (int) $espacio->id
                );

                $espaciosEditables[$espacio->id] = true;
            } catch (AuthorizationException $e) {
                $espaciosEditables[$espacio->id] = false;
            }
        }

        return view('espacios.index', compact(
            'espacios',
            'puedeCrear',
            'espaciosEditables'
        ));
    }


    //.................................. show ....................................................
    public function show(int $id)
    {
        $espacio = $this->espaciosService->obtener($id);

        $puedeEditar = true;

        try {
            $this->espaciosService->obtenerParaEditar($id);
        } catch (AuthorizationException $e) {
            $puedeEditar = false;
        }

        $centroId = (int) $espacio->centro_id;

        $pestanas = ['datos', 'calendario', 'reservas', 'centro'];

        $pestana = request()->query('pestana', 'datos');

        if (!in_array($pestana, $pestanas, true)) {
            $pestana = 'datos';
        }

        $puedeVerReservas = $this->reservasPeriodicasService
            ->puedeVerEnCentro($centroId);
        $puedeEditarReservas = $this->reservasPeriodicasService
            ->puedeEditarEnCentro($centroId);

        if (
            in_array($pestana, ['calendario', 'reservas'], true)
            && !$puedeVerReservas
        ) {
            $pestana = 'datos';
        }

        $calendario = null;
        $reservasPeriodicas = collect();
        $reservasPuntuales = collect();

        if ($pestana === 'calendario') {
            $fechaActual = now();

            $anio = (int) request()->query('anio', $fechaActual->year);
            $mes = (int) request()->query('mes', $fechaActual->month);

            if (!checkdate($mes, 1, $anio)) {
                $anio = $fechaActual->year;
                $mes = $fechaActual->month;
            }

            $calendario = $this->calendarioOcupacionService
                ->obtenerCalendario($id, $anio, $mes);
        }

        if ($pestana === 'reservas') {
            $reservasPeriodicas = $this->reservasPeriodicasService
                ->listarPorEspacio($id);

            $reservasPuntuales = $this->reservasEspaciosService
                ->listarPorEspacio($id);
        }

        $puedeVerCalendario = $puedeVerReservas;
        return view('espacios.show', compact(
            'espacio',
            'puedeEditar',
            'pestana',
            'puedeVerReservas',
            'puedeEditarReservas',
            'puedeVerCalendario',
            'calendario',
            'reservasPeriodicas',
            'reservasPuntuales'
        ));
    }


    //.................................. create ....................................................
    public function create()
    {
        $this->espaciosService->autorizarCreacion();

        $centros = $this->espaciosService->centrosDisponibles();
        $tipos = $this->espaciosService->tiposDisponibles();

        $espacio = new Espacios([
            'reservable' => true,
            'requiere_aprobacion' => false,
            'activo' => true,
        ]);

        $centroId = request()->query('centro_id');

        if ($centroId !== null) {
            abort_unless(
                ctype_digit((string) $centroId)
                    && $this->espaciosService->puedeCrearEnCentro((int) $centroId),
                403
            );

            $espacio->centro_id = (int) $centroId;
        }

        return view('espacios.formulario', [
            'espacio' => $espacio,
            'centros' => $centros,
            'tipos' => $tipos,
            'modoEdicion' => false,
        ]);
    }

    //.................................. store ....................................................
    public function store(StoreEspacioRequest $request)
    {
        $this->espaciosService->autorizarCreacion();

        $espacio = $this->espaciosService->crear(
            $request->validated(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('espacios.show', $espacio->id)
            ->with('success', 'El espacio se ha creado correctamente.');
    }

    //.................................. edit ....................................................
    public function edit(int $id)
    {
        $espacio = $this->espaciosService->obtenerParaEditar($id);

        $tipos = $this->espaciosService->tiposDisponibles();

        return view('espacios.formulario', [
            'espacio' => $espacio,
            'centros' => collect(),
            'tipos' => $tipos,
            'modoEdicion' => true,
        ]);
    }

    //.................................. update ....................................................
    public function update(UpdateEspacioRequest $request, int $id)
    {
        $espacio = $this->espaciosService->actualizar(
            $id,
            $request->validated(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('espacios.show', $espacio->id)
            ->with('success', 'El espacio se ha actualizado correctamente.');
    }
}
