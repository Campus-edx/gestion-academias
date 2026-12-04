<?php

namespace App\Http\Controllers\Centros;

use App\Http\Controllers\Controlador;
use App\Models\Centros;
use App\Models\Empresas;
use App\Services\CentrosService;
use App\Services\EspaciosService;
use App\Services\HorariosCentroService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CentrosController extends Controlador
{
    public function __construct(
        private readonly CentrosService $centrosService,
        private readonly \App\Services\GruposService $gruposService,
        private readonly EspaciosService $espaciosService,
        private readonly HorariosCentroService $horariosCentroService
    ) {}


    //.................................. index ....................................................
    public function index(): View
    {
        return view('centros.index', [
            'centros' => $this->centrosService->listar(),
            'puedeCrear' => $this->centrosService->puedeCrear(),
        ]);
    }

    //.................................. create ....................................................
    public function create(): View
    {
        $this->centrosService->autorizarCreacion();

        return view('centros.formulario', [
            'centro' => new Centros(['activo' => true]),
            'empresas' => $this->centrosService->empresasDisponibles(),
        ]);
    }

    //.................................. store ....................................................
    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        $this->centrosService->crear(
            $datos,
            $this->usuarioRolId()
        );

        return redirect()
            ->route('contactos.centros.index')
            ->with('success', 'Centro creado correctamente.');
    }

    //.................................. show ....................................................
    public function show(Request $request, int $id): View
    {
        $puedeVerGrupos = auth()->user()?->can('grupos.ver', $id) ?? false;

        $pestanas = [
            'datos' => 'Datos',
            'contactos' => 'Contactos',
            'horarios' => 'Horarios',
            'espacios' => 'Espacios',
        ];

        if ($puedeVerGrupos) {
            $pestanas['grupos'] = 'Grupos';
        }

        $pestana = $request->query('pestana', 'datos');

        if (!array_key_exists($pestana, $pestanas)) {
            $pestana = 'datos';
        }

        $centro = $this->centrosService->obtener($id);

        $espacios = collect();
        $horarios = collect();
        $grupos = collect();

        if ($pestana === 'horarios') {
            $horarios = $this->horariosCentroService->listar($id);
        }

        if ($pestana === 'espacios') {
            $espacios = $this->espaciosService->listarPorCentro($id);
        }

        if ($pestana === 'grupos') {
            $grupos = $this->gruposService->listarPorCentro($id);
        }

        return view('centros.show', compact(
            'centro',
            'pestanas',
            'pestana',
            'espacios',
            'horarios',
            'grupos'
        ));
    }

    //.................................. grupos ....................................................
    public function grupos(int $id): View
    {
        $centro = $this->centrosService->obtener($id);

        $grupos = $this->gruposService->listarPorCentro($id);

        return view('centros.grupos', compact('centro', 'grupos'));
    }

    //.................................. edit ....................................................
    public function edit(int $id): View
    {
        return view('centros.formulario', [
            'centro' => $this->centrosService->obtenerParaEditar($id),
            'empresas' => Empresas::query()
                ->orderBy('razon_social')
                ->get(),
        ]);
    }


    //.................................. update ....................................................
    public function update(Request $request, int $id): RedirectResponse
    {
        $datos = $this->validar($request);

        $this->centrosService->actualizar(
            $id,
            $datos,
            $this->usuarioRolId()
        );

        return redirect()
            ->route('contactos.centros.index')
            ->with('success', 'Centro actualizado correctamente.');
    }


    //.................................. validar ....................................................
    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'empresa_id' => [
                'required',
                'integer',
                'exists:empresas,id',
            ],
            'nombre' => [
                'required',
                'string',
            ],
            'activo' => [
                'nullable',
                'boolean',
            ],
        ]);

        $datos['activo'] = $request->boolean('activo');

        return $datos;
    }
}
