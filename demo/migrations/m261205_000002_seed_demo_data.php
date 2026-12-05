<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261205_000002_seed_demo_data extends Migration
{
    public function safeUp(): void
    {
        $this->batchInsert('legal_entity', ['id', 'name'], [
            [1, 'ООО «Чай и кофе»'],
            [2, 'ООО «Посуда»'],
        ]);
        $this->batchInsert('product', ['id', 'name', 'price', 'legal_entity_id'], [
            [1, 'Чёрный чай', 640, 1],
            [2, 'Кофе в зёрнах', 1600, 1],
            [3, 'Заварочный чайник', 2600, 2],
            [4, 'Кружка', 890, 2],
            [5, 'Чайный пробник', 250, 1],
        ]);
        $this->batchInsert('category', ['id', 'name', 'parent_id', 'is_visible'], [
            [1, 'Напитки', null, 1],
            [2, 'Чай', 1, 1],
            [3, 'Кофе', 1, 1],
            [4, 'Посуда', null, 1],
            [5, 'Скрытая подборка', 1, 0],
        ]);
        $this->batchInsert('product_category', ['product_id', 'category_id'], [
            [1, 2], [1, 5], [2, 3], [3, 4], [4, 4], [5, 2],
        ]);
        $this->batchInsert('category_promotion', ['id', 'category_id', 'percent', 'start_date', 'end_date'], [
            [1, 1, 10.0, '2020-01-01', '2099-12-31'],
            [2, 2, 12.5, '2020-01-01', '2099-12-31'],
            [3, 3, 20.0, '2019-01-01', '2019-12-31'],
            [4, 4, 15.0, '2020-01-01', '2099-12-31'],
            [5, 5, 40.0, '2020-01-01', '2099-12-31'],
        ]);

        $security = Yii::$app->getSecurity();
        $timestamp = time();
        foreach ([[1, 'regular', 5], [2, 'loyal', 10], [3, 'vip', 15]] as [$id, $username, $percent]) {
            $this->insert('user', [
                'id' => $id,
                'username' => $username,
                'email' => $username . '@example.invalid',
                'auth_key' => $security->generateRandomString(32),
                'password_hash' => $security->generatePasswordHash($security->generateRandomString()),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
                'discount_percent' => $percent,
            ]);
        }

        $this->batchInsert('promo_code', [
            'id', 'code', 'percent', 'start_date', 'end_date', 'minimum_amount', 'uses_original_total',
        ], [
            [1, 'SALE10', 10.0, '2020-01-01', '2099-12-31', null, 1],
            [2, 'BONUS15', 15.0, '2020-01-01', '2099-12-31', 5000.0, 1],
            [3, 'VIP20', 20.0, '2020-01-01', '2099-12-31', 10000.0, 0],
            [4, 'OLD10', 10.0, '2019-01-01', '2019-12-31', null, 1],
        ]);

        $threshold = 5000.0;
        $this->batchInsert('delivery_conditions', [
            'id', 'code', 'is_express', 'price', 'free_delivery_threshold', 'legal_entity_id',
        ], [
            [1, 'standard', 0, 350.0, $threshold, 1],
            [2, 'express', 1, 690.0, $threshold, 2],
        ]);
        $this->insert('gift_conditions', ['id' => 1, 'product_id' => 5, 'threshold' => $threshold]);
    }

    public function safeDown(): void
    {
        foreach ([
            'gift_conditions' => [1],
            'delivery_conditions' => [1, 2],
            'promo_code' => [1, 2, 3, 4],
            'user' => [1, 2, 3],
            'category_promotion' => [1, 2, 3, 4, 5],
        ] as $table => $ids) {
            $this->delete($table, ['id' => $ids]);
        }
        $this->delete('product_category', [
            'or',
            ['product_id' => 1, 'category_id' => [2, 5]],
            ['product_id' => 2, 'category_id' => 3],
            ['product_id' => [3, 4], 'category_id' => 4],
            ['product_id' => 5, 'category_id' => 2],
        ]);
        $this->delete('category', ['id' => [1, 2, 3, 4, 5]]);
        $this->delete('product', ['id' => [1, 2, 3, 4, 5]]);
        $this->delete('legal_entity', ['id' => [1, 2]]);
    }
}
