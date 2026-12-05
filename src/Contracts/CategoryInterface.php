<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface CategoryInterface
{
    public function getParentId(): int|string|null;

    public function isVisible(): bool;

    /** @return list<CategoryPromotionInterface> */
    public function getPromotions(): array;
}
