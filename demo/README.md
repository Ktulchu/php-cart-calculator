# Демонстрационное приложение

Минимальное приложение Yii2 для ветки `stage`. Главная страница проверяет загрузку локального пакета и подключение к SQLite.

## Запуск

Из корня репозитория выполните одну команду.

```sh
docker compose -f demo/compose.yaml up --build
```

Откройте [локальное демо](http://127.0.0.1:8080/). Адрес привязан к localhost. Порт можно задать переменной `DEMO_HTTP_PORT`. Файл SQLite хранится в `/app/runtime/demo.sqlite` в томе Compose.

## Состав

```text
demo/
  .dockerignore
  .gitignore
  Dockerfile
  compose.yaml
  composer.json
  composer.lock
  config/web.php
  src/controllers/SiteController.php
  views/site/index.php
  web/index.php
```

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
