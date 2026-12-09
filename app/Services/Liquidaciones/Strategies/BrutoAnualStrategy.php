<?php

namespace App\Services\Liquidaciones\Strategies;

use App\Models\CondicionesEconomicas;
use App\Services\Liquidaciones\Contracts\LiquidacionStrategy;
use App\Services\Liquidaciones\Dtos\DetalleLiquidacion;
use App\Services\Liquidaciones\Dtos\ResultadoLiquidacion;
use App\Services\Liquidaciones\Dtos\ResumenHoras;
use Carbon\Carbon;

class BrutoAnualStrategy implements LiquidacionStrategy
{
  public function codigo(): string
  {
    return 'BRUTO_ANUAL';
  }

  public function calcular(CondicionesEconomicas $condicion, ResumenHoras $horas, Carbon $mes): ResultadoLiquidacion
  {
    $anual = (float) $condicion->salario_bruto_anual;
    $pagas = (int) $condicion->numero_pagas; // 12 o 14
    $mensual = round($anual / $pagas, 2);

    $detalles = [
      new DetalleLiquidacion('salario_mensual', 'Salario mensual (' . $pagas . ' pagas)', 1, $mensual, $mensual),
    ];

    $importe = $mensual;
    $mesNum = (int) $mes->month;
    $esExtra = in_array($mesNum, [(int) $condicion->mes_paga_extra_1, (int) $condicion->mes_paga_extra_2], true);

    if ($pagas === 14 && $esExtra) {
      $detalles[] = new DetalleLiquidacion('paga_extra', 'Paga extra', 1, $mensual, $mensual);
      $importe = round($importe + $mensual, 2);
    }

    return new ResultadoLiquidacion($importe, $detalles);
  }
}
