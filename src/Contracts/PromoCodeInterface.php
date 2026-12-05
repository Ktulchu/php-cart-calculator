<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface PromoCodeInterface
{
    public function getCode(): string;

    public function getPercent(): float;

    /** Включительная календарная дата начала в Europe/Moscow, формат YYYY-MM-DD. */
    public function getStartDate(): string;

    /** Включительная календарная дата окончания в Europe/Moscow, формат YYYY-MM-DD. */
    public function getEndDate(): string;

    /** Минимальная сумма применения в рублях либо null при отсутствии порога. */
    public function getMinimumAmount(): ?float;

    /** True для исходной стоимости, false для стоимости после категорийной и персональной скидок. */
    public function usesOriginalTotalForMinimum(): bool;
}
