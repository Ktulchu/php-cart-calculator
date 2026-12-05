<?php

declare(strict_types=1);

use app\models\User;
use app\modules\api\Module;

return [
    'id' => 'cart-calculator-demo',
    'basePath' => dirname(__DIR__),
    'modules' => [
        'api' => Module::class,
    ],
    'components' => [
        'db' => require __DIR__ . '/db.php',
        'user' => [
            'identityClass' => User::class,
        ],
    ],
];
