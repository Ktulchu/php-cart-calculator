<?php

declare(strict_types=1);

namespace app\modules\api\controllers;

use app\models\Category;
use app\models\DeliveryConditions;
use app\models\GiftConditions;
use app\models\Product;
use app\models\PromoCode;
use app\models\User;
use app\modules\api\models\CartInput;
use DateTimeImmutable;
use Ktulchu\CartCalculator\CartCalculator;
use Ktulchu\CartCalculator\CartPosition;
use Ktulchu\CartCalculator\CartRequest;
use Ktulchu\CartCalculator\Contracts\CartLineInterface;
use Ktulchu\CartCalculator\Contracts\CartResultInterface;
use OverflowException;
use stdClass;
use Yii;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;
use yii\web\HttpException;

final class CartController extends Controller
{
    protected function verbs(): array
    {
        return ['calculate' => ['POST']];
    }

    public function actionCalculate(): array|CartInput
    {
        $httpRequest = Yii::$app->getRequest();
        $mediaType = explode(';', (string) $httpRequest->getContentType(), 2)[0];
        if ($mediaType !== 'application/json') {
            throw new HttpException(415, 'Используйте Content-Type: application/json.');
        }

        $body = $httpRequest->getBodyParams();
        if (!$body instanceof stdClass) {
            throw new BadRequestHttpException('Тело запроса должно быть JSON-объектом.');
        }

        $input = new CartInput();
        $input->load(get_object_vars($body), '');
        if (!$input->validate()) {
            return $input;
        }

        $request = $this->prepareRequest($input);
        if ($request === null) {
            return $input;
        }

        try {
            $result = (new CartCalculator())->calculate($request);
        } catch (OverflowException) {
            $input->addError('items', 'Стоимость корзины выходит за допустимые пределы.');
            return $input;
        }

        return $this->serializeResult($result);
    }

    private function prepareRequest(CartInput $input): ?CartRequest
    {
        $productIds = array_column($input->items, 'product_id');
        $gift = GiftConditions::find()->one();
        $lookupIds = $gift === null ? $productIds : [...$productIds, $gift->getProductId()];
        $products = Product::find()->where(['id' => $lookupIds])->with('categories')->indexBy('id')->all();
        foreach ($productIds as $index => $productId) {
            if (!isset($products[$productId])) {
                $input->addError("items[$index].product_id", "Товар с идентификатором $productId не найден.");
            }
        }

        $user = $input->user_id === null ? null : User::findIdentity($input->user_id);
        if ($input->user_id !== null && $user === null) {
            $input->addError('user_id', 'Демонстрационный пользователь не найден.');
        }

        $delivery = $input->delivery_type === null
            ? null
            : DeliveryConditions::findOne(['code' => $input->delivery_type]);
        if ($input->delivery_type !== null && $delivery === null) {
            $input->addError('delivery_type', 'Вариант доставки не найден.');
        }
        if ($input->hasErrors()) {
            return null;
        }

        $positions = array_map(static fn (stdClass $item): CartPosition => new CartPosition(
            $item->product_id,
            (float) $item->quantity,
        ), $input->items);
        $promoCode = $input->promo_code === null ? null : PromoCode::findOne(['code' => $input->promo_code]);

        return new CartRequest(
            $positions,
            $products,
            categories: Category::find()->with('categoryPromotions')->indexBy('id')->all(),
            calculationTime: new DateTimeImmutable(),
            personalDiscountPercent: (float) ($user?->discount_percent ?? 0),
            requestedPromoCode: $input->promo_code,
            promoCode: $promoCode,
            deliveryConditions: $delivery,
            giftConditions: $gift,
        );
    }

    private function serializeResult(CartResultInterface $result): array
    {
        return [
            'items' => array_map(static fn (CartLineInterface $line): array => [
                'product_id' => $line->getProductId(),
                'quantity' => $line->getQuantity(),
                'original_total' => $line->getOriginalTotal(),
                'category_discount_percent' => $line->getCategoryDiscountPercent(),
                'category_discount_amount' => $line->getCategoryDiscountAmount(),
                'total_after_category_discount' => $line->getTotalAfterCategoryDiscount(),
                'personal_discount_amount' => $line->getPersonalDiscountAmount(),
                'total_after_personal_discount' => $line->getTotalAfterPersonalDiscount(),
                'promo_code_discount_amount' => $line->getPromoCodeDiscountAmount(),
                'total_after_discounts' => $line->getTotalAfterDiscounts(),
                'is_gift' => $line->isGift(),
            ], $result->getLines()),
            'original_total' => $result->getOriginalTotal(),
            'category_discount_amount' => $result->getCategoryDiscountAmount(),
            'total_after_category_discount' => $result->getTotalAfterCategoryDiscount(),
            'personal_discount_amount' => $result->getPersonalDiscountAmount(),
            'promo_code_discount_amount' => $result->getPromoCodeDiscountAmount(),
            'total_discount_amount' => $result->getTotalDiscountAmount(),
            'total_after_discounts' => $result->getTotalAfterDiscounts(),
            'promo_code_applied' => $result->isPromoCodeApplied(),
            'promo_code_rejection_reason' => $result->getPromoCodeRejectionReason(),
            'delivery_amount' => $result->getDeliveryAmount(),
            'order_total' => $result->getOrderTotal(),
            'payments' => $result->getPayments(),
        ];
    }
}
