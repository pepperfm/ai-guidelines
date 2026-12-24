# Data Access

## Direct access / `Arr::get()` / `data_get()`

Главный принцип:
- guaranteed key -> прямой доступ;
- optional array key -> `Arr::get(...)`;
- mixed/object path -> `data_get(...)`.

```php
$email = $validated['email'];
$query = Arr::get($payload, 'q');
$name = Arr::get($payload, 'user.profile.name');
$title = data_get($item, 'meta.title');
```

Плохо по умолчанию:

```php
$query = $payload['q'] ?? null;
$title = $payload['meta']['title'] ?? null;
```

Для мягкого преобразования переиспользуй доступный API проекта с нужной семантикой. Сигнатуры пакетных макросов сверяй с навыком библиотеки.

## `blank()` / `filled()` / `null` / `empty()`

По умолчанию:
- "пусто / заполнено" -> `blank()` / `filled()`;
- именно `null` -> `=== null` / `!== null`;
- `empty()` в основном допустим для явной проверки пустого массива.

```php
if (blank($title)) {
    return;
}

if (filled($payloadName)) {
    // ...
}

if ($user === null) {
    // ...
}

if (empty($items)) {
    // array is empty
}
```

## `Collection` vs `array`

Главный принцип:
- fluent transformations -> `Collection`;
- boundary / contract / native PHP -> `array`;
- не прыгай `Collection -> array -> Collection` без причины.

```php
$emails = $users->pluck('email')->filter()->values();

$names = collect($payload)
    ->pluck('name')
    ->filter()
    ->values();

return $names->all(); // if contract is array
```

Нормальный переход в массив:

```php
$names = $users->pluck('name')->filter()->values()->all();

sort($names);

return $names;
```

```php
return $users->pluck('name')->filter()->sort()->values()->all();
```

## Eloquent access patterns

Предпочтения по умолчанию:
- наличие записей -> `->exists()`
- отсутствие записей -> `->doesntExist()`
- один scalar из запроса -> `->value(...)`
- одна nullable-модель -> `->first()` / `->find()`
- одна обязательная модель -> `->firstOrFail()` / `->findOrFail()`
- одна запись по условию -> `->firstWhere(...)`
- список значений с переходом в массив -> `->pluck(...)->all()`

```php
if (User::query()->where('email', $email)->doesntExist()) {
    // ...
}

$email = User::query()->whereKey($id)->value('email');

$user = User::query()->firstWhere('email', $email);

$post = Post::query()->findOrFail($id);

$ids = User::query()->pluck('id')->all();
```

Сверяй поведение при отсутствии записи. `firstOrFail()` и `findOrFail()` меняют nullable-результат на исключение. Выбирай по контракту, включая обработку ошибок и HTTP-ответ.

## Ключи, сортировка и отношения

- Когда нужен настроенный первичный ключ Eloquent-модели, по умолчанию используй `$model->getKey()` или `$model?->getKey()`. Явный атрибут, route key и внешний ID могут иметь другую семантику. В строковой интерполяции и конкатенации допустимо оставить `$model->id`, если это нужное поле строки. Доступ к полям DTO, SQL-строки и внешнего payload определяется их контрактом.
- Для сортировки предпочитай `latest($column)` / `oldest($column)`, сохраняя колонку и дополнительные условия порядка.
- Убирай cast атрибута только если модель или DTO уже гарантирует тип. Агрегаты `sum()` / `max()` не проходят через cast атрибута модели. У строки из внешнего источника проверяй допустимый набор значений до преобразования. Обязательное целое из внешнего контракта сначала валидируй, чтобы неверный ввод не стал значением по умолчанию.
- Для настоящей Eloquent-связи сохраняй return type и generic PHPDoc. Допустимо оставить существующий FQCN связи. В PHPDoc модели используй `@property` для типов отношений. Требование к FK определяется бизнес-инвариантом и схемой, включая soft references.

```php
/** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Account, $this> */
public function account(): \Illuminate\Database\Eloquent\Relations\BelongsTo
{
    return $this->belongsTo(Account::class);
}
```

Для версий формата или алгоритма, выбираемых в runtime, используй именованные константы или backed enum и один источник текущего значения. Сохраняй исторические scalar values. В миграции фиксируй значение, применимое к состоянию её схемы и данных.
