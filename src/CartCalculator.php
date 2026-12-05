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
use Ktulchu\CartCalculator\Internal\PromoCodeDiscount;
use Ktulchu\CartCalculator\Internal\PromotionPeriod;
use OverflowException;

final class CartCalculator implements CartCalculatorInterface
{
    public function calculate(CartRequestInterface $request): CartResultInterface
    {
        $positions = $this->groupPositions($request->getPositions());
        $roundToWholeRubles = $request->shouldRoundToWholeRubles();
        $date = PromotionPeriod::moscowDate($request->getCalculationTime());
        $categoryDiscounts = new CategoryDiscounts($request->getCategories(), $date);
        $personalPercent = $request->getPersonalDiscountPercent();
        if (!is_finite($personalPercent) || $personalPercent < 0.0 || $personalPercent > 100.0) {
            throw new InvalidArgumentException('Процент персональной скидки должен быть от 0 до 100.');
        }
        $personalRate = $personalPercent > 0.0 ? DecimalQuantity::fromFloat($personalPercent) : null;

        $linesBeforePromo = [];
        $totalInKopecks = 0;
        $categoryTotalInKopecks = 0;
        $personalTotalInKopecks = 0;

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
            $categoryPercent = $categoryDiscounts->forProduct($product->getCategoryIds());
            $categoryDiscount = $categoryPercent > 0.0
                ? DecimalQuantity::fromFloat($categoryPercent)->percentageOf($lineInKopecks, $roundToWholeRubles)
                : 0;
            $afterCategory = $lineInKopecks - $categoryDiscount;
            $personalDiscount = $personalRate?->percentageOf($afterCategory, $roundToWholeRubles) ?? 0;
            // Сумма скидок ограничена уже проверенной исходной стоимостью корзины.
            $categoryTotalInKopecks += $categoryDiscount;
            $personalTotalInKopecks += $personalDiscount;
            $linesBeforePromo[] = [
                'productId' => $productId,
                'quantity' => $quantity->toFloat(),
                'original' => $lineInKopecks,
                'categoryPercent' => $categoryPercent,
                'categoryDiscount' => $categoryDiscount,
                'afterCategory' => $afterCategory,
                'personalDiscount' => $personalDiscount,
                'afterPersonal' => $afterCategory - $personalDiscount,
            ];
        }

        $afterCategoryInKopecks = $totalInKopecks - $categoryTotalInKopecks;
        $afterPersonalInKopecks = $afterCategoryInKopecks - $personalTotalInKopecks;
        [$promoPercent, $promoRejectionReason] = PromoCodeDiscount::evaluate(
            $request,
            $date,
            $totalInKopecks,
            $afterPersonalInKopecks,
        );
        $promoRate = $promoPercent !== null && $promoPercent > 0.0 ? DecimalQuantity::fromFloat($promoPercent) : null;

        $lines = [];
        $promoTotalInKopecks = 0;
        foreach ($linesBeforePromo as $line) {
            $promoDiscount = $promoRate?->percentageOf($line['afterPersonal'], $roundToWholeRubles) ?? 0;
            $promoTotalInKopecks += $promoDiscount;
            $lines[] = new CartLine(
                $line['productId'],
                $line['quantity'],
                $line['original'] / 100.0,
                categoryDiscountPercent: $line['categoryPercent'],
                categoryDiscountAmount: $line['categoryDiscount'] / 100.0,
                totalAfterCategoryDiscount: $line['afterCategory'] / 100.0,
                personalDiscountAmount: $line['personalDiscount'] / 100.0,
                totalAfterPersonalDiscount: $line['afterPersonal'] / 100.0,
                promoCodeDiscountAmount: $promoDiscount / 100.0,
                totalAfterDiscounts: ($line['afterPersonal'] - $promoDiscount) / 100.0,
            );
        }

        return new CartResult(
            $lines,
            $totalInKopecks / 100.0,
            categoryDiscountAmount: $categoryTotalInKopecks / 100.0,
            totalAfterCategoryDiscount: $afterCategoryInKopecks / 100.0,
            personalDiscountAmount: $personalTotalInKopecks / 100.0,
            promoCodeDiscountAmount: $promoTotalInKopecks / 100.0,
            totalDiscountAmount: ($categoryTotalInKopecks + $personalTotalInKopecks + $promoTotalInKopecks) / 100.0,
            totalAfterDiscounts: ($afterPersonalInKopecks - $promoTotalInKopecks) / 100.0,
            promoCodeApplied: $promoPercent !== null,
            promoCodeRejectionReason: $promoRejectionReason,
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
