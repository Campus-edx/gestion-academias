<?php

namespace App\Services\Liquidaciones\Contracts;

use App\Models\CondicionesEconomicas;
use App\Services\Liquidaciones\Dtos\ResumenHoras;
use App\Services\Liquidaciones\Dtos\ResultadoLiquidacion;
use Carbon\Carbon;

interface LiquidacionStrategy
{
  public function codigo(): string;

  public function calcular(CondicionesEconomicas $condicion, ResumenHoras $horas, Carbon $mes): ResultadoLiquidacion;
}
