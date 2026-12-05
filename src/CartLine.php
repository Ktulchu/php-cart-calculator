<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

use Ktulchu\CartCalculator\Contracts\CartLineInterface;

final readonly class CartLine implements CartLineInterface
{
    public function __construct(
        private int|string $productId,
        private float $quantity,
        private float $originalTotal,
        private float $categoryDiscountPercent = 0.0,
        private float $categoryDiscountAmount = 0.0,
        private ?float $totalAfterCategoryDiscount = null,
    ) {
    }

    public function getProductId(): int|string
    {
        return $this->productId;
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }

    public function getOriginalTotal(): float
    {
        return $this->originalTotal;
    }

    public function getCategoryDiscountPercent(): float
    {
        return $this->categoryDiscountPercent;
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
