<?php

namespace App\Services\Liquidaciones\Dtos;

class ResumenHoras
{
  /** @param array<int> $sesionDocenteIds */
  public function __construct(
    public float $horasPresenciales = 0,
    public float $horasVirtuales = 0,
    public float $horasTotales = 0,
    public array $sesionDocenteIds = [],
  ) {}
}
