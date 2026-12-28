# Standalone repository и deploy в staging/production

Документ описывает целевую инфраструктуру и ручные действия владельца. Значения
секретов здесь намеренно отсутствуют.

## 1. Целевая архитектура

Один GitHub repository содержит Laravel/React приложение, Dockerfile, Compose,
CI workflows и deploy script. На VPS существуют два независимых base directory:

```text
/opt/home-delikates/staging/
/opt/home-delikates/production/
```

Каждое окружение имеет собственные:

- `.env` и `APP_KEY`;
- PostgreSQL volume/database/user/password;
- Redis/queue namespace;
- persistent upload storage;
- blue/green checkouts и active-state file;
- deploy lock, порты и Caddy site;
- backup destination и retention;
- домен и HTTPS certificate.

Никакие контейнеры, volumes или env-файлы staging не переиспользуются в
production. Production данные никогда не копируются в staging без очистки PII.

## 2. Рекомендуемая Git-модель

- `main` — всегда deployable, после CI автоматически идёт в staging;
- feature branches — только через PR;
- production — ручной `workflow_dispatch` с выбранным commit SHA/tag;
- GitHub Environment `staging` без approval;
- GitHub Environment `production` с required reviewer и deployment protection;
- branch protection: required CI, no force push, no deletion, review для
  auth/payment/data/deploy изменений.

Production должен получать уже проверенный SHA, а не повторно собранную
неидентифицируемую версию.

## 3. Что перенести из CraftChronicles

Перенести только код магазина:

- `app/Modules/HomeDelikates` с последующей нормализацией namespace;
- две группы миграций `hd_*` и новые standalone migrations;
- Blade/React/CSS/assets магазина;
- `config/home-delikates.php`, очищенный от prototype defaults;
- HomeDelikates tests и новые E2E tests;
- релевантные seeders/factories;
- generic Docker/CI/deploy файлы после удаления CraftChronicles-specific queues,
  variables, assets и health assumptions.

Не переносить FamilyChronicles, games, Telegram runtimes других проектов,
общую тему/API, посторонние миграции и чужие данные.

После переноса публичные маршруты становятся `/`, `/api/*`, `/admin/*`.

## 4. Предлагаемые workflows

### `ci.yml`

Запускается для PR и push в `main`:

1. checkout;
2. reproducible Docker build;
3. `composer install` и `npm ci`;
4. Pint `--test`;
5. PHPStan;
6. unit tests;
7. feature tests на PostgreSQL;
8. frontend build и проверка manifest;
9. Playwright smoke/E2E;
10. secret scan и dependency audit без публикации секретов;
11. teardown всегда.

### `deploy-staging.yml`

- зависит от успешного CI для `main`;
- использует GitHub Environment `staging`;
- вызывает тот же versioned deploy script;
- deploy base `/opt/home-delikates/staging`;
- blue/green health gate;
- запускает staging smoke и публикует summary.

### `deploy-production.yml`

- только `workflow_dispatch` или утверждённый release tag;
- обязательный input `ref`/SHA;
- GitHub Environment `production` с approval;
- проверяет, что выбранный SHA проходил CI и staging;
- создаёт backup, разворачивает blue/green, запускает migration/test gate;
- переключает Caddy только после health/smoke;
- сохраняет release metadata и rollback target.

## 5. GitHub variables и secrets

Создать одноимённые entries отдельно в environments `staging` и `production`.

### Secrets

- `VPS_HOST` — адрес сервера;
- `VPS_USER` — непривилегированный deploy user;
- `VPS_SSH_KEY` — отдельный deploy key;
- `DEPLOY_ENV_FILE` — путь к защищённому env-файлу на VPS, если workflow
  использует серверный env;
- `DEPLOY_WEBHOOK_URL` — необязательное уведомление о deploy;
- application/provider secrets добавляются только когда соответствующий adapter
  включён (`LIQPAY_*`, `SMS_*`, `TELEGRAM_*` и т. п.).

### Variables

- `DEPLOY_BASE_DIR`;
- `APP_DOMAIN`;
- `ACME_EMAIL`;
- `BLUE_HTTP_PORT`, `GREEN_HTTP_PORT`;
- `APP_NAME`;
- необязательные backup/retention settings.

Не рекомендуется публиковать pgAdmin наружу. Если он нужен, использовать VPN/SSH
tunnel и отдельную авторизацию; публичный `PGADMIN_DOMAIN` не является
обязательной частью нового проекта.

## 6. Host bootstrap

Владелец выполняет один раз:

1. Создаёт DNS A/AAAA для staging и production.
2. Создаёт deploy user с минимальным `sudo NOPASSWD` только для нужных Caddy/
   systemctl/install операций.
3. Устанавливает Git, Docker Engine, Compose v2, Caddy, curl, flock/util-linux.
4. Создаёт два base directory и выдаёт их deploy user.
5. Создаёт два env-файла с правами `0600`.
6. Настраивает firewall: наружу только SSH, HTTP, HTTPS; БД/Redis не публикуются.
7. Настраивает backup destination вне app volumes.
8. Добавляет GitHub Environment secrets/variables через UI.
9. Запускает staging workflow, затем smoke/restore drill.
10. Только после приёмки staging разрешает первый production workflow.

Секреты вводятся через GitHub/VPS UI или защищённый терминал и никогда не
передаются сообщениями, URL либо аргументами команд, видимыми в логах.

## 7. Обязательные application env keys

`.env.example` должен документировать, но не заполнять реальные значения:

```text
APP_NAME
APP_ENV
APP_KEY
APP_DEBUG=false
APP_URL
LOG_CHANNEL
LOG_LEVEL
DB_CONNECTION=pgsql
DB_HOST
DB_PORT
DB_DATABASE
DB_USERNAME
DB_PASSWORD
CACHE_STORE
QUEUE_CONNECTION
SESSION_DRIVER
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN
REDIS_HOST
REDIS_PASSWORD
REDIS_PORT
FILESYSTEM_DISK
MAIL_MAILER
```

Provider keys добавляются вместе с adapter и disabled-by-default feature flag.

## 8. Blue/green deploy sequence

1. Получить deploy lock.
2. Определить inactive color.
3. Checkout точного SHA в inactive directory.
4. Собрать image/assets из lock-файлов.
5. Запустить inactive stack на loopback-порту.
6. Дождаться health.
7. Запустить тесты на отдельной test DB.
8. Создать backup текущей production DB/uploads.
9. Выполнить forward-compatible migrations.
10. Выполнить smoke inactive stack.
11. Атомарно обновить Caddy upstream и reload.
12. Проверить публичный health/smoke.
13. Зафиксировать active color, SHA, время и migration batch.
14. Остановить старый color после grace period; не удалять backup автоматически.

Deploy не переключает трафик при любом failed gate.

## 9. Rollback и forward-fix

### Без миграции данных

- вернуть Caddy на предыдущий healthy color;
- проверить health и queue;
- записать incident/release result.

### С совместимой миграцией

- переключить старый код, если он понимает новую schema;
- либо быстро выпустить forward-fix.

### С необратимым изменением данных

- остановить записи;
- восстановить проверенный backup в новую БД;
- проверить counts/invariants;
- переключить приложение;
- оформить incident. Автоматический `migrate:rollback` не считается полноценным
  планом восстановления данных.

## 10. Backup и restore

Минимум:

- ежедневный PostgreSQL logical dump;
- ежедневная копия persistent uploads;
- шифрование, off-host destination и retention;
- release backup перед рискованной migration;
- ежемесячный restore drill в изолированном staging namespace;
- журнал: время, размер, checksum, restore result.

Backup без проверенного восстановления не считается рабочим.

## 11. Наблюдаемость и эксплуатация

- application/queue/nginx logs с rotation;
- health uptime check для обоих доменов;
- queue failed jobs и outbox failures;
- disk/volume usage, DB availability, certificate expiry;
- alert без тела заказа, телефона, токена и provider secret;
- documented restart queue, retry failed job, disable provider, enter maintenance,
  rotate credential и restore procedures.

## 12. Передача Enterprise/клиенту

Передача включает:

- repository transfer в организацию клиента;
- назначение owners/reviewers и branch protection;
- повторное создание GitHub Environments и секретов владельцем клиента;
- DNS/VPS/cloud ownership;
- data processing map, retention и backup ownership;
- inventory внешних аккаунтов и договоров без передачи секретов в документах;
- architecture, ADR, runbooks, test evidence и release history;
- session с демонстрацией deploy, rollback, restore и обработки заказа;
- удаление прежних доступов после письменного подтверждения приёмки.

## 13. Acceptance checklist инфраструктуры

- [ ] Чистый clone собирается по README.
- [ ] PR не может merge без required CI.
- [ ] `main` автоматически обновляет staging.
- [ ] Production deploy требует approval и точный SHA.
- [ ] Окружения имеют разные DB/storage/APP_KEY/secrets.
- [ ] DB/Redis не доступны из интернета.
- [ ] Failed health/test не переключает traffic.
- [ ] Rollback проверен на staging.
- [ ] Backup восстановлен в тестовое окружение.
- [ ] Логи не содержат секреты/PII.
- [ ] Новый оператор может выполнить runbook без устных шагов.

