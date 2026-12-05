<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface CartPositionInterface
{
    public function getProductId(): int|string;

    /**
     * Калькулятор использует переданное числовое значение количества.
     * Погрешности вычислений float, возникшие до передачи значения, автоматически не исправляются.
     */
    public function getQuantity(): float;
}
