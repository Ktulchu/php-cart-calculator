<?php

declare(strict_types=1);

use app\models\User;
use app\modules\api\Module;
use yii\web\JsonParser;

return [
    'id' => 'cart-calculator-demo',
    'basePath' => dirname(__DIR__),
    'modules' => [
        'api' => Module::class,
    ],
    'components' => [
        'db' => require __DIR__ . '/db.php',
        'request' => [
            'parsers' => [
                'application/json' => ['class' => JsonParser::class, 'asArray' => false],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'api/catalog' => 'api/catalog/index',
                'api/cart/calculate' => 'api/cart/calculate',
                'api/promo-code/create' => 'api/promo-code/create',
            ],
        ],
        'user' => [
            'identityClass' => User::class,
        ],
    ],
];
