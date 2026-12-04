<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sesiones;

use App\Http\Controllers\Controlador;
use App\Services\SesionesService;
use Illuminate\Http\Request;

class SesionesController extends Controlador
{
    protected SesionesService $sesionesService;

    public function __construct(SesionesService $sesionesService)
    {
        $this->sesionesService = $sesionesService;
    }

    //.................................. index ....................................................
    public function index()
    {
        $sesiones = $this->sesionesService->listar();
        $sesionesEditables = $this->sesionesService->idsEditables();

        return view('sesiones.index', compact('sesiones', 'sesionesEditables'));
    }

    //.................................. show ....................................................
    public function show(int $id)
    {
        $sesion = $this->sesionesService->obtener($id);
        $sesionEditable = in_array($sesion->id, $this->sesionesService->idsEditables());

        return view('sesiones.show', compact('sesion', 'sesionEditable'));
    }

    //.................................. create ....................................................
    public function create()
    {
        return view('sesiones.formulario', [
            'sesion' => null,
            'modoEdicion' => false,
            'grupos' => $this->sesionesService->gruposDisponibles(),
        ]);
    }

    //.................................. modulos ....................................................
    public function modulos(Request $request)
    {
        $grupoIds = $request->input('grupo_ids', []);

        if (!is_array($grupoIds)) {
            return response()->json([], 422);
        }

        $modulos = $this->sesionesService->modulosDisponibles($grupoIds);

        return response()->json(
            $modulos->map(function ($cursoModulo) {
                return [
                    'id' => $cursoModulo->id,
                    'curso_id' => $cursoModulo->curso_id,
                    'modulo' => $cursoModulo->modulo->nombre,
                    'horas' => $cursoModulo->horas,
                ];
            })->values()
        );
    }

    //.................................. docentes ....................................................
    public function docentes(Request $request)
    {
        $grupoIds = $request->input('grupo_ids', []);

        if (!is_array($grupoIds)) {
            return response()->json([], 422);
        }

        $docentes = $this->sesionesService->docentesDisponibles(
            $grupoIds,
            (int) $request->input('curso_modulo_id'),
            $request->input('fecha'),
            $request->input('hora_inicio'),
            $request->input('hora_fin')
        );

        return response()->json(
            $docentes->map(function ($docente) {
                return [
                    'id' => $docente->id,
                    'nombre' => $docente->profesor->persona->nombre,
                ];
            })->values()
        );
    }

    //.................................. espacios ....................................................
    public function espacios(Request $request)
    {
        $grupoIds = $request->input('grupo_ids', []);

        if (!is_array($grupoIds)) {
            return response()->json([], 422);
        }

        $espacios = $this->sesionesService->espaciosDisponibles($grupoIds);

        return response()->json(
            $espacios->map(function ($espacio) {
                return [
                    'id' => $espacio->id,
                    'nombre' => $espacio->nombre,
                ];
            })->values()
        );
    }
    //.................................. store ....................................................
    public function store(Request $request)
    {
        $sesion = $this->sesionesService->crear(
            $request->all()
        );

        return redirect()
            ->route('sesiones.show', $sesion->id)
            ->with('success', 'La sesión se ha creado correctamente.');
    }

    //.................................. edit ....................................................
    public function edit(int $id)
    {
        $sesion = $this->sesionesService->obtener($id);

        abort_unless(
            $sesion->estado === 'programada'
                && in_array($sesion->id, $this->sesionesService->idsEditables()),
            403
        );

        return view('sesiones.formulario', [
            'sesion' => $sesion,
            'modoEdicion' => true,
            'grupos' => $this->sesionesService->gruposDisponibles(),
        ]);
    }

    //.................................. update ....................................................
    public function update(Request $request, int $id)
    {
        $sesion = $this->sesionesService->actualizar(
            $id,
            $request->all()
        );

        return redirect()
            ->route('sesiones.show', $sesion->id)
            ->with('success', 'La sesión se ha actualizado correctamente.');
    }
}
