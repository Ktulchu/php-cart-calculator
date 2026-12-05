<?php

declare(strict_types=1);

namespace app\models;

use Ktulchu\CartCalculator\Contracts\PromoCodeInterface;
use yii\db\ActiveRecord;

final class PromoCode extends ActiveRecord implements PromoCodeInterface
{
    public static function tableName(): string
    {
        return '{{%promo_code}}';
    }

    public function rules(): array
    {
        return [
            ['code', 'filter', 'filter' => static fn ($value) => is_string($value) ? trim($value) : $value],
            [['code', 'percent', 'start_date', 'end_date', 'uses_original_total'], 'required',
                'message' => 'Заполните обязательное поле.'],
            ['code', 'string', 'message' => 'Укажите код строкой.'],
            ['code', 'unique', 'message' => 'Такой промокод уже существует.'],
            ['percent', 'number', 'min' => 0, 'max' => 100,
                'message' => 'Укажите число от 0 до 100.',
                'tooSmall' => 'Укажите число от 0 до 100.', 'tooBig' => 'Укажите число от 0 до 100.'],
            [['start_date', 'end_date'], 'date', 'format' => 'php:Y-m-d',
                'message' => 'Укажите действительную дату в формате ГГГГ-ММ-ДД.'],
            ['end_date', 'compare', 'compareAttribute' => 'start_date', 'operator' => '>=',
                'when' => static fn (self $model): bool => !$model->hasErrors('start_date'),
                'message' => 'Дата окончания должна быть не раньше даты начала.'],
            ['minimum_amount', 'default', 'value' => null],
            ['minimum_amount', 'number', 'min' => 0, 'max' => PHP_FLOAT_MAX,
                'message' => 'Укажите конечную неотрицательную сумму.',
                'tooSmall' => 'Укажите конечную неотрицательную сумму.',
                'tooBig' => 'Укажите конечную неотрицательную сумму.'],
            ['uses_original_total', 'boolean', 'trueValue' => true, 'falseValue' => false, 'strict' => true,
                'message' => 'Выберите базу проверки минимальной суммы.'],
        ];
    }

    public function getCode(): string
    {
        return $this->getAttribute('code');
    }

    public function getPercent(): float
    {
        return (float) $this->getAttribute('percent');
    }

    public function getStartDate(): string
    {
        return $this->getAttribute('start_date');
    }

    public function getEndDate(): string
    {
        return $this->getAttribute('end_date');
    }

    public function getMinimumAmount(): ?float
    {
        $minimumAmount = $this->getAttribute('minimum_amount');

        return $minimumAmount === null ? null : (float) $minimumAmount;
    }

    public function usesOriginalTotalForMinimum(): bool
    {
        return (bool) $this->getAttribute('uses_original_total');
    }
}
