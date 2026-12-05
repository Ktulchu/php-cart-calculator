<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Internal;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Ktulchu\CartCalculator\Contracts\CategoryInterface;
use Ktulchu\CartCalculator\Contracts\CategoryPromotionInterface;

/** @internal */
final readonly class CategoryDiscounts
{
    /** @var array<int|string, float> */
    private array $percentByCategory;

    /** @param array<int|string, CategoryInterface> $categories */
    public function __construct(array $categories, ?DateTimeImmutable $calculationTime)
    {
        $date = $calculationTime?->setTimezone(new DateTimeZone('Europe/Moscow'))->format('Y-m-d');
        $parents = [];
        $ownPercents = [];
        foreach ($categories as $id => $category) {
            if (!$category instanceof CategoryInterface) {
                throw new InvalidArgumentException("Некорректные данные категории {$id}.");
            }

            $parents[$id] = $category->getParentId();
            $ownPercents[$id] = $this->ownPercent($category, $date);
        }

        $resolved = [];
        foreach ($parents as $id => $_) {
            $path = [];
            $current = $id;
            while ($current !== null && !isset($resolved[$current])) {
                if (!array_key_exists($current, $parents)) {
                    throw new InvalidArgumentException("Неизвестная родительская категория: {$current}.");
                }
                if (isset($path[$current])) {
                    throw new InvalidArgumentException("Цикл в иерархии категорий: {$current}.");
                }

                $path[$current] = true;
                $current = $parents[$current];
            }

            $inherited = $current === null ? 0.0 : $resolved[$current];
            foreach (array_reverse($path, true) as $ancestor => $_) {
                $inherited = max($inherited, $ownPercents[$ancestor]);
                $resolved[$ancestor] = $inherited;
            }
        }

        $this->percentByCategory = $resolved;
    }

    /** @param list<int|string> $categoryIds */
    public function forProduct(array $categoryIds): float
    {
        $percent = 0.0;
        foreach ($categoryIds as $id) {
            if (!is_int($id) && !is_string($id)) {
                throw new InvalidArgumentException('Некорректный идентификатор категории товара.');
            }
            if (!isset($this->percentByCategory[$id])) {
                throw new InvalidArgumentException("Неизвестная категория товара: {$id}.");
            }

            $percent = max($percent, $this->percentByCategory[$id]);
        }

        return $percent;
    }

    private function ownPercent(CategoryInterface $category, ?string $date): float
    {
        $maximum = 0.0;
        $visible = $category->isVisible();
        foreach ($category->getPromotions() as $promotion) {
            if (!$promotion instanceof CategoryPromotionInterface) {
                throw new InvalidArgumentException('Некорректные данные категорийной акции.');
            }
            if ($date === null) {
                throw new InvalidArgumentException('Для категорийных акций требуется момент расчёта.');
            }

            $percent = $promotion->getPercent();
            $start = $promotion->getStartDate();
            $end = $promotion->getEndDate();
            if (!is_finite($percent) || $percent < 0.0 || $percent > 100.0) {
                throw new InvalidArgumentException('Процент категорийной скидки должен быть от 0 до 100.');
            }
            if (!$this->isCalendarDate($start) || !$this->isCalendarDate($end) || $start > $end) {
                throw new InvalidArgumentException('Некорректный период действия категорийной акции.');
            }
            if ($visible && strlen($date) === 10 && $start <= $date && $date <= $end) {
                $maximum = max($maximum, $percent);
            }
        }

        return $maximum;
    }

    private function isCalendarDate(string $date): bool
    {
        return preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
