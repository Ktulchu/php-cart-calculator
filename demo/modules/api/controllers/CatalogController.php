<?php

declare(strict_types=1);

namespace app\modules\api\controllers;

use app\models\Category;
use app\models\DeliveryConditions;
use app\models\LegalEntity;
use app\models\Product;
use app\models\User;
use yii\rest\Controller;

final class CatalogController extends Controller
{
    protected function verbs(): array
    {
        return ['index' => ['GET', 'HEAD']];
    }

    public function actionIndex(): array
    {
        $products = Product::find()
            ->select(['id', 'name', 'price', 'legal_entity_id'])
            ->with('categories')
            ->orderBy('id')
            ->all();

        return [
            'products' => array_map(static fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->getPrice(),
                'legal_entity_id' => $product->getLegalEntityId(),
                'category_ids' => $product->getCategoryIds(),
            ], $products),
            'categories' => array_map(static fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'parent_id' => $category->getParentId(),
                'is_visible' => $category->isVisible(),
            ], Category::find()->orderBy('id')->all()),
            'legal_entities' => array_map(static fn (array $entity): array => [
                'id' => (int) $entity['id'],
                'name' => $entity['name'],
            ], LegalEntity::find()->select(['id', 'name'])->orderBy('id')->asArray()->all()),
            'users' => array_map(static fn (array $user): array => [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'discount_percent' => (float) $user['discount_percent'],
            ], User::find()->select(['id', 'username', 'discount_percent'])
                ->where(['status' => User::STATUS_ACTIVE])->orderBy('id')->asArray()->all()),
            'delivery_types' => array_map(static fn (DeliveryConditions $delivery): array => [
                'code' => $delivery->code,
                'is_express' => $delivery->isExpress(),
                'price' => $delivery->getPrice(),
            ], DeliveryConditions::find()->orderBy('id')->all()),
        ];
    }
}
