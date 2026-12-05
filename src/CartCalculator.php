<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator;

use InvalidArgumentException;
use Ktulchu\CartCalculator\Contracts\CartCalculatorInterface;
use Ktulchu\CartCalculator\Contracts\CartPositionInterface;
use Ktulchu\CartCalculator\Contracts\CartRequestInterface;
use Ktulchu\CartCalculator\Contracts\CartResultInterface;
use Ktulchu\CartCalculator\Internal\CategoryDiscounts;
use Ktulchu\CartCalculator\Internal\DecimalQuantity;
use OverflowException;

final class CartCalculator implements CartCalculatorInterface
{
    public function calculate(CartRequestInterface $request): CartResultInterface
    {
        $positions = $this->groupPositions($request->getPositions());
        $roundToWholeRubles = $request->shouldRoundToWholeRubles();
        $categoryDiscounts = new CategoryDiscounts($request->getCategories(), $request->getCalculationTime());
        $lines = [];
        $totalInKopecks = 0;
        $discountTotalInKopecks = 0;

        foreach ($positions as [$productId, $quantity]) {
            $product = $request->findProduct($productId);
            if ($product === null) {
                throw new InvalidArgumentException("Неизвестный товар: {$productId}.");
            }

            $unitPriceInKopecks = $this->unitPriceInKopecks($product->getPrice());
            $lineInKopecks = $quantity->costInKopecks($unitPriceInKopecks, $roundToWholeRubles);

            if ($lineInKopecks > PHP_INT_MAX - $totalInKopecks) {
                throw new OverflowException('Стоимость корзины не помещается в целое число копеек.');
            }

            $totalInKopecks += $lineInKopecks;
            $percent = $categoryDiscounts->forProduct($product->getCategoryIds());
            $discount = $percent > 0.0
                ? DecimalQuantity::fromFloat($percent)->percentageOf($lineInKopecks, $roundToWholeRubles)
                : 0;
            // Сумма скидок ограничена уже проверенной исходной стоимостью корзины.
            $discountTotalInKopecks += $discount;
            $lines[] = new CartLine(
                $productId,
                $quantity->toFloat(),
                $lineInKopecks / 100.0,
                $percent,
                $discount / 100.0,
                ($lineInKopecks - $discount) / 100.0,
            );
        }

        return new CartResult(
            $lines,
            $totalInKopecks / 100.0,
            $discountTotalInKopecks / 100.0,
            ($totalInKopecks - $discountTotalInKopecks) / 100.0,
        );
    }

    /**
     * @param list<CartPositionInterface> $positions
     * @return array<int|string, array{int|string, DecimalQuantity}>
     */
    private function groupPositions(array $positions): array
    {
        $grouped = [];
        foreach ($positions as $position) {
            if (!$position instanceof CartPositionInterface) {
                throw new InvalidArgumentException('Некорректные данные товарной позиции.');
            }

            $id = $position->getProductId();
            $quantity = DecimalQuantity::fromFloat($position->getQuantity());
            if (isset($grouped[$id])) {
                $grouped[$id][1] = $grouped[$id][1]->add($quantity);
            } else {
                $grouped[$id] = [$id, $quantity];
            }
        }

        return $grouped;
    }

    private function unitPriceInKopecks(float $price): int
    {
        if (!is_finite($price) || $price <= 0.0 || floor($price) !== $price) {
            throw new InvalidArgumentException('Исходная цена товара должна быть положительным целым числом рублей.');
        }

        if ($price >= (float) PHP_INT_MAX || (int) $price > intdiv(PHP_INT_MAX, 100)) {
            throw new OverflowException('Исходная цена товара не помещается в целое число копеек.');
        }

        return (int) $price * 100;
    }
}
