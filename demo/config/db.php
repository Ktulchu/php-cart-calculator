<?php

declare(strict_types=1);

use yii\base\Event;
use yii\db\Connection;

return [
    'class' => Connection::class,
    'dsn' => 'sqlite:@runtime/demo.sqlite',
    'on ' . Connection::EVENT_AFTER_OPEN => static function (Event $event): void {
        $event->sender->pdo->exec('PRAGMA foreign_keys = ON');
    },
];
