# «Домашні делікатеси»: архитектура и включение уведомлений

Статус: проектная спецификация; конкретные названия полей/команд уточняются при реализации

## 1. Цели

Система должна:

1. позволять покупателю выбрать Telegram, WhatsApp, Viber, SMS или email;
2. уведомлять покупателя о событиях его заказа;
3. уведомлять владельца/менеджеров во внутренней Telegram-группе;
4. позволять подключать провайдеры позже без изменения order workflow;
5. не терять бизнес-событие при временном сбое внешнего API;
6. иметь журнал попыток, retry, fallback и ручную повторную отправку.
7. принимать запросы виджета обратной связи и уведомлять о них внутреннюю команду.

## 2. Поток события

```text
Изменение заказа
  → domain event
  → notification outbox в той же DB-транзакции
  → queue job
  → recipient + template + routing policy
  → channel adapter
  → provider API
  → delivery attempt/result
  → retry, fallback или manual action
```

Прямой вызов Telegram/WhatsApp/Viber/SMS/email API из контроллера заказа запрещён: внешний timeout не должен откатывать либо дублировать заказ.

## 3. Данные

### Customer contact point

- customer ID;
- channel: `telegram`, `whatsapp`, `viber`, `sms`, `email`;
- нормализованный телефон, email либо Telegram username как contact hint;
- provider recipient ID: например Telegram `chat_id` после привязки;
- verified/connected timestamp;
- consent timestamp/version;
- enabled/disabled и причина;
- last delivery status.

### Communication preference

- customer ID;
- preferred channel;
- fallback channel;
- transactional opt-in/opt-out;
- timestamps.

Заказ сохраняет снимок выбранного канала и маскированного контакта, чтобы последующее изменение профиля не меняло историю заказа.

### Notification event/outbox/attempt

- стабильный event ID и type;
- related entity/type/ID;
- template name/version;
- recipient/contact point;
- channel и provider;
- idempotency/deduplication key;
- scheduled/attempted/delivered/failed timestamps;
- provider message ID;
- безопасный error code без secret/PII dump;

### Callback request

- публичный непрогнозируемый ID;
- полное имя;
- признак желаемого звонка и телефон для звонка при необходимости;
- выбранный канал и контакт;
- рабочий статус менеджера;
- связанное событие `callback.created`, записанное в outbox в одной транзакции с запросом.
- fallback relation.

## 4. Telegram: важное ограничение

Telegram-бот не может начать личный диалог только по username или номеру телефона. Пользователь должен сам открыть бот и выполнить действие.

Рекомендуемый flow:

1. checkout создаёт короткоживущий одноразовый connection token;
2. показывает кнопку `Підключити Telegram` с deep link вида `https://t.me/<bot_username>?start=<opaque-token>`;
3. пользователь открывает бот и нажимает Start;
4. webhook получает `chat_id` и одноразовый token;
5. сервер атомарно связывает chat ID с правильным клиентом, инвалидирует token и отправляет подтверждение;
6. checkout получает connected status и разрешает Telegram как доставляемый канал.

Username/номер можно сохранить для ручной связи менеджера, но нельзя считать адресом автоматической bot-доставки.

## 5. Внутренняя Telegram-группа

Это отдельный recipient от customer chats. Минимальные event subscriptions:

- `order.created`;
- `order.attention_required`;
- `order.customer_unreachable`;
- `payment.failed`;
- `payment.expiring`;
- `notification.failed`;
- `claim.created`;
- `integration.manual_action_required`.

Сообщение содержит ссылку на соответствующий admin-screen, публичный номер заказа, краткую причину и безопасный минимум клиентских данных.

## 6. Что понадобится для включения Telegram после реализации

### 6.1. Бот

1. Владелец создаёт бота через официальный BotFather.
2. Полученный token вводится только через защищённый механизм секретов хоста. Не отправлять token в чат, issue, документацию или командную строку и не сохранять в БД.
3. В admin `Інтеграції → Telegram` указывается публичный username бота и ссылка на сохранённый секрет, если платформа поддерживает SecretRef.
4. Приложение регистрирует webhook на выделенный HTTPS endpoint и проверяет secret header/signature policy реализации.
5. Выполняется health check без отображения token.

### 6.2. Группа владельца/менеджеров

1. Создать отдельную production-группу; для тестовой среды рекомендуется отдельная группа.
2. Добавить бота и дать только минимальные права, необходимые для публикации сообщений.
3. Отправить тестовое сообщение/команду, чтобы приложение безопасно определило group `chat_id`, либо ввести chat ID вручную из доверенного operator flow.
4. Сохранить chat ID в настройках интеграции.
5. Выбрать события и включить группу.
6. Нажать `Надіслати тестове сповіщення` и убедиться, что admin показывает `delivered`.

Для включения требуются **bot token + group chat ID**, а не только bot ID.

### 6.3. Покупатели

1. Включить customer Telegram channel в admin.
2. Checkout предлагает deep-link connection flow.
3. До подключения Telegram используется явно указанный fallback.
4. Покупатель может отключить связь; следующий checkout предлагает подключение заново.

## 7. WhatsApp и Viber

- использовать только официальные Business API/утверждённого провайдера;
- зафиксировать opt-in и purpose;
- учитывать ограничения первого сообщения и template approval;
- не обещать доставку только по факту существования номера;
- держать provider-specific ID и ошибки внутри adapter, а не в order service.

## 8. SMS и email

- SMS является рекомендуемым fallback для подтверждённого телефона;
- email используется при валидном адресе и согласии;
- OTP и транзакционные уведомления должны иметь разные rate-limit/template policies;
- unsubscribe не должен блокировать строго необходимые service/security сообщения, если это разрешено утверждённой юридической политикой.

## 9. Admin UI

Раздел `Сповіщення`:

- фильтры по заказу, событию, каналу, provider и статусу;
- detail попытки без полного secret/PII dump;
- manual resend/fallback с аудитом;
- ссылка на заказ/клиента.

Раздел `Інтеграції`:

- enabled/disabled;
- configured/not configured;
- last health check;
- очередь/ошибки;
- test notification;
- выбранные internal group events;
- bot/provider identifiers без отображения credentials.

## 10. Безопасность и приватность

- bot/API tokens — только protected secret store/environment reference;
- customer chat IDs и контакты считаются персональными данными и защищаются на уровне хранения и доступа;
- connection token случайный, одноразовый, короткоживущий и не содержит customer/order ID в открытом виде;
- webhook проверяет authenticity и имеет rate limit/replay protection;
- логи маскируют телефоны/email/usernames и не содержат payload provider целиком;
- owner/manager actions аудируются;
- предусмотрены disconnect, data retention и удаление/анонимизация по утверждённой политике.

## 11. Документация, обязательная к завершению реализации

1. Пошаговое включение каждого provider в test и production.
2. Telegram bot/group/customer connection guide со скриншотами admin UI.
3. Список событий и примеры украинских шаблонов.
4. Матрица fallback и retry.
5. Ротация/revocation credentials без простоя.
6. Troubleshooting: webhook, permission, invalid chat ID, blocked bot, template rejection, quota/rate limit.
7. Operator runbook для failed queue и manual resend.
8. Data-retention и privacy notice для contact points/chat IDs.
