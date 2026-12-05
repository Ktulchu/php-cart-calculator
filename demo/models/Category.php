<?php

declare(strict_types=1);

namespace app\models;

use Ktulchu\CartCalculator\Contracts\CategoryInterface;
use LogicException;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

final class Category extends ActiveRecord implements CategoryInterface
{
    public static function tableName(): string
    {
        return '{{%category}}';
    }

    public function getParent(): ActiveQuery
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    public function getCategoryPromotions(): ActiveQuery
    {
        return $this->hasMany(CategoryPromotion::class, ['category_id' => 'id']);
    }

    public function getParentId(): ?int
    {
        $parentId = $this->getAttribute('parent_id');

        return $parentId === null ? null : (int) $parentId;
    }

    public function isVisible(): bool
    {
        return (bool) $this->getAttribute('is_visible');
    }

    public function getPromotions(): array
    {
        return $this->getRelatedRecords()['categoryPromotions']
            ?? throw new LogicException('Загрузите связь categoryPromotions перед расчётом.');
    }
}
