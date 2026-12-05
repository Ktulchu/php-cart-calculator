<?php

declare(strict_types=1);

namespace app\models;

use Ktulchu\CartCalculator\Contracts\DeliveryConditionsInterface;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

final class DeliveryConditions extends ActiveRecord implements DeliveryConditionsInterface
{
    public static function tableName(): string
    {
        return '{{%delivery_conditions}}';
    }

    public function getLegalEntity(): ActiveQuery
    {
        return $this->hasOne(LegalEntity::class, ['id' => 'legal_entity_id']);
    }

    public function isExpress(): bool
    {
        return (bool) $this->getAttribute('is_express');
    }

    public function getPrice(): float
    {
        return (float) $this->getAttribute('price');
    }

    public function getFreeDeliveryThreshold(): float
    {
        return (float) $this->getAttribute('free_delivery_threshold');
    }

    public function getLegalEntityId(): int
    {
        return (int) $this->getAttribute('legal_entity_id');
    }
}
