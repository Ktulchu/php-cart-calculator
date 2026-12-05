<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Tests;

use DateTimeImmutable;
use InvalidArgumentException;
use Ktulchu\CartCalculator\CartCalculator;
use Ktulchu\CartCalculator\CartPosition;
use Ktulchu\CartCalculator\CartRequest;
use Ktulchu\CartCalculator\Contracts\DeliveryConditionsInterface;
use Ktulchu\CartCalculator\Contracts\GiftConditionsInterface;
use Ktulchu\CartCalculator\Contracts\PromoCodeInterface;
use Ktulchu\CartCalculator\Tests\Fixtures\Product;
use OverflowException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GiftAndDeliveryTest extends TestCase
{
    #[DataProvider('controlCases')]
    public function testGiftAndDeliveryAtControlAmounts(
        float $productsTotal,
        ?bool $express,
        bool $hasGiftConditions,
        bool $hasGift,
        float $delivery,
        float $orderTotal,
    ): void {
        $request = new CartRequest(
            $productsTotal > 0.0 ? [new CartPosition(1, 1.0)] : [],
            $productsTotal > 0.0 ? [1 => new Product($productsTotal), 2 => new Product(250.0)] : [],
            deliveryConditions: $express === null ? null : $this->delivery($express ? 690.0 : 350.0, express: $express),
            giftConditions: $hasGiftConditions ? $this->gift() : null,
        );
        $result = (new CartCalculator())->calculate($request);

        self::assertSame($productsTotal, $result->getOriginalTotal());
        self::assertSame(0.0, $result->getTotalDiscountAmount());
        self::assertSame($productsTotal, $result->getTotalAfterDiscounts());
        self::assertSame($delivery, $result->getDeliveryAmount());
        self::assertSame($orderTotal, $result->getOrderTotal());

        $lines = $result->getLines();
        self::assertCount(($productsTotal > 0.0 ? 1 : 0) + (int) $hasGift, $lines);
        if ($hasGift) {
            $gift = $lines[1];
            self::assertTrue($gift->isGift());
            self::assertSame(2, $gift->getProductId());
            self::assertSame(1.0, $gift->getQuantity());
            self::assertSame(0.0, $gift->getOriginalTotal());
            self::assertSame(0.0, $gift->getTotalAfterDiscounts());
        }
    }

    public static function controlCases(): iterable
    {
        yield 'ниже порога' => [4999.0, false, true, false, 350.0, 5349.0];
        yield 'равенство порогу, обычная доставка' => [5000.0, false, true, true, 0.0, 5000.0];
        yield 'равенство порогу, экспресс' => [5000.0, true, true, true, 690.0, 5690.0];
        yield 'выше порога' => [6000.0, false, true, true, 0.0, 6000.0];
        yield 'пустая корзина' => [0.0, true, true, false, 0.0, 0.0];
        yield 'без условий' => [5000.0, null, false, false, 0.0, 5000.0];
    }

    public function testAddsPurchasedProductAsSeparateGiftAndKeepsThresholdsIndependent(): void
    {
        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(6000.0)],
            roundToWholeRubles: true,
            personalDiscountPercent: 10.0,
            deliveryConditions: $this->delivery(350.0, threshold: 5400.001),
            giftConditions: $this->gift(threshold: 5400.0, id: 1),
        ));

        self::assertCount(2, $result->getLines());
        [$purchased, $gift] = $result->getLines();
        self::assertFalse($purchased->isGift());
        self::assertTrue($gift->isGift());
        self::assertSame($purchased->getProductId(), $gift->getProductId());
        self::assertSame(0.0, $gift->getTotalAfterDiscounts());
        self::assertSame(6000.0, $result->getOriginalTotal());
        self::assertSame(600.0, $result->getTotalDiscountAmount());
        self::assertSame(5400.0, $result->getTotalAfterDiscounts());
        self::assertSame(350.0, $result->getDeliveryAmount());
        self::assertSame(5750.0, $result->getOrderTotal());
    }

    public function testChecksThresholdsAfterPromoAndBeforeDelivery(): void
    {
        $promo = $this->createStub(PromoCodeInterface::class);
        $promo->method('getCode')->willReturn('SALE10');
        $promo->method('getPercent')->willReturn(10.0);
        $promo->method('getStartDate')->willReturn('2026-03-01');
        $promo->method('getEndDate')->willReturn('2026-03-31');

        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(6000.0)],
            calculationTime: new DateTimeImmutable('2026-03-10T12:00:00+03:00'),
            personalDiscountPercent: 10.0,
            requestedPromoCode: 'SALE10',
            promoCode: $promo,
            deliveryConditions: $this->delivery(350.0),
            giftConditions: $this->gift(),
        ));

        self::assertCount(1, $result->getLines());
        self::assertSame(4860.0, $result->getTotalAfterDiscounts());
        self::assertSame(350.0, $result->getDeliveryAmount());
        self::assertSame(5210.0, $result->getOrderTotal());
    }

    public function testFullyDiscountedCartStillReceivesGiftAndExpressDelivery(): void
    {
        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(100.0), 2 => new Product(250.0)],
            personalDiscountPercent: 100.0,
            deliveryConditions: $this->delivery(690.0, express: true),
            giftConditions: $this->gift(threshold: 0.0),
        ));

        self::assertCount(2, $result->getLines());
        self::assertTrue($result->getLines()[1]->isGift());
        self::assertSame(0.0, $result->getTotalAfterDiscounts());
        self::assertSame(690.0, $result->getOrderTotal());
    }

    #[DataProvider('deliveryPrecisions')]
    public function testRoundsPaidDeliveryUpBeforeAddingItToOrder(bool $wholeRubles, float $rounded, float $total): void
    {
        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(100.0)],
            roundToWholeRubles: $wholeRubles,
            deliveryConditions: $this->delivery(350.001),
        ));

        self::assertSame($rounded, $result->getDeliveryAmount());
        self::assertSame($total, $result->getOrderTotal());
    }

    public static function deliveryPrecisions(): iterable
    {
        yield 'до копейки' => [false, 350.01, 450.01];
        yield 'до рубля' => [true, 351.0, 451.0];
    }

    public function testRejectsMissingGiftProductWhenThresholdIsReached(): void
    {
        $request = new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(5000.0)],
            giftConditions: $this->gift(),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Неизвестный товар-подарок: 2.');
        (new CartCalculator())->calculate($request);
    }

    #[DataProvider('invalidAmounts')]
    public function testRejectsInvalidGiftAndDeliveryMoney(
        ?float $giftThreshold,
        float $deliveryThreshold,
        float $price,
        bool $express,
        string $message,
    ): void {
        $request = new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(100.0)],
            deliveryConditions: $this->delivery($price, $deliveryThreshold, $express),
            giftConditions: $giftThreshold === null ? null : $this->gift($giftThreshold),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        (new CartCalculator())->calculate($request);
    }

    public static function invalidAmounts(): iterable
    {
        yield 'отрицательный порог подарка' => [-1.0, 5000.0, 350.0, false, 'Денежный порог'];
        yield 'бесконечный порог доставки' => [null, INF, 350.0, false, 'Денежный порог'];
        yield 'NaN в стоимости доставки' => [null, 5000.0, NAN, false, 'стоимость доставки'];
        yield 'отрицательная стоимость доставки' => [null, 5000.0, -0.01, false, 'стоимость доставки'];
        yield 'нулевая стоимость экспресса' => [null, 5000.0, 0.0, true, 'стоимость доставки'];
    }

    #[DataProvider('overflowAmounts')]
    public function testRejectsOverflowInDeliveryOrOrder(float $deliveryPrice, string $message): void
    {
        $request = new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product((float) intdiv(PHP_INT_MAX, 150))],
            deliveryConditions: $this->delivery($deliveryPrice, express: true),
        );

        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage($message);
        (new CartCalculator())->calculate($request);
    }

    public static function overflowAmounts(): iterable
    {
        yield 'цена доставки не помещается в копейки' => [PHP_FLOAT_MAX, 'Денежная сумма'];
        yield 'переполнение при сложении с доставкой' => [(float) intdiv(PHP_INT_MAX, 150), 'Итог заказа'];
    }

    private function gift(float $threshold = 5000.0, int $id = 2): GiftConditionsInterface
    {
        $gift = $this->createStub(GiftConditionsInterface::class);
        $gift->method('getProductId')->willReturn($id);
        $gift->method('getThreshold')->willReturn($threshold);

        return $gift;
    }

    private function delivery(
        float $price,
        float $threshold = 5000.0,
        bool $express = false,
    ): DeliveryConditionsInterface {
        $delivery = $this->createStub(DeliveryConditionsInterface::class);
        $delivery->method('isExpress')->willReturn($express);
        $delivery->method('getPrice')->willReturn($price);
        $delivery->method('getFreeDeliveryThreshold')->willReturn($threshold);

        return $delivery;
    }
}
