<?php

declare(strict_types=1);

namespace app\modules\api\controllers;

use app\models\Category;
use app\models\CategoryPromotion;
use app\models\DeliveryConditions;
use app\models\GiftConditions;
use app\models\LegalEntity;
use app\models\Product;
use app\models\User;
use DateTimeImmutable;
use DateTimeZone;
use Ktulchu\CartCalculator\CartCalculator;
use Ktulchu\CartCalculator\CartPosition;
use Ktulchu\CartCalculator\CartRequest;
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
            ->indexBy('id')
            ->all();
        $categories = Category::find()->with('categoryPromotions')->orderBy('id')->indexBy('id')->all();
        $calculationTime = new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
        $date = $calculationTime->format('Y-m-d');
        $positions = array_map(static fn (int $id): CartPosition => new CartPosition($id, 1.0), array_keys($products));
        $result = (new CartCalculator())->calculate(new CartRequest(
            $positions,
            $products,
            categories: $categories,
            calculationTime: $calculationTime,
        ));
        $discounts = [];
        foreach ($result->getLines() as $line) {
            $discounts[$line->getProductId()] = $line->getCategoryDiscountPercent();
        }
        $gift = GiftConditions::find()->one();

        return [
            'products' => array_map(static fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->getPrice(),
                'legal_entity_id' => $product->getLegalEntityId(),
                'category_ids' => $product->getCategoryIds(),
                'category_discount_percent' => $discounts[$product->id],
            ], array_values($products)),
            'categories' => array_map(static fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'parent_id' => $category->getParentId(),
                'is_visible' => $category->isVisible(),
                'promotions' => array_map(static fn (CategoryPromotion $promotion): array => [
                    'id' => $promotion->id,
                    'percent' => $promotion->getPercent(),
                    'start_date' => $promotion->getStartDate(),
                    'end_date' => $promotion->getEndDate(),
                    'period_status' => match (true) {
                        $date < $promotion->getStartDate() => 'upcoming',
                        $date > $promotion->getEndDate() => 'ended',
                        default => 'active',
                    },
                ], $category->getPromotions()),
            ], array_values($categories)),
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
                'free_delivery_threshold' => $delivery->isExpress() ? null : $delivery->getFreeDeliveryThreshold(),
            ], DeliveryConditions::find()->orderBy('id')->all()),
            'gift' => $gift === null ? null : [
                'product_id' => $gift->getProductId(),
                'threshold' => $gift->getThreshold(),
            ],
        ];
    }
}
