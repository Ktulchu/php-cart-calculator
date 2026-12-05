<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Tests;

use InvalidArgumentException;
use Ktulchu\CartCalculator\CartCalculator;
use Ktulchu\CartCalculator\CartPosition;
use Ktulchu\CartCalculator\CartRequest;
use Ktulchu\CartCalculator\Contracts\CartPositionInterface;
use Ktulchu\CartCalculator\Contracts\CartRequestInterface;
use Ktulchu\CartCalculator\Contracts\CartResultInterface;
use Ktulchu\CartCalculator\Contracts\ProductInterface;
use Ktulchu\CartCalculator\Tests\Fixtures\Product;
use OverflowException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CartCalculatorTest extends TestCase
{
    public function testEmptyCart(): void
    {
        $result = (new CartCalculator())->calculate(new CartRequest([], []));

        self::assertSame([], $result->getLines());
        self::assertSame(0.0, $result->getOriginalTotal());
    }

    public function testSingleProduct(): void
    {
        $request = new CartRequest([new CartPosition(42, 3.0)], [42 => new Product(125.0)]);
        $result = (new CartCalculator())->calculate($request);

        self::assertSame([[42, 3.0, 375.0]], self::lines($result));
        self::assertSame(375.0, $result->getOriginalTotal());
    }

    public function testTotalAddsRoundedLines(): void
    {
        $request = new CartRequest(
            [new CartPosition('apple', 0.101), new CartPosition('pear', 0.204)],
            ['apple' => new Product(1.0), 'pear' => new Product(2.0)],
        );
        $result = (new CartCalculator())->calculate($request);

        self::assertSame([['apple', 0.101, 0.11], ['pear', 0.204, 0.41]], self::lines($result));
        self::assertSame(0.52, $result->getOriginalTotal());
    }

    public function testDuplicatePositionsAreCombinedBeforeRounding(): void
    {
        $request = new CartRequest(
            [new CartPosition(1, 0.004), new CartPosition('other', 1.0), new CartPosition(1, 0.004)],
            [1 => new Product(1.0), 'other' => new Product(2.0)],
        );
        $result = (new CartCalculator())->calculate($request);

        self::assertSame([[1, 0.008, 0.01], ['other', 1.0, 2.0]], self::lines($result));
        self::assertSame(2.01, $result->getOriginalTotal());
    }

    /** @param list<float> $quantities */
    #[DataProvider('fractionalQuantityCases')]
    public function testFractionalQuantityRounding(
        array $quantities,
        bool $wholeRubles,
        float $expectedQuantity,
        float $expectedTotal,
    ): void {
        $positions = array_map(static fn (float $quantity): CartPosition => new CartPosition(1, $quantity), $quantities);
        $request = new CartRequest($positions, [1 => new Product(100.0)], $wholeRubles);
        $result = (new CartCalculator())->calculate($request);

        self::assertSame([[1, $expectedQuantity, $expectedTotal]], self::lines($result));
        self::assertSame($expectedTotal, $result->getOriginalTotal());
    }

    /** @return iterable<string, array{list<float>, bool, float, float}> */
    public static function fractionalQuantityCases(): iterable
    {
        yield '0.3, до копейки' => [[0.3], false, 0.3, 30.0];
        yield '0.3, до рубля' => [[0.3], true, 0.3, 30.0];
        yield '0.1 + 0.2, до копейки' => [[0.1 + 0.2], false, 0.30000000000000004, 30.01];
        yield '0.1 + 0.2, до рубля' => [[0.1 + 0.2], true, 0.30000000000000004, 31.0];
        yield 'две позиции, до копейки' => [[0.1, 0.2], false, 0.3, 30.0];
        yield 'две позиции, до рубля' => [[0.1, 0.2], true, 0.3, 30.0];
    }

    #[DataProvider('lineCosts')]
    public function testLineCost(float $price, float $quantity, bool $wholeRubles, float $expected): void
    {
        $request = new CartRequest([new CartPosition(1, $quantity)], [1 => new Product($price)], $wholeRubles);
        $result = (new CartCalculator())->calculate($request);

        self::assertSame([[1, $quantity, $expected]], self::lines($result));
        self::assertSame($expected, $result->getOriginalTotal());
    }

    /** @return iterable<string, array{float, float, bool, float}> */
    public static function lineCosts(): iterable
    {
        yield 'дробное количество' => [160.0, 1.25, false, 200.0];
        yield 'вверх до копейки' => [19.0, 0.333, false, 6.33];
        yield 'вверх до рубля' => [19.0, 0.333, true, 7.0];
        yield 'сразу до рубля при остатке меньше копейки' => [2.0, 0.50001, true, 2.0];
        yield 'точное число копеек' => [1.0, 1.1, false, 1.1];
        yield 'точное число рублей' => [50.0, 0.14, true, 7.0];
        yield 'значение непосредственно выше границы' => [10.0, 0.10000000000000002, false, 1.01];
        yield 'положительное количество в экспоненциальной записи' => [1.0, 1e-20, false, 0.01];
    }

    #[DataProvider('invalidPrices')]
    public function testInvalidPrice(float $price): void
    {
        $request = new CartRequest([new CartPosition(1, 1.0)], [1 => new Product($price)]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Исходная цена');
        (new CartCalculator())->calculate($request);
    }

    /** @return iterable<string, array{float}> */
    public static function invalidPrices(): iterable
    {
        yield 'ноль' => [0.0];
        yield 'отрицательная' => [-1.0];
        yield 'дробная' => [10.01];
        yield 'NaN' => [NAN];
        yield 'бесконечность' => [INF];
    }

    #[DataProvider('invalidQuantities')]
    public function testInvalidQuantityInDuplicatePosition(float $quantity): void
    {
        $request = new CartRequest(
            [new CartPosition(1, 2.0), new CartPosition(1, $quantity)],
            [1 => new Product(10.0)],
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Количество товара');
        (new CartCalculator())->calculate($request);
    }

    /** @return iterable<string, array{float}> */
    public static function invalidQuantities(): iterable
    {
        yield 'ноль' => [0.0];
        yield 'отрицательное' => [-1.0];
        yield 'NaN' => [NAN];
        yield 'бесконечность' => [INF];
    }

    public function testUnknownProduct(): void
    {
        $request = new CartRequest([new CartPosition('missing', 1.0)], [1 => new Product(10.0)]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Неизвестный товар: missing.');
        (new CartCalculator())->calculate($request);
    }

    public function testUnitPriceOverflow(): void
    {
        $request = new CartRequest([new CartPosition(1, 0.001)], [1 => new Product((float) PHP_INT_MAX)]);

        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Исходная цена товара');
        (new CartCalculator())->calculate($request);
    }

    public function testLineCostOverflow(): void
    {
        $request = new CartRequest([new CartPosition(1, PHP_FLOAT_MAX)], [1 => new Product(1.0)]);

        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Стоимость товарной строки');
        (new CartCalculator())->calculate($request);
    }

    public function testRoundingUpCanOverflowAtTheKopeckLimit(): void
    {
        $prefixRubles = intdiv(PHP_INT_MAX, 100_000) * 1_000;
        $tailKopecks = PHP_INT_MAX - $prefixRubles * 100;
        $request = new CartRequest(
            [new CartPosition(1, (float) $prefixRubles), new CartPosition(1, ($tailKopecks + 0.1) / 100.0)],
            [1 => new Product(1.0)],
        );

        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Стоимость товарной строки');
        (new CartCalculator())->calculate($request);
    }

    public function testCartTotalOverflow(): void
    {
        $price = (float) intdiv(PHP_INT_MAX, 150);
        $request = new CartRequest(
            [new CartPosition(1, 1.0), new CartPosition(2, 1.0)],
            [1 => new Product($price), 2 => new Product($price)],
        );

        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Стоимость корзины');
        (new CartCalculator())->calculate($request);
    }

    public function testCalculationIsRepeatableAndLeavesInputUntouched(): void
    {
        $firstPosition = new CartPosition(9, 0.5);
        $secondPosition = new CartPosition(9, 1.25);
        $product = new Product(20.0);
        $request = new CartRequest([$firstPosition, $secondPosition], [9 => $product], true);
        $calculator = new CartCalculator();

        $firstResult = $calculator->calculate($request);
        $secondResult = $calculator->calculate($request);

        self::assertSame([[9, 1.75, 35.0]], self::lines($firstResult));
        self::assertSame(self::lines($firstResult), self::lines($secondResult));
        self::assertSame(35.0, $firstResult->getOriginalTotal());
        self::assertSame($firstResult->getOriginalTotal(), $secondResult->getOriginalTotal());
        self::assertSame([$firstPosition, $secondPosition], $request->getPositions());
        self::assertSame(0.5, $firstPosition->getQuantity());
        self::assertSame(1.25, $secondPosition->getQuantity());
        self::assertSame($product, $request->findProduct(9));
        self::assertSame(20.0, $product->getPrice());
    }

    public function testAlternativeInputImplementations(): void
    {
        $position = $this->createStub(CartPositionInterface::class);
        $position->method('getProductId')->willReturn('custom');
        $position->method('getQuantity')->willReturn(0.25);
        $product = $this->createStub(ProductInterface::class);
        $product->method('getPrice')->willReturn(75.0);
        $request = $this->createStub(CartRequestInterface::class);
        $request->method('getPositions')->willReturn([$position]);
        $request->method('findProduct')->willReturnMap([['custom', $product]]);
        $request->method('shouldRoundToWholeRubles')->willReturn(false);

        $result = (new CartCalculator())->calculate($request);

        self::assertSame([['custom', 0.25, 18.75]], self::lines($result));
        self::assertSame(18.75, $result->getOriginalTotal());
    }

    /** @return list<array{int|string, float, float}> */
    private static function lines(CartResultInterface $result): array
    {
        $lines = [];
        foreach ($result->getLines() as $line) {
            $lines[] = [$line->getProductId(), $line->getQuantity(), $line->getOriginalTotal()];
        }

        return $lines;
    }
}
