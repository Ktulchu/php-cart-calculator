<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

final readonly class CartResult implements CartResultInterface
{
    /** @param list<CartLineInterface> $lines */
    public function __construct(private array $lines, private float $originalTotal)
    {
    }

    public function getLines(): array
    {
        return $this->lines;
    }

    public function getOriginalTotal(): float
    {
        return $this->originalTotal;
    }
}
