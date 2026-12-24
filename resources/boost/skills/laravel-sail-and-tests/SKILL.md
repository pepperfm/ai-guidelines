---
name: laravel-sail-and-tests
description: 'Команды и проверка Laravel: project runner, Artisan, Composer, Bun, Pest/PHPUnit, static analysis, formatter и PAO. Активируй для запуска, разработки и review тестов.'
---

# Команды и тесты Laravel

## 1) Выбор runner

Сначала проверь AGENTS, Makefile, justfile, Composer scripts и CI. Используй принятую команду `make`, `just` или Composer script, когда она есть. Иначе сохраняй предусмотренный runner Sail, Docker, CI или host. Не меняй контейнер на локальный PHP ради удобства. Для примеров ниже выбери команды по проекту и версии, например `./vendor/bin/sail artisan <command>` в Sail или `php artisan <command>` на host.

## 2) Version-aware Pest / PHPUnit

Перед написанием или исправлением теста:

1. Определи реальные версии `pestphp/pest`, `phpunit/phpunit` и relevant Pest plugins из `composer.lock` / Boost application info.
2. Для Laravel/Pest integration используй version-aware docs / project MCP. Если документация неоднозначна или отстаёт, проверь API установленного кода в `vendor/`.
3. Не используй методы из другого major Pest/PHPUnit по памяти.
4. Не используй deprecated API, если установленная версия предоставляет поддерживаемую замену.
5. Если IDE или static analyzer показывает `undefined method`, неправильную сигнатуру или deprecation — это незавершённая работа, даже если runtime-test случайно проходит.

Если установлен `pestphp/pest-plugin-agent`, используй его skill/workflow для поведенческих probes по применимости. PAO обрабатывает вывод команд, а плагин отвечает за сценарии взаимодействия.

## 3) Запуск тестов

Сначала запускай самый узкий тест:

```bash
./vendor/bin/sail artisan test tests/Feature/UserTest.php
./vendor/bin/sail artisan test --filter=test_user_can_login
./vendor/bin/sail artisan test --compact
```

Примеры выше для проекта с Sail. Для host runner используй предусмотренный `vendor/bin/pest` или `vendor/bin/phpunit`, например `vendor/bin/phpunit tests/Feature/UserTest.php`. При изменении теста проверь содержательность assertions, включая ошибки и побочные эффекты. Полный suite запускай после узкого прогона, когда его требует проектный gate.

Не добавляй `--parallel` по умолчанию. Используй его только если проект уже настроен для parallel testing или это явно подтверждено локальными командами/конфигурацией.

## 4) Static analysis тестов

После изменения PHP-теста:

- если project PHPStan/Larastan анализирует `tests/`, прогони анализ по изменённому тесту или тестовому каталогу;
- если установлен Pest PHPStan extension / PHPUnit extension, используй существующий project command;
- если `tests/` исключены из static analysis, не заявляй, что IDE/type-level API проверены: укажи этот gap;
- не добавляй ignore/suppression только чтобы скрыть deprecated/undefined test API.

Пример, если проект это поддерживает:

```bash
./vendor/bin/sail bin phpstan analyse tests/Feature/UserTest.php
```

## 5) Verification order

Для backend-изменения нормальный порядок:

1. affected test / narrow filter;
2. static analysis изменённого PHP-кода и тестов, если настроен. Укажи исключённые пути.
3. formatter/linter project command;
4. broader project gate (`make check`, `make do-anal`, full suite и т.п.) — если он принят в репозитории.

Не создавай отдельный verification script, если существующие tests/checks уже покрывают задачу.

## 6) Composer / Bun

```bash
./vendor/bin/sail composer install
./vendor/bin/sail composer require vendor/package

./vendor/bin/sail bun install
./vendor/bin/sail bun run dev
./vendor/bin/sail bun run build
```

## 7) Вывод через PAO

Используй PAO, если он установлен, уместен в локальном workflow и сохраняет диагностику и exit status. Проверь активацию и формат вывода команды. Установка и автоматическое включение PAO не входят в запуск проверок. В контейнере проверь, что нужная переменная дошла до PHP-процесса. Используй `PAO_FORCE=1` для отдельного запуска только если это требуется установленной версии и детектор не сработал. Если нужен полный вывод, в поддерживающей версии можно поставить `PAO_DISABLE=1` только для повторного прогона. Сохраняй exit status, путь, строку, сообщение и диагностику сбоя. Если сокращённый вывод скрывает детали, возьми полный вывод штатным способом и не фильтруй его повторно. Это относится также к deprecations и причинам падения static analysis.
