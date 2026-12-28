# Финальный test plan первого operational MVP

## 1. Назначение

План используется для release candidate, в котором реализованы весовой заказ,
ручное взвешивание/комплектация, резервы, ручная доставка/оплата, коммуникационный
outbox и рабочая админка. Он не подтверждает готовность автоматических LiqPay,
ПРРО или Nova Poshta интеграций, пока они не реализованы отдельными фичами.

## 2. Test environments

### CI

- чистая ephemeral PostgreSQL database;
- fake providers;
- фиксированное время/часовой пояс для date rules;
- unit, feature, build, static analysis и browser tests.

### Staging

- production-like Compose, queue, Redis, Caddy и HTTPS;
- отдельные test provider accounts либо fake/sandbox;
- синтетические клиенты без реальных PII;
- проверка deploy, backup, restore и rollback.

### Production smoke

- только безопасные read checks и заранее согласованный synthetic order;
- никаких тестовых сообщений реальным клиентам;
- никаких destructive/refund сценариев на реальных данных.

## 3. Entry criteria

- scope и acceptance criteria заморожены для RC;
- все migrations reviewены и применяются на пустой и обновляемой БД;
- CI зелёный на точном SHA;
- нет unresolved critical/high security defects;
- legal/public copy имеет владельца утверждения;
- manual fallbacks документированы;
- rollback и backup готовы;
- тестовые данные и accounts подготовлены.

## 4. Автоматические quality gates

Обязательные, без ignored failures:

- Pint;
- PHPStan;
- unit tests;
- feature/API tests;
- frontend production build;
- Playwright critical path;
- dependency/security scan;
- migration fresh + upgrade test;
- secret scan;
- coverage отчёт как диагностический сигнал; критичные доменные правила должны
  иметь прямые тесты независимо от общего процента.

## 5. Функциональная матрица

### 5.1. Каталог

- активные товары видимы, скрытые не видимы;
- category/search/filter корректны и комбинируются;
- название, состав, хранение, срок, фото и alt доступны;
- цена показана за 100 г;
- нет товара/остатка — нельзя заказать прямым API;
- изменение цены между открытием корзины и checkout безопасно перепроверяется.

### 5.2. Весовая корзина

- минимум 300 г;
- шаг 100 г;
- 299, 301 и отрицательное значение отклоняются сервером;
- несколько строк и повтор одного товара объединяются/обрабатываются по правилу;
- ориентировочная сумма округляется в копейках без float;
- stale/удалённый product/variant не создаёт неконсистентный заказ.

### 5.3. Checkout

- обязательные поля, нормализация телефона, украинские ошибки;
- минимальная сумма 300 грн по утверждённому правилу;
- повторный submit с тем же idempotency key создаёт один заказ;
- другой payload с тем же key отклоняется;
- выбранный канал/контакт и fallback сохраняются snapshot;
- privacy/offer consent version сохраняется;
- публичный order token нельзя подобрать по последовательному ID.

### 5.4. Остатки и резервы

- создание заказа атомарно резервирует граммы;
- два конкурентных заказа не резервируют один остаток дважды;
- отмена освобождает резерв один раз;
- повторная job/callback не освобождает второй раз;
- изменение/удаление позиции корректирует резерв;
- ручная inventory correction требует причины и автора;
- история движений сходится с текущим остатком.

### 5.5. Взвешивание и сумма

Для желаемых 300 г:

- 240, 300 и 360 г проходят без exception;
- 239 и 361 г требуют решения;
- фактический вес пересчитывает строку и итог на сервере;
- >20% нельзя завершить без согласия/замены/удаления/hold;
- замена сохраняет историю исходной позиции;
- удаление не стирает audit;
- деньги и вес не редактируются обходным прямым запросом.

### 5.6. Менеджерский процесс

- новая заявка появляется в очереди;
- фильтры/search/sort/page сохраняются в URL;
- detail выдерживает refresh и back-to-list;
- сценарии согласен, замена, удаление, не дозвонились, hold;
- печатный лист, если входит в RC;
- status transitions запрещают нелегальные переходы;
- каждое решение содержит actor/time/old/new/reason.

### 5.7. Доставка и оплата manual MVP

- отделение/адрес валидируются и сохраняются snapshot;
- ручная ТТН недоступна до нужной стадии и аудируется;
- сбой внешнего lookup не уничтожает корзину;
- COD eligibility проверяется сервером;
- ручная платёжная ссылка создаётся только после точного итога;
- ручная отметка оплаты требует прав и audit;
- отмена после/до оплаты соответствует явно утверждённому правилу.

### 5.8. Коммуникации и callbacks

- Telegram/WhatsApp/Viber/SMS/email показывают правильное поле контакта;
- Telegram username не считается bot delivery без chat ID;
- создание заказа пишет customer/admin event в outbox;
- callback widget создаёт заявку даже при выключенных providers;
- retry одного события не создаёт дубль;
- failure primary channel виден и разрешает ручной fallback;
- message body, phone и secret не попадают в обычные технические логи.

### 5.9. Admin и роли

- unauthenticated redirect и rate-limited login;
- session ID меняется после login; logout инвалидирует session;
- owner и manager видят только разрешённые действия;
- скрытая кнопка дополнена server-side запретом прямого запроса;
- products/categories/attributes CRUD валидирует вход;
- upload принимает только разрешённые тип/размер и не исполняется;
- Inventory, Customers, Claims, Notifications, Integrations, Team, Settings,
  Audit либо полностью работают в заявленном scope, либо явно помечены post-MVP
  и не создают ложного впечатления готовности.

### 5.10. Публичные страницы

- контакты, доставка/оплата, возврат, privacy, оферта доступны по прямым URL;
- footer links корректны;
- согласия ссылаются на версию документа;
- украинская копия согласована; отсутствуют старые «Вкусный узелёк» и
  `/denisnch1` в пользовательском интерфейсе standalone.

### 5.11. SEO, SMM и выключенная аналитика

- главная, категории и товары имеют отдельные canonical URL и серверные
  title/description/Open Graph;
- sitemap содержит только опубликованные публичные URL;
- staging, admin, cart, checkout и order status гарантированно `noindex`;
- Product/Offer/BreadcrumbList/Organization JSON-LD проходит validation;
- social preview использует абсолютные URL и доступное изображение 1200x630;
- UTM query parameters не меняют canonical и не ломают checkout;
- `NoopAnalyticsTracker` не выполняет внешних запросов;
- bundle/HTML не содержит Umami, GA4/Ads, Meta, TikTok, Clarity scripts или
  реальных provider IDs;
- отсутствие analytics-конфигурации не влияет на каталог и заказ.

## 6. Security tests

- CSRF для state-changing web endpoints;
- IDOR: чужой заказ/claim недоступен по ID/token;
- mass assignment и неожиданные поля;
- brute force/rate limits login, callback, order и будущий OTP;
- SQL/XSS в search, customer fields, comments и admin output;
- upload MIME/content/extension/size/path traversal;
- session cookie Secure/HttpOnly/SameSite;
- webhook signature/replay для реализованных providers;
- dependency vulnerabilities triaged;
- `.env`, logs, backups, source maps и debug endpoints недоступны публично;
- `APP_DEBUG=false`, stack trace не раскрывается;
- DB/Redis/pgAdmin не доступны извне.

## 7. Accessibility, UX и compatibility

- 320, 375, 768, 1024 и desktop viewport;
- Chrome/Chromium, Firefox и Safari/WebKit smoke;
- keyboard-only navigation, visible focus, modal/drawer trap and escape;
- labels, errors, headings, landmarks и accessible names;
- contrast и zoom 200%;
- touch targets и экранная клавиатура checkout;
- slow network, refresh, back/forward и double tap submit;
- понятная разница ориентировочной и фактической суммы.

## 8. Performance и resilience

- storefront и catalog performance budget фиксируется до release;
- оптимизированные изображения и отсутствие чрезмерного JS bundle;
- pagination для admin lists/outbox/audit;
- queue restart не теряет event;
- provider timeout не держит HTTP request бесконечно;
- DB restart/Redis restart дают контролируемую ошибку и восстановление;
- disk-full/failed upload диагностируется без частичной записи заказа;
- concurrent reservations и duplicate jobs проверены нагрузочным сценарием;
- health endpoint не сообщает success при обязательной недоступной зависимости.

## 9. Infrastructure tests

- deploy нового SHA в inactive color;
- failed build/test/health не переключает Caddy;
- успешное переключение сохраняет sessions по принятой политике;
- queue использует новый код после deploy;
- scheduler, если нужен, имеет ровно один active instance;
- rollback на предыдущий color;
- migration с backup;
- restore DB/uploads в отдельное staging окружение;
- certificate, redirect HTTP→HTTPS и security headers;
- production и staging volumes/DB/secrets не пересекаются.

## 10. Data migration tests

- fresh install создаёт корректную schema и seed baseline;
- upgrade из текущих `hd_*` migrations сохраняет продукты, изображения, заказы,
  позиции, callbacks и outbox;
- старые публичные IDs остаются уникальны;
- uploaded images доступны после переноса storage;
- counts, суммы и orphan checks совпадают до/после;
- повторный запуск backfill идемпотентен;
- демонстрационные данные не попадают в production без явного флага.

## 11. UAT владельца/менеджера

Владелец самостоятельно проходит:

1. Добавляет товар, фото, цену и остаток.
2. Покупатель создаёт заказ на несколько весовых позиций.
3. Менеджер видит заказ, вводит фактический вес в пределах допуска.
4. Для другой позиции создаёт отклонение >20%, фиксирует звонок и замену.
5. Фиксирует точный итог, ручную оплату и ТТН.
6. Проверяет историю, outbox и клиентскую status page.
7. Отменяет тестовый заказ и сверяет возврат резерва.
8. Manager пытается выполнить owner-only действие и получает отказ.
9. Обрабатывает callback при выключенном провайдере.
10. Выполняет rollback/restore drill вместе с оператором.

## 12. Severity и release decision

- **Blocker:** потеря/утечка данных, неверные деньги/остатки, обход auth, deploy не
  восстанавливается. Release запрещён.
- **Critical:** основной заказ/взвешивание/оплата/доставка недоступны без
  приемлемого fallback. Release запрещён.
- **Major:** значимый сценарий нарушен, но безопасный документированный fallback
  существует. Нужны владелец, срок и явное принятие риска.
- **Minor:** косметика/редкий UX без влияния на данные и доступы. Допускается с
  backlog item.

## 13. Exit criteria

- все обязательные gates PASS;
- 0 Blocker/Critical;
- Major только с письменным risk acceptance;
- UAT подписан владельцем;
- rollback и restore проверены;
- known limitations опубликованы;
- точный SHA/tag, test report и migration version записаны;
- monitoring/alerts активны;
- production secrets и домены проверены ответственным оператором.

## 14. Финальный test report

```text
Release candidate / SHA:
Date / testers:
CI run:
Staging deploy:
Automated suites:
Functional matrix:
Security:
Accessibility/compatibility:
Performance/resilience:
Migration/backup/restore:
UAT:
Open defects by severity:
Known limitations:
Rollback target:
Decision: GO / NO-GO
Approvers:
```
