<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Tests;

use DateTimeImmutable;
use InvalidArgumentException;
use Ktulchu\CartCalculator\CartCalculator;
use Ktulchu\CartCalculator\CartPosition;
use Ktulchu\CartCalculator\CartRequest;
use Ktulchu\CartCalculator\Contracts\PromoCodeInterface;
use Ktulchu\CartCalculator\Tests\Fixtures\Category;
use Ktulchu\CartCalculator\Tests\Fixtures\CategoryPromotion;
use Ktulchu\CartCalculator\Tests\Fixtures\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PersonalAndPromoDiscountTest extends TestCase
{
    #[DataProvider('controlTotals')]
    public function testAppliesDiscountsInOrderAndPreservesTotals(bool $wholeRubles, array $rows, array $totals): void
    {
        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 2.0), new CartPosition(2, 1.0)],
            [1 => new Product(640.0, [1]), 2 => new Product(2600.0, [2])],
            roundToWholeRubles: $wholeRubles,
            categories: [1 => self::category(12.5), 2 => self::category(15.0)],
            calculationTime: new DateTimeImmutable('2026-03-10T12:00:00+03:00'),
            personalDiscountPercent: 5.0,
            requestedPromoCode: 'sale10',
            promoCode: $this->promoCode(),
        ));

        self::assertCount(2, $result->getLines());
        foreach ($result->getLines() as $index => $line) {
            self::assertSame($rows[$index], [
                $line->getOriginalTotal(),
                $line->getCategoryDiscountAmount(),
                $line->getTotalAfterCategoryDiscount(),
                $line->getPersonalDiscountAmount(),
                $line->getTotalAfterPersonalDiscount(),
                $line->getPromoCodeDiscountAmount(),
                $line->getTotalAfterDiscounts(),
            ]);
        }
        self::assertSame($totals, [
            $result->getOriginalTotal(),
            $result->getCategoryDiscountAmount(),
            $result->getTotalAfterCategoryDiscount(),
            $result->getPersonalDiscountAmount(),
            $result->getPromoCodeDiscountAmount(),
            $result->getTotalDiscountAmount(),
            $result->getTotalAfterDiscounts(),
        ]);
        self::assertTrue($result->isPromoCodeApplied());
        self::assertNull($result->getPromoCodeRejectionReason());
    }

    public static function controlTotals(): iterable
    {
        yield 'до копейки' => [
            false,
            [
                [1280.0, 160.0, 1120.0, 56.0, 1064.0, 106.4, 957.60],
                [2600.0, 390.0, 2210.0, 110.5, 2099.5, 209.95, 1889.55],
            ],
            [3880.0, 550.0, 3330.0, 166.5, 316.35, 1032.85, 2847.15],
        ];
        yield 'до рубля' => [
            true,
            [
                [1280.0, 160.0, 1120.0, 56.0, 1064.0, 106.0, 958.0],
                [2600.0, 390.0, 2210.0, 110.0, 2100.0, 210.0, 1890.0],
            ],
            [3880.0, 550.0, 3330.0, 166.0, 316.0, 1032.0, 2848.0],
        ];
    }

    #[DataProvider('minimumCases')]
    public function testChecksMinimumOnSelectedBaseWithoutRounding(
        float $minimum,
        bool $originalBase,
        bool $wholeRubles,
        bool $applied,
        float $total,
    ): void {
        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(100.0, [1])],
            roundToWholeRubles: $wholeRubles,
            categories: [1 => self::category(20.0)],
            calculationTime: new DateTimeImmutable('2026-03-10T12:00:00+03:00'),
            personalDiscountPercent: 10.0,
            requestedPromoCode: 'SALE10',
            promoCode: $this->promoCode(minimum: $minimum, originalBase: $originalBase),
        ));

        self::assertSame($applied, $result->isPromoCodeApplied());
        self::assertSame($applied ? null : 'minimum_not_met', $result->getPromoCodeRejectionReason());
        self::assertSame($total, $result->getTotalAfterDiscounts());
    }

    public static function minimumCases(): iterable
    {
        yield 'равенство исходной стоимости' => [100.0, true, false, true, 64.8];
        yield 'тот же порог после предыдущих скидок' => [100.0, false, false, false, 72.0];
        yield 'равенство стоимости после скидок' => [72.0, false, false, true, 64.8];
        yield 'дробная копейка сверх исходной стоимости' => [100.001, true, false, false, 72.0];
        yield 'дробный порог до рублёвой базы' => [71.999, false, true, true, 65.0];
        yield 'дробный порог выше рублёвой базы' => [72.001, false, true, false, 72.0];
    }

    #[DataProvider('applicabilityCases')]
    public function testReturnsPromoOutcome(
        ?string $requested,
        ?string $provided,
        ?string $instant,
        bool $applied,
        ?string $reason,
    ): void {
        $result = (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(100.0)],
            calculationTime: $instant === null ? null : new DateTimeImmutable($instant),
            personalDiscountPercent: 5.0,
            requestedPromoCode: $requested,
            promoCode: $provided === null ? null : $this->promoCode(code: $provided),
        ));

        self::assertSame($applied, $result->isPromoCodeApplied());
        self::assertSame($reason, $result->getPromoCodeRejectionReason());
        self::assertSame($applied ? 85.5 : 95.0, $result->getTotalAfterDiscounts());
    }

    public static function applicabilityCases(): iterable
    {
        yield 'код не запрошен' => [null, null, null, false, null];
        yield 'код неизвестен' => ['SALE10', null, null, false, 'unknown_code'];
        yield 'коды различаются' => ['SALE10', 'OTHER', null, false, 'code_mismatch'];
        yield 'до старта по Москве' => ['SALE10', 'SALE10', '2026-03-09T20:59:59Z', false, 'outside_period'];
        yield 'первая секунда московской даты' => ['sale10', 'SALE10', '2026-03-09T21:00:00Z', true, null];
        yield 'последняя секунда московской даты' => ['SALE10', 'SALE10', '2026-03-10T20:59:59Z', true, null];
        yield 'после окончания по Москве' => ['SALE10', 'SALE10', '2026-03-10T21:00:00Z', false, 'outside_period'];
    }

    #[DataProvider('invalidInputs')]
    public function testRejectsInvalidDiscountData(
        float $personalPercent,
        float $promoPercent,
        ?float $minimum,
        string $end,
        string $error,
    ): void {
        $request = new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(100.0)],
            calculationTime: new DateTimeImmutable('2026-03-10T12:00:00+03:00'),
            personalDiscountPercent: $personalPercent,
            requestedPromoCode: 'SALE10',
            promoCode: $this->promoCode(percent: $promoPercent, minimum: $minimum, end: $end),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($error);
        (new CartCalculator())->calculate($request);
    }

    public static function invalidInputs(): iterable
    {
        yield 'отрицательная персональная скидка' => [-1.0, 10.0, null, '2026-03-10', 'Процент персональной скидки'];
        yield 'бесконечная персональная скидка' => [INF, 10.0, null, '2026-03-10', 'Процент персональной скидки'];
        yield 'процент промокода вне диапазона' => [0.0, 101.0, null, '2026-03-10', 'Процент скидки по промокоду'];
        yield 'NaN в проценте промокода' => [0.0, NAN, null, '2026-03-10', 'Процент скидки по промокоду'];
        yield 'отрицательный порог' => [0.0, 10.0, -0.01, '2026-03-10', 'Минимальная сумма'];
        yield 'бесконечный порог' => [0.0, 10.0, INF, '2026-03-10', 'Минимальная сумма'];
        yield 'обратный порядок дат' => [0.0, 10.0, null, '2026-03-09', 'период действия промокода'];
    }

    private static function category(float $percent): Category
    {
        return new Category(promotions: [new CategoryPromotion($percent, '2026-03-01', '2026-03-31')]);
    }

    private function promoCode(
        string $code = 'SALE10',
        float $percent = 10.0,
        ?float $minimum = null,
        bool $originalBase = true,
        string $end = '2026-03-10',
    ): PromoCodeInterface {
        $promo = $this->createStub(PromoCodeInterface::class);
        $promo->method('getCode')->willReturn($code);
        $promo->method('getPercent')->willReturn($percent);
        $promo->method('getStartDate')->willReturn('2026-03-10');
        $promo->method('getEndDate')->willReturn($end);
        $promo->method('getMinimumAmount')->willReturn($minimum);
        $promo->method('usesOriginalTotalForMinimum')->willReturn($originalBase);

        return $promo;
    }
}
