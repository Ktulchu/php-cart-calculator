<?php

declare(strict_types=1);

namespace app\modules\api;

use yii\web\Response;

final class Module extends \yii\base\Module
{
    public function beforeAction($action): bool
    {
        $action->controller->getBehavior('contentNegotiator')->formats = [
            'application/json' => Response::FORMAT_JSON,
        ];

        return parent::beforeAction($action);
    }
}
