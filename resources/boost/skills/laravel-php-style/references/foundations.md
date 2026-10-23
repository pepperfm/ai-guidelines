# Foundations

## `declare(strict_types=1);`

Каждый PHP-файл начинается так:

```php
<?php

declare(strict_types=1);

namespace App\...;
```

Правила:
- ровно 1 пустая строка после `declare`;
- затем `namespace`;
- один публичный класс на файл по умолчанию.

## Namespace / структура

- PSR-4 (`App\Http\Controllers\...`, `App\Services`, `App\Models`, ...).
- Один публичный класс на файл.

## Project helpers

В проекте доступны:

```php
user(?string $guard = null): ?\Illuminate\Contracts\Auth\Authenticatable
when(bool $condition, callable $true, ?callable $false = null): mixed
valueOrDefault(mixed $value = null, mixed $default = null, ...$args): mixed
db(?string $connection = null): \Illuminate\Database\ConnectionInterface
```

Правила:
- вместо `auth($guard)->user()` предпочитай `user($guard)`;
- для компактных ветвлений в выражениях используй `when(...)`;
- для "значение или дефолт" используй `valueOrDefault(...)`;
- для Query Builder/транзакций вне Eloquent используй `db()` вместо `DB::`.

## FQCN и короткие имена классов

Длинные имена классов из namespace выносить в `use`, в том числе если vendor-класс нужен только в одной сигнатуре. В исполняемом коде использовать короткое имя; коллизии разрешать осмысленным alias или сохранением FQCN. PHPDoc может сохранять FQCN.

```php
use Illuminate\Contracts\Support\Responsable;

public function show(string $slug): Responsable
{
    // ...
}
```

Добавляя импорт, сразу помещать его в существующую группу по правилам ниже, а не в конец списка.

## Глобальные исключения

Глобальные исключения не импортируем ради сокращения:

```php
throw new \Exception('...');

try {
    // ...
} catch (\Throwable $e) {
    // ...
}
```

## Return types

- Все публичные методы имеют явный return type.
- Для HTTP по возможности предпочитай конкретные типы:
  - `\Illuminate\Http\JsonResponse`
  - `\Illuminate\Http\RedirectResponse`
  - `\Symfony\Component\HttpFoundation\Response`
  - `\Inertia\Response`
  - `\Illuminate\Contracts\Support\Responsable`

## Helpers > Facades

Если у Laravel есть helper, по умолчанию используем его:

| Facade style | Default helper style |
|---|---|
| `Auth::user()` / `Auth::guard()` | `user()` или `auth()->user()` / `auth()` |
| `Auth::check()` | `auth()->check()` |
| `DB::table('users')` | `db()->table('users')` |
| `DB::transaction(fn () => ...)` | `db()->transaction(fn () => ...)` |
| `Str::of('text')` / `Str::...` | `str('text')` / `str()->...` |
| `Str::uuid()` / `Str::random()` | `str()->uuid()` / `str()->random()` |
| `Cache::get('k')` / `Cache::put()` | `cache()->get('k')` / `cache()->put()` |
| `Log::info('msg')` | `logger()->info('msg')` |
| `Response::json(...)` | `response()->json(...)` |
| `Redirect::to(...)` / `route()` | `redirect()->to(...)` / `redirect()->route()` |
| `Event::dispatch(new ...)` | `event(new ...)` |
| `Bus::dispatch(new ...)` | `dispatch(new ...)` |
| `Session::get()/put()` | `session()->get()/put()` |
| `App::make(Foo::class)` | `app(Foo::class)` |
| `URL::to(...)` | `url(...)` |

Там, где helper-а нет (например, часть `Storage::`), facade допустим.

## Imports

Группировка по namespace и роли, а не глобальная алфавитная сортировка.

- Импорт родительского класса из `extends` — первый среди всех `use`, независимо от его namespace. Это исключение имеет приоритет над остальными правилами.
- Далее сохранять крупные блоки: Laravel/framework (`Illuminate`, `Laravel`, при необходимости `Symfony`), сторонние пакеты, классы приложения `App`.
- Внутри `App` держать цельные группы по непосредственному namespace: `App\Data`, `App\Enums`, `App\Services`, `App\Events` и т. п. Порядок этих обычных групп свободный: и `Data → Enums → Services`, и `Enums → Services → Data` допустимы. При локальной правке сохранять существующий порядок, а не навязывать новый.
- Нижняя часть блока приложения фиксирована: после обычных групп идут контракты, интерфейсы и абстракции проекта; последними — `App\Models`. Родительский класс, вынесенный первым, сюда повторно не помещать. Ориентироваться на объявление и роль класса, а не только на наличие слова `Contract` в имени или каталоге.
- Внутри обычной группы не требовать рекурсивной сортировки по вложенным namespace и не пересортировывать импорты по алфавиту без отдельного запроса. Например, `App\Services\Billing` и `App\Services\Seo` относятся к одной группе сервисов; добавление одного сервиса не требует перестройки всего блока.
- Новый импорт вставлять внутрь его существующей группы, желательно рядом с импортами из того же вложенного namespace. Если вложенной подгруппы ещё нет, добавлять в конец соответствующей крупной группы, перед следующей группой. Если крупной группы нет, создать её среди обычных групп, сохранив контракты и модели внизу.
- Не разрывать группу новым импортом из другой группы. Не добавлять сервис ниже моделей или контрактов только потому, что импорт новый. Это правило расположения `use`-строк; оно не требует синтаксиса `use Namespace\{A, B}` или пустой строки между каждой подгруппой.

Допустимый порядок: enums, services, data, contracts, models. Data также могут идти перед enums — важны цельность групп и нижний блок.

```php
use App\Abstracts\BaseAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Carbon\CarbonImmutable;
use App\Enums\PaymentStatus;
use App\Services\Seo\PageHeadService;
use App\Services\Billing\PaymentService;
use App\Data\PaymentData;
use App\Contracts\PaymentGateway;
use App\Models\Payment;
use App\Models\User;
```

При добавлении ещё одного `App\Services\Billing\...` он должен попасть рядом с `PaymentService`, а не после `User`. Последняя проверка перед завершением правки: новый импорт находится внутри своей группы, обычные группы не разорваны, контракты и модели сохраняют нижние позиции.
