<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Tests\Fixtures;

use Ktulchu\CartCalculator\Contracts\CategoryPromotionInterface;

final readonly class CategoryPromotion implements CategoryPromotionInterface
{
    public function __construct(
        private float $percent,
        private string $startDate,
        private string $endDate,
    ) {
    }

    public function getPercent(): float
    {
        return $this->percent;
    }

    public function getStartDate(): string
    {
        return $this->startDate;
    }

    public function getEndDate(): string
    {
        return $this->endDate;
    }
}
