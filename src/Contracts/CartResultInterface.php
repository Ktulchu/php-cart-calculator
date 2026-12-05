<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface CartResultInterface
{
    /** @return list<CartLineInterface> */
    public function getLines(): array;

    /** Исходная стоимость всех товаров в рублях. */
    public function getOriginalTotal(): float;

    /** Общая сумма категорийных скидок в рублях. */
    public function getCategoryDiscountAmount(): float;

    /** Общая стоимость товаров в рублях после категорийных скидок. */
    public function getTotalAfterCategoryDiscount(): float;
}
