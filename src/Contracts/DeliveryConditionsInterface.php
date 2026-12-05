<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface DeliveryConditionsInterface
{
    public function isExpress(): bool;

    /** Стоимость платной доставки в рублях. */
    public function getPrice(): float;

    /** Порог бесплатной доставки в рублях для обычной доставки. */
    public function getFreeDeliveryThreshold(): float;

    public function getLegalEntityId(): int|string;
}
