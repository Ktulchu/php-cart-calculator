<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface ProductInterface
{
    /** Исходная цена за единицу товара в рублях. */
    public function getPrice(): float;

    /** @return list<int|string> */
    public function getCategoryIds(): array;

    public function getLegalEntityId(): int|string;
}
