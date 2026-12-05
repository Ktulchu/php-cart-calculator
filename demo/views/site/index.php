<?php use yii\helpers\Html; ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Калькулятор корзины</title>
    <link rel="stylesheet" href="/css/cart.css">
    <script defer src="/vendor/vue-2.7.16.min.js"></script>
    <script defer src="/js/cart.js"></script>
</head>
<body>
    <header class="page-header shell">
        <h1>Калькулятор корзины</h1>
        <p>Добавьте товары, чтобы увидеть скидки, стоимость доставки и платежи продавцам.</p>
    </header>

    <main id="cart-app" class="shell layout" v-cloak>
        <div class="column">
            <section class="panel" aria-labelledby="catalog-title">
                <h2 id="catalog-title">Каталог</h2>
                <p v-if="catalogLoading" role="status">Загружаем каталог…</p>
                <div v-else-if="catalogError">
                    <p class="error" role="alert">{{ catalogError }}</p>
                    <button class="add" type="button" @click="loadCatalog">Повторить</button>
                </div>
                <p v-else-if="!products.length" class="muted">В каталоге пока нет товаров.</p>
                <ul v-else class="list">
                    <li v-for="product in products" :key="product.id" class="catalog-row">
                        <div>
                            <strong>{{ product.name }}</strong>
                            <span class="muted seller">{{ sellerName(product.legal_entity_id) }}</span>
                        </div>
                        <span class="price">{{ money(product.price) }}</span>
                        <button class="add" type="button" @click="addProduct(product.id)"
                                :aria-label="'Добавить: ' + product.name">Добавить</button>
                    </li>
                </ul>
            </section>

            <section class="panel" aria-labelledby="cart-title">
                <h2 id="cart-title">Корзина</h2>
                <p v-if="!items.length" class="muted">Корзина пуста. Добавьте товар из каталога.</p>
                <ul v-else class="list">
                    <li v-for="item in items" :key="item.product_id" class="cart-row">
                        <div class="cart-row-top">
                            <strong>{{ productName(item.product_id) }}</strong>
                            <div class="quantity-control">
                                <button type="button" class="quantity-step"
                                        :aria-label="'Уменьшить количество: ' + productName(item.product_id)"
                                        :disabled="!(quantityValue(item.quantity) > 1)"
                                        @click="changeQuantity(item, -1)">−</button>
                                <input class="quantity" type="text" inputmode="decimal"
                                       :value="item.quantity"
                                       :aria-label="'Количество: ' + productName(item.product_id)"
                                       :aria-invalid="quantityValue(item.quantity) === null ? 'true' : null"
                                       @input="setQuantity(item, $event.target.value)">
                                <button type="button" class="quantity-step"
                                        :aria-label="'Увеличить количество: ' + productName(item.product_id)"
                                        @click="changeQuantity(item, 1)">+</button>
                            </div>
                            <button class="remove" type="button" @click="removeProduct(item.product_id)"
                                    :aria-label="'Удалить: ' + productName(item.product_id)">Удалить</button>
                        </div>
                        <div v-if="lines[item.product_id]" class="line-amounts">
                            <div>
                                <span>Исходная стоимость</span>
                                <span>{{ money(lines[item.product_id].original_total) }}</span>
                            </div>
                            <div v-for="discount in lineDiscounts" :key="discount.field"
                                 v-if="lines[item.product_id][discount.field] > 0">
                                <span>{{ discount.label }}</span>
                                <span>−{{ money(lines[item.product_id][discount.field]) }}</span>
                            </div>
                            <div class="line-total">
                                <span>Итого за позицию</span>
                                <strong>{{ money(lines[item.product_id].total_after_discounts) }}</strong>
                            </div>
                        </div>
                    </li>
                    <li v-for="(gift, index) in gifts" :key="'gift-' + index" class="cart-row gift-row">
                        <div>
                            <strong>{{ productName(gift.product_id) }}</strong>
                            <span class="gift-label">Подарок</span>
                            <span class="muted seller">Количество {{ gift.quantity }}</span>
                        </div>
                        <strong>{{ money(gift.total_after_discounts) }}</strong>
                    </li>
                </ul>
            </section>
        </div>

        <div class="column">
            <section class="panel" aria-labelledby="conditions-title">
                <h2 id="conditions-title">Условия заказа</h2>
                <div class="controls">
                    <label class="field" for="buyer">Покупатель
                        <select id="buyer" v-model="userId" :disabled="!catalogReady" @change="queueCalculation">
                            <option :value="null">Гость</option>
                            <option v-for="user in users" :key="user.id" :value="user.id">
                                {{ buyerName(user) }}
                            </option>
                        </select>
                        <small class="muted">Персональная скидка {{ personalDiscount }}%</small>
                    </label>
                    <label class="field" for="promo">Промокод
                        <input id="promo" v-model="promoCode" type="text" autocomplete="off" spellcheck="false"
                               placeholder="Например, SALE10" :disabled="!catalogReady"
                               aria-describedby="promo-hint" @input="queueCalculation">
                        <small id="promo-hint" class="muted">Демо-коды: SALE10, BONUS15, VIP20, OLD10</small>
                    </label>
                    <p v-if="promoMessage" id="promo-message" class="notice"
                       :class="{ accepted: result.promo_code_applied }" role="status">{{ promoMessage }}</p>
                    <fieldset v-if="deliveryTypes.length">
                        <legend>Доставка</legend>
                        <div class="delivery-options">
                            <label v-for="type in deliveryTypes" :key="type.code" class="delivery-option">
                                <input v-model="deliveryType" type="radio" name="delivery" :value="type.code"
                                       @change="queueCalculation">
                                <span>{{ type.is_express ? 'Экспресс' : 'Обычная' }}</span>
                            </label>
                        </div>
                    </fieldset>
                </div>
            </section>

            <section class="panel summary" aria-labelledby="summary-title" :aria-busy="calculating">
                <div class="summary-heading">
                    <h2 id="summary-title">Расчёт заказа</h2>
                    <span v-if="calculating" class="summary-status" role="status">Пересчитываем…</span>
                </div>
                <div v-if="calculationError" class="summary-error" role="alert">
                    <p>{{ calculationError }}</p>
                    <button v-if="!hasInvalidQuantity" class="retry" type="button" @click="queueCalculation">
                        Повторить расчёт
                    </button>
                </div>
                <dl class="summary-amounts">
                    <div v-for="row in summaryRows" :key="row.field" :class="{ savings: row.field === 'total_discount_amount' }">
                        <dt>{{ row.label }}</dt>
                        <dd :data-amount="row.field">{{ displayAmount(row.field, row.discount) }}</dd>
                    </div>
                    <div class="order-total">
                        <dt>Итог заказа</dt>
                        <dd data-amount="order_total">{{ displayAmount('order_total') }}</dd>
                    </div>
                </dl>
                <div v-if="result && result.payments.length" class="payments">
                    <h3>Платежи продавцам</h3>
                    <ul class="list">
                        <li v-for="payment in result.payments" :key="payment.legal_entity_id">
                            <span>{{ sellerName(payment.legal_entity_id) }}</span>
                            <strong>{{ money(payment.amount) }}</strong>
                        </li>
                    </ul>
                </div>
            </section>
        </div>
    </main>
    <noscript><p class="shell">Для расчёта корзины включите JavaScript в браузере.</p></noscript>
    <footer class="shell page-footer">
        <span id="calculator-status"><code>ktulchu/php-cart-calculator</code> подключён</span>
        <span>Yii2 <?= Html::encode($yiiVersion) ?> · SQLite <?= Html::encode($sqliteVersion) ?></span>
    </footer>
</body>
</html>
