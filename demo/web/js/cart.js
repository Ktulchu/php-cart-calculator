const rubles = new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB' });
const percentages = new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 20 });
const promotionLabels = {
    active: 'Акция действует',
    ended: 'Акция завершена',
    upcoming: 'Акция ещё не началась',
    disabled: 'Акция отключена'
};
const buyerNames = { regular: 'Обычный', loyal: 'Постоянный', vip: 'VIP' };
const rejectionMessages = {
    unknown_code: 'Промокод не найден.',
    code_mismatch: 'Промокод не совпадает с кодом акции.',
    outside_period: 'Промокод сейчас не действует.',
    minimum_not_met: 'Стоимость товаров ниже минимальной суммы для промокода.'
};
const lineDiscounts = [
    { field: 'category_discount_amount', label: 'Категорийная скидка' },
    { field: 'personal_discount_amount', label: 'Персональная скидка' },
    { field: 'promo_code_discount_amount', label: 'Скидка по промокоду' }
];
let calculationTimer;
let calculationRequest;
let calculationRevision = 0;

async function requestJson(url, options, fallbackMessage) {
    const response = await fetch(url, options);
    if (!response.ok) {
        if (response.status < 500 && response.headers.get('content-type')?.includes('application/json')) {
            const error = await response.json();
            throw new Error((Array.isArray(error) ? error[0]?.message : error.message) || fallbackMessage);
        }
        throw new Error(fallbackMessage);
    }
    return response.json();
}

new Vue({
    el: '#cart-app',
    data: {
        products: [],
        categories: [],
        sellers: [],
        users: [],
        deliveryTypes: [],
        giftConditions: null,
        items: [],
        userId: null,
        promoCode: '',
        promoDraft: {},
        promoFormError: '',
        savingPromo: false,
        deliveryType: null,
        catalogLoading: true,
        catalogError: '',
        catalogReady: false,
        calculating: false,
        calculationError: '',
        result: null,
        lineDiscounts,
        promotionLabels,
        summaryRows: [
            { field: 'original_total', label: 'Исходная стоимость' },
            { field: 'category_discount_amount', label: 'Категорийные скидки', discount: true },
            ...lineDiscounts.slice(1).map(discount => ({ ...discount, discount: true })),
            { field: 'total_discount_amount', label: 'Общая экономия', discount: true },
            { field: 'total_after_discounts', label: 'Товары после скидок' },
            { field: 'delivery_amount', label: 'Доставка' }
        ]
    },
    computed: {
        standardDelivery() {
            return this.deliveryTypes.find(type => !type.is_express);
        },
        productCategories() {
            const categories = new Map(this.categories.map(category => [category.id, category]));
            return Object.fromEntries(this.products.map(product => {
                const directIds = new Set(product.category_ids);
                const relatedIds = new Set(directIds);
                for (const id of relatedIds) {
                    const parentId = categories.get(id)?.parent_id;
                    if (parentId != null) {
                        relatedIds.add(parentId);
                    }
                }
                const related = [...relatedIds].map(id => ({
                    category: categories.get(id),
                    isParent: !directIds.has(id)
                }));
                return [product.id, related];
            }));
        },
        personalDiscount() {
            return this.users.find(user => user.id === this.userId)?.discount_percent ?? 0;
        },
        hasInvalidQuantity() {
            return this.items.some(item => this.quantityValue(item.quantity) === null);
        },
        lines() {
            const purchasedLines = this.result?.items.filter(line => !line.is_gift) ?? [];
            return Object.fromEntries(purchasedLines.map(line => [line.product_id, line]));
        },
        gifts() {
            return this.result?.items.filter(line => line.is_gift) ?? [];
        },
        promoMessage() {
            if (!this.result || !this.promoCode.trim()) {
                return '';
            }
            if (this.result.promo_code_applied) {
                return 'Промокод применён.';
            }
            return rejectionMessages[this.result.promo_code_rejection_reason] || 'Промокод не применён.';
        }
    },
    mounted() {
        this.loadCatalog();
    },
    methods: {
        async loadCatalog() {
            this.catalogLoading = true;
            this.catalogError = '';
            const fallback = 'Не удалось загрузить каталог. Попробуйте ещё раз.';
            try {
                const catalog = await requestJson('/api/catalog', {}, fallback);
                this.products = catalog.products;
                this.categories = catalog.categories;
                this.sellers = catalog.legal_entities;
                this.users = catalog.users;
                this.deliveryTypes = catalog.delivery_types;
                this.giftConditions = catalog.gift;
                this.deliveryType = this.standardDelivery?.code ?? this.deliveryTypes[0]?.code ?? null;
                this.catalogReady = true;
                this.queueCalculation();
            } catch {
                this.catalogError = fallback;
            } finally {
                this.catalogLoading = false;
            }
        },
        openPromoDialog() {
            this.promoDraft = {
                code: '',
                percent: '',
                start_date: '',
                end_date: '',
                minimum_amount: '',
                uses_original_total: true
            };
            this.promoFormError = '';
            this.$refs.promoDialog.showModal();
        },
        preventPromoCancel(event) {
            if (this.savingPromo) {
                event.preventDefault();
            }
        },
        async createPromoCode() {
            if (this.savingPromo) {
                return;
            }
            this.savingPromo = true;
            this.promoFormError = '';
            const fallback = 'Не удалось создать промокод. Попробуйте ещё раз.';
            try {
                const { code } = await requestJson('/api/promo-code/create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        ...this.promoDraft,
                        minimum_amount: this.promoDraft.minimum_amount === '' ? null : this.promoDraft.minimum_amount
                    })
                }, fallback);
                this.promoCode = code;
                this.$refs.promoDialog.close();
                this.queueCalculation();
            } catch (error) {
                this.promoFormError = error instanceof TypeError ? fallback : error.message;
            } finally {
                this.savingPromo = false;
            }
        },
        money(amount) {
            return rubles.format(amount);
        },
        percent(value) {
            return percentages.format(value) + '\u00a0%';
        },
        date(value) {
            return value.split('-').reverse().join('.');
        },
        displayAmount(field, discount = false) {
            if (!this.result) {
                return '—';
            }
            const amount = this.result[field];
            return (discount && amount > 0 ? '−' : '') + this.money(amount);
        },
        productName(id) {
            return this.products.find(product => product.id === id)?.name ?? `Товар №${id}`;
        },
        sellerName(id) {
            return this.sellers.find(seller => seller.id === id)?.name ?? `Продавец №${id}`;
        },
        buyerName(user) {
            return buyerNames[user.username] ?? user.username;
        },
        quantityValue(input) {
            const normalized = String(input).trim().replace(',', '.');
            const quantity = Number(normalized);
            return /^(?:\d+(?:\.\d*)?|\.\d+)(?:e[+-]?\d+)?$/i.test(normalized) && Number.isFinite(quantity) && quantity > 0
                ? quantity
                : null;
        },
        addProduct(id) {
            const item = this.items.find(line => line.product_id === id);
            if (item) {
                this.changeQuantity(item, 1);
                return;
            }
            this.items.push({ product_id: id, quantity: '1' });
            this.queueCalculation();
        },
        removeProduct(id) {
            this.items = this.items.filter(item => item.product_id !== id);
            this.queueCalculation();
        },
        changeQuantity(item, step) {
            const quantity = (this.quantityValue(item.quantity) ?? 0) + step;
            this.setQuantity(item, String(quantity));
        },
        setQuantity(item, quantity) {
            item.quantity = quantity;
            this.queueCalculation();
        },
        queueCalculation() {
            const revision = ++calculationRevision;
            clearTimeout(calculationTimer);
            calculationRequest?.abort();
            this.calculationError = '';
            this.result = null;
            this.calculating = false;
            if (this.hasInvalidQuantity) {
                this.calculationError = 'Укажите положительное количество для каждого товара.';
                return;
            }
            this.calculating = true;
            calculationTimer = setTimeout(() => this.calculate(revision), 180);
        },
        async calculate(revision) {
            calculationRequest = new AbortController();
            const fallback = 'Не удалось рассчитать корзину. Попробуйте ещё раз.';
            try {
                const result = await requestJson('/api/cart/calculate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    signal: calculationRequest.signal,
                    body: JSON.stringify({
                        items: this.items.map(item => ({
                            product_id: item.product_id,
                            quantity: this.quantityValue(item.quantity)
                        })),
                        user_id: this.userId,
                        promo_code: this.promoCode.trim() || null,
                        delivery_type: this.deliveryType
                    })
                }, fallback);
                if (revision === calculationRevision) {
                    this.result = result;
                }
            } catch (error) {
                if (revision === calculationRevision) {
                    this.calculationError = error instanceof TypeError ? fallback : error.message;
                }
            } finally {
                if (revision === calculationRevision) {
                    this.calculating = false;
                    calculationRequest = null;
                }
            }
        }
    }
});
