Документация релиза ОкнаВезде Stage B:
- TECHNICAL-REPORT-STAGE-B.md
- TEST-REPORT-STAGE-B.md
- OWNER-DATA-REQUEST-STAGE-B.md
- RISK-REGISTER-STAGE-B.md
- STAGE-B-INSTALL-TIMEWEB.md
- STAGE-B-ROLLBACK-PLAN.md
- CHANGELOG-STAGE-B.md

SQL:
- STAGE-B-PRECHECK.sql (только чтение)
- stage-b-migration.sql (создание новых таблиц; пока не подтверждён MySQL 8.4 тестом)
- STAGE-B-VERIFY.sql (только чтение)
- STAGE-B-ROLLBACK.sql (только чтение; физически ничего не удаляет)

Важно: перед production применением миграция должна быть проверена фактическим импортом в изолированную MySQL 8.4.
