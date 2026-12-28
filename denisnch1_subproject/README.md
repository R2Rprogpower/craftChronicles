# «Домашні делікатеси»: документация проекта

Этот каталог — навигационная точка для развития прототипа `HomeDelikates`, его
выноса из CraftChronicles и дальнейшей передачи как самостоятельного продукта.

## Актуальные документы

1. [TODAY_AND_POST_MVP_SCOPE.md](TODAY_AND_POST_MVP_SCOPE.md) — что должно быть
   подготовлено сегодня, что входит в первый operational MVP и что сознательно
   откладывается.
2. [FEATURE_DELIVERY_PLAYBOOK.md](FEATURE_DELIVERY_PLAYBOOK.md) — обязательный
   процесс реализации, проверки и приёмки каждой новой функции.
3. [STANDALONE_TWO_ENVIRONMENTS_DEPLOYMENT.md](STANDALONE_TWO_ENVIRONMENTS_DEPLOYMENT.md)
   — перенос в отдельный репозиторий, CI/CD и ручная настройка staging/production.
4. [MVP_FINAL_TEST_PLAN.md](MVP_FINAL_TEST_PLAN.md) — полный план финальной
   проверки первого MVP и критерии допуска к production.
5. [OPERATIONAL_MVP_IMPLEMENTATION_STATUS_2026-12-28.md](OPERATIONAL_MVP_IMPLEMENTATION_STATUS_2026-12-28.md)
   — фактическое состояние прототипа, доказательства проверок и точная граница
   перед переносом в standalone.
6. [SEO_SMM_ANALYTICS_READINESS.md](SEO_SMM_ANALYTICS_READINESS.md) — SEO и
   social previews первого MVP, минимальный выключенный AnalyticsTracker и
   границы будущего подключения Umami/рекламных систем.
7. [STORE_PLATFORM_GENERALIZATION.md](STORE_PLATFORM_GENERALIZATION.md) —
   варианты превращения магазина в reusable starter, white-label product или
   multi-tenant SaaS, с оценкой сложности и рекомендуемой границей.

## Источники требований

- [CLIENT_REQUIREMENTS_2026-12-22.md](CLIENT_REQUIREMENTS_2026-12-22.md) —
  извлечённые клиентские требования и открытые продуктовые вопросы.
- [IMPLEMENTATION_ROADMAP_2026-12-23.md](IMPLEMENTATION_ROADMAP_2026-12-23.md) —
  подробная последовательность функциональных этапов.
- [NOTIFICATION_ARCHITECTURE.md](NOTIFICATION_ARCHITECTURE.md) — архитектура
  клиентских и внутренних уведомлений.
- [PROJECT_SPEC.md](PROJECT_SPEC.md) — исходная спецификация прототипа. При
  противоречиях более новые требования и roadmap имеют приоритет.

## Зафиксированные решения

- Публичный бренд: **«Домашні делікатеси»**.
- Самостоятельный продукт: Laravel 12, React 19/Vite, PostgreSQL, Redis.
- Два независимых окружения: staging и production.
- Первый релиз допускает ручную «Новую почту», COD/ручную платёжную ссылку и
  ручные операции менеджера.
- Внешние интеграции подключаются через адаптеры и не должны блокировать
  создание или чтение заказа при временном отказе провайдера.
- В первом MVP внешняя аналитика и рекламные пиксели не подключаются; SEO/SMM
  работают, а внутренний AnalyticsTracker остаётся безопасным no-op.
- Ближайшая универсализация ориентируется на reusable single-store starter, а
  не на multi-tenant SaaS.
- Production-секреты никогда не хранятся в Git, документации, issue или чатах.
