<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

use Ktulchu\CartCalculator\Contracts\CartLineInterface;
use Ktulchu\CartCalculator\Contracts\CartResultInterface;

final readonly class CartResult implements CartResultInterface
{
    /**
     * @param list<CartLineInterface> $lines
     * @param list<array{legal_entity_id: int|string, amount: float}> $payments
     */
    public function __construct(
        private array $lines,
        private float $originalTotal,
        private float $categoryDiscountAmount = 0.0,
        private ?float $totalAfterCategoryDiscount = null,
        private float $personalDiscountAmount = 0.0,
        private float $promoCodeDiscountAmount = 0.0,
        private ?float $totalDiscountAmount = null,
        private ?float $totalAfterDiscounts = null,
        private bool $promoCodeApplied = false,
        private ?string $promoCodeRejectionReason = null,
        private float $deliveryAmount = 0.0,
        private ?float $orderTotal = null,
        private array $payments = [],
    ) {
    }

    public function getLines(): array
    {
        return $this->lines;
    }

    public function getOriginalTotal(): float
    {
        return $this->originalTotal;
    }

    public function getCategoryDiscountAmount(): float
    {
        return $this->categoryDiscountAmount;
    }

    public function getTotalAfterCategoryDiscount(): float
    {
        return $this->totalAfterCategoryDiscount ?? $this->originalTotal;
    }

    public function getPersonalDiscountAmount(): float
    {
        return $this->personalDiscountAmount;
    }

    public function getPromoCodeDiscountAmount(): float
    {
        return $this->promoCodeDiscountAmount;
    }

    public function getTotalDiscountAmount(): float
    {
        return $this->totalDiscountAmount ?? $this->categoryDiscountAmount;
    }

    public function getTotalAfterDiscounts(): float
    {
        return $this->totalAfterDiscounts ?? $this->getTotalAfterCategoryDiscount();
    }

    public function isPromoCodeApplied(): bool
    {
        return $this->promoCodeApplied;
    }

    public function getPromoCodeRejectionReason(): ?string
    {
        return $this->promoCodeRejectionReason;
    }

    public function getDeliveryAmount(): float
    {
        return $this->deliveryAmount;
    }

    public function getOrderTotal(): float
    {
        return $this->orderTotal ?? $this->getTotalAfterDiscounts();
    }

    public function getPayments(): array
    {
        return $this->payments;
    }
}
