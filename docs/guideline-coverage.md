# Покрытие правил и размеры

[Upgrade guide](upgrade.md) · [Back to README](../README.md)

Срез пакета `0da9ff1` (1.6.1), PHP `^8.4` из рабочей копии. В исходный рабочий срез не входят уже снятые `commit`, `plan`, `review`. Замеры — байты UTF-8 и число переводов строк. Для KiB делите байты на 1024. Это объём файлов и рендера, расход Codex измеряется отдельно.

| Источник | До, байты / строки |
|---|---:|
| `resources/boost/output-styles/pepperfm-minimal.md` | 1247 / 27 |
| `resources/boost/output-styles/pepperfm-senior.md` | 2040 / 37 |
| `resources/boost/skills/laravel-array-macros/SKILL.md` | 13968 / 370 |
| `resources/boost/skills/laravel-php-style/SKILL.md` | 6782 / 90 |
| `resources/boost/skills/laravel-php-style/references/data-access.md` | 2663 / 104 |
| `resources/boost/skills/laravel-php-style/references/foundations.md` | 8052 / 133 |
| `resources/boost/skills/laravel-php-style/references/http-and-errors.md` | 3482 / 98 |
| `resources/boost/skills/laravel-php-style/references/requests-and-naming.md` | 3712 / 114 |
| `resources/boost/skills/laravel-php-style/references/strings-and-enums.md` | 2781 / 87 |
| `resources/boost/skills/laravel-sail-and-tests/SKILL.md` | 4916 / 91 |
| `resources/boost/skills/spatie-laravel-data/SKILL.md` | 15854 / 384 |
| `resources/guidelines/_core/core.md` | 3333 / 39 |
| `resources/guidelines/laravel/core.md` | 2350 / 27 |
| `resources/guidelines/laravel/macros.md` | 941 / 17 |
| `resources/guidelines/nuxt-ui/core.md` | 1749 / 18 |
| `resources/boost/guidelines/core.blade.php` | 7910 / 108 |
| `resources/boost/skills/commit/SKILL.md` (HEAD) | 4654 / 94 |
| `resources/boost/skills/plan/SKILL.md` (HEAD) | 7903 / 138 |
| `resources/boost/skills/review/SKILL.md` (HEAD) | 5683 / 98 |
| Блок пакета после рендера, Boost 2.10.4 / 2.11.1 / 2.11.2 | 7631 / 101 |

## Потребители

Версии lock и установленного vendor совпали. Везде пакет 1.6.1. Колонки AGENTS в байтах включают заголовки секций. «Локальные» включает префикс перед первым заголовком Boost.

| Проект | Boost | AGENTS, байты / строки | Foundation | Пакет | Локальные | Другие секции Boost |
|---|---|---:|---:|---:|---:|---:|
| streams-panel | 2.11.2 | 35165 / 497 | 1774 | 7676 | 7553 | 18162 |
| DOZOR/dozor | 2.10.4 | 23417 / 347 | 1772 | 7676 | 540 | 13429 |
| nakiday.ru | 2.10.4 | 27192 / 377 | 1852 | 7676 | 27 | 17637 |
| pechka | 2.10.4 | 34357 / 509 | 1772 | 7676 | 11142 | 13767 |
| u-nas | 2.11.1 | 26722 / 346 | 1752 | 8218 | 6992 | 9760 |

В установленном Boost найдено чтение guidelines и skills из пакета. Для `resources/boost/output-styles/` загрузчика в Boost и CLI не найдено. Размер Markdown, метаданные видимого навыка и загрузка его тела при активации учитываются отдельно.

Boost видит пакет через Composer и читает локальные `.ai/guidelines` и `.ai/skills`. CLI кладёт туда самостоятельные файлы или ссылки. Например, в StreamsPanel пакетные style и commands лежат в `.agents/skills` как копии, а очереди — ссылка в `.ai/skills`; старые `plan`, `review`, `commit` ещё есть в списке Boost и установленных копиях. В этом репозитории есть tracked ссылки на два SKILL, но ссылка на каталог references отсутствовала. По одному имени файла происхождение определить нельзя.

## Карта покрытия в исходном рефакторинге

| Источник и пункты | Каноническое место | Область и активация | Решение |
|---|---|---|---|
| Shared core и Laravel core | `resources/guidelines/{_core,laravel}/core.md` | Always-on и указатели на навыки | Объединены пересекающиеся правила проверки и версий |
| Nuxt UI preset | `resources/guidelines/nuxt-ui/core.md` | Boost при наличии зависимости, в CLI по preset | Сохранены UApp, Inertia, Vite и выбор API |
| StreamsPanel, Dozor, Nakiday, PHP style: импорты, helper availability, сигнатуры, late static binding | PHP style / foundations | При PHP-правке, тестах и review | Общий default, aliases и relations FQCN сохраняются |
| Те же источники: named args, массивы, переносы, PHPDoc, Pun/Pint | PHP style / formatting | При оформлении | Общие примеры, локальные исключения Nakiday остаются |
| Те же источники: pipe, callable, immutable classes, атрибуты | PHP style / modern-php; очереди / retries | Когда используется синтаксис или конфигурация job | Проверяется версия исполнителя, динамический payload сохраняется |
| Те же источники: UTC, enums, Eloquent, строгие значения и soft-cast | PHP style / data-access, strings-and-enums; macros | При чтении, записи и нормализации | Модели и строгие billing/ledger snapshots остаются локальными |
| Те же источники: типизированные DTO и сериализация | PHP style / dto; Data при установленном пакете | При правке DTO и границ данных | DTO Nakiday и его динамические ответы остаются локальными |
| u-nas base и AGENTS, Pechka rules и skill-context | Общий core и PHP style покрывают общий смысл | Локальные правила читаются дополнительно | Сохраняются Inertia-first, runner, проектные требования к структуре, тестам и review |
| Очереди StreamsPanel, Dozor, Nakiday, Pechka | laravel-queues и тематические references | Jobs, scheduled/async effects, Horizon и восстановление | Реальные копии различаются runner, он остаётся проектным. Копии потребителей сохранены |
| Sail and tests | laravel-sail-and-tests | Команды, тесты, проверки | Добавлены runner priority и PAO, сохранены version checks и порядок тестов |
| Macros включая §8 Pechka | laravel-array-macros | Установленный пакет, применим контракт | Общие замены, defaults и тестовый bootstrap сохраняются |
| Spatie Data | spatie-laravel-data | Установленная зависимость, применим контракт | Только авторские defaults; API и примеры — официальный laravel-data-development |
| `plan`, `review`, `commit` из поставки | Штатный workflow проекта | По команде пользователя | Согласованные удаления в индексе, без aliases и замены |

GiftHub не найден среди проверенных checkout. Локальные исключения Nakiday для коротких массивов, хвостовых именованных флагов и языка комментариев имеют приоритет над shared defaults. PHPDoc библиотек уточняется stub только по реально доказанному контракту. Версии форматов, миграции, soft references и права остаются частью проектной архитектуры.

## Исторический срез после оптимизации

| Объект | До, байты / строки | После, байты / строки |
|---|---:|---:|
| Shared Boost без Nuxt | 7631 / 101 | 3417 / 31 |
| Shared Boost с Nuxt | 7631 / 101 | 4403 / 45 |

В обоих сценариях до изменения Nuxt входил в общий блок. Исторические замеры сделаны через `GuidelineComposer` на Boost 2.10.4, 2.11.1 и 2.11.2. При подсчёте строк рендера последняя строка учитывается. Текущий suite проверяет бюджет рендера, вывод размеров по каждому файлу убран.

| Навык | SKILL, байты / строки | References всего, байты / строки |
|---|---:|---:|
| `laravel-php-style` | 3151 / 29 | 34744 / 662 |
| `laravel-array-macros` | 1763 / 13 | 8402 / 207 |
| `spatie-laravel-data` | 2829 / 18 (Blade source) | 0 / 0 |
| `laravel-sail-and-tests` | 6096 / 77 | 0 / 0 |
| `laravel-queues` | 5559 / 45 | 31839 / 217 |

## Результаты проверок

- Реальный рендер Boost на трёх указанных версиях, включая отсутствие Nuxt и отрицательный сценарий с ошибкой Blade. Проверены discovery, установка, повторный sync, ссылки и приоритет локального навыка очередей.
- Набор CLI fixtures проверяет оба layout, copy/symlink, выбор навыков, версии конфигов, dry-run, частичный отказ и повтор. Реестр владения у CLI отсутствует. Для очистки старых копий применяется [проверка происхождения](upgrade.md#review-ownership-before-a-boost-update).
- Переименование commands skill отложено после теста с предыдущей поставкой. Все три версии Boost удаляли локальное дополнение при очистке отслеживаемого устаревшего каталога в fixture.
- На установленном macros проверены отсутствующий ключ, null, строка с числом, неверный ввод, trim и строгий отказ. Установленный Laravel Data проверен на snake_case mapping, существующих unmapped ключах и отказе validation. В тесте PAO на host сохранены сообщение, файл, строка и код выхода PHPUnit.
- Примеры PHP 8.5 pipe и PHP 8.6 partial application запущены на соответствующих интерпретаторах. Пример оформления из PHP style прошёл `pun format --test` с конфигурацией StreamsPanel в изоляции. Влияние на сессии Codex, обновление реальных потребителей, доставка env в работающий Sail и полный downstream formatter/test suite относятся к следующим этапам.

## Follow-up · переносимость и выбор DTO

Проверены authored guidelines, все публикуемые навыки с их справочниками, output styles, README и состав CLI. Таблица описывает действующие границы после изменений. Приоритет локальных правил означает выбор действующего контракта в пределах задачи.

| Правило | Инвариант / default | Локальное решение | Канонический источник |
|---|---|---|---|
| Публичные контракты, типы, права, транзакции, проверки | Инвариант | Спорный контракт сначала выясняется. Защита и качество проверок сохраняются | `_core/core.md` |
| `strict_types`, FQCN, imports, `$e`, PHPDoc, named args | Default оформления и стиля | Утверждённый formatter и соглашения. Имя аргумента, которое читается по имени, относится к API | PHP style `foundations.md`, `formatting.md`, `http-and-errors.md` |
| Native и helpers, readonly, возможности PHP | Default при совпадении семантики | Версии реального runner, ожидаемая мутабельность, локальный API | PHP style `foundations.md`, `modern-php.md`, `dto.md` |
| DTO и внешние ключи | Публичный mapping, missing, null, defaults, вложенные типы и validation — инварианты. Библиотека и оформление зависят от модуля | Сохраняются существующий native/Spatie/SSD/другой DTO и правила расширяемых массивов | PHP style `dto.md`, Spatie skill, SSD skill в SSD |
| Eloquent и casts | `getKey()` и методы чтения — defaults по контракту. Ошибки, ключи и формат persistence — инварианты | Существующий атрибут, nullable/error output и cast. Замена требует проверки эквивалентности | PHP style `data-access.md`, официальный skill Spatie |
| Макросы | Мягкое приведение — выбор контракта, строгий отказ остаётся инвариантом там, где он нужен | Используется доступная группа и сигнатура установленной версии | Условное правило в ai-guidelines, `laravel-array-macros` в Macros |
| Validation в Spatie | Форма записи эквивалентных rules — default. Mapping, `Optional`, методы, вызванные по имени, и ACL — контракт | Существующий validation strategy, входные ключи и policy; `$context` в проверенной v4 поставляется по имени | Spatie preferences и официальный skill Spatie |
| Очереди | Гарантии driver/worker и согласованное recovery — инварианты. Топология, число workers и middleware — по риску | Локальные retry/timeout/lock/transaction/recovery rules | `laravel-queues` и references |
| Runner, formatter и PAO | Инструменты определяет проект. Результат тестов, диагностика и exit status обязательны | Без автоматического включения PAO, Sail, Pest, Pint или Pun | `laravel-sail-and-tests` |
| Nuxt UI | Сохранение наблюдаемой архитектуры и совместимости | Правила применяются к стеку проекта с Nuxt UI. Другие библиотеки и способы навигации сохраняются | `nuxt-ui/core.md` |
| Форма ответа | Default при явном выборе | Запрос и локальные правила имеют приоритет | `resources/boost/output-styles/` |
| Доставка и отключение | Boost discovery определяет доступный skill. Смысловой приоритет определяется контрактом задачи | Package selection, поддержанные exclusions, одноимённый local skill или отдельная доставка CLI | [Upgrade guide](upgrade.md#local-rules-and-overrides) |

### Follow-up · размеры и проверка

| Содержимое | До follow-up, байты / строки | После, байты / строки |
|---|---:|---:|
| Boost без Nuxt | 3417 / 31 | 3261 / 30 |
| Boost с Nuxt | 4403 / 45 | 4247 / 44 |
| SSD `SKILL.md` | — | 1704 / 20 |
| SSD `creation-and-mapping.md` | — | 3072 / 42 |
| SSD `collections-and-enums.md` | — | 2990 / 48 |
| SSD `eloquent-persistence.md` | — | 4302 / 50 |

При этом замере карта маршрутизации DTO занимала 3243 байта / 19 строк и читалась при соответствующей задаче. Размеры файлов не показывают расход токенов сессии.

- Проверены детерминированность генератора, YAML, ссылки, CLI и доставка через действительные `SkillComposer` / `SkillWriter` на Boost 2.10.4, 2.11.1 и 2.11.2. Fixture устанавливает SSD как Composer path dependency и проверяет отсутствие, прямое и транзитивное подключение, отказ от выбора пакета, исключения, локальный override и повторный sync. Проверяется тот же механизм, который использует Artisan, без прогона команд в потребителях.
- Сценарий с обеими DTO-библиотеками добавляет установленный Spatie 4.23.1 / 4.24.1 в scan fixture на Boost 2.10.4 / 2.11.2. В доступном vendor 2.11.1 Spatie отсутствует. Изоляция также показала, что tracked cleanup может удалить локальное дополнение внутри отслеживаемого каталога. Порядок сохранения пользовательских файлов описан в [upgrade guide](upgrade.md#review-ownership-before-a-boost-update).
- SSD checkout `7ec4ba6`, runtime без изменений. `composer lint`, `composer analyse`, `composer validate` прошли. `composer test` в одноразовой копии дал 132 теста на SQLite (PostgreSQL-сценарий пропущен) и 133 на отдельном PostgreSQL 18 с JSONB. Все три примера из SSD references с проверками поведения запущены на PHP 8.5 и 8.6. `composer archive --format=tar` включил SKILL и три references.
- [Сценарии Codex Desktop](dto-agent-scenarios.md) подготовлены для ручного сравнения. Usage, latency и устойчивость ответов модели не измерялись.

- После выделения только авторских Spatie defaults: полный прогон с актуальным локальным Boost 2.11.2 и повторный интеграционный прогон с установленными Spatie 4.24.1 и SSD checkout 22a4198 прошли. Без Spatie preferences skill не обнаруживается и не публикуется; при выборе обоих пакетов доступны официальный laravel-data-development, авторский spatie-laravel-data и SSD skill. Убраны три дублирующих API references; источник условного skill — 2829 байт / 18 строк. Старые версии Boost в этом срезе повторно не проверялись.

## Follow-up · перенос Macros

Канонический `laravel-array-macros` находится в `pepperfm/macros-for-laravel`. Для прямой зависимости пакет можно выбрать в Boost. В ai-guidelines осталось авторское правило о переиспользовании зарегистрированного макроса при эквивалентном поведении. Boost добавляет правило, когда Composer scan видит Macros. При недоступном навыке правило направляет в vendor. [Порядок обновления](upgrade.md#migrate-the-macros-skill).

| Сценарий | До, байты / строки | После, байты / строки |
|---|---:|---:|
| Boost без Macros и Nuxt | 3261 / 30 | 3124 / 29 |
| Boost с Nuxt без Macros | 4247 / 44 | 4110 / 43 |
| Boost с Macros без Nuxt | 3261 / 30 | 3617 / 41 |
| Boost с Macros и Nuxt | 4247 / 44 | 4603 / 55 |
| Генерируемый `core.blade.php` | 4674 / 52 | 5132 / 65 |
| `laravel-array-macros/SKILL.md` | 1982 / 15 | 1215 / 14 |
| Три справочника Macros суммарно | 8402 / 207 | 8300 / 55 |

- На Boost 2.11.2 проверены генератор, CLI, YAML и ссылки. Composer-path fixtures покрывают отсутствие пакета, транзитивное подключение и прямую зависимость с выбором и без него. Проверены перенос прежнего ID с оборванной ссылки, все три опубликованных справочника, повторный sync, локальный override и очистка отслеживаемой ссылки с сохранением локального источника. `php artisan boost:update` прошёл в отдельных Laravel fixtures с Macros и без него.
- На PHP 8.6.1 в Macros прошли 34 теста с 171 проверкой, PHP lint и `composer validate`. Composer-архив чистой копии включил entrypoint и все три справочника. Штатный статический анализ в пакете не настроен.
- В изолированных запусках Codex CLI проверены diff и тесты. В активном профиле агент использовал макрос для мягкого чтения и trim, типизированные cache/config accessors и сохранил строгую проверку billing. В профиле без `ArrCastMacros` вызов макроса не появился. В проекте без Macros агент использовал штатный Laravel lookup, зависимости не изменились.

## Текущие проверки

`composer test` запускает Pest из корневого vendor на PHP 8.6 с установленным актуальным Boost. `composer build-guidelines` обновляет shipped Blade, `composer check-guidelines` проверяет его без записи.

- `tests/Unit` проверяет индекс исходников, YAML, ссылки, порядок секций и детерминированную генерацию. Ошибка источника оставляет готовый Blade без изменений.
- `tests/Feature` проверяет CLI, безопасные границы sync, реальную доставку навыков и условные правила в Boost. Composer fixtures ставят опубликованные SDK из корневого vendor. Для SSD и Macros проверяются прямое и транзитивное подключение, выбор пакета, ссылки, повторный sync и локальный override. Для Spatie отдельно проверяется официальная поставка и условный preferences skill.
- Исторические замеры выше сохранены для сравнения. Проверки точных размеров отдельных файлов, матрица старых версий и утверждения о внутренней очистке Boost отсутствуют в текущем suite. [Порядок безопасного обновления](upgrade.md#review-ownership-before-a-boost-update).

CLI fixtures проверяют синхронизацию при наличии Artisan, Sail или кастомной Docker-конфигурации, чтение и сохранение `.pfm-guidelines.json` и явный выбор через `--config`. Старое имя в тесте работает только при явном выборе файла. Использование Boost, тестов и PAO определяется workflow проекта. `pun format --test` и `pun lint` проверяют только PHP-код этого checkout.

### Нативные scoped guidelines

Потребитель включает режим через `BOOST_RULES_SCOPED_GUIDELINES=true` или `boost.rules.scoped_guidelines` и запускает свой `boost:update` с включённым `boost.rules.enabled`. Boost переносит применимые правила Macros и Nuxt UI в `.ai/rules/boost/` и добавляет их в `.ai/rules/index.md`. Общие правила и маршрутизация Laravel skills остаются в основных инструкциях. При выключении любого из двух переключателей и повторном обновлении применимые блоки возвращаются inline, управляемые файлы Boost очищаются, локальные правила сохраняются. CLI публикует Markdown выбранных пресетов обычным способом.

В fixtures на Boost 2.11.2 установленный Composer-пакет Macros и наличие Nuxt UI в `package.json` проверены по отдельности и вместе, включая отсутствие обоих пакетов. Тесты сверяют полные тексты, покрытие путей, выбор и исключение пакета, наличие SDK skills, индекс, повторный sync и возврат inline.

| Сценарий | Основной блок в `fae83e4` | Сейчас inline | Сейчас scoped | Все scoped-файлы в fixture | Индекс |
|---|---:|---:|---:|---:|---:|
| Без Macros и Nuxt UI | 3 124 | 3 351 | 3 351 | 783 | 392 |
| С Macros и Nuxt UI | 4 603 | 4 823 | 3 351 | 3 100 | 1 064 |

Замер в байтах UTF-8 по рендеру Boost. Два файла пакета занимают вместе 2 317 Б из 3 100 Б. Остальной объём приходится на три правила самого Boost. С обеими зависимостями основной блок на 1 252 Б меньше baseline и на 1 472 Б меньше текущего inline. При отсутствии обеих зависимостей добавилось 227 Б навигации по индексу.

В локальной копии StreamsPanel команда `php artisan boost:update` с текущим выбором пакетов обновила инструкции для Codex и Claude. Проверены реальные пути контроллера, маршрутов и провайдера Music, сервиса Billing, DTO Widgets и страницы Vue. Повторный запуск оставил содержимое файлов без изменений. При выключении scoped оба блока вернулись в основные инструкции. Локальные правила, локальные навыки и состав `boost.json` совпали с исходными.

Две новые read-only сессии Codex Desktop отдельно разобрали PHP-сервис, контроллер и маршруты, страницу Vue и смешанный review будущих файлов вне типовых каталогов. В scoped-сессии агент открыл нужные строки индекса и оба файла пакета. Для нетипичного PHP-пути с интеграцией страницы он нашёл Nuxt UI по теме через поиск в правилах. В inline-сессии агент взял те же правила из `AGENTS.md`. В обоих случаях выводы сохранили семантику Macros, строгую валидацию и текущую интеграцию Inertia, Vite и `UApp`. В обоих снимках для сессий отсутствовал npm-источник навыка Inertia Vue. Сохранение его доставки проверено отдельным запуском Boost с npm-источниками. Этот прогон оценивает четыре предложения по коду и правилам.
