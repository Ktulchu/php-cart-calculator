<?php

declare(strict_types=1);

namespace app\modules\api\controllers;

use app\models\PromoCode;
use stdClass;
use Yii;
use yii\db\IntegrityException;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;
use yii\web\HttpException;

final class PromoCodeController extends Controller
{
    protected function verbs(): array
    {
        return ['create' => ['POST']];
    }

    public function actionCreate(): array|PromoCode
    {
        $request = Yii::$app->getRequest();
        $mediaType = explode(';', (string) $request->getContentType(), 2)[0];
        if ($mediaType !== 'application/json') {
            throw new HttpException(415, 'Используйте Content-Type: application/json.');
        }

        $body = $request->getBodyParams();
        if (!$body instanceof stdClass) {
            throw new BadRequestHttpException('Тело запроса должно быть JSON-объектом.');
        }

        $promo = new PromoCode();
        $promo->load(get_object_vars($body), '');
        try {
            if (!$promo->save()) {
                return $promo;
            }
        } catch (IntegrityException $exception) {
            if (!PromoCode::find()->where(['code' => $promo->getCode()])->exists()) {
                throw $exception;
            }
            $promo->addError('code', 'Такой промокод уже существует.');
            return $promo;
        }

        Yii::$app->getResponse()->setStatusCode(201);
        return ['code' => $promo->getCode()];
    }
}
