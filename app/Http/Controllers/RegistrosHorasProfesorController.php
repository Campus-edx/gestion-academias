<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRegistroHorasRequest;
use App\Models\ProfesorEmpresa;
use App\Models\RegistrosHorasProfesor;
use App\Services\RegistrosHorasProfesorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Carbon\Carbon;

class RegistrosHorasProfesorController extends Controlador
{
  public function __construct(private RegistrosHorasProfesorService $horasService) {}

  public function index(Request $request): View
  {
    $this->authorize('liquidaciones.editar');

    $anyo = (int) $request->query('anyo', now()->year);
    $mes  = (int) $request->query('mes', now()->month);
    $empresaId = $request->query('empresa_id');

    $vinculaciones = ProfesorEmpresa::query()
      ->with(['profesor.persona', 'empresa'])
      ->when(! $this->veTodasLasEmpresas(), fn($q) => $q->where('empresa_id', $request->user()->empresa_id ?? 0))
      ->when($this->veTodasLasEmpresas() && $empresaId, fn($q) => $q->where('empresa_id', $empresaId))
      ->where('tipo_vinculacion', 'autonomo')
      ->orderBy('id')
      ->get();

    $resumen = RegistrosHorasProfesor::query()
      ->selectRaw('profesor_empresa_id,
                SUM(CASE WHEN tipo_sesion = "presencial" THEN horas ELSE 0 END) as horas_presenciales,
                SUM(CASE WHEN tipo_sesion = "virtual" THEN horas ELSE 0 END) as horas_virtuales,
                SUM(horas) as horas_totales,
                COUNT(*) as sesiones,
                SUM(CASE WHEN incidencia = "ausencia" THEN 1 ELSE 0 END) as ausencias')
      ->whereYear('fecha', $anyo)
      ->whereMonth('fecha', $mes)
      ->whereIn('profesor_empresa_id', $vinculaciones->pluck('id'))
      ->groupBy('profesor_empresa_id')
      ->get()
      ->keyBy('profesor_empresa_id');

    $liquidaciones = DB::table('liquidaciones_profesor')
      ->select('profesor_empresa_id', 'id', 'estado')
      ->where('anyo', $anyo)
      ->where('mes', $mes)
      ->whereIn('profesor_empresa_id', $vinculaciones->pluck('id'))
      ->whereNotIn('estado', ['anulada'])
      ->get()
      ->keyBy('profesor_empresa_id');

    $empresas = $this->empresasParaElegir();

    return view('liquidaciones.horas.index', compact('vinculaciones', 'resumen', 'liquidaciones', 'anyo', 'mes', 'empresaId', 'empresas'));
  }

  public function show(Request $request, ProfesorEmpresa $profesorEmpresa, int $anyo, int $mes): View
  {
    $this->authorize('liquidaciones.editar');
    $this->abortarSiNoEsMiEmpresa($profesorEmpresa->empresa_id);

    $profesorEmpresa->load(['profesor.persona', 'empresa']);

    $registros = RegistrosHorasProfesor::query()
      ->where('profesor_empresa_id', $profesorEmpresa->id)
      ->whereYear('fecha', $anyo)
      ->whereMonth('fecha', $mes)
      ->orderBy('fecha')
      ->orderBy('id')
      ->get();

    $liquidacion = DB::table('liquidaciones_profesor')
      ->where('profesor_empresa_id', $profesorEmpresa->id)
      ->where('anyo', $anyo)
      ->where('mes', $mes)
      ->whereNotIn('estado', ['anulada'])
      ->first();

    $totales = [
      'presencial' => (float) $registros->where('tipo_sesion', 'presencial')->sum('horas'),
      'virtual'    => (float) $registros->where('tipo_sesion', 'virtual')->sum('horas'),
      'total'      => (float) $registros->sum('horas'),
    ];

    return view('liquidaciones.horas.show', compact('profesorEmpresa', 'registros', 'liquidacion', 'totales', 'anyo', 'mes'));
  }

  public function generar(Request $request, ProfesorEmpresa $profesorEmpresa, int $anyo, int $mes): RedirectResponse
  {
    $this->authorize('liquidaciones.editar');
    $this->abortarSiNoEsMiEmpresa($profesorEmpresa->empresa_id);

    $n = $this->horasService->generarDelMes($profesorEmpresa->id, $anyo, $mes);

    return redirect()
      ->route('liquidaciones.horas.show', [$profesorEmpresa, $anyo, $mes])
      ->with('success', "Parte generado. Sesiones procesadas: {$n}.");
  }

  public function ajustar(UpdateRegistroHorasRequest $request, RegistrosHorasProfesor $registro): RedirectResponse
  {
    $this->authorize('liquidaciones.editar');
    $registro->load('vinculacion');
    $this->abortarSiNoEsMiEmpresa($registro->vinculacion->empresa_id);

    $this->horasService->ajustar($registro->id, $request->validated());

    $fecha = Carbon::parse($registro->fecha);
    return redirect()
      ->route('liquidaciones.horas.show', [$registro->profesor_empresa_id, $fecha->year, $fecha->month])
      ->with('success', 'Registro ajustado.');
  }
}
