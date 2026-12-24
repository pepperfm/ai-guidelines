# Foundations

## `declare(strict_types=1);`

Для нового файла следуй режиму типизации проекта. При смене режима в существующем файле отдельно проверяй поведение вызовов.

Когда принят strict mode, начало PHP-файла выглядит так:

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
- Один публичный класс на файл по умолчанию.

## Project helpers

Сначала проверь, какие из этих helpers определены проектом или его зависимостями:

```php
user(?string $guard = null): ?\Illuminate\Contracts\Auth\Authenticatable
when(bool $condition, callable $true, ?callable $false = null): mixed
valueOrDefault(mixed $value = null, mixed $default = null, ...$args): mixed
db(?string $connection = null): \Illuminate\Database\ConnectionInterface
```

Если соответствующий helper доступен и обладает нужной семантикой:
- вместо `auth($guard)->user()` предпочитай `user($guard)`;
- для компактных ветвлений в выражениях используй `when(...)`;
- для "значение или дефолт" используй `valueOrDefault(...)`;
- для Query Builder/транзакций вне Eloquent используй `db()` вместо `DB::`.

## FQCN и короткие имена классов

Если проект не установил иной стиль, длинные имена классов из namespace выноси в `use`, в том числе для одной сигнатуры. В исполняемом коде использовать короткое имя; коллизии разрешать осмысленным alias или сохранением FQCN. PHPDoc может сохранять FQCN.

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

| Facade style | Default helper style                                            |
|---|-----------------------------------------------------------------|
| `Auth::user()` / `Auth::guard()` | `auth()->user()` / `auth()` либо проверенный проектный `user()` |
| `Auth::check()` | `auth()->check()`                                               |
| `DB::table('users')` | `db()->table('users')`, если `db()` доступен                    |
| `DB::transaction(fn () => ...)` | `db()->transaction(fn () => ...)`, если `db()` доступен         |
| `Str::of('text')` / `Str::...` | `str('text')` / `str()->...`                                    |
| `Str::uuid()` / `Str::random()` | `str()->uuid()` / `str()->random()`                             |
| `Cache::get('k')` / `Cache::put()` | `cache('k')` / `cache()->put()`                                 |
| `Log::info('msg')` | `logger()->info('msg')`                                         |
| `Response::json(...)` | `response()->json(...)`                                         |
| `Redirect::to(...)` / `route()` | `redirect()->to(...)` / `to_route()`                            |
| `Event::dispatch(new ...)` | `event(new ...)`                                                |
| `Bus::dispatch(new ...)` | `dispatch(new ...)`                                             |
| `Session::get()/put()` | `session()->get()/put()`                                        |
| `App::make(Foo::class)` | `app(Foo::class)`                                               |
| `URL::to(...)` | `url(...)`                                                      |

Там, где эквивалентного helper нет, оставляй подходящий facade или внедрённую зависимость. Проверяй guard, connection, транзакцию и обработку ошибок.

## Imports

Следуй порядку проекта и formatter. Если они не задают порядок, используй описанную здесь группировку по namespace и роли.

- Импорт родительского класса из `extends` — первый среди всех `use`, независимо от его namespace. Это исключение относится к группировке ниже.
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

## Наследование и типы

- В наследуемой фабрике согласуй `: static`, `new static(...)` и `static::...` с контрактом конструкторов потомков. В `final`-классе обычно подходит `self` и `new self(...)`. `self` сохраняет значение для намеренно фиксированного поведения и констант.
- Типы замыканий бери из вызывающего API. `Eloquent\Builder`, `Query\Builder` и relation различаются.
- Если анализатор неверно понимает PHPDoc установленной зависимости, уточняй доказанный тип через существующий `stubFiles`. При обновлении зависимости пересмотри stub. Отсутствующие методы и реальные ошибки таким способом не подавляй.
