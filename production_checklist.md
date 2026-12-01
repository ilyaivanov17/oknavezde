# ОкнаВезде — чек-лист готовности к production (R6)

Выполнять на staging-копии, только затем на production. Не пропускать пункты.

## A. Данные и конфигурация
- [ ] `config.php` заполнен реальными параметрами БД; секреты не в публичных файлах.
- [ ] В public_html НЕТ файлов `config.php.*`, `.htaccess.backup-*`, дампов и логов
      (все резервные копии хранятся вне webroot).
- [ ] Внесены `company_legal_name`, `company_inn`, `company_ogrn`, `company_phone`,
      `company_email`, `company_address` (только реальные).
- [ ] Задана `consent_version`; ID Яндекс.Метрики/Вебмастера (не выдуманы).
- [ ] Текст политики конфиденциальности заполнен и утверждён → снять `noindex` с `/privacy`.

## B. База данных
- [ ] Резервная копия БД создана до любых миграций.
- [ ] Импортированы по порядку: schema.sql, seed-prices.sql, blog-schema.sql,
      shop-schema.sql, shop-schema-r5.sql (каждый идемпотентен).
- [ ] `price_items` = 74 позиции; `pricing_settings` = 4 категории.
- [ ] Колонки согласия есть в `shop_orders` и `leads` (`run_db_tests.php`).

## C. Функциональные проверки
- [ ] `/`, `/shop`, `/shop/configure?id=...`, `/cart`, `/checkout`, `/order/complete`.
- [ ] Тестовый заказ создан, виден в `/admin/orders` (номер + согласие).
- [ ] Повторная отправка checkout НЕ дублирует заказ; сбой Telegram не ломает заказ.
- [ ] Форма заявки `/` → заявка в `/admin`; лимиты не блокируют обычного посетителя.
- [ ] Вход в админку: 5+ неверных паролей → блокировка (сессия), 10+/IP → блокировка.
- [ ] Выход из админки — POST с CSRF; GET не завершает сеанс.
- [ ] Дашборд `/admin` показывает счётчики; экспорт CSV работает для заявок и заказов.
- [ ] `/blog`, статья (время чтения, «Поделиться», похожие), категория, теги.
- [ ] `/feed.xml` — валидный RSS; `<link rel="alternate">` на страницах блога.
- [ ] Поиск: `%`, `_`, `!` воспринимаются как обычные символы.
- [ ] `/sitemap.xml` — валидный XML с `/shop` и `/blog`.

## D. Безопасность
- [ ] `php -l` и `tests/qa_smoke.py` — без ошибок.
- [ ] Прямой доступ к `/includes/`, `/modules/`, `/admin/*.php`, `/_audit`, `/_build` — 403.
- [ ] `config.php`, `config.php.*`, `.htaccess*`, `*.sql`, `*.log`, `*.md` — недоступны по HTTP.
- [ ] Заголовки: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
      `Permissions-Policy`; admin — `Cache-Control: no-store` + `X-Robots-Tag`.
- [ ] Cookie сессии: `HttpOnly`, `SameSite=Lax`, `Secure` при HTTPS.
- [ ] `display_errors=off`, ошибки не утекают посетителям.

## E. SEO и протокол
- [ ] HTTPS работает; `www.*` → 301 на `https://edarabota.ru` **без зацикливания**.
- [ ] Переход `http://edarabota.ru` → https выполняет хостинг (или вручную проверен).
- [ ] Canonical единый; 404 без canonical; noindex на `/privacy`, `/contacts`,
      `/search`, `/cart`, `/checkout`, `/order/`.
- [ ] `robots.txt` корректен (Host + Sitemap + Disallow). Sitemap отправлена в
      Яндекс.Вебмастер и Google Search Console.

## F. Производительность и мониторинг
- [ ] Замеры LCP ≤ 2.5 с, INP ≤ 200 мс, CLS ≤ 0.1 (PageSpeed/Lighthouse).
- [ ] gzip/deflate и кеширование статики работают (curl -I).
- [ ] Мониторинг доступности; в логах нет персональных данных.

## G. Откат
- [ ] Резервные копии файлов и БД хранятся до и после релиза.
- [ ] Инструкция отката (UPDATE-FILES-R6.txt) проверена на staging.


## R10 stages 5–9 rollout

- [ ] Backup current site files and MySQL database.
- [ ] Test on staging first.
- [ ] Apply `portfolio-reviews-r10.sql`.
- [ ] Apply `product-content-r10.sql`.
- [ ] Apply `leads-workflow-r10.sql`.
- [ ] Deploy the complete stage 10 archive without overwriting `config.php`.
- [ ] Verify lead workflow, product content, reviews moderation and shop checkout.
- [ ] Verify mobile navigation, sitemap, canonical URLs and server logs.
- [ ] Confirm all critical flows before switching production traffic.
- [ ] Keep a rollback copy and do not restore an old database over new production orders/leads.

- [ ] Privacy policy `/privacy` completed and legally approved before indexing/launch.
- [ ] Real company contacts/requisites verified; no placeholders remain in public pages.
- [ ] Product descriptions/specifications and portfolio photos use owner-approved source material.
