<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

interface ProductInterface
{
    /** Исходная цена за единицу товара в рублях. */
    public function getPrice(): float;
}
