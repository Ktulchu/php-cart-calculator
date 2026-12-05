<?php use yii\helpers\Html; ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Демонстрационное приложение калькулятора</title>
</head>
<body>
    <main>
        <h1>Демонстрационное приложение калькулятора</h1>
        <dl>
            <dt>Yii2</dt>
            <dd><?= Html::encode($yiiVersion) ?></dd>
            <dt>SQLite</dt>
            <dd><?= Html::encode($sqliteVersion) ?></dd>
            <dt>Локальный Composer-пакет</dt>
            <dd id="calculator-status"><code>ktulchu/php-cart-calculator</code> подключён</dd>
        </dl>
    </main>
</body>
</html>
