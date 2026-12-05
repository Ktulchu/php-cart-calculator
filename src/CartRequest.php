<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

use InvalidArgumentException;

final readonly class CartRequest implements CartRequestInterface
{
    /**
     * @param list<CartPositionInterface> $positions
     * @param array<int|string, ProductInterface> $products Товары по идентификаторам
     */
    public function __construct(
        private array $positions,
        private array $products,
        private bool $roundToWholeRubles = false,
    ) {
    }

    public function getPositions(): array
    {
        return $this->positions;
    }

    public function findProduct(int|string $productId): ?ProductInterface
    {
        $product = $this->products[$productId] ?? null;
        if ($product !== null && !$product instanceof ProductInterface) {
            throw new InvalidArgumentException("Некорректные данные товара {$productId}.");
        }

        return $product;
    }

    public function shouldRoundToWholeRubles(): bool
    {
        return $this->roundToWholeRubles;
    }
}
