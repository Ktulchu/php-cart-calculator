<?php

declare(strict_types=1);

namespace demo\controllers;

use Ktulchu\CartCalculator\CartCalculator;
use Ktulchu\CartCalculator\Contracts\CartCalculatorInterface;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ServiceUnavailableHttpException;

final class SiteController extends Controller
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['index' => ['GET', 'HEAD']],
            ],
        ];
    }

    public function actionIndex(): string
    {
        if (!is_a(CartCalculator::class, CartCalculatorInterface::class, true)) {
            throw new ServiceUnavailableHttpException('Cart calculator package is unavailable.');
        }

        return $this->renderPartial('index', [
            'yiiVersion' => Yii::getVersion(),
            'sqliteVersion' => Yii::$app->db->createCommand('SELECT sqlite_version()')->queryScalar(),
        ]);
    }
}
