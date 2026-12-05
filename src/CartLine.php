<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

final readonly class CartLine implements CartLineInterface
{
    public function __construct(
        private int|string $productId,
        private float $quantity,
        private float $originalTotal,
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
}
