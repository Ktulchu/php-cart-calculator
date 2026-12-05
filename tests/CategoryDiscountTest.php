<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Tests;

use DateTimeImmutable;
use InvalidArgumentException;
use Ktulchu\CartCalculator\CartCalculator;
use Ktulchu\CartCalculator\CartPosition;
use Ktulchu\CartCalculator\CartRequest;
use Ktulchu\CartCalculator\Contracts\CartResultInterface;
use Ktulchu\CartCalculator\Contracts\CategoryInterface;
use Ktulchu\CartCalculator\Contracts\CategoryPromotionInterface;
use Ktulchu\CartCalculator\Tests\Fixtures\Category;
use Ktulchu\CartCalculator\Tests\Fixtures\CategoryPromotion;
use Ktulchu\CartCalculator\Tests\Fixtures\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CategoryDiscountTest extends TestCase
{
    #[DataProvider('categoryCases')]
    public function testSelectsMaximumDiscountAcrossCategoriesAndAncestors(array $categoryIds, float $percent): void
    {
        $categories = [
            'root' => new Category(promotions: [self::promotion(20.0)]),
            'middle' => new Category('root'),
            'leaf' => new Category('middle', promotions: [self::promotion(12.0)]),
            'hidden' => new Category('root', false, [self::promotion(90.0)]),
            'belowHidden' => new Category('hidden', promotions: [self::promotion(11.0)]),
            'other' => new Category(promotions: [self::promotion(30.0), self::promotion(28.0)]),
            'hiddenRoot' => new Category(visible: false, promotions: [self::promotion(95.0)]),
            'visibleChild' => new Category('hiddenRoot', promotions: [self::promotion(10.0)]),
        ];
        $result = self::calculate($categoryIds, $categories);

        self::assertSame($percent, $result->getLines()[0]->getCategoryDiscountPercent());
        self::assertSame($percent, $result->getCategoryDiscountAmount());
        self::assertSame(100.0 - $percent, $result->getTotalAfterCategoryDiscount());
    }

    public static function categoryCases(): iterable
    {
        yield 'нет категорий у товара' => [[], 0.0];
        yield 'прямая акция' => [['root'], 20.0];
        yield 'два уровня наследования и более слабая собственная акция' => [['leaf'], 20.0];
        yield 'несколько категорий и акций' => [['leaf', 'other'], 30.0];
        yield 'скрытая категория наследует скидку' => [['hidden'], 20.0];
        yield 'скрытая категория пропускает скидку предка к потомку' => [['belowHidden'], 20.0];
        yield 'скрытая корневая категория отключает свою акцию' => [['hiddenRoot'], 0.0];
        yield 'акция видимого потомка скрытой категории действует' => [['visibleChild'], 10.0];
    }

    #[DataProvider('calculationMoments')]
    public function testPromotionPeriodUsesInclusiveMoscowCalendarDates(string $instant, float $percent): void
    {
        $category = new Category(promotions: [new CategoryPromotion(25.0, '2026-03-10', '2026-03-10')]);
        $result = self::calculate([1], [1 => $category], new DateTimeImmutable($instant));

        self::assertSame($percent, $result->getLines()[0]->getCategoryDiscountPercent());
        self::assertSame(100.0 - $percent, $result->getTotalAfterCategoryDiscount());
    }

    public static function calculationMoments(): iterable
    {
        yield 'до начала' => ['2026-03-09T20:59:59Z', 0.0];
        yield 'начало по Москве' => ['2026-03-09T21:00:00Z', 25.0];
        yield 'последняя секунда по Москве' => ['2026-03-10T20:59:59Z', 25.0];
        yield 'после окончания' => ['2026-03-10T21:00:00Z', 0.0];
    }

    #[DataProvider('invalidCategories')]
    public function testRejectsInvalidCategoryReferences(array $categoryIds, array $categories, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        self::calculate($categoryIds, $categories);
    }

    public static function invalidCategories(): iterable
    {
        yield 'неизвестная категория товара' => [[1, 2], [1 => new Category()], 'Неизвестная категория товара'];
        yield 'неизвестный родитель' => [[1], [1 => new Category(2)], 'Неизвестная родительская категория'];
        yield 'категория ссылается на себя' => [[1], [1 => new Category(1)], 'Цикл'];
        yield 'цикл из нескольких категорий' => [[1], [1 => new Category(2), 2 => new Category(1)], 'Цикл'];
    }

    #[DataProvider('invalidPromotions')]
    public function testRejectsInvalidPromotions(CategoryPromotionInterface $promotion, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        self::calculate([1], [1 => new Category(visible: false, promotions: [$promotion])]);
    }

    public static function invalidPromotions(): iterable
    {
        yield 'меньше нуля' => [self::promotion(-1.0), 'Процент'];
        yield 'больше 100' => [self::promotion(101.0), 'Процент'];
        yield 'NaN' => [self::promotion(NAN), 'Процент'];
        yield 'бесконечность' => [self::promotion(INF), 'Процент'];
        yield 'обратный порядок дат' => [new CategoryPromotion(10.0, '2026-03-12', '2026-03-10'), 'период'];
        yield 'несуществующая дата' => [new CategoryPromotion(10.0, '2026-02-30', '2026-03-10'), 'период'];
    }

    public function testPromotionRequiresSuppliedCalculationTime(): void
    {
        $request = new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product(100.0, [1])],
            categories: [1 => new Category(promotions: [self::promotion(5.0)])],
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('требуется момент расчёта');
        (new CartCalculator())->calculate($request);
    }

    #[DataProvider('roundedAmounts')]
    public function testRoundsDiscountPerLineAndPreservesTotals(bool $wholeRubles, array $rows, array $totals): void
    {
        $request = new CartRequest(
            [new CartPosition(1, 0.101), new CartPosition(2, 0.207)],
            [1 => new Product(100.0, [1]), 2 => new Product(100.0, [1])],
            $wholeRubles,
            [1 => new Category(promotions: [self::promotion(12.5)])],
            new DateTimeImmutable('2026-03-10T12:00:00+03:00'),
        );
        $result = (new CartCalculator())->calculate($request);

        foreach ($result->getLines() as $index => $line) {
            self::assertSame(12.5, $line->getCategoryDiscountPercent());
            self::assertSame($rows[$index], [
                $line->getOriginalTotal(), $line->getCategoryDiscountAmount(), $line->getTotalAfterCategoryDiscount(),
            ]);
        }
        self::assertCount(2, $result->getLines());
        self::assertSame($totals, [
            $result->getOriginalTotal(), $result->getCategoryDiscountAmount(), $result->getTotalAfterCategoryDiscount(),
        ]);
    }

    public static function roundedAmounts(): iterable
    {
        yield 'до копейки' => [false, [[10.1, 1.26, 8.84], [20.7, 2.58, 18.12]], [30.8, 3.84, 26.96]];
        yield 'до рубля' => [true, [[11.0, 1.0, 10.0], [21.0, 2.0, 19.0]], [32.0, 3.0, 29.0]];
    }

    public function testFullDiscountOnLargeLineUsesCategoryInterfacesWithoutOverflow(): void
    {
        $category = $this->createStub(CategoryInterface::class);
        $promotion = $this->createStub(CategoryPromotionInterface::class);
        $promotion->method('getPercent')->willReturn(100.0);
        $promotion->method('getStartDate')->willReturn('2026-03-01');
        $promotion->method('getEndDate')->willReturn('2026-03-31');
        $category->method('isVisible')->willReturn(true);
        $category->method('getPromotions')->willReturn([$promotion]);
        $price = (float) intdiv(PHP_INT_MAX, 150);
        $result = self::calculate([1], [1 => $category], price: $price);

        self::assertSame(100.0, $result->getLines()[0]->getCategoryDiscountPercent());
        self::assertSame($result->getOriginalTotal(), $result->getCategoryDiscountAmount());
        self::assertSame(0.0, $result->getTotalAfterCategoryDiscount());
    }

    private static function promotion(float $percent): CategoryPromotion
    {
        return new CategoryPromotion($percent, '2026-03-01', '2026-03-31');
    }

    private static function calculate(
        array $categoryIds,
        array $categories,
        ?DateTimeImmutable $instant = null,
        float $price = 100.0,
    ): CartResultInterface {
        return (new CartCalculator())->calculate(new CartRequest(
            [new CartPosition(1, 1.0)],
            [1 => new Product($price, $categoryIds)],
            categories: $categories,
            calculationTime: $instant ?? new DateTimeImmutable('2026-03-10T12:00:00+03:00'),
        ));
    }
}
