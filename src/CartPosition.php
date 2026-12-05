<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

use Ktulchu\CartCalculator\Contracts\CartPositionInterface;

final readonly class CartPosition implements CartPositionInterface
{
    public function __construct(private int|string $productId, private float $quantity)
    {
    }

    public function getProductId(): int|string
    {
        return $this->productId;
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }
}
