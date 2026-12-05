<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261205_000001_create_demo_schema extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('legal_entity', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
        ]);
        $this->createTable('product', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'price' => "INTEGER NOT NULL CHECK (typeof(price) = 'integer' AND price > 0)",
            'legal_entity_id' => 'INTEGER NOT NULL REFERENCES legal_entity (id)',
        ]);
        $this->createIndex('idx_product_legal_entity', 'product', 'legal_entity_id');

        $this->createTable('category', [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'parent_id' => 'INTEGER REFERENCES category (id) CHECK (parent_id <> id)',
            'is_visible' => 'INTEGER NOT NULL DEFAULT 1 CHECK (is_visible IN (0, 1))',
        ]);
        $this->createIndex('idx_category_parent', 'category', 'parent_id');
        $this->createTable('product_category', [
            'product_id' => 'INTEGER NOT NULL REFERENCES product (id)',
            'category_id' => 'INTEGER NOT NULL REFERENCES category (id)',
            'PRIMARY KEY (product_id, category_id)',
        ]);
        $this->createIndex('idx_product_category_category', 'product_category', 'category_id');
        $this->createTable('category_promotion', [
            'id' => $this->primaryKey(),
            'category_id' => 'INTEGER NOT NULL REFERENCES category (id)',
            'percent' => 'REAL NOT NULL CHECK (percent BETWEEN 0 AND 100)',
            'start_date' => "TEXT NOT NULL CHECK (start_date IS date(start_date, '+0 days'))",
            'end_date' => "TEXT NOT NULL CHECK (end_date IS date(end_date, '+0 days') AND end_date >= start_date)",
        ]);
        $this->createIndex('idx_category_promotion_category', 'category_promotion', 'category_id');

        $this->createTable('user', [
            'id' => $this->primaryKey(),
            'username' => $this->string()->notNull()->unique(),
            'auth_key' => $this->string(32)->notNull(),
            'password_hash' => $this->string()->notNull(),
            'password_reset_token' => $this->string()->unique(),
            'verification_token' => $this->string(),
            'email' => $this->string()->notNull()->unique(),
            'status' => 'SMALLINT NOT NULL DEFAULT 10 CHECK (status IN (0, 9, 10))',
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'discount_percent' => 'REAL NOT NULL DEFAULT 5 CHECK (discount_percent BETWEEN 0 AND 100)',
        ]);

        $this->createTable('promo_code', [
            'id' => $this->primaryKey(),
            'code' => 'TEXT NOT NULL COLLATE NOCASE UNIQUE',
            'percent' => 'REAL NOT NULL CHECK (percent BETWEEN 0 AND 100)',
            'start_date' => "TEXT NOT NULL CHECK (start_date IS date(start_date, '+0 days'))",
            'end_date' => "TEXT NOT NULL CHECK (end_date IS date(end_date, '+0 days') AND end_date >= start_date)",
            'minimum_amount' => "REAL CHECK (typeof(minimum_amount) = 'real' AND minimum_amount >= 0 OR minimum_amount IS NULL)",
            'uses_original_total' => 'INTEGER NOT NULL CHECK (uses_original_total IN (0, 1))',
        ]);
        $this->createTable('delivery_conditions', [
            'id' => $this->primaryKey(),
            'code' => $this->string()->notNull()->unique(),
            'is_express' => 'INTEGER NOT NULL CHECK (is_express IN (0, 1))',
            'price' => "REAL NOT NULL CHECK (typeof(price) = 'real' AND price >= 0 AND (is_express = 0 OR price > 0))",
            'free_delivery_threshold' => "REAL NOT NULL CHECK (typeof(free_delivery_threshold) = 'real' AND free_delivery_threshold >= 0)",
            'legal_entity_id' => 'INTEGER NOT NULL REFERENCES legal_entity (id)',
        ]);
        $this->createIndex('idx_delivery_legal_entity', 'delivery_conditions', 'legal_entity_id');
        $this->createTable('gift_conditions', [
            'id' => $this->primaryKey(),
            'product_id' => 'INTEGER NOT NULL REFERENCES product (id)',
            'threshold' => "REAL NOT NULL CHECK (typeof(threshold) = 'real' AND threshold >= 0)",
        ]);
        $this->createIndex('idx_gift_product', 'gift_conditions', 'product_id');
    }

    public function safeDown(): void
    {
        foreach ([
            'gift_conditions', 'delivery_conditions', 'promo_code', 'user', 'category_promotion',
            'product_category', 'category', 'product', 'legal_entity',
        ] as $table) {
            $this->dropTable($table);
        }
    }
}
