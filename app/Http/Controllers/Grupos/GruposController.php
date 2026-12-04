<?php

namespace App\Http\Controllers\Grupos;

use App\Models\Inscripciones\Inscripciones;
use App\Http\Controllers\Controlador;
use App\Services\GruposService;
use Illuminate\Http\Request;
use App\Services\HorariosGrupoService;
use Illuminate\Auth\Access\AuthorizationException;

class GruposController extends Controlador
{
    protected GruposService $gruposService;
    protected HorariosGrupoService $horariosService;

    public function __construct(
        GruposService $gruposService,
        HorariosGrupoService $horariosService
    ) {
        $this->gruposService = $gruposService;
        $this->horariosService = $horariosService;
    }

    //.................................. index ....................................................
    public function index()
    {
        $grupos = $this->gruposService->listar();

        $puedeCrear = $this->gruposService->puedeCrear();

        $gruposEditables = [];

        foreach ($grupos as $grupo) {
            $gruposEditables[$grupo->id] =
                $this->gruposService->puedeEditar((int) $grupo->id);
        }

        return view('grupos.index', compact(
            'grupos',
            'puedeCrear',
            'gruposEditables'
        ));
    }


    //.................................. show ....................................................
    public function show($id)
    {
        $grupo = $this->gruposService->obtener((int) $id);

        $puedeEditar = $this->gruposService->puedeEditar(
            (int) $grupo->id
        );

        // Pestaña activa.
        $pestanas = ['datos', 'horarios', 'alumnos', 'centro'];

        $pestana = request()->query('pestana', 'datos');

        if (!in_array($pestana, $pestanas, true)) {
            $pestana = 'datos';
        }

        $horarios = $this->horariosService->listar(
            (int) $grupo->id
        );

        // Cargar los datos de las reservas que ya estén vinculadas.
        $horarios->load('reservaPeriodica.espacio');

        // Reservas compatibles disponibles para cada horario.
        $reservasDisponiblesPorHorario = [];

        if ($puedeEditar) {
            foreach ($horarios as $horario) {
                $reservasDisponiblesPorHorario[$horario->id] =
                    $this->horariosService->reservasDisponiblesParaHorario(
                        (int) $grupo->id,
                        (int) $horario->id
                    );
            }
        }

        // Alumnos con inscripción activa en este grupo.
        $alumnos = collect();
        $totalAlumnosInscritos = 0;

        if (in_array($pestana, ['datos', 'alumnos'], true)) {
            $alumnos = Inscripciones::historial()
                ->where('i.grupo_id', $grupo->id)
                ->where('i.estado', 'activa')
                ->orderBy('p.nombre')
                ->orderBy('p.apellidos')
                ->get();

            $totalAlumnosInscritos = $alumnos->count();
        }

        return view('grupos.show', compact(
            'grupo',
            'puedeEditar',
            'pestana',
            'horarios',
            'reservasDisponiblesPorHorario',
            'alumnos',
            'totalAlumnosInscritos'
        ));
    }


    //.................................. create ....................................................
    public function create()
    {
        $this->gruposService->autorizarCreacion();

        $temporadas = $this->gruposService->temporadasDisponibles();

        return view('grupos.formulario', [
            'temporadas' => $temporadas,
            'grupo' => null,
            'modoEdicion' => false,
        ]);
    }

    //.................................. opciones ....................................................
    public function opciones($temporadaId)
    {
        $opciones = $this->gruposService->opciones(
            (int) $temporadaId
        );

        return response()->json([
            'cursos' => $opciones['cursos'],
            'centros' => $opciones['centros'],
            'plataformas' => $opciones['plataformas'],
        ]);
    }

    //.................................. store ....................................................
    public function store(Request $request)
    {
        $this->gruposService->autorizarCreacion();

        $this->gruposService->crear(
            $request->all(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('grupos.index')
            ->with('success', 'El grupo se ha creado correctamente.');
    }

    //.................................. edit ....................................................
    public function edit($id)
    {
        $grupo = $this->gruposService->obtenerParaEditar(
            (int) $id
        );

        $temporadas = $this->gruposService->temporadasDisponibles(
            (int) $grupo->temporada_id
        );

        return view('grupos.formulario', [
            'temporadas' => $temporadas,
            'grupo' => $grupo,
            'modoEdicion' => true,
        ]);
    }

    //.................................. update ....................................................
    public function update(Request $request, $id)
    {
        $this->gruposService->actualizar(
            (int) $id,
            $request->all(),
            $this->usuarioRolId()
        );

        return redirect()
            ->route('grupos.index')
            ->with('success', 'El grupo se ha actualizado correctamente.');
    }
}
