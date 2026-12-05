<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface GiftConditionsInterface
{
    public function getProductId(): int|string;

    /** Порог предоставления подарка в рублях. */
    public function getThreshold(): float;
}
