# Совместимость и восстановление

## Небольшой и независимый payload

Передавай минимальные идентификаторы; большие тексты, бинарные данные и списки храни в доступном worker хранилище с подходящим сроком жизни. Небольшой immutable DTO допустим, когда он фиксирует существенный контекст: магазин, версию входа или параметры расчёта.

Не сериализуй `Request`, session, авторизованного HTTP-клиента, service container, открытый файл или секреты. Сервисы получай через `handle()` DI. Права на защищённую операцию проверяй по серверному состоянию, а не по присланному `is_plus` или сохранённому browser state.

При передаче Eloquent учитывай повторную загрузку модели и relationships, а не сохранение прежнего снимка. Ограничения eager-loading нужно восстановить явно; ненужные отношения исключить через поддерживаемый `withoutRelations` / `WithoutRelations`. Удалённую модель обрабатывай согласно контракту: допустимая отмена не равна повреждённой обязательной операции. [Q], [MODEL-RESTORE], [HANDLER]

Изоляцию tenant/owner проверяй явно; не рассчитывай, что сериализация модели сама обеспечит прикладную авторизацию.

## Состояние, квоты и аварийное восстановление

Состояние пользователя не должно зависеть только от Horizon. Для существенного workflow используй уже существующие durable статусы/результат; добавляй промежуточные состояния только при необходимости.

`failed()` должен работать с первоначальным payload и актуальной записью БД: изменения полей внутри `handle()` нельзя считать сохранёнными. И `failed()`, и `finally` нельзя делать единственным способом снять резерв, исправить статус или уведомить: hard kill/OOM может не дать cleanup выполниться. [Q], [WORKER]

Резервирование, подтверждение и возврат квоты/денег защищай стабильным operation/attempt key и terminal guard. Повторный cleanup не должен повторно вернуть ресурс; старая попытка не должна отменить новую. Исход «API успел, worker умер» требует отдельного решения, а не автоматического refund.

Reconciler должен находить просроченные pending/running операции, проверять lease и внешний исход, затем безопасно доводить их до результата. Не перепоставляй всю очередь по возрасту: сначала проверь, не жив ли исполнитель и не совершен ли эффект. Не разрешай recovery обходить отмену, истечение прав или новую revision.

## Совместимость payload и деплой

Очередь хранит контракт сериализации. При изменении класса/namespace, свойств, DTO, типов и формата идентификаторов проверь old producer → new worker и, при rolling deployment, new producer → old worker.

Constructor не выполняется при обычном восстановлении объекта через unserialize. Новый promoted-параметр с constructor default не заполняет свойство старого payload. Nullable-тип **без явного default** также может оставаться неинициализированным. [PHP-PROPERTIES], [PHP-SERIALIZE]

Фрагмент для эволюции существующей job, где `operationId` уже был, а `revision` добавляется:

```php
public ?int $revision = null;

public function __construct(public string $operationId, ?int $revision = null)
{
    $this->revision = $revision;
}
```

Определи, что означает legacy `null`: безопасный старый сценарий, восстановление revision из записи или явный terminal outcome. Не интерпретируй его как разрешение перезаписать любые новые данные. Если используются readonly/custom serialization, этот фрагмент автоматически не переносится.

Сохраняй совместимый старый класс/адаптер до исчерпания старых ready, reserved, delayed и пригодных к replay failed payload. «Прошёл один деплой» не критерий завершения миграции. После смены queue name старую очередь тоже нужно обслужить. Не считай изменение атрибутов `Tries`, `Timeout` или `Backoff` исправлением уже поставленных jobs: соответствующие значения могут оставаться в их старом payload. [PAYLOAD]

Проверь restart долгоживущих workers/Horizon, grace period и process manager; не исполняй production-команды без поручения. Не храни tenant, bearer token и request-specific настройки в singleton/static state между jobs. Временные файлы и ресурсы освобождай; memory/maxJobs/maxTime выбирай по наблюдениям, не вместо исправления утечки.

[Q]: https://laravel.com/docs/queues
[PHP-PROPERTIES]: https://www.php.net/manual/en/language.oop5.properties.php
[PHP-SERIALIZE]: https://www.php.net/manual/en/function.unserialize.php
[WORKER]: https://github.com/laravel/framework/blob/v13.36.0/src/Illuminate/Queue/Worker.php
[PAYLOAD]: https://github.com/laravel/framework/blob/v13.36.0/src/Illuminate/Queue/Queue.php
[MODEL-RESTORE]: https://github.com/laravel/framework/blob/v13.36.0/src/Illuminate/Queue/SerializesAndRestoresModelIdentifiers.php
[HANDLER]: https://github.com/laravel/framework/blob/v13.36.0/src/Illuminate/Queue/CallQueuedHandler.php
