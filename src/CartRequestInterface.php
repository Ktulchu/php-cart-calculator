<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

interface CartRequestInterface
{
    /** @return list<CartPositionInterface> */
    public function getPositions(): array;

    /** Возвращает товар из переданных данных корзины по идентификатору, используемому как ключ массива PHP. */
    public function findProduct(int|string $productId): ?ProductInterface;

    public function shouldRoundToWholeRubles(): bool;
}
