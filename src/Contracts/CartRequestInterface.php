<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Contracts;

use DateTimeImmutable;

interface CartRequestInterface
{
    /** @return list<CartPositionInterface> */
    public function getPositions(): array;

    /** Возвращает заранее переданный товар по идентификатору, используемому как ключ массива PHP. */
    public function findProduct(int|string $productId): ?ProductInterface;

    public function shouldRoundToWholeRubles(): bool;

    /** @return array<int|string, CategoryInterface> Категории по идентификаторам */
    public function getCategories(): array;

    /** Момент расчёта обязателен при передаче акций. */
    public function getCalculationTime(): ?DateTimeImmutable;

    public function getPersonalDiscountPercent(): float;

    /** Код, переданный покупателем, либо null, если код не вводился. */
    public function getRequestedPromoCode(): ?string;

    /** Подготовленный приложением промокод либо null, если он не найден или код не вводился. */
    public function getPromoCode(): ?PromoCodeInterface;

    public function getDeliveryConditions(): ?DeliveryConditionsInterface;

    public function getGiftConditions(): ?GiftConditionsInterface;
}
