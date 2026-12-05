<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

interface CartLineInterface
{
    public function getProductId(): int|string;

    public function getQuantity(): float;

    /** Исходная стоимость строки в рублях. */
    public function getOriginalTotal(): float;

    public function getCategoryDiscountPercent(): float;

    /** Сумма категорийной скидки в рублях. */
    public function getCategoryDiscountAmount(): float;

    /** Стоимость строки в рублях после категорийной скидки. */
    public function getTotalAfterCategoryDiscount(): float;

    /** Сумма персональной скидки в рублях. */
    public function getPersonalDiscountAmount(): float;

    /** Стоимость строки в рублях после персональной скидки. */
    public function getTotalAfterPersonalDiscount(): float;

    /** Сумма скидки по промокоду в рублях. */
    public function getPromoCodeDiscountAmount(): float;

    /** Итоговая стоимость строки в рублях после всех скидок. */
    public function getTotalAfterDiscounts(): float;

    public function isGift(): bool;
}
