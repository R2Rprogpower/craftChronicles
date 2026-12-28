# Playbook реализации и проверки новой функции

Этот процесс обязателен для любой новой функции, исправления с изменением
поведения, миграции данных или внешней интеграции.

## 1. Вход в работу

Перед кодом создать короткое описание:

- проблема и пользователь;
- бизнес-правило и границы;
- happy path;
- ошибки и исключения;
- затронутые роли и персональные данные;
- acceptance criteria в проверяемой форме;
- что явно не входит в задачу;
- план rollout/rollback для миграций и интеграций.

Если решение зависит от цены, закона, бухгалтера, провайдера или неутверждённого
правила клиента, задача остаётся blocked. В коде можно подготовить интерфейс
адаптера или feature flag, но нельзя выдумывать бизнес-решение.

## 2. Проектирование

### 2.1. Обязательные проверки дизайна

- источник истины находится на сервере, React не является security boundary;
- деньги хранятся целыми копейками, вес — целыми граммами;
- внешние ID сохраняются вместе с читаемым snapshot;
- публичные токены непредсказуемы и имеют ограниченный scope;
- повтор запроса, webhook или job не создаёт двойной эффект;
- состояние заказа меняется через явные переходы;
- деньги, остатки, вес, доступы и ручные решения аудируются;
- внешняя интеграция имеет timeout, retry, circuit/manual fallback;
- секреты поступают только из environment/secret store;
- персональные данные не попадают в exception message, CI artifact и обычный лог.

### 2.2. Миграции

- только forward-compatible schema change на первом deploy;
- тяжёлый backfill отделяется от schema migration;
- код временно понимает старое и новое состояние при необходимости;
- rollback не предполагает магическое восстановление удалённых данных;
- перед необратимой миграцией создаётся backup;
- миграция проверяется на копии staging-данных без production PII.

### 2.3. Внешние сервисы

Каждый провайдер реализует внутренний интерфейс (`PaymentProvider`,
`ShippingProvider`, `OtpProvider`, `NotificationChannel`) и тестовый fake.
Контроллеры и доменные сервисы не должны знать SDK конкретного провайдера.

## 3. Ветка и pull request

Рекомендуемый поток:

1. Создать issue/задачу с acceptance criteria.
2. Ветка `feat/<slug>`, `fix/<slug>` или `chore/<slug>`.
3. Делать небольшие логические commits без секретов и generated runtime files.
4. Обновить код, тесты, `.env.example` и операторскую документацию вместе.
5. Открыть PR в `main`; прямой push в защищённый `main` запрещён.
6. Получить зелёный CI и review для money/auth/data/deploy изменений.
7. Merge разворачивает staging; production получает только одобренный commit/tag.

PR должен отвечать: что изменилось, как проверить, какая миграция, какой риск,
как откатить, какие новые variables/secrets требуются.

## 4. Локальная проверка до commit

Минимум:

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse -c phpstan.neon --memory-limit=1G
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
npm ci
npm run build
```

Для изменённого пользовательского потока также запускается соответствующий
Playwright test. Локальный Docker запускается только после явного разрешения
владельца рабочей среды; CI всё равно обязан проверить контейнерную сборку.

## 5. Тестовая пирамида функции

### Unit

- расчёты веса/денег, переходы состояний, даты, policies;
- граничные значения и инварианты;
- fake providers и mapper внешних ответов.

### Feature/API

- server-side validation;
- authentication/authorization и прямой запрещённый запрос;
- транзакция БД и audit/outbox;
- idempotency, rate limit, CSRF/signature;
- failure и timeout провайдера.

### Browser/E2E

- основной пользовательский сценарий;
- мобильный viewport и keyboard flow;
- ошибки формы и восстановление состояния;
- admin direct URL, refresh и возврат к фильтрованному списку.

### Non-functional

- отсутствие секретов/PII в логах;
- accessibility для изменённых экранов;
- разумный performance budget;
- конкурентные запросы для резервов, оплаты и webhooks.

## 6. Проверка на staging

После merge:

1. Зафиксировать commit SHA и deploy run.
2. Проверить health endpoint и миграции.
3. Выполнить smoke: storefront, catalog API, admin login, создание тестового
   заказа, очередь менеджера, обновление статуса, загрузка изображения.
4. Проверить feature-specific acceptance criteria.
5. Проверить queue worker, outbox и отсутствие новых ошибок.
6. Проверить негативный сценарий и manual fallback.
7. Приложить test evidence к release/issue без PII.

## 7. Production release

До approval:

- CI и staging acceptance зелёные;
- backup создан и валиден;
- миграция оценена по времени и блокировкам;
- feature flag/default безопасны;
- rollback-команда и ответственный известны;
- customer-facing текст и legal copy утверждены;
- новый секрет внесён в правильный GitHub Environment, но не отображён в логах.

После deploy:

- health + smoke;
- проверка queue/scheduler;
- одна безопасная синтетическая транзакция либо чтение;
- мониторинг ошибок и бизнес-инвариантов;
- release note с SHA и известными ограничениями.

## 8. Definition of Done

Функция готова, когда одновременно выполнено:

- acceptance criteria подтверждены;
- happy path и ключевые ошибки автоматизированы;
- серверная валидация и permissions проверены;
- миграция и rollback/forward-fix описаны;
- внешняя интеграция имеет fake и fallback;
- mobile, keyboard и украинская копия проверены;
- документация пользователя/оператора обновлена;
- staging acceptance пройден;
- нет необъяснённых skipped/flaky tests;
- секреты и PII отсутствуют в Git/логах/artifacts;
- известные ограничения записаны в backlog/post-MVP.

## 9. Шаблон отчёта

```text
Feature:
Commit/tag:
Environment:
Acceptance criteria: PASS/FAIL
Automated tests:
Manual scenarios:
Migration/backup:
Fallback verified:
Security/access checks:
Accessibility/mobile:
Known limitations:
Evidence links:
Approver/date:
```

