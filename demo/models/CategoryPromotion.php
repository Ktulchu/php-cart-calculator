<?php

declare(strict_types=1);

namespace app\models;

use Ktulchu\CartCalculator\Contracts\CategoryPromotionInterface;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

final class CategoryPromotion extends ActiveRecord implements CategoryPromotionInterface
{
    public static function tableName(): string
    {
        return '{{%category_promotion}}';
    }

    public function getCategory(): ActiveQuery
    {
        return $this->hasOne(Category::class, ['id' => 'category_id']);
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
}
