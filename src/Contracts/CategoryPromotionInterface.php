<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface CategoryPromotionInterface
{
    public function getPercent(): float;

    /** Включительная календарная дата начала в Europe/Moscow, формат YYYY-MM-DD. */
    public function getStartDate(): string;

    /** Включительная календарная дата окончания в Europe/Moscow, формат YYYY-MM-DD. */
    public function getEndDate(): string;
}
