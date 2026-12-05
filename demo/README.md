# Демонстрационное приложение

Минимальное приложение Yii2 для ветки `stage`. Главная страница проверяет загрузку локального пакета и подключение к SQLite. Модуль `api` зарегистрирован для будущих маршрутов `GET /api/catalog` и `POST /api/cart/calculate`.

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

Модели находятся в `app\models` и реализуют входные контракты пакета. Перед расчётом товары загружаются с `with('categories')`, а категории — с `with('categoryPromotions')` и `indexBy('id')`. В набор категорий входят и непосредственные категории товаров, и их предки. Методы контрактов используют только уже загруженные связи.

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
