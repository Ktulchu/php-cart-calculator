<?php

declare(strict_types=1);

namespace app\models;

use Ktulchu\CartCalculator\Contracts\ProductInterface;
use LogicException;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

final class Product extends ActiveRecord implements ProductInterface
{
    public static function tableName(): string
    {
        return '{{%product}}';
    }

    public function getLegalEntity(): ActiveQuery
    {
        return $this->hasOne(LegalEntity::class, ['id' => 'legal_entity_id']);
    }

    public function getCategories(): ActiveQuery
    {
        return $this->hasMany(Category::class, ['id' => 'category_id'])
            ->viaTable('{{%product_category}}', ['product_id' => 'id']);
    }

    public function getPrice(): float
    {
        return (float) $this->getAttribute('price');
    }

    public function getCategoryIds(): array
    {
        $categories = $this->getRelatedRecords()['categories']
            ?? throw new LogicException('Загрузите связь categories перед расчётом.');

        return array_map(static fn (Category $category): int => (int) $category->getAttribute('id'), $categories);
    }

    public function getLegalEntityId(): int
    {
        return (int) $this->getAttribute('legal_entity_id');
    }
}
