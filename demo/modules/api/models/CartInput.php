<?php

declare(strict_types=1);

namespace app\modules\api\models;

use stdClass;
use yii\base\Model;

final class CartInput extends Model
{
    public mixed $items = null;
    public mixed $user_id = null;
    public mixed $promo_code = null;
    public mixed $delivery_type = null;

    public function rules(): array
    {
        return [
            ['items', 'validateItems', 'skipOnEmpty' => false],
            ['user_id', 'validateUserId', 'skipOnEmpty' => false],
            [
                ['promo_code', 'delivery_type'], 'string', 'min' => 1, 'skipOnEmpty' => false,
                'when' => static fn (self $model, string $attribute): bool => $model->$attribute !== null,
                'message' => 'Укажите строку.',
                'tooShort' => 'Укажите непустую строку.',
            ],
        ];
    }

    public function validateItems(): void
    {
        if (!is_array($this->items) || !array_is_list($this->items)) {
            $this->addError('items', 'Укажите массив товарных позиций.');
            return;
        }

        foreach ($this->items as $index => $item) {
            if (!$item instanceof stdClass) {
                $this->addError("items[$index]", 'Товарная позиция должна быть JSON-объектом.');
                continue;
            }

            $id = $item->product_id ?? null;
            if (!is_int($id) || $id <= 0) {
                $this->addError("items[$index].product_id", 'Укажите положительный целочисленный идентификатор товара.');
            }

            $quantity = $item->quantity ?? null;
            if ((!is_int($quantity) && !is_float($quantity)) || !is_finite($quantity) || $quantity <= 0) {
                $this->addError("items[$index].quantity", 'Количество должно быть конечным положительным числом.');
            }
        }
    }

    public function validateUserId(): void
    {
        if ($this->user_id !== null && (!is_int($this->user_id) || $this->user_id <= 0)) {
            $this->addError('user_id', 'Укажите положительный целочисленный идентификатор пользователя или null.');
        }
    }
}
