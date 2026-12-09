<?php

namespace App\Services\Liquidaciones\Strategies;

use App\Models\CondicionesEconomicas;
use App\Services\Liquidaciones\Contracts\LiquidacionStrategy;
use App\Services\Liquidaciones\Dtos\DetalleLiquidacion;
use App\Services\Liquidaciones\Dtos\ResultadoLiquidacion;
use App\Services\Liquidaciones\Dtos\ResumenHoras;
use Carbon\Carbon;

class FijoMensualStrategy implements LiquidacionStrategy
{
  public function codigo(): string
  {
    return 'FIJO_MENSUAL';
  }

  public function calcular(CondicionesEconomicas $condicion, ResumenHoras $horas, Carbon $mes): ResultadoLiquidacion
  {
    $importe = round((float) $condicion->importe_fijo_mensual, 2);
    return new ResultadoLiquidacion($importe, [
      new DetalleLiquidacion('fijo_mensual', 'Importe fijo mensual', 1, $importe, $importe),
    ]);
  }
}
