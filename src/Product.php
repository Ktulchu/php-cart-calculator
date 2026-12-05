<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

final readonly class Product implements ProductInterface
{
    public function __construct(private float $price)
    {
    }

    public function getPrice(): float
    {
        return $this->price;
    }
}
