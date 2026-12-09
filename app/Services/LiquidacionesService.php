<?php

namespace App\Services;

use App\Models\CondicionesEconomicas;
use App\Models\Liquidaciones\LiquidacionDetalleProfesor;
use App\Models\Liquidaciones\LiquidacionProfesor;
use App\Models\ProfesorEmpresa;
use App\Models\RegistrosHorasProfesor;
use App\Services\Liquidaciones\Dtos\ResumenHoras;
use App\Services\Liquidaciones\LiquidacionStrategyFactory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LiquidacionesService
{
  public function __construct(
    private LiquidacionStrategyFactory $factory,
    private RegistrosHorasProfesorService $horasService,
  ) {}

  public function generarBorrador(int $profesorEmpresaId, int $anyo, int $mes, ?int $usuarioRolId): LiquidacionProfesor
  {
    return DB::transaction(function () use ($profesorEmpresaId, $anyo, $mes, $usuarioRolId) {
      $vinculacion = ProfesorEmpresa::query()->with('profesor.persona')->lockForUpdate()->findOrFail($profesorEmpresaId);
      abort_unless($vinculacion->tipo_vinculacion === 'autonomo', 422, 'Las nóminas de empleados van por otro módulo.');

      $activa = LiquidacionProfesor::query()
        ->where('profesor_empresa_id', $profesorEmpresaId)
        ->where('anyo', $anyo)
        ->where('mes', $mes)
        ->whereNotIn('estado', ['anulada'])
        ->lockForUpdate()
        ->first();

      if ($activa && $activa->estado !== 'borrador') {
        throw new HttpException(409, 'Ya existe una liquidación activa para ese mes.');
      }

      $inicio = Carbon::create($anyo, $mes, 1)->startOfMonth();
      $fin    = $inicio->copy()->endOfMonth();

      $condicion = CondicionesEconomicas::query()
        ->with(['modalidad', 'grupo'])
        ->where('profesor_empresa_id', $profesorEmpresaId)
        ->where('activo', true)
        ->where('fecha_inicio', '<=', $fin->toDateString())
        ->where(fn($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $inicio->toDateString()))
        ->orderByDesc('fecha_inicio')
        ->first();

      if (! $condicion) {
        throw new HttpException(422, 'No hay condición económica vigente para ese periodo.');
      }

      // Generar/refrescar el parte de horas antes de calcular
      $this->horasService->generarDelMes($profesorEmpresaId, $anyo, $mes);

      $registros = RegistrosHorasProfesor::query()
        ->where('profesor_empresa_id', $profesorEmpresaId)
        ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
        ->whereNotExists(function ($q) {
          $q->select(DB::raw(1))
            ->from('liquidacion_sesion')
            ->join('liquidaciones_profesor', 'liquidaciones_profesor.id', '=', 'liquidacion_sesion.liquidacion_profesor_id')
            ->whereColumn('liquidacion_sesion.sesion_docente_id', 'registros_horas_profesor.sesion_docente_id')
            ->whereNotIn('liquidaciones_profesor.estado', ['anulada']);
        })
        ->get();

      $resumen = new ResumenHoras(
        horasPresenciales: (float) $registros->where('tipo_sesion', 'presencial')->sum('horas'),
        horasVirtuales: (float) $registros->where('tipo_sesion', 'virtual')->sum('horas'),
        horasTotales: (float) $registros->sum('horas'),
        sesionDocenteIds: $registros->pluck('sesion_docente_id')->all(),
      );

      $resultado = $this->factory->make($condicion->modalidad->codigo)->calcular($condicion, $resumen, $inicio);

      $ivaPorcentaje  = $vinculacion->tipo_vinculacion === 'autonomo' ? 21.00 : 0.00;
      $irpfPorcentaje = (float) ($vinculacion->irpf_porcentaje ?? 0);
      $bruto = round($resultado->importeBase, 2);
      $iva   = round($bruto * $ivaPorcentaje / 100, 2);
      $irpf  = round($bruto * $irpfPorcentaje / 100, 2);
      $neto  = round($bruto + $iva - $irpf, 2);

      $liquidacion = $activa ?: new LiquidacionProfesor();
      $liquidacion->fill([
        'profesor_empresa_id'     => $profesorEmpresaId,
        'condicion_economica_id'  => $condicion->id,
        'modalidad_retributiva_id' => $condicion->modalidad_retributiva_id,
        'periodo_inicio'          => $inicio->toDateString(),
        'periodo_fin'             => $fin->toDateString(),
        'anyo'                    => $anyo,
        'mes'                     => $mes,
        'precio_hora'             => $condicion->precio_hora_presencial,
        'iva_porcentaje'          => $ivaPorcentaje,
        'irpf_porcentaje'         => $irpfPorcentaje,
        'horas_presenciales'      => $resumen->horasPresenciales,
        'horas_virtuales'        => $resumen->horasVirtuales,
        'horas_totales'           => $resumen->horasTotales,
        'importe_bruto'           => $bruto,
        'iva_importe'             => $iva,
        'irpf_importe'            => $irpf,
        'importe_neto'            => $neto,
        'estado'                  => 'borrador',
        'fecha_generacion'        => now(),
        'persona_id_created'      => $liquidacion->exists ? $liquidacion->persona_id_created : $usuarioRolId,
        'persona_id_updated'      => $usuarioRolId,
      ]);
      $liquidacion->save();

      $liquidacion->detalles()->delete();
      foreach ($resultado->detalles as $i => $d) {
        LiquidacionDetalleProfesor::create([
          'liquidacion_profesor_id' => $liquidacion->id,
          'tipo_concepto'   => $d->tipoConcepto,
          'concepto'        => $d->concepto,
          'cantidad'        => $d->cantidad,
          'precio_unitario' => $d->precioUnitario,
          'importe'         => $d->importe,
          'orden'           => $i + 1,
          'persona_id_created' => $usuarioRolId,
        ]);
      }

      // Marcar sesiones como consumidas (también en modalidades fijas)
      DB::table('liquidacion_sesion')->where('liquidacion_profesor_id', $liquidacion->id)->delete();
      foreach ($resumen->sesionDocenteIds as $sesionDocenteId) {
        DB::table('liquidacion_sesion')->insert([
          'liquidacion_profesor_id' => $liquidacion->id,
          'sesion_docente_id'       => $sesionDocenteId,
          'created_at' => now(),
          'updated_at' => now(),
          'persona_id_created' => $usuarioRolId,
        ]);
      }

      return $liquidacion->fresh(['detalles', 'vinculacion.profesor.persona', 'modalidad']);
    });
  }

  public function enviarAProfesor(LiquidacionProfesor $liq, ?int $usuarioRolId): LiquidacionProfesor
  {
    abort_unless($liq->estado === 'borrador', 422, 'Solo se puede enviar un borrador.');
    $liq->update(['estado' => 'pendiente_profesor', 'persona_id_updated' => $usuarioRolId]);
    return $liq;
  }

  public function aprobarProfesor(LiquidacionProfesor $liq, string $metodo, ?string $obs, ?int $usuarioRolId): LiquidacionProfesor
  {
    abort_unless(in_array($liq->estado, ['pendiente_profesor', 'rechazada_cuentas']), 422);
    $liq->update([
      'estado' => 'pendiente_cuentas',
      'profesor_aprobado_at' => now(),
      'profesor_aprobado_por' => $usuarioRolId,
      'aprobacion_profesor_metodo' => $metodo,
      'observaciones_profesor' => $obs,
      'motivo_rechazo' => null,
      'persona_id_updated' => $usuarioRolId,
    ]);
    return $liq;
  }

  public function rechazarProfesor(LiquidacionProfesor $liq, string $motivo, ?int $usuarioRolId): LiquidacionProfesor
  {
    abort_unless($liq->estado === 'pendiente_profesor', 422);
    $liq->update(['estado' => 'rechazada_profesor', 'motivo_rechazo' => $motivo, 'persona_id_updated' => $usuarioRolId]);
    return $liq;
  }

  public function aprobarCuentas(LiquidacionProfesor $liq, ?string $obs, ?int $usuarioRolId): LiquidacionProfesor
  {
    abort_unless($liq->estado === 'pendiente_cuentas', 422);
    $liq->update([
      'estado' => 'aprobada',
      'cuentas_aprobado_at' => now(),
      'cuentas_aprobado_por' => $usuarioRolId,
      'observaciones' => $obs,
      'motivo_rechazo' => null,
      'persona_id_updated' => $usuarioRolId,
    ]);
    return $liq;
  }

  public function rechazarCuentas(LiquidacionProfesor $liq, string $motivo, bool $cambiaImporte, ?int $usuarioRolId): LiquidacionProfesor
  {
    abort_unless($liq->estado === 'pendiente_cuentas', 422);
    // Si cambia el importe, vuelve al profesor; si no, vuelve a pendiente_cuentas tras corregir.
    $estado = $cambiaImporte ? 'pendiente_profesor' : 'rechazada_cuentas';
    $liq->update([
      'estado' => $estado,
      'motivo_rechazo' => $motivo,
      'profesor_aprobado_at' => $cambiaImporte ? null : $liq->profesor_aprobado_at,
      'profesor_aprobado_por' => $cambiaImporte ? null : $liq->profesor_aprobado_por,
      'persona_id_updated' => $usuarioRolId,
    ]);
    return $liq;
  }

  public function marcarPagada(LiquidacionProfesor $liq, string $numeroFactura, string $fechaPago, ?int $usuarioRolId): LiquidacionProfesor
  {
    abort_unless($liq->estado === 'aprobada', 422, 'Solo se puede pagar una liquidación aprobada.');
    $liq->update([
      'estado' => 'pagada',
      'numero_factura_profesor' => $numeroFactura,
      'fecha_pago' => $fechaPago,
      'persona_id_updated' => $usuarioRolId,
    ]);
    return $liq;
  }

  public function anular(LiquidacionProfesor $liq, string $motivo, ?int $usuarioRolId): LiquidacionProfesor
  {
    abort_unless($liq->estado !== 'pagada', 422, 'Una liquidación pagada no se puede anular.');
    return DB::transaction(function () use ($liq, $motivo, $usuarioRolId) {
      DB::table('liquidacion_sesion')->where('liquidacion_profesor_id', $liq->id)->delete();
      $liq->update([
        'estado' => 'anulada',
        'motivo_rechazo' => $motivo,
        'persona_id_updated' => $usuarioRolId,
      ]);
      return $liq;
    });
  }
}
