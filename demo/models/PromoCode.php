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
