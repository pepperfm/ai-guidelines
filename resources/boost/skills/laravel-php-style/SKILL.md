---
name: laravel-php-style
description: 'Применяй стиль PHP/Laravel при изменении backend-кода, PHP-тестов и code review. Покрывает импорты, типы, форматирование, Eloquent, DTO, запросы и ошибки.'
---

# Стиль PHP и Laravel

Следуй локальным соглашениям и formatter. Применяй эти defaults там, где проект не определил свой подход.

## Core Defaults

- Используй `declare(strict_types=1);`, точные типы и имена по роли. Предпочитай доступные helpers с эквивалентной семантикой.
- По умолчанию используй короткие имена импортированных классов. Порядок `use`, aliases и FQCN выбирай по локальным правилам и справочнику.
- Гарантированный ключ читай напрямую, необязательный ключ массива через `Arr::get()`, смешанный путь через `data_get()`. Для мягкого преобразования используй доступный макрос. Строгую валидацию и авторизацию сверяй с контрактом.
- Для первичного ключа модели по умолчанию используй `getKey()`. Уточняй, когда нужен атрибут или внешний идентификатор. Для фиксированного набора используй enum, scalar value оставляй на границе. Сохраняй типы DTO и контракты внешних ключей.
- Короткий понятный код оставляй компактным. При именованных аргументах по умолчанию именуй все. Применяй проектный formatter и отдельно проверь читаемость. Учитывай установленные версии PHP и пакетов.

## Что читать перед правкой или review

| Задача | Справочник |
|---|---|
| Helpers, классы, сигнатуры, FQCN и группы импортов | [Foundations](references/foundations.md) |
| Аргументы, отступы, цепочки, PHPDoc, Pun/Pint | [Formatting](references/formatting.md) |
| Pipe, callable, readonly, атрибуты | [Modern PHP](references/modern-php.md) |
| Массивы, коллекции, Eloquent, casts и связи | [Data access](references/data-access.md) |
| Выбор реализации DTO, вложенные типы, сериализация | [DTO](references/dto.md) |
| Строки, время, UUID и enum | [Strings and enums](references/strings-and-enums.md) |
| HTTP-ответы, исключения и отчёт об ошибках | [HTTP and errors](references/http-and-errors.md) |
| Request, validation и имена | [Requests and naming](references/requests-and-naming.md) |

При пересечении тем прочитай нужные справочники. Проверяй API в версиях проекта.
