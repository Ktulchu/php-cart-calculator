<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

interface CartLineInterface
{
    public function getProductId(): int|string;

    public function getQuantity(): float;

    /** Исходная стоимость строки в рублях. */
    public function getOriginalTotal(): float;
}
