<?php

namespace App\Http\Controllers\Liquidaciones;

use App\Http\Controllers\Controlador;
use App\Http\Requests\AprobarLiquidacionRequest;
use App\Http\Requests\RechazarLiquidacionRequest;
use App\Models\Liquidaciones\LiquidacionProfesor;
use App\Services\LiquidacionesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LiquidacionesProfesorController extends Controlador
{
  public function __construct(private LiquidacionesService $liquidacionesService) {}

  private function profesorIdDelUsuario(): ?int
  {
    $personaId = request()->user()->persona_id;
    if (! $personaId) return null;
    return DB::table('profesores')->where('persona_id', $personaId)->value('id');
  }

  private function soloMias(LiquidacionProfesor $liquidacion): void
  {
    $profesorId = $this->profesorIdDelUsuario();
    abort_unless($profesorId && (int) $liquidacion->vinculacion->profesor_id === (int) $profesorId, 404);
  }

  public function index(): View
  {
    $this->authorize('liquidaciones.profesor');
    $profesorId = $this->profesorIdDelUsuario();

    $liquidaciones = LiquidacionProfesor::query()
      ->with(['vinculacion.empresa', 'modalidad'])
      ->when($profesorId, fn($q) => $q->whereHas('vinculacion', fn($v) => $v->where('profesor_id', $profesorId)))
      ->when(! $profesorId, fn($q) => $q->whereRaw('1=0'))
      ->orderByDesc('anyo')->orderByDesc('mes')
      ->get();

    return view('liquidaciones.profesor.index', compact('liquidaciones'));
  }

  public function show(LiquidacionProfesor $liquidacion): View
  {
    $this->authorize('liquidaciones.profesor');
    $liquidacion->load(['vinculacion.profesor.persona', 'vinculacion.empresa', 'modalidad', 'detalles']);
    $this->soloMias($liquidacion);

    $sesiones = DB::table('liquidacion_sesion as ls')
      ->join('registros_horas_profesor as rh', 'rh.sesion_docente_id', '=', 'ls.sesion_docente_id')
      ->where('ls.liquidacion_profesor_id', $liquidacion->id)
      ->orderBy('rh.fecha')
      ->get(['rh.fecha', 'rh.tipo_sesion', 'rh.horas', 'rh.incidencia']);

    return view('liquidaciones.profesor.show', compact('liquidacion', 'sesiones'));
  }

  public function aprobar(AprobarLiquidacionRequest $request, LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.profesor');
    $liquidacion->load('vinculacion');
    $this->soloMias($liquidacion);

    $this->liquidacionesService->aprobarProfesor($liquidacion, 'portal', $request->validated('observaciones'), $this->usuarioRolId());
    return back()->with('success', 'Has dado tu visto bueno a la liquidación.');
  }

  public function rechazar(RechazarLiquidacionRequest $request, LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.profesor');
    $liquidacion->load('vinculacion');
    $this->soloMias($liquidacion);

    $this->liquidacionesService->rechazarProfesor($liquidacion, $request->validated('motivo'), $this->usuarioRolId());
    return back()->with('success', 'Has rechazado la liquidación.');
  }
}
