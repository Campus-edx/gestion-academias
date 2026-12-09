<?php

namespace App\Services\Liquidaciones;

use App\Services\Liquidaciones\Contracts\LiquidacionStrategy;
use InvalidArgumentException;

class LiquidacionStrategyFactory
{
  /** @param LiquidacionStrategy[] $strategies */
  public function __construct(private array $strategies) {}

  public function make(string $codigo): LiquidacionStrategy
  {
    foreach ($this->strategies as $strategy) {
      if ($strategy->codigo() === $codigo) {
        return $strategy;
      }
    }
    throw new InvalidArgumentException("Modalidad retributiva no soportada: {$codigo}");
  }
}
