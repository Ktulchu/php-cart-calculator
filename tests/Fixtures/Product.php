<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Tests\Fixtures;

use Ktulchu\CartCalculator\Contracts\ProductInterface;

final readonly class Product implements ProductInterface
{
    /** @param list<int|string> $categoryIds */
    public function __construct(private float $price, private array $categoryIds = [])
    {
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getCategoryIds(): array
    {
        return $this->categoryIds;
    }

    public function getLegalEntityId(): int|string
    {
        return 1;
    }
}
