<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Tests;

use DateTimeImmutable;
use Ktulchu\CartCalculator\CartCalculator;
use Ktulchu\CartCalculator\CartPosition;
use Ktulchu\CartCalculator\CartRequest;
use Ktulchu\CartCalculator\Contracts\DeliveryConditionsInterface;
use Ktulchu\CartCalculator\Contracts\GiftConditionsInterface;
use Ktulchu\CartCalculator\Contracts\ProductInterface;
use Ktulchu\CartCalculator\Contracts\PromoCodeInterface;
use Ktulchu\CartCalculator\Tests\Fixtures\Category;
use Ktulchu\CartCalculator\Tests\Fixtures\CategoryPromotion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaymentAllocationTest extends TestCase
{
    #[DataProvider('deliveryRecipients')]
    public function testAllocatesDiscountedProductsAndPaidDelivery(int|string $deliveryRecipient, array $payments): void
    {
        $promo = $this->createStub(PromoCodeInterface::class);
        $promo->method('getCode')->willReturn('SALE10');
        $promo->method('getPercent')->willReturn(10.0);
        $promo->method('getStartDate')->willReturn('2026-03-01');
        $promo->method('getEndDate')->willReturn('2026-03-31');

        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 2.0), new CartPosition(2, 1.0)],
            [1 => $this->product(640.0, 1, [1]), 2 => $this->product(2600.0, 2, [2])],
            categories: [1 => self::category(12.5), 2 => self::category(15.0)],
            calculationTime: new DateTimeImmutable('2026-03-10T12:00:00+03:00'),
            personalDiscountPercent: 5.0,
            requestedPromoCode: 'SALE10',
            promoCode: $promo,
            deliveryConditions: $this->delivery($deliveryRecipient),
        ));

        self::assertSame($payments, $result->getPayments());
        self::assertSame(3197.15, $result->getOrderTotal());
    }

    public static function deliveryRecipients(): iterable
    {
        yield 'доставка существующему юридическому лицу' => [1, [
            ['legal_entity_id' => 1, 'amount' => 1307.60],
            ['legal_entity_id' => 2, 'amount' => 1889.55],
        ]];
        yield 'доставка отдельному юридическому лицу' => ['delivery', [
            ['legal_entity_id' => 1, 'amount' => 957.60],
            ['legal_entity_id' => 2, 'amount' => 1889.55],
            ['legal_entity_id' => 'delivery', 'amount' => 350.0],
        ]];
    }

    public function testGroupsProductsByTypedLegalEntityId(): void
    {
        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0), new CartPosition(2, 1.0), new CartPosition(3, 1.0), new CartPosition(4, 1.0)],
            [
                1 => $this->product(100.0, 'seller'),
                2 => $this->product(200.0, 1),
                3 => $this->product(300.0, '1'),
                4 => $this->product(400.0, 'seller'),
            ],
            deliveryConditions: $this->delivery('delivery', threshold: 1000.0),
        ));

        self::assertSame([
            ['legal_entity_id' => 'seller', 'amount' => 500.0],
            ['legal_entity_id' => 1, 'amount' => 200.0],
            ['legal_entity_id' => '1', 'amount' => 300.0],
        ], $result->getPayments());
        self::assertSame(1000.0, $result->getOrderTotal());
    }

    public function testGiftAndZeroCostLineDoNotCreatePayments(): void
    {
        $gift = $this->createStub(GiftConditionsInterface::class);
        $gift->method('getProductId')->willReturn(3);
        $gift->method('getThreshold')->willReturn(0.0);

        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0), new CartPosition(2, 1.0)],
            [
                1 => $this->product(100.0, 'fully-discounted', [1]),
                2 => $this->product(150.0, 'seller'),
                3 => $this->product(250.0, 'gift'),
            ],
            categories: [1 => self::category(100.0)],
            calculationTime: new DateTimeImmutable('2026-03-10T12:00:00+03:00'),
            giftConditions: $gift,
        ));

        self::assertCount(3, $result->getLines());
        self::assertSame([['legal_entity_id' => 'seller', 'amount' => 150.0]], $result->getPayments());
        self::assertSame(150.0, $result->getOrderTotal());
    }

    public function testEmptyCartHasNoPayments(): void
    {
        $result = (new CartCalculator())->calculate(new CartRequest([], [], deliveryConditions: $this->delivery(1)));

        self::assertSame([], $result->getPayments());
        self::assertSame(0.0, $result->getOrderTotal());
    }

    private function product(float $price, int|string $legalEntityId, array $categoryIds = []): ProductInterface
    {
        $product = $this->createStub(ProductInterface::class);
        $product->method('getPrice')->willReturn($price);
        $product->method('getLegalEntityId')->willReturn($legalEntityId);
        $product->method('getCategoryIds')->willReturn($categoryIds);

        return $product;
    }

    private function delivery(int|string $legalEntityId, float $threshold = 5000.0): DeliveryConditionsInterface
    {
        $delivery = $this->createStub(DeliveryConditionsInterface::class);
        $delivery->method('getPrice')->willReturn(350.0);
        $delivery->method('getFreeDeliveryThreshold')->willReturn($threshold);
        $delivery->method('getLegalEntityId')->willReturn($legalEntityId);

        return $delivery;
    }

    private static function category(float $percent): Category
    {
        return new Category(promotions: [new CategoryPromotion($percent, '2026-03-01', '2026-03-31')]);
    }
}
