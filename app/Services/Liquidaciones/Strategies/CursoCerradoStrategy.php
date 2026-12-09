<?php

namespace App\Services\Liquidaciones\Strategies;

use App\Models\CondicionesEconomicas;
use App\Services\Liquidaciones\Contracts\LiquidacionStrategy;
use App\Services\Liquidaciones\Dtos\DetalleLiquidacion;
use App\Services\Liquidaciones\Dtos\ResultadoLiquidacion;
use App\Services\Liquidaciones\Dtos\ResumenHoras;
use Carbon\Carbon;
use InvalidArgumentException;

class CursoCerradoStrategy implements LiquidacionStrategy
{
  public function codigo(): string
  {
    return 'CURSO_CERRADO';
  }

  public function calcular(CondicionesEconomicas $condicion, ResumenHoras $horas, Carbon $mes): ResultadoLiquidacion
  {
    $total = round((float) $condicion->importe_curso_cerrado, 2);

    if (! $condicion->prorratear_curso) {
      return new ResultadoLiquidacion($total, [
        new DetalleLiquidacion('curso_cerrado', 'Curso cerrado', 1, $total, $total),
      ]);
    }

    $grupo = $condicion->grupo;
    if (! $grupo || ! $grupo->fecha_inicio || ! $grupo->fecha_fin) {
      throw new InvalidArgumentException('Para prorratear hace falta un grupo con fecha inicio y fin.');
    }

    $inicio = Carbon::parse($grupo->fecha_inicio)->startOfMonth();
    $fin = Carbon::parse($grupo->fecha_fin)->startOfMonth();
    $mesActual = $mes->copy()->startOfMonth();

    if ($mesActual->lt($inicio) || $mesActual->gt($fin)) {
      throw new InvalidArgumentException('El mes no está dentro del rango del grupo.');
    }

    $meses = $inicio->diffInMonths($fin) + 1;
    $base = round($total / $meses, 2);
    $acumulado = round($base * ($meses - 1), 2);
    $ultimo = round($total - $acumulado, 2);
    $importeMes = $mesActual->equalTo($fin) ? $ultimo : $base;

    return new ResultadoLiquidacion($importeMes, [
      new DetalleLiquidacion('curso_cerrado', "Curso cerrado (prorrata mes {$mesActual->month}/{$mesActual->year})", 1, $importeMes, $importeMes),
    ]);
  }
}
