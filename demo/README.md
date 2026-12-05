# Демонстрационное приложение

Минимальное приложение Yii2 для ветки `stage`. Главная страница проверяет загрузку локального пакета и подключение к SQLite. Модуль `api` предоставляет каталог и расчёт корзины в JSON.

## Запуск

Из корня репозитория выполните одну команду.

```sh
docker compose -f demo/compose.yaml up --build
```

Перед запуском веб-сервера контейнер выполняет `php yii migrate --interactive=0`. При первом запуске миграции создают таблицы и заполняют их демонстрационными данными. Yii2 записывает применённые миграции в SQLite, поэтому повторный запуск сохраняет данные без дублирования записей.

Адрес демо привязан к localhost. Порт можно задать переменной `DEMO_HTTP_PORT`. Файл SQLite хранится в `/app/runtime/demo.sqlite` в именованном томе `runtime`. [Открыть демо](http://127.0.0.1:8080/).

Историю миграций можно посмотреть в запущенном контейнере.

```sh
docker compose -f demo/compose.yaml exec web php yii migrate/history
```

## Состав

```text
demo/
  .dockerignore
  .gitignore
  Dockerfile
  compose.yaml
  composer.json
  composer.lock
  config/console.php
  config/db.php
  config/web.php
  controllers/SiteController.php
  migrations/
  models/
  modules/api/Module.php
  runtime/                  # создаётся в контейнере
  views/site/index.php
  web/index.php
  yii
```

## Данные для калькулятора

В демо есть два юридических лица, пять товаров, пять категорий с наследованием акций, три покупателя со скидками 5%, 10% и 15%, четыре промокода и два варианта доставки. Бесплатная обычная доставка и подарок имеют общий порог 5 000 ₽.

Модели находятся в `app\models` и реализуют входные контракты пакета. Перед расчётом товары загружаются с `with('categories')`, а категории — с `with('categoryPromotions')` и `indexBy('id')`. Вместе с товарами корзины загружается товар-подарок из условий акции. Калькулятор сам добавляет подарочную строку при выполнении условий. В набор категорий входят и непосредственные категории товаров, и их предки. Методы контрактов используют только уже загруженные связи.

## REST API

### `GET /api/catalog`

```sh
curl -H 'Accept: application/json' http://127.0.0.1:8080/api/catalog
```

Фрагмент ответа `200 OK` с одной записью из каждой коллекции.

```json
{
  "products": [{"id": 1, "name": "Чёрный чай", "price": 640, "legal_entity_id": 1, "category_ids": [2, 5], "category_discount_percent": 12.5}],
  "categories": [{
    "id": 2, "name": "Чай", "parent_id": 1, "is_visible": true,
    "promotions": [{"id": 2, "percent": 12.5, "start_date": "2020-01-01", "end_date": "2099-12-31", "period_status": "active"}]
  }],
  "legal_entities": [{"id": 1, "name": "ООО «Чай и кофе»"}],
  "users": [{"id": 1, "username": "regular", "discount_percent": 5}],
  "delivery_types": [{"code": "standard", "is_express": false, "price": 350, "free_delivery_threshold": 5000}],
  "gift": {"product_id": 5, "threshold": 5000}
}
```

Поле `category_discount_percent` содержит процент, возвращённый расчётным пакетом для товара. Поле `period_status` описывает календарный период акции по московскому времени (`upcoming`, `active`, `ended`). Видимость категории передаётся в `is_visible`.

### `POST /api/cart/calculate`

```sh
curl -H 'Content-Type: application/json' -H 'Accept: application/json' \
  --data '{"items":[{"product_id":1,"quantity":2},{"product_id":3,"quantity":1}],"user_id":1,"promo_code":"SALE10","delivery_type":"standard"}' \
  http://127.0.0.1:8080/api/cart/calculate
```

`items` — обязательный массив, в том числе пустой. Идентификаторы передаются целыми положительными числами, количество может быть дробным. Отсутствие `user_id` или значение `null` означает гостя. `promo_code` и `delivery_type` можно опустить. Ввод `user_id` предназначен только для демо. В реальном приложении покупателя определяет авторизация.

Ответ `200 OK` содержит детализацию скидок, доставку, итог заказа и платежи. Денежные значения указаны в рублях. Подарок возвращается отдельной строкой с `is_gift: true` и нулевой стоимостью.

```json
{
  "items": [
    {
      "product_id": 1,
      "quantity": 2,
      "original_total": 1280,
      "category_discount_percent": 12.5,
      "category_discount_amount": 160,
      "total_after_category_discount": 1120,
      "personal_discount_amount": 56,
      "total_after_personal_discount": 1064,
      "promo_code_discount_amount": 106.4,
      "total_after_discounts": 957.6,
      "is_gift": false
    },
    {
      "product_id": 3,
      "quantity": 1,
      "original_total": 2600,
      "category_discount_percent": 15,
      "category_discount_amount": 390,
      "total_after_category_discount": 2210,
      "personal_discount_amount": 110.5,
      "total_after_personal_discount": 2099.5,
      "promo_code_discount_amount": 209.95,
      "total_after_discounts": 1889.55,
      "is_gift": false
    }
  ],
  "original_total": 3880,
  "category_discount_amount": 550,
  "total_after_category_discount": 3330,
  "personal_discount_amount": 166.5,
  "promo_code_discount_amount": 316.35,
  "total_discount_amount": 1032.85,
  "total_after_discounts": 2847.15,
  "promo_code_applied": true,
  "promo_code_rejection_reason": null,
  "delivery_amount": 350,
  "order_total": 3197.15,
  "payments": [
    {"legal_entity_id": 1, "amount": 1307.6},
    {"legal_entity_id": 2, "amount": 1889.55}
  ]
}
```

Неизвестный и просроченный промокоды возвращают обычный результат расчёта с `promo_code_applied: false`. Поле `promo_code_rejection_reason` содержит `unknown_code` или `outside_period` соответственно.

Yii2 возвращает `400` для некорректного JSON или значения верхнего уровня, отличного от объекта, `415` для неподдерживаемого типа содержимого и `422` для ошибок полей. Например, при `quantity: 0` в первой позиции ответ `422` выглядит так.

```json
[{"field": "items[0].quantity", "message": "Количество должно быть конечным положительным числом."}]
```

### `POST /api/promo-code/create`

Создание процентного промокода доступно в локальном демо из блока «Условия заказа».

```sh
curl -H 'Content-Type: application/json' --data \
  '{"code":"DEMO12","percent":12,"start_date":"2020-01-01","end_date":"2099-12-31","minimum_amount":null,"uses_original_total":true}' \
  http://127.0.0.1:8080/api/promo-code/create
```

Успешный ответ `201 Created` содержит `{"code":"DEMO12"}`. Поле `minimum_amount` можно опустить или передать как `null`.
`uses_original_total` задаёт базу проверки порога. Значение `true` означает исходную стоимость,
`false` — стоимость после категорийных и персональной скидок. Даты включительны по московскому времени.
Создание кода с завершившимся периодом разрешено. Применимость кода проверяется при расчёте корзины.

## Подключение пакета

Compose передаёт корень репозитория в дополнительном контексте `calculator`. При сборке Docker копирует `composer.json` и `src/` пакета в соседний каталог `/app/calculator`. Composer демонстрационного приложения устанавливает `ktulchu/php-cart-calculator` через локальный репозиторий типа `path` и копирует пакет в `vendor`. Зависимости демо зафиксированы в `demo/composer.lock`.

Демо выводит простой HTML и не регистрирует наборы ресурсов Yii2. Его Composer-манифест исключает установку неиспользуемых Bower-ресурсов способом, описанным в [руководстве Yii2](https://www.yiiframework.com/doc/guide/2.0/en/start-installation#installing-assets).

## Синхронизация веток

Workflow `.github/workflows/branches.yml` выполняет тесты пакета для каждого push в `master`. После успешных тестов он сливает проверенный SHA в `stage`. При конфликте задача завершается ошибкой до push. Workflow обновляет только `stage`.

Задачи `sync` выполняются по одной в группе `merge-master-into-stage`. С `queue: max` в очереди могут ждать до 100 задач. Порядок определяется временем входа в очередь, которое зависит от завершения тестов, а не от порядка push в `master`. Текущая задача продолжает выполняться, а задачи сверх лимита очереди отменяются.

В actionlint 1.7.12 поддержка `concurrency.queue` ещё отсутствует. Для локальной проверки исключается только сообщение о ключе `queue`, остальные проверки остаются включёнными. Окончательная проверка — успешный запуск workflow в GitHub Actions. [Известное ограничение actionlint](https://github.com/rhysd/actionlint/issues/657).

```sh
actionlint -ignore '^unexpected key "queue" for "concurrency" section\.' .github/workflows/branches.yml
```

При обычном push в `stage` workflow собирает демо и проверяет его доступность по HTTP. После автоматического слияния он проверяет получившийся SHA в том же запуске, поскольку push с `GITHUB_TOKEN` не создаёт отдельный запуск `push`.

Для первичной публикации после приёмки сначала нужна ветка `origin/stage` с демо и workflow. В `master` переносится только `.github/workflows/branches.yml` отдельным коммитом. Корневые `composer.json`, `src/` и `tests/` составляют самостоятельный пакет, независимый от `demo/`.
