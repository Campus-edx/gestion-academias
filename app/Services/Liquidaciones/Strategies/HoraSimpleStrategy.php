<?php

namespace App\Services\Liquidaciones\Strategies;

use App\Models\CondicionesEconomicas;
use App\Services\Liquidaciones\Contracts\LiquidacionStrategy;
use App\Services\Liquidaciones\Dtos\DetalleLiquidacion;
use App\Services\Liquidaciones\Dtos\ResultadoLiquidacion;
use App\Services\Liquidaciones\Dtos\ResumenHoras;
use Carbon\Carbon;

class HoraSimpleStrategy implements LiquidacionStrategy
{
  public function codigo(): string
  {
    return 'HORA_SIMPLE';
  }

  public function calcular(CondicionesEconomicas $condicion, ResumenHoras $horas, Carbon $mes): ResultadoLiquidacion
  {
    $precio = (float) $condicion->precio_hora_presencial;
    $importe = round($horas->horasTotales * $precio, 2);

    return new ResultadoLiquidacion($importe, [
      new DetalleLiquidacion('horas_simples', 'Horas impartidas', $horas->horasTotales, $precio, $importe),
    ]);
  }
}
