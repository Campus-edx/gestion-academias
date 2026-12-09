<?php

namespace App\Services\Liquidaciones\Dtos;

class DetalleLiquidacion
{
  public function __construct(
    public string $tipoConcepto,
    public string $concepto,
    public float $cantidad,
    public float $precioUnitario,
    public float $importe,
  ) {}
}
