# «ОкнаВезде» — пакет аудита и изменений Stage A

Пакет подготовлен по приложенному ZIP `OKNAVEZDE-STORE-R10-stage10(1).zip` и сопровождающему исследованию.

## Документы

- [TECHNICAL-AUDIT.md](TECHNICAL-AUDIT.md) — архитектура, риски, ограничения тестов.
- [ROUTES-MAP.md](ROUTES-MAP.md) — фактическая карта URL и обработчиков.
- [CONTENT-AUDIT.md](CONTENT-AUDIT.md) — наполнение страниц, причины пустоты, приоритеты.
- [SEO-AUDIT.md](SEO-AUDIT.md) — meta/canonical/robots/sitemap/schema.
- [CONTENT-PLAN.md](CONTENT-PLAN.md) — 40 редакционных брифов, не опубликованных статей.
- [OWNER-DATA-REQUEST.md](OWNER-DATA-REQUEST.md) — список фактов и документов, которые должен предоставить владелец.
- [CHANGELOG.md](CHANGELOG.md) — перечень изменений и новых файлов.
- [TEST-REPORT.md](TEST-REPORT.md) — выполненные и заблокированные проверки.
- [UPDATE-INSTRUCTIONS.md](UPDATE-INSTRUCTIONS.md) — установка, staging и откат.
- [NEXT-STAGE.md](NEXT-STAGE.md) — рекомендуемый порядок этапов B–H.

Отдельный архив `OKNAVEZDE-R10-STAGE-A-ROLLBACK-SOURCE.zip` содержит оригинальные версии изменённых файлов для отката.

## Итог Stage A

Аудит кода и безопасный патч выполнены. Новых миграций БД нет. Расчёт стоимости, прайс, API, авторизация и защищённые бизнес-функции не изменялись.

**Важно:** архив не является автономной установкой. `config.php`, рабочая БД, пользовательские данные и реальные материалы компании не предоставлены. DB integration и HTTP end-to-end требуют staging с `pdo_mysql` и MySQL 8.4.
