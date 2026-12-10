<?php

namespace App\Http\Controllers\Liquidaciones;

use App\Http\Controllers\Controlador;
use App\Http\Requests\AprobarLiquidacionRequest;
use App\Http\Requests\PagarLiquidacionRequest;
use App\Http\Requests\RechazarLiquidacionRequest;
use App\Http\Requests\StoreLiquidacionRequest;
use App\Models\Liquidaciones\LiquidacionProfesor;
use App\Models\ProfesorEmpresa;
use App\Services\LiquidacionesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LiquidacionesController extends Controlador
{
  public function __construct(private LiquidacionesService $liquidacionesService) {}

  public function index(Request $request): View
  {
    $this->authorize('liquidaciones.editar');

    $empresaId = $request->query('empresa_id');
    $anyo = (int) $request->query('anyo', now()->year);
    $mes  = $request->query('mes');
    $estado = $request->query('estado');

    $liquidaciones = LiquidacionProfesor::query()
      ->with(['vinculacion.profesor.persona', 'vinculacion.empresa', 'modalidad'])
      ->whereHas('vinculacion', function ($q) use ($request, $empresaId) {
        if (! $this->veTodasLasEmpresas()) {
          $q->where('empresa_id', $request->user()->empresa_id ?? 0);
        } elseif ($empresaId) {
          $q->where('empresa_id', $empresaId);
        }
      })
      ->when($anyo, fn($q) => $q->where('anyo', $anyo))
      ->when($mes, fn($q) => $q->where('mes', $mes))
      ->when($estado, fn($q) => $q->where('estado', $estado))
      ->orderByDesc('anyo')
      ->orderByDesc('mes')
      ->orderByDesc('id')
      ->get();

    $totales = [
      'bruto' => (float) $liquidaciones->sum('importe_bruto'),
      'iva'   => (float) $liquidaciones->sum('iva_importe'),
      'irpf'  => (float) $liquidaciones->sum('irpf_importe'),
      'neto'  => (float) $liquidaciones->sum('importe_neto'),
    ];

    $empresas = $this->empresasParaElegir();

    return view('liquidaciones.index', compact('liquidaciones', 'totales', 'empresas', 'empresaId', 'anyo', 'mes', 'estado'));
  }

  public function create(Request $request): View
  {
    $this->authorize('liquidaciones.editar');

    $vinculaciones = ProfesorEmpresa::query()
      ->with(['profesor.persona', 'empresa'])
      ->when(! $this->veTodasLasEmpresas(), fn($q) => $q->where('empresa_id', $request->user()->empresa_id ?? 0))
      ->where('tipo_vinculacion', 'autonomo')
      ->get()
      ->sortBy(fn($v) => $v->profesor->persona->apellidos ?? '');

    $profesorEmpresaId = $request->query('profesor_empresa_id');
    $anyo = (int) $request->query('anyo', now()->year);
    $mes  = (int) $request->query('mes', now()->month);

    return view('liquidaciones.formulario', compact('vinculaciones', 'profesorEmpresaId', 'anyo', 'mes'));
  }

  public function store(StoreLiquidacionRequest $request): RedirectResponse
  {
    $this->authorize('liquidaciones.editar');

    $datos = $request->validated();
    $vinculacion = ProfesorEmpresa::findOrFail($datos['profesor_empresa_id']);
    $this->abortarSiNoEsMiEmpresa($vinculacion->empresa_id);

    $liquidacion = $this->liquidacionesService->generarBorrador(
      (int) $datos['profesor_empresa_id'],
      (int) $datos['anyo'],
      (int) $datos['mes'],
      $this->usuarioRolId()
    );

    return redirect()->route('liquidaciones.show', $liquidacion)
      ->with('success', 'Borrador de liquidación generado.');
  }

  public function show(LiquidacionProfesor $liquidacion): View
  {
    $this->authorize('liquidaciones.editar');

    $liquidacion->load(['vinculacion.profesor.persona', 'vinculacion.empresa', 'condicion', 'modalidad', 'detalles']);
    $this->abortarSiNoEsMiEmpresa($liquidacion->vinculacion->empresa_id);

    $sesiones = DB::table('liquidacion_sesion as ls')
      ->join('registros_horas_profesor as rh', 'rh.sesion_docente_id', '=', 'ls.sesion_docente_id')
      ->where('ls.liquidacion_profesor_id', $liquidacion->id)
      ->orderBy('rh.fecha')
      ->get(['rh.fecha', 'rh.tipo_sesion', 'rh.horas', 'rh.incidencia', 'rh.origen', 'rh.observaciones']);

    return view('liquidaciones.show', compact('liquidacion', 'sesiones'));
  }

  public function enviarProfesor(LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.editar');
    $liquidacion->load('vinculacion');
    $this->abortarSiNoEsMiEmpresa($liquidacion->vinculacion->empresa_id);

    $this->liquidacionesService->enviarAProfesor($liquidacion, $this->usuarioRolId());
    return back()->with('success', 'Liquidación enviada al profesor.');
  }

  public function aprobarProfesor(AprobarLiquidacionRequest $request, LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.editar');
    $liquidacion->load('vinculacion');
    $this->abortarSiNoEsMiEmpresa($liquidacion->vinculacion->empresa_id);

    $this->liquidacionesService->aprobarProfesor($liquidacion, 'manual', $request->validated('observaciones'), $this->usuarioRolId());
    return back()->with('success', 'Visto bueno del profesor registrado (manual).');
  }

  public function rechazarProfesor(RechazarLiquidacionRequest $request, LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.editar');
    $liquidacion->load('vinculacion');
    $this->abortarSiNoEsMiEmpresa($liquidacion->vinculacion->empresa_id);

    $this->liquidacionesService->rechazarProfesor($liquidacion, $request->validated('motivo'), $this->usuarioRolId());
    return back()->with('success', 'Liquidación rechazada en nombre del profesor.');
  }

  public function aprobarCuentas(AprobarLiquidacionRequest $request, LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.aprobar');
    $liquidacion->load('vinculacion');
    $this->abortarSiNoEsMiEmpresa($liquidacion->vinculacion->empresa_id);

    $this->liquidacionesService->aprobarCuentas($liquidacion, $request->validated('observaciones'), $this->usuarioRolId());
    return back()->with('success', 'Liquidación aprobada por cuentas.');
  }

  public function rechazarCuentas(RechazarLiquidacionRequest $request, LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.aprobar');
    $liquidacion->load('vinculacion');
    $this->abortarSiNoEsMiEmpresa($liquidacion->vinculacion->empresa_id);

    // Por defecto, rechazo de cuentas devuelve a pendiente_cuentas (sin cambio de importe).
    // Si hubo cambio de importe, pasa true para devolver al profesor.
    $cambiaImporte = $request->boolean('cambia_importe');
    $this->liquidacionesService->rechazarCuentas($liquidacion, $request->validated('motivo'), $cambiaImporte, $this->usuarioRolId());
    return back()->with('success', 'Liquidación rechazada por cuentas.');
  }

  public function pagar(PagarLiquidacionRequest $request, LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.aprobar');
    $liquidacion->load('vinculacion');
    $this->abortarSiNoEsMiEmpresa($liquidacion->vinculacion->empresa_id);

    $datos = $request->validated();
    $this->liquidacionesService->marcarPagada($liquidacion, $datos['numero_factura_profesor'], $datos['fecha_pago'], $this->usuarioRolId());
    return back()->with('success', 'Liquidación marcada como pagada.');
  }

  public function anular(RechazarLiquidacionRequest $request, LiquidacionProfesor $liquidacion): RedirectResponse
  {
    $this->authorize('liquidaciones.aprobar');
    $liquidacion->load('vinculacion');
    $this->abortarSiNoEsMiEmpresa($liquidacion->vinculacion->empresa_id);

    $this->liquidacionesService->anular($liquidacion, $request->validated('motivo'), $this->usuarioRolId());
    return back()->with('success', 'Liquidación anulada.');
  }
}
