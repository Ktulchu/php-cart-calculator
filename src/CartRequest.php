<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class CartRequest implements CartRequestInterface
{
    /**
     * @param list<CartPositionInterface> $positions
     * @param array<int|string, ProductInterface> $products Товары по идентификаторам
     * @param array<int|string, CategoryInterface> $categories Категории по идентификаторам
     */
    public function __construct(
        private array $positions,
        private array $products,
        private bool $roundToWholeRubles = false,
        private array $categories = [],
        private ?DateTimeImmutable $calculationTime = null,
        private float $personalDiscountPercent = 0.0,
        private ?string $requestedPromoCode = null,
        private ?PromoCodeInterface $promoCode = null,
        private ?DeliveryConditionsInterface $deliveryConditions = null,
        private ?GiftConditionsInterface $giftConditions = null,
    ) {
    }

    public function getPositions(): array
    {
        return $this->positions;
    }

    public function findProduct(int|string $productId): ?ProductInterface
    {
        $product = $this->products[$productId] ?? null;
        if ($product !== null && !$product instanceof ProductInterface) {
            throw new InvalidArgumentException("Некорректные данные товара {$productId}.");
        }

        return $product;
    }

    public function shouldRoundToWholeRubles(): bool
    {
        return $this->roundToWholeRubles;
    }

    public function getCategories(): array
    {
        return $this->categories;
    }

    public function getCalculationTime(): ?DateTimeImmutable
    {
        return $this->calculationTime;
    }

    public function getPersonalDiscountPercent(): float
    {
        return $this->personalDiscountPercent;
    }

    public function getRequestedPromoCode(): ?string
    {
        return $this->requestedPromoCode;
    }

    public function getPromoCode(): ?PromoCodeInterface
    {
        return $this->promoCode;
    }

    public function getDeliveryConditions(): ?DeliveryConditionsInterface
    {
        return $this->deliveryConditions;
    }

    public function getGiftConditions(): ?GiftConditionsInterface
    {
        return $this->giftConditions;
    }
}
