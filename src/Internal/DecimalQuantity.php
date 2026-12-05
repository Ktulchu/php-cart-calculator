<?php

declare(strict_types=1);

namespace Ktulchu\CartCalculator\Internal;

use InvalidArgumentException;
use OverflowException;

/**
 * Хранит положительное десятичное число как цифры и число разрядов после точки.
 *
 * @internal
 */
final readonly class DecimalQuantity
{
    private function __construct(private string $digits, private int $scale)
    {
    }

    public static function fromFloat(float $quantity): self
    {
        if (!is_finite($quantity) || $quantity <= 0.0) {
            throw new InvalidArgumentException('Количество товара должно быть конечным положительным числом.');
        }

        // Берём кратчайшую десятичную запись, которая восстанавливает входной float.
        $precision = 1;
        do {
            $decimal = sprintf('%.*h', $precision++, $quantity);
        } while ((float) $decimal !== $quantity);

        $parts = explode('e', $decimal);
        [$whole, $fraction] = array_pad(explode('.', $parts[0]), 2, '');
        $scale = strlen($fraction) - (int) ($parts[1] ?? 0);
        $digits = ltrim($whole . $fraction, '0');

        if ($scale < 0) {
            return new self($digits . str_repeat('0', -$scale), 0);
        }

        return new self($digits, $scale);
    }

    public function add(self $other): self
    {
        $scale = max($this->scale, $other->scale);
        $left = $this->digits . str_repeat('0', $scale - $this->scale);
        $right = $other->digits . str_repeat('0', $scale - $other->scale);
        $length = max(strlen($left), strlen($right));
        $left = str_pad($left, $length, '0', STR_PAD_LEFT);
        $right = str_pad($right, $length, '0', STR_PAD_LEFT);
        $carry = 0;
        $reversed = '';

        for ($index = $length - 1; $index >= 0; --$index) {
            $sum = (int) $left[$index] + (int) $right[$index] + $carry;
            $reversed .= (string) ($sum % 10);
            $carry = intdiv($sum, 10);
        }

        return new self(ltrim($carry . strrev($reversed), '0'), $scale);
    }

    public function toFloat(): float
    {
        return (float) ($this->digits . 'e-' . $this->scale);
    }

    public function costInKopecks(int $unitPriceInKopecks, bool $roundToWholeRubles): int
    {
        return $this->ceilInKopecks(
            $this->multiplyDigits(intdiv($unitPriceInKopecks, 100)),
            $roundToWholeRubles,
            'Стоимость товарной строки не помещается в целое число копеек.',
        );
    }

    public function roundUpToKopecks(bool $roundToWholeRubles): int
    {
        return $this->ceilInKopecks(
            $this->digits,
            $roundToWholeRubles,
            'Денежная сумма не помещается в целое число копеек.',
        );
    }

    private function ceilInKopecks(string $digits, bool $roundToWholeRubles, string $overflowMessage): int
    {
        $kopecksPerUnit = $roundToWholeRubles ? 100 : 1;
        $precision = $roundToWholeRubles ? 0 : 2;
        $shift = $this->scale - $precision;
        $increment = 0;

        if ($shift > 0) {
            $length = max(0, strlen($digits) - $shift);
            $whole = substr($digits, 0, $length) ?: '0';
            $fraction = substr($digits, $length);
            $increment = trim($fraction, '0') === '' ? 0 : 1;
        } else {
            $whole = $digits . str_repeat('0', -$shift);
        }

        $units = (int) $whole;
        if ((string) $units !== $whole || $units > intdiv(PHP_INT_MAX, $kopecksPerUnit) - $increment) {
            throw new OverflowException($overflowMessage);
        }

        return ($units + $increment) * $kopecksPerUnit;
    }

    /** Для процента не выше 100 результат ограничен исходной суммой. */
    public function percentageOf(int $amountInKopecks, bool $roundToWholeRubles): int
    {
        $kopecksPerUnit = $roundToWholeRubles ? 100 : 1;
        $digits = $this->multiplyDigits(intdiv($amountInKopecks, $kopecksPerUnit));
        $length = max(0, strlen($digits) - $this->scale - 2);

        return (int) substr($digits, 0, $length) * $kopecksPerUnit;
    }

    /** Сравнивает значение в рублях с суммой в копейках, сохраняя весь десятичный остаток. */
    public function exceedsAmountInKopecks(int $amount): bool
    {
        $scale = max($this->scale, 2);
        $threshold = $this->digits . str_repeat('0', $scale - $this->scale);
        $base = ltrim($amount . str_repeat('0', $scale - 2), '0');
        $lengthComparison = strlen($threshold) <=> strlen($base);

        return $lengthComparison > 0 || ($lengthComparison === 0 && strcmp($threshold, $base) > 0);
    }

    private function multiplyDigits(int $factor): string
    {
        // Отделяем единицы множителя, чтобы произведение цифры и перенос помещались в int.
        $tens = intdiv($factor, 10);
        $units = $factor % 10;
        $carry = 0;
        $reversed = '';
        for ($index = strlen($this->digits) - 1; $index >= 0; --$index) {
            $digit = (int) $this->digits[$index];
            $ones = $digit * $units + $carry % 10;
            $reversed .= (string) ($ones % 10);
            $carry = $digit * $tens + intdiv($carry, 10) + intdiv($ones, 10);
        }

        return ltrim($carry . strrev($reversed), '0');
    }
}
