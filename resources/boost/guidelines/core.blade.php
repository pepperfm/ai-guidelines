{{-- AUTO-GENERATED FILE. DO NOT EDIT DIRECTLY. --}}
{{-- This file is generated from markdown sources in resources/guidelines/**/*.md --}}
{{-- Run: php scripts/build-boost-guidelines.php --}}
{{-- Checksum: f8b5e8678bf1bca47c0767c7f28943882f19fd19 --}}
@verbatim
<!-- BEGIN: _core/core.md -->

# Общие правила работы

- В рамках задачи установи локальный контракт по применимым `AGENTS.md`/`AGENTS.override.md`, правилам, навыкам, архитектуре, formatter, test runner, lock и соседнему коду. Явные локальные соглашения важнее shared defaults. Стиль и архитектурные предпочтения заполняют пробелы. Сохраняй пользовательские правки.
- Сохраняй публичные контракты, типы, права, валидацию, бизнес-инварианты, транзакции, эффекты и проверки. При противоречии требований выясни контракт. Не ослабляй защиту или анализ. Меняй только необходимое.
- Для API и deprecations сверяй установленную версию и документацию или MCP. Применяй библиотеку и её навык в их области. Установка библиотеки и discovery навыка независимы.
- Читай нужные диапазоны, весь файл — для понимания контракта. Переиспользуй актуальный контекст и восстанови нужное после сжатия, смены сессии или изменения файлов.
- Перед планом, правкой и review сверяй `.ai/rules/index.md`, если он есть. Читай правила по путям (включая будущие файлы) и по теме задачи.
- Перед правкой и review открывай применимые справочники. Прогони узкий тест, затем gate проекта. Сохраняй полную диагностику и код выхода за сокращённым выводом. Сообщай результат и причины пропусков.

<!-- END: _core/core.md -->
@endverbatim
@verbatim

---

<!-- BEGIN: laravel/core.md -->

# Laravel

Подключай навык перед соответствующей правкой или проверкой.

- `laravel-php-style` — PHP backend, включая тесты и review. Выбери справочники по типу изменения.
- `laravel-sail-and-tests` — команды, runner проекта, разработка и запуск тестов, статический анализ и проверки.
- `laravel-queues` — jobs, dispatch, scheduler, retries, Horizon, заметные фоновые эффекты и восстановление.

Для зависящих от версии вопросов о Laravel и его экосистеме используй Boost `search-docs`, если он доступен. Определи версии по lock или установленному коду и дай поиску достаточный контекст с первого запроса. Для текстовых правок поиск нужен только при изменении технического утверждения.

<!-- END: laravel/core.md -->
@endverbatim
@if($assist->hasPackage('pepperfm/macros-for-laravel'))
@scoped(['*.php', '**/*.php'])

@verbatim
<!-- BEGIN: laravel/macros.md -->

# Laravel Macros

Для массивов, коллекций, cache/config и soft-cast предпочитай эквивалентный зарегистрированный макрос ручному cast/trim/fallback. Сверь `laravel-array-macros` или пакет в vendor. Сохраняй strict validation, missing/null/invalid и профиль. Следуй локальному контракту.

<!-- END: laravel/macros.md -->
@endverbatim
@endscoped
@endif
@if($assist->hasPackage('@nuxt/ui'))
@scoped(['*.vue', '**/*.vue', '*.js', '**/*.js', '*.ts', '**/*.ts', '*.mjs', '**/*.mjs', '*.mts', '**/*.mts', '*.cjs', '**/*.cjs', '*.cts', '**/*.cts', '*.jsx', '**/*.jsx', '*.tsx', '**/*.tsx', 'package.json', '**/package.json', 'bun.lock', '**/bun.lock', 'bun.lockb', '**/bun.lockb', 'package-lock.json', '**/package-lock.json', 'npm-shrinkwrap.json', '**/npm-shrinkwrap.json', 'pnpm-lock.yaml', '**/pnpm-lock.yaml', 'yarn.lock', '**/yarn.lock', '*.blade.php', '**/*.blade.php', 'bootstrap/app.php', 'bootstrap/providers.php', '**/[Cc]onfig/inertia.php', '**/[Hh][Tt][Tt][Pp]/**/*.php', '**/[Pp]roviders/**/*.php', '**/[Rr]outes/**/*.php'])

@verbatim
<!-- BEGIN: nuxt-ui/core.md -->

# Nuxt UI с Inertia и Vite

Если проект использует `@nuxt/ui` с Vue, Inertia и Vite, сохраняй действующую схему интеграции и корневой `UApp`. Перед изменением проверь регистрацию компонентов, Vite и провайдеры в коде. Пока маршруты обслуживает Inertia, сохраняй её навигацию. Nuxt runtime, `nuxt.config.ts` и `vue-router` добавляй только при отдельной архитектурной необходимости.

Используй подходящие компоненты Nuxt UI. Версию `@nuxt/ui` определи по lock или установленному пакету. Props, slots и примеры сверяй с Nuxt UI MCP или официальной документацией этой версии.

<!-- END: nuxt-ui/core.md -->
@endverbatim
@endscoped
@endif
