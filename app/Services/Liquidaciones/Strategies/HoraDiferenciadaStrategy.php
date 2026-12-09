<?php

namespace App\Services\Liquidaciones\Strategies;

use App\Models\CondicionesEconomicas;
use App\Services\Liquidaciones\Contracts\LiquidacionStrategy;
use App\Services\Liquidaciones\Dtos\DetalleLiquidacion;
use App\Services\Liquidaciones\Dtos\ResultadoLiquidacion;
use App\Services\Liquidaciones\Dtos\ResumenHoras;
use Carbon\Carbon;

class HoraDiferenciadaStrategy implements LiquidacionStrategy
{
  public function codigo(): string
  {
    return 'HORA_DIFERENCIADA';
  }

  public function calcular(CondicionesEconomicas $condicion, ResumenHoras $horas, Carbon $mes): ResultadoLiquidacion
  {
    $precioP = (float) $condicion->precio_hora_presencial;
    $precioV = (float) $condicion->precio_hora_virtual;
    $impP = round($horas->horasPresenciales * $precioP, 2);
    $impV = round($horas->horasVirtuales * $precioV, 2);

    return new ResultadoLiquidacion(round($impP + $impV, 2), [
      new DetalleLiquidacion('horas_presenciales', 'Horas presenciales', $horas->horasPresenciales, $precioP, $impP),
      new DetalleLiquidacion('horas_virtuales', 'Horas virtuales', $horas->horasVirtuales, $precioV, $impV),
    ]);
  }
}
