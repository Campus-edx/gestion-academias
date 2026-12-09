<?php

namespace App\Services\Liquidaciones\Dtos;

class ResultadoLiquidacion
{
    /** @param DetalleLiquidacion[] $detalles */
    public function __construct(
        public float $importeBase,
        public array $detalles,
    ) {}
}