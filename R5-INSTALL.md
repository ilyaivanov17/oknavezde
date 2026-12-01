# ОкнаВезде — установка и откат R5

R5 — **полный пакет исходников** (ядро + магазин + блог + правки R1–R5).
Перед установкой обязательно сделайте резервные копии.

---

## 0. Что это за пакет

Архив `OKNAVEZDE-STORE-R5.zip` содержит полное дерево сайта, собранное из
доступных архивов (базовый исходник `OknaVezde_Full_Source_No_Config.zip` +
`R1`–`R4` + исправления `R5`). `config.php` и секреты в пакет **не входят**.

> ВАЖНО. Если на сервере уже работает версия, файлы которой отличаются от
> базового исходника (например, вносились правки вручную), сначала сверьте
> разницу и перенесите свои изменения, затем ставьте R5. Не затирайте
> существующий `config.php`.

## 1. Состав пакета

```
/                        — точка входа, маршруты, SEO-страницы
/admin/                  — панель (заявки, каталог, цены, заказы, блог)
/api/                    — публичные обработчики (lead, prices)
/assets/                 — CSS, JS, favicon
/includes/               — bootstrap, store, blog, ratelimit, header/footer
/modules/                — публичные модули (store, blog, search)
/uploads/blog/           — обложки статей (защита от исполнения)
schema.sql               — базовая схема (price_items, pricing_settings, leads)
seed-prices.sql          — 74 позиции каталога
blog-schema.sql          — схема блога
shop-schema.sql          — таблицы заказов (R1–R4)
shop-schema-r5.sql       — фиксация согласия (R5)
tests/                   — регрессионные тесты и qa_smoke.py
CHANGELOG-R5.md, R5-INSTALL.md, README-TIMEWEB.md, ...
```

## 2. До установки

1. Резервная копия файлов (весь webroot).
2. Резервная копия БД (mysqldump / панель хостинга).
3. Проверить свободное место и доступность PHP 8.4 + MySQL 8.4.
4. Установку выполнять на **staging-копии** (поддомен/копия), не на production.

## 3. Установка

1. Сравните существующий `config.php` с `config.example.php`. Добавьте в
   `config.php` (если ещё нет) необязательные ключи:
   `company_phone`, `company_email`, `company_address`, `company_legal_name`,
   `company_inn`, `company_ogrn`, `consent_version` (по умолчанию
   `2026-11-24-v1`), `storage_dir` (по умолчанию — каталог вне webroot).
2. Загрузите файлы пакета в корень сайта, сохраняя структуру. **Не затирайте
   `config.php`** (его в пакете нет).
3. Импортируйте в ту же БД по порядку (каждый файл идемпотентен):
   - `schema.sql`
   - `seed-prices.sql`
   - `blog-schema.sql`
   - `shop-schema.sql`
   - `shop-schema-r5.sql`
4. Проверьте права: `uploads/blog` доступен для записи PHP-процессом.
5. Проверьте `/`, `/shop`, `/blog`, `/sitemap.xml`, `/admin`, форму заявки,
   корзину, оформление и `/admin/orders`.

## 4. Миграция R5 (фиксация согласия)

Файл `shop-schema-r5.sql` добавляет колонки `consent_version`/`consent_at` в
`shop_orders` и `leads`. Он безопасен для повторного запуска. Код заказов/заявок
работает и до, и после миграции (проверка колонок через information_schema),
но для фиксации согласия миграцию нужно применить.

## 5. Проверка после установки

Запустите из корня сайта (при наличии PHP CLI и pdo_mysql):

```
php tests/php/run_tests.php        # логика без БД
php tests/php/run_db_tests.php     # БД (только чтение)
python3 tests/qa_smoke.py .        # статический smoke-чек
```

Затем вручную:
- тестовый заказ → появление в `/admin/orders` (номер заказа, согласие);
- повторная отправка checkout не дублирует заказ (одноразовый nonce);
- сбой Telegram (пустой токен) не ломает заказ;
- `/sitemap.xml` — валидный XML, содержит `/shop` и `/blog`.

## 6. Откат

**Откат файлов:** восстановить webroot из резервной копии (сделанной в п.2).

**Откат БД:** восстановить дамп из резервной копии. Миграция `shop-schema-r5.sql`
добавляет только две колонки; если дампа нет, их можно оставить — код R4 их
игнорирует, а удаление колонок выполняется вручную:
```sql
ALTER TABLE shop_orders DROP COLUMN IF EXISTS consent_version, DROP COLUMN IF EXISTS consent_at;
ALTER TABLE leads       DROP COLUMN IF EXISTS consent_version, DROP COLUMN IF EXISTS consent_at;
```
(MySQL 8.4 не поддерживает `DROP COLUMN IF EXISTS` — проверяйте наличие через
`information_schema` перед удалением.)

## 7. КНОПКА ОТКАТА HTTPS-редиректа

Если на staging после включения редиректа из `.htaccess` возникло зацикливание —
закомментируйте блок:

```apache
# RewriteCond %{HTTP_HOST} !^edarabota\.ru$ [NC,OR]
# RewriteCond %{HTTPS} off
# RewriteRule ^ https://edarabota.ru%{REQUEST_URI} [R=301,L]
```
и передайте значение переменной `%{HTTPS}` из отчёта хостинга.
