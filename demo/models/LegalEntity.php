<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

final class LegalEntity extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%legal_entity}}';
    }
}
