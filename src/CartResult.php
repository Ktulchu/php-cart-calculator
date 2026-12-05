<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

use Ktulchu\CartCalculator\Contracts\CartLineInterface;
use Ktulchu\CartCalculator\Contracts\CartResultInterface;

final readonly class CartResult implements CartResultInterface
{
    /** @param list<CartLineInterface> $lines */
    public function __construct(
        private array $lines,
        private float $originalTotal,
        private float $categoryDiscountAmount = 0.0,
        private ?float $totalAfterCategoryDiscount = null,
    ) {
    }

    public function getLines(): array
    {
        return $this->lines;
    }

    public function getOriginalTotal(): float
    {
        return $this->originalTotal;
    }

    public function getCategoryDiscountAmount(): float
    {
        return $this->categoryDiscountAmount;
    }

    public function getTotalAfterCategoryDiscount(): float
    {
        return $this->totalAfterCategoryDiscount ?? $this->originalTotal;
    }
}
