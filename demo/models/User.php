<?php

declare(strict_types=1);

namespace app\models;

use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

final class User extends ActiveRecord implements IdentityInterface
{
    public const STATUS_ACTIVE = 10;

    public static function tableName(): string
    {
        return '{{%user}}';
    }

    public function behaviors(): array
    {
        return [TimestampBehavior::class];
    }

    public static function findIdentity($id): ?self
    {
        return self::find()->andWhere(['id' => $id, 'status' => self::STATUS_ACTIVE])->one();
    }

    public static function findIdentityByAccessToken($token, $type = null): never
    {
        throw new NotSupportedException('Идентификация по токену в демо недоступна.');
    }

    public function getId(): int
    {
        return (int) $this->getAttribute('id');
    }

    public function getAuthKey(): string
    {
        return $this->getAttribute('auth_key');
    }

    public function validateAuthKey($authKey): bool
    {
        return $this->getAuthKey() === $authKey;
    }
}
