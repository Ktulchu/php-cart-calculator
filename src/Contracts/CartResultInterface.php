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

    /** Общая сумма персональных скидок в рублях. */
    public function getPersonalDiscountAmount(): float;

    /** Общая сумма скидок по промокоду в рублях. */
    public function getPromoCodeDiscountAmount(): float;

    /** Общая сумма всех скидок в рублях. */
    public function getTotalDiscountAmount(): float;

    /** Итоговая стоимость товаров в рублях после всех скидок. */
    public function getTotalAfterDiscounts(): float;

    public function isPromoCodeApplied(): bool;

    /** @return 'unknown_code'|'code_mismatch'|'outside_period'|'minimum_not_met'|null */
    public function getPromoCodeRejectionReason(): ?string;

    /** Стоимость доставки в рублях. */
    public function getDeliveryAmount(): float;

    /** Итог заказа в рублях с учётом доставки. */
    public function getOrderTotal(): float;

    /**
     * Платежи по юридическим лицам, суммы в рублях.
     *
     * @return list<array{legal_entity_id: int|string, amount: float}>
     */
    public function getPayments(): array;
}
