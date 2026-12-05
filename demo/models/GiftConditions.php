<?php

declare(strict_types=1);

namespace app\models;

use Ktulchu\CartCalculator\Contracts\GiftConditionsInterface;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

final class GiftConditions extends ActiveRecord implements GiftConditionsInterface
{
    public static function tableName(): string
    {
        return '{{%gift_conditions}}';
    }

    public function getProduct(): ActiveQuery
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }

    public function getProductId(): int
    {
        return (int) $this->getAttribute('product_id');
    }

    public function getThreshold(): float
    {
        return (float) $this->getAttribute('threshold');
    }
}
