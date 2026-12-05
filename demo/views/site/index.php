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
        <section v-if="giftConditions || deliveryTypes.length" class="cart-benefits" aria-label="Условия подарка и доставки">
            <div v-if="giftConditions" class="cart-benefit">
                <svg class="benefit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 10h16v10H4zM3 6h18v4H3zM12 6v14"/>
                    <path d="M12 6H8.5a2 2 0 1 1 1.8-2.9L12 6Zm0 0h3.5a2 2 0 1 0-1.8-2.9L12 6Z"/>
                </svg>
                <p><strong>Подарок «{{ productName(giftConditions.product_id) }}»</strong>
                    при заказе от <strong>{{ money(giftConditions.threshold) }}</strong>.</p>
            </div>
            <div v-if="deliveryTypes.length" class="cart-benefit">
                <svg class="benefit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/>
                    <circle cx="7" cy="18" r="2" fill="var(--benefits-background)"/>
                    <circle cx="18" cy="18" r="2" fill="var(--benefits-background)"/>
                </svg>
                <div>
                    <p v-for="type in deliveryTypes" :key="type.code">
                        <template v-if="type.is_express">Экспресс-доставка <strong>{{ money(type.price) }}</strong>.</template>
                        <template v-else>Бесплатная обычная доставка от
                            <strong>{{ money(type.free_delivery_threshold) }}</strong>.</template>
                    </p>
                </div>
            </div>
            <p class="benefits-note">Пороги проверяются по стоимости товаров после применения всех скидок и промокода, без учёта доставки.</p>
        </section>

        <div class="column">
            <section class="panel" aria-labelledby="catalog-title">
                <h2 id="catalog-title">Каталог</h2>
                <p class="catalog-note muted">При наличии нескольких действующих категорийных акций применяется максимальная скидка. Скидки не суммируются.</p>
                <button class="add catalog-help" type="button" aria-haspopup="dialog"
                        @click="$refs.helpDialog.showModal()">Как проверить калькулятор</button>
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
                        <div class="catalog-discounts">
                            <p class="applied-category" :class="{ 'has-discount': product.category_discount_percent > 0 }">
                                Применяемая категорийная скидка <strong>{{ percent(product.category_discount_percent) }}</strong>
                            </p>
                            <ul v-if="productCategories[product.id].length" class="list category-list" aria-label="Категории и акции">
                                <li v-for="{ category, isParent } in productCategories[product.id]" :key="category.id">
                                    <div class="category-name" :class="{ 'category-hidden': !category.is_visible }">
                                        <strong>{{ category.name }}</strong>
                                        <span v-if="isParent" class="muted category-info">Родительская категория</span>
                                        <span v-if="!category.is_visible" class="category-info hidden-label">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6ZM3 3l18 18"/>
                                                <circle cx="12" cy="12" r="2.5"/>
                                            </svg>
                                            Скрытая категория
                                        </span>
                                    </div>
                                    <div v-for="promotion in category.promotions" :key="promotion.id" class="category-promotion"
                                         :class="'promotion-' + (category.is_visible ? promotion.period_status : 'disabled')">
                                        <strong class="promotion-percent">{{ percent(promotion.percent) }}</strong>
                                        <span class="promotion-status">{{ promotionLabels[category.is_visible ? promotion.period_status : 'disabled'] }}</span>
                                        <span class="promotion-period">
                                            <time :datetime="promotion.start_date">{{ date(promotion.start_date) }}</time> —
                                            <time :datetime="promotion.end_date">{{ date(promotion.end_date) }}</time>
                                        </span>
                                    </div>
                                </li>
                            </ul>
                        </div>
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
                    <div class="field">
                        <label for="promo">Промокод</label>
                        <div class="promo-field-line">
                            <input id="promo" v-model="promoCode" type="text" autocomplete="off" spellcheck="false"
                                   placeholder="Например, SALE10" :disabled="!catalogReady"
                                   aria-describedby="promo-hint" @input="queueCalculation">
                            <button class="add" type="button" :disabled="!catalogReady" aria-haspopup="dialog"
                                    @click="openPromoDialog">Создать промокод</button>
                        </div>
                        <small id="promo-hint" class="muted">Демо-коды: SALE10, BONUS15, VIP20, OLD10</small>
                    </div>
                    <p v-if="promoMessage" id="promo-message" class="notice"
                       :class="{ accepted: result.promo_code_applied }" role="status">{{ promoMessage }}</p>
                    <fieldset v-if="deliveryTypes.length">
                        <legend>Доставка</legend>
                        <div class="delivery-options">
                            <label v-for="type in deliveryTypes" :key="type.code" class="delivery-option">
                                <input v-model="deliveryType" type="radio" name="delivery" :value="type.code"
                                       @change="queueCalculation">
                                <span>
                                    {{ type.is_express ? 'Экспресс' : 'Обычная' }}
                                    <small class="muted">{{ money(type.price) }}</small>
                                </span>
                            </label>
                        </div>
                    </fieldset>
                    <div v-if="standardDelivery || giftConditions" class="order-conditions">
                        <p v-if="standardDelivery">Обычная доставка бесплатна от
                            <strong>{{ money(standardDelivery.free_delivery_threshold) }}</strong>.</p>
                        <p v-if="giftConditions">Подарок <strong>«{{ productName(giftConditions.product_id) }}»</strong>
                            от <strong>{{ money(giftConditions.threshold) }}</strong>.</p>
                        <p class="muted">Пороги проверяются по стоимости товаров после всех скидок.</p>
                    </div>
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

        <dialog ref="helpDialog" class="modal help-modal" aria-labelledby="help-title">
            <header class="modal-heading">
                <h2 id="help-title">Как проверить калькулятор</h2>
                <form method="dialog"><button class="add" type="submit" autofocus>Закрыть</button></form>
            </header>
            <p class="muted modal-intro">Перед каждым сценарием очистите корзину и поле промокода, выберите гостя и обычную доставку, если в шаге не указано иначе.</p>
            <ol class="help-scenarios">
                <li><strong>Наследование.</strong> Добавьте одну позицию кофе в зёрнах.
                    Скидка родительской категории «Напитки» составит 10% (160 ₽).</li>
                <li><strong>Максимальная скидка.</strong> Добавьте один чёрный чай.
                    Из 12,5% категории «Чай» и 10% категории «Напитки» применяется 12,5% (80 ₽).</li>
                <li><strong>Скрытая категория.</strong> Найдите у чёрного чая «Скрытую подборку».
                    Её 40% перечёркнуты, в расчёте остаются 12,5%.</li>
                <li><strong>Завершённая акция.</strong> Найдите у кофе акцию «Кофе» на 20%.
                    Она завершилась 31.12.2019. В расчёте остаются 10% от «Напитков».</li>
                <li><strong>Персональная скидка.</strong> Добавьте один чёрный чай и по очереди выберите
                    гостя, обычного, постоянного и VIP-покупателя. Скидка составит 0, 28, 56 и 84 ₽ соответственно.</li>
                <li><strong>Промокоды.</strong> Добавьте один чёрный чай и введите SALE10 — скидка 56 ₽.
                    Замените код на BONUS15 — появится сообщение о минимальной сумме, на OLD10 — о завершённом периоде.
                    Верните BONUS15 и замените чай двумя заварочными чайниками — код применится при исходной стоимости 5 200 ₽.</li>
                <li><strong>Подарок.</strong> Добавьте три заварочных чайника.
                    После скидок товары стоят 6 630 ₽. «Чайный пробник» появится отдельной строкой за 0 ₽.</li>
                <li><strong>Обычная доставка.</strong> Выберите обычную доставку. С двумя заварочными чайниками она стоит 350 ₽,
                    с тремя — 0 ₽.</li>
                <li><strong>Экспресс-доставка.</strong> Добавьте три заварочных чайника и выберите экспресс.
                    Доставка стоит 690 ₽, итог заказа — 7 320 ₽.</li>
                <li><strong>Платежи продавцам.</strong> Добавьте два чёрных чая и один заварочный чайник.
                    Выберите обычного покупателя и введите SALE10. Из 3 197,15 ₽
                    ООО «Чай и кофе» получит 1 307,60 ₽, ООО «Посуда» — 1 889,55 ₽.</li>
            </ol>
        </dialog>

        <dialog ref="promoDialog" class="modal promo-modal" aria-labelledby="create-promo-title"
                @cancel="preventPromoCancel">
            <header class="modal-heading">
                <h2 id="create-promo-title">Создать промокод</h2>
            </header>
            <p class="muted modal-intro">Для локального демо. Обе даты включительно по Москве. Можно указать уже завершившийся период.</p>
            <form class="controls" @submit.prevent="createPromoCode">
                <fieldset class="promo-form" :disabled="savingPromo">
                    <label class="field" for="new-promo-code">Уникальный код
                        <input id="new-promo-code" v-model.trim="promoDraft.code" required autocomplete="off" autofocus>
                    </label>
                    <label class="field" for="new-promo-percent">Скидка, %
                        <input id="new-promo-percent" v-model.number="promoDraft.percent"
                               type="number" min="0" max="100" step="any" required>
                    </label>
                    <div class="promo-dates">
                        <label class="field" for="new-promo-start">Дата начала
                            <input id="new-promo-start" v-model="promoDraft.start_date" type="date" required>
                        </label>
                        <label class="field" for="new-promo-end">Дата окончания
                            <input id="new-promo-end" v-model="promoDraft.end_date" type="date" required>
                        </label>
                    </div>
                    <label class="field" for="new-promo-minimum">Минимальная сумма, ₽
                        <input id="new-promo-minimum" v-model.number="promoDraft.minimum_amount"
                               type="number" min="0" step="any" placeholder="Без ограничения">
                    </label>
                    <label class="field" for="new-promo-base">Минимальная сумма рассчитывается по
                        <select id="new-promo-base" v-model="promoDraft.uses_original_total">
                            <option :value="true">Начальной стоимости корзины.</option>
                            <option :value="false">Стоимости корзины после применения всех предыдущих скидок.</option>
                        </select>
                        <small class="muted">Минимальная сумма проверяется до применения создаваемого промокода</small>
                    </label>
                </fieldset>
                <p v-if="promoFormError" class="error" role="alert">{{ promoFormError }}</p>
                <div class="modal-actions">
                    <button class="add" type="button" :disabled="savingPromo"
                            @click="$refs.promoDialog.close()">Отмена</button>
                    <button class="add primary" type="submit" :disabled="savingPromo">
                        {{ savingPromo ? 'Сохраняем…' : 'Сохранить промокод' }}
                    </button>
                </div>
            </form>
        </dialog>
    </main>
    <noscript><p class="shell">Для расчёта корзины включите JavaScript в браузере.</p></noscript>
    <footer class="shell page-footer">
        <span id="calculator-status"><code>ktulchu/php-cart-calculator</code> подключён</span>
        <span>Yii2 <?= Html::encode($yiiVersion) ?> · SQLite <?= Html::encode($sqliteVersion) ?></span>
    </footer>
</body>
</html>
