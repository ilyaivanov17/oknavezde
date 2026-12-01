# ROUTES-MAP.md — карта фактических маршрутов

Маршруты извлечены из `index.php`, `.htaccess` и модулей. Это не предположение о структуре: ниже указаны пути, найденные в поставленном ZIP.

## Публичная часть

| URL / шаблон | Тип | Обработчик | Источник | Текущее содержимое и статус |
|---|---|---|---|---|
| `/` | Главная | `index.php` | Статический PHP-контент, конфигуратор, API прайса | Hero, категории, CTA, многошаговая форма. Фото — внешнее Unsplash, не кейс компании. |
| `/catalog/apartment` | Категория/лендинг | `index.php` | Статический текст | Краткое описание, чек-лист параметров и переходы к подбору/профилям/руководству. |
| `/catalog/house` | Категория/лендинг | `index.php` | Статический текст | Краткое описание, чек-лист. Нет отдельного списка товаров этой категории. |
| `/catalog/balcony` | Категория/лендинг | `index.php` | Статический текст | Краткое описание балконного блока и список параметров для запроса. |
| `/plastic-windows-yaroslavl` | Коммерческий лендинг | `index.php` | Статический текст | Продажа/подбор в Ярославле, CTA формы. Требует расширения конкретикой без выдуманных данных. |
| `/geography` | География | `index.php` | Статический текст | Указаны Ярославль и Ярославская область; географию нужно подтвердить у владельца. |
| `/profiles` | Каталог брендов | `index.php` | `price_items` | После Stage A показывает только брендовые группы, для которых найдены позиции в текущем каталоге. |
| `/profiles/compare` | Сравнение | `index.php` | Поля действующего прайса + статическая методика | Объясняет сравнение моделей по доступным данным; технические характеристики из паспортов не имитируются. |
| `/profiles/rehau` | Страница бренда | `index.php` | `price_items.name LIKE` | Только совпавшие товарные позиции; ссылка на настройку товара. Пустая страница — `noindex`. |
| `/profiles/kbe` | Страница бренда | `index.php` | `price_items.name LIKE` | Аналогично. |
| `/profiles/brusbox` | Страница бренда | `index.php` | `price_items.name LIKE` | Аналогично. |
| `/profiles/proplex` | Страница бренда | `index.php` | `price_items.name LIKE` | Аналогично. |
| `/profiles/novotex` | Страница бренда | `index.php` | `price_items.name LIKE` | Аналогично. |
| `/profiles/knipping` | Страница бренда | `index.php` | `price_items.name LIKE` | Аналогично. |
| `/profiles/kommerling` | Страница бренда | `index.php` | `price_items.name LIKE` | В UI имя `KÖMMERLING`, поисковый вариант — `KOMMERLING`. |
| `/profiles/diamand` | Страница бренда | `index.php` | `price_items.name LIKE` | Аналогично. |
| `/guide/choose-plastic-windows-yaroslavl` | Руководство + FAQ | `index.php` | Статический текст | Пять шагов и шесть FAQ. Технические тезисы требуют проверки редактором/профильным специалистом перед расширением. |
| `/about` | О компании | `index.php` | Статический текст | Краткое описание деятельности; нет подтверждённой истории, команды, стажа и сертификатов. |
| `/delivery` | Условия доставки | `index.php` | Статический текст | Указано: до Ярославля бесплатно, по области — индивидуальное согласование. Требует владельческого подтверждения перед публикацией как коммерческого обещания. |
| `/installation` | Условия монтажа | `index.php` | Статический текст | Монтаж не обещается как безусловная услуга; возможность, состав, сроки и стоимость согласуются индивидуально. |
| `/contacts` | Контакты | `index.php` | `config.php` (`company_phone`, `company_email`, `company_address`, реквизиты) | Если телефон/email/адрес пусты, страница `noindex`. Рабочий `config.php` в ZIP отсутствует. |
| `/privacy` | Юридическая страница | `index.php` | Статический незавершённый текст | Явно помечена незавершённой; `noindex`. Нужна юридическая редакция с фактическими сведениями оператора. |

## Каталог и заказ

| URL | Тип | Обработчик | Источник | Статус |
|---|---|---|---|---|
| `/shop` | Каталог | `modules/store/public.php` | `price_items` + LEFT JOIN `product_content` | Карточки, фильтр категории/поиск, сравнение до трёх позиций, ссылка на настройку. Нет реальных фото по умолчанию: используются SVG-схемы. Пустой каталог после Stage A `noindex`; сбой БД — HTTP 503. |
| `/shop/configure?id={id}` | Настройка товара | `modules/store/public.php` | `price_items`, `product_content` | Позиция и форма параметров. `noindex`, canonical `/shop`; неизвестный id — 404, техническая ошибка чтения — 503. |
| `/cart` | Корзина | `modules/store/public.php` | PHP-сессия + серверный пересчёт из каталога | `noindex`, `Cache-Control: no-store`; после Stage A отказ БД — 503, не ложное «пусто». |
| `/checkout` | Оформление | `modules/store/public.php` | Сессия + текущий прайс + `shop_orders`/`shop_order_items` | `noindex`, CSRF, одноразовый nonce, consent, серверный пересчёт. Онлайн-оплата в коде не подключена. Отказ БД — 503. |
| `/order/complete` | Завершение заказа | `modules/store/public.php` | `$_SESSION['okna_last_order']` | `noindex, nofollow`; сессионный экран после сохранения заказа. |
| `/api/prices` | API каталога | rewrite → `api/prices.php` | DB прайса и расчётные настройки | Существующий endpoint; не менялся. |
| `/api/lead` | API лида | rewrite → `api/lead.php` | POST/JSON, таблица leads, проверки согласия/rate limit | Существующий endpoint; не менялся. |

## Блог, поиск и доверие

| URL | Тип | Обработчик | Источник | Статус |
|---|---|---|---|---|
| `/blog` | Листинг блога | `modules/blog/public.php` | `blog_posts` + категории | Публикует только доступные по status/date записи; пустой листинг `noindex`. |
| `/blog/category/{slug}` | Категория блога | `modules/blog/public.php` | `blog_categories`, `blog_category_meta`, опубликованные статьи | Пустая категория `noindex`; категории в sitemap только при живых публикациях. |
| `/blog/{slug}` | Статья | `modules/blog/public.php` | `blog_posts`, tags, related | `Article` JSON-LD и даты; автор/рецензент/источники в текущей схеме не реализованы. |
| `/feed.xml`, `/rss` | RSS | `modules/blog/feed.php` | Опубликованные статьи | RSS-выдача последних материалов. |
| `/search?q=...` | Поиск | `modules/search/public.php` | `price_items`, опубликованный блог | `noindex`; prepared statements и экранирование LIKE wildcard. |
| `/portfolio` | Портфолио | `modules/portfolio/public.php` | `portfolio_items.is_published=1` | Выводит записи с валидным HTTP(S) изображением. Пустой — `noindex`, DB error — 503. |
| `/reviews` | Отзывы | `modules/portfolio/public.php` | `customer_reviews.status='approved'` | Публично только approved; новая форма создаёт pending. Нужен отдельный процесс фиксации согласия на публикацию. Пустой — `noindex`; DB error — 503. |

## Админка

Маршруты проходят через общий bootstrap/проверку авторизации/CSRF; `/admin/blog` имеет отдельный обработчик `admin/blog.php`.

- `/admin` — дашборд/авторизация;
- `/admin/leads`, `/admin/leads/{id}` — заявки, фильтрация, статусы, комментарии и история;
- `/admin/prices` — цены/наценки/параметры расчёта (защищённая бизнес-область; изменения не проводились);
- `/admin/catalog` — позиции каталога и краткие контентные поля;
- `/admin/blog`, `/admin/blog/...` — статьи/рубрики/теги/черновики/SEO/предпросмотр;
- `/admin/portfolio` — управление кейсами;
- `/admin/reviews` — модерация отзывов;
- `/admin/orders`, `/admin/orders/{id}` — заказы;
- `/admin/logout` — POST + CSRF.

## Серверные правила

- `index.php` — front controller;
- `.htaccess` переписывает `/api/prices`, `/api/lead`, `/admin/*`, `/sitemap.xml`;
- прямой доступ к `includes/` и `modules/` закрыт;
- `/tools/` закрыт от HTTP; CLI-импортёр блога не должен запускаться из браузера;
- `robots.txt` запрещает `/admin`, `/api/`, `/cart`, `/checkout`, `/order/` и указывает sitemap на `https://edarabota.ru`.

Не обнаружено отдельного публичного `/services` каталога услуг. Нельзя создавать страницы замера, ремонта, обслуживания и иных услуг без подтверждения владельца.
