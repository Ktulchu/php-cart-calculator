<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Tests\Fixtures;

use Ktulchu\CartCalculator\Contracts\CategoryInterface;
use Ktulchu\CartCalculator\Contracts\CategoryPromotionInterface;

final readonly class Category implements CategoryInterface
{
    /** @param list<CategoryPromotionInterface> $promotions */
    public function __construct(
        private int|string|null $parentId = null,
        private bool $visible = true,
        private array $promotions = [],
    ) {
    }

    public function getParentId(): int|string|null
    {
        return $this->parentId;
    }

    public function isVisible(): bool
    {
        return $this->visible;
    }

    public function getPromotions(): array
    {
        return $this->promotions;
    }
}
