<?php

declare(strict_types=1);

use yii\db\Connection;

return [
    'id' => 'cart-calculator-demo',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'demo\controllers',
    'components' => [
        'db' => [
            'class' => Connection::class,
            'dsn' => 'sqlite:@runtime/demo.sqlite',
        ],
    ],
];
