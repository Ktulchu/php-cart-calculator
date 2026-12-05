<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

interface CartResultInterface
{
    /** @return list<CartLineInterface> */
    public function getLines(): array;

    /** Исходная стоимость всех товаров в рублях. */
    public function getOriginalTotal(): float;
}
