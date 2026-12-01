# TEST-REPORT.md — проверка Stage A

**Дата:** 26.11.2026  
**Среда:** локальная Linux-среда, PHP CLI 8.4.24, Node.js 22.16.0.  
**Внимание:** это не staging Timeweb и не production; реальная MySQL-БД недоступна.

## Успешно выполнено

| Проверка | Результат | Комментарий |
|---|---|---|
| Валидация ZIP источника | PASS | `testzip()` без CRC-ошибок; 73 файловых элемента; нет опасных путей |
| PHP синтаксис | PASS | `php -l`: 23 PHP-файла |
| JavaScript синтаксис | PASS | `node --check`: 4 JS-файла |
| PHP unit tests | PASS | `tests/php/run_tests.php`: 62 теста, 0 ошибок |
| Static smoke | PASS | `tests/qa_smoke.py <project-dir>` — все имеющиеся проверки и новые Stage A assertions прошли |
| Роутинг/статические проверки безопасности | PASS (static) | Проверены исходные rewrite/CSRF/rate-limit/consent/no-store/robots и ключевые guardrails по коду |
| Проверки Stage A SEO data gating | PASS (static) | Условные URL sitemap, noindex пустых разделов, разделение 404/503, draft importer |

## Не выполнено / блокировано средой

| Проверка | Статус | Причина и следующий шаг |
|---|---|---|
| DB integration tests | BLOCKED | `php tests/php/run_db_tests.php` завершился сообщением `could not find driver`; установить/включить `pdo_mysql`, создать отдельную тестовую БД и `config.php` вне архива |
| Выполнение SQL-миграций | NOT RUN | Нет MySQL-сервера и живой схемы; проверять на staging после дампа |
| Сценарии API и сессий | NOT RUN | Нужны PHP web SAPI, сессии, БД и корректная конфигурация |
| Реальные HTTP-коды/заголовки | NOT RUN | Локально не развернут Apache/Timeweb; проверить 503/404, canonical, X-Robots-Tag, rewrite на staging |
| End-to-end заказ | NOT RUN | Не создавать реальные заказы без тестового окружения и отдельной БД; проверить серверный пересчёт, consent, nonce, уведомления на staging |
| Admin auth и роли | STATIC ONLY | Кодовые проверки есть; нужна ручная проверка сеансов и DB пользователя на staging |
| Загрузка/отображение изображений | STATIC ONLY | Реальные файлы и доступ к хостингу/CDN отсутствуют |
| Sitemap против live URL | NOT RUN | Требуется запустить `/sitemap.xml` на БД с фактическими статусами |
| Search Console/Метрика | NOT RUN | Доступы и выгрузки не предоставлены |
| Mobile/Accessibility | STATIC ONLY | Наличие меню/ARIA/reduced motion подтверждено тестом исходников; ручной тест устройства/Lighthouse не запускался |

## Команда повторного локального тестирования

```bash
cd /path/to/extracted-package
python3 tests/qa_smoke.py "$PWD"
php tests/php/run_tests.php
php tests/php/run_db_tests.php  # только при доступном config.php и pdo_mysql
```

В smoke-наборе есть явная оговорка: выполнение SQL, сессии, API-интеграции и реальные HTTP headers требуют staging с MySQL 8.4 / Timeweb. Не трактовать static PASS как end-to-end PASS.
