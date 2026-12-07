# Окна Везде

Сайт-каталог пластиковых окон для Ярославля. Проект построен на Next.js App Router, TypeScript и Tailwind CSS 4.

## Запуск в GitHub Codespaces

Требуется Node.js 20.9 или новее.

~~~bash
git pull origin main
npm install
npm run dev
~~~

В Codespaces откройте forwarded port **3000** (кнопка **Open in Browser**).

## Профильные системы

- `/profiles` — обзор профильных систем из текущего прайс-листа;
- `/profiles/rehau`, `/profiles/kbe`, `/profiles/brusbox`, `/profiles/proplex`;
- `/profiles/novotex`, `/profiles/knipping`, `/profiles/kommerling`, `/profiles/diamand`.
- `/profiles/compare` — интерактивное сравнение выбранных профильных систем по модели, классу, фурнитуре и розничным ориентирам.

На странице сравнения доступен визуальный выбор пожеланий по остеклению: без предпочтений, приоритет тепла или тишины. Выбор передаётся в калькулятор через `glassPriority` и сохраняется в заявке. Он не меняет текущую цену, поскольку состав стеклопакета отдельно не тарифицируется в используемом прайсе. Внизу страницы размещена фотогалерея интерьеров с окнами с указанием авторов Unsplash; эти фотографии служат вдохновением и не привязаны к конкретным моделям профилей.
Также доступен визуальный конструктор окна: число створок, схема открывания, цвет рамы и подоконника. Эскиз обновляется на странице сразу; выбранные значения `sashCount`, `openingStyle`, `frameColor` и `sillColor` передаются в калькулятор, сохраняются в заявке и отображаются в журнале администратора. Это визуальные пожелания для обсуждения, не меняющие расчёт цены: доступность цветов и точная схема подтверждаются менеджером.

Страницы моделей загружают публичный API `/api/prices`: посетителям передаются розничные цены с учётом настроенной наценки, но не заводские закупочные цены. Ссылки на конкретный вариант передают модель, класс и доступную фурнитуру в калькулятор.

## Каталог сайта

Для посетителей доступны отдельные страницы категорий:

- `/catalog/apartment` — окна для квартиры;
- `/catalog/house` — окна для загородного дома;
- `/catalog/balcony` — балконные блоки.

Карточки на главной странице ведут в соответствующие разделы. Переход к калькулятору передаёт выбранный тип конструкции, который можно изменить в конфигураторе.

## Прайс и расчёт

Весь переданный заводской прайс находится в `src/lib/price-catalog.ts`:

- 21 позиция одностворчатых окон;
- 21 позиция двухстворчатых окон;
- 20 позиций глухих окон;
- 12 вариантов балконных блоков.

Для одностворчатых, двухстворчатых и глухих окон расчёт идёт по формуле:

`ширина (мм) × высота (мм) ÷ 1 000 000 × заводская цена за м² × (1 + наценка / 100)`.

Для балконного блока используется указанная в прайсе цена за готовую конструкцию, умноженная на (1 + наценка / 100). Введённые размеры балконного блока передаются менеджеру, но не используются для умножения цены.

По умолчанию наценка равна **30%** для всех четырёх категорий. Наценка не является чистой прибылью: из неё ещё покрываются операционные расходы бизнеса.

## Панель управления

Откройте путь **/admin** на локальном сайте. Для входа задайте `ADMIN_PASSWORD` в локальном `.env.local` или в секретах Codespaces. Используйте длинный уникальный пароль и не коммитьте его.

В панели можно менять наценку отдельно для одностворчатых, двухстворчатых, глухих окон и балконных блоков. Значения применяются к публичным ценам сразу после сохранения. Закупочная стоимость завода не передаётся в публичный браузер.

**Хранение настроек сейчас локальное:** значения сохраняются в папке `.data/` Codespace, которая исключена из Git. Для постоянного опубликованного сайта настройки нужно перенести в базу данных или другое постоянное хранилище — файловая система serverless-хостинга не гарантирует сохранность.

## Настройка заявок в Telegram

Форма отправляет контактные данные и спецификацию на серверный endpoint `/api/leads`. Сервер сам пересчитывает сумму по текущей наценке и отправляет заявку в Telegram.

1. Создайте бота через **@BotFather** и скопируйте токен.
2. Добавьте бота в нужный чат. Для личных уведомлений откройте диалог с ботом и отправьте `/start`.
3. Чтобы узнать chat ID, откройте `https://api.telegram.org/botВАШ_ТОКЕН/getUpdates` и найдите `message.chat.id` в ответе. Не публикуйте этот адрес и токен.
4. Создайте локальный файл `.env.local` на основе `.env.example` и укажите значения:
   
   ~~~env
   TELEGRAM_BOT_TOKEN=токен_бота
   TELEGRAM_CHAT_ID=id_чата
   ADMIN_PASSWORD=длинный_уникальный_пароль
   ~~~

   Либо добавьте эти значения в **Settings → Secrets and variables → Codespaces**.
5. Перезапустите dev-сервер.

Пока переменные Telegram не заданы, форма покажет, что заявка не была отправлена. Секреты в репозитории не хранятся.

## Скрипты

- **npm run dev** — локальная разработка
- **npm run build** — production-сборка
- **npm run start** — запуск production-сборки
- **npm run lint** — проверка ESLint

## Основные файлы

- `src/app/page.tsx` — главная страница
- `src/app/globals.css` — визуальная система и адаптивные стили
- `src/lib/price-catalog.ts` — исходный заводской прайс
- `src/lib/pricing-calculator.ts` — серверный расчёт
- `src/lib/pricing-settings.ts` — наценки и настройки категорий
- `src/lib/pricing-settings-store.ts` — локальное хранение наценки в Codespaces
- `src/app/api/prices/route.ts` — публичные розничные цены
- `src/app/api/admin/` — авторизация и изменение наценок
- `src/app/api/leads/route.ts` — проверка и Telegram-отправка заявок
- `src/components/configuration-picker.tsx` — калькулятор для клиента
- `src/components/admin-panel.tsx` — панель наценок

## Управление заводским прайсом

После входа в `/admin` доступны дополнительные разделы:

- `/admin/prices` — редактирование названий, класса и закупочных цен всех позиций. Пустое значение фурнитуры означает, что сочетание недоступно. Цены одностворчатых, двухстворчатых и глухих окон хранятся за м², балконных блоков — за готовую конструкцию.
- `/admin/leads` — журнал обращений с поиском, фильтром по статусу, спецификацией и снимком закупочной/розничной оценки на момент заявки.

Заявки сначала сохраняются в локальный журнал `.data/leads.json`, затем отправляется уведомление Telegram, если настроены переменные бота. Поэтому обращение не теряется только из-за отсутствия Telegram-настроек.

Файлы `.data/price-catalog.json`, `.data/pricing-settings.json` и `.data/leads.json` локальны для Codespaces и исключены из Git. Это решение для MVP-разработки: перед публикацией нужно подключить постоянную базу данных, резервное копирование, права доступа и срок хранения персональных данных.

## Перед публикацией

- Уточнить, какие дополнительные опции входят в базовые цены, а какие должны прибавляться отдельно.
- Добавить политику обработки персональных данных с реквизитами фактического оператора и проверить текст согласия.
- Перенести настройки наценки из локального файла в постоянное хранилище.
- Добавить ограничение частоты попыток входа в /admin и отправки заявок.
- Заменить демонстрационные фотографии Unsplash на собственные фотографии объектов и продукции.


## Цвета и отделки профиля

В визуальном конструкторе доступны базовые цвета профиля: белый, серый и коричневый. Дополнительно можно выбрать категорию и конкретный вариант отделки: ламинацию, покраску RAL, RAL 3D, плёнку LG, однотонный декор, варианты под дерево и двухцветные комбинации. Выбор передаётся в заявку и Telegram, но не меняет предварительный расчёт. Неполные коды и названия из исходного перечня сохранены в том виде, в котором они были предоставлены; доступность и точный артикул подтверждает менеджер.


## 3D-просмотр окна

В визуальном конструкторе доступен режим 3D с управлением мышью, касанием и клавишами-стрелками. Отдельные кнопки позволяют повернуть окно по горизонтали и вертикали или сбросить положение. Для двухцветных отделок передняя и задняя стороны модели используют разные цвета; режим 2D оставлен для плоского эскиза. 3D-модель служит предварительной иллюстрацией, а не производственным чертежом.


## Production on Timeweb Shared (PHP + MySQL)

The `timeweb-shared-production` branch contains a Shared-hosting deployment adapter. It builds the visitor-facing Next.js pages as static HTML and replaces the Next.js API routes with a PHP 8.1+ / MySQL API. Node.js is used only on the developer machine to build the static files; it is not required on the hosting account.

### Build the static website

```bash
git checkout timeweb-shared-production
npm install
npm run build:shared
```

Next.js writes the static website to `out/`. Do not upload the source tree, `.next/`, `node_modules/`, or the `.git/` directory.

### Upload to Timeweb

1. In the Timeweb control panel, create a MySQL database and a database user with full privileges on that database.
2. Open the domain's document root (usually `public_html`) using FTP or the file manager.
3. Upload **all contents** of `out/` into the document root.
4. Upload the contents of `timeweb/` into that same document root. Merge folders; do not replace the static `index.html` with anything from `timeweb/`.
5. Confirm that the `.htaccess` file from `timeweb/` is in the document root. Enable PHP 8.1+ and PDO MySQL in the hosting settings.
6. Visit `https://YOUR-DOMAIN/install.php`. Enter the MySQL connection details, a unique admin password (14+ characters), and optional Telegram bot credentials.
7. After successful installation, immediately delete `install.php` from the hosting account.
8. Test `/api/prices`, submit a test lead, sign in at `/admin`, then test `/admin/prices` and `/admin/leads`.

### Important security notes

- The factory catalog contains supplier purchase rates. Keep the GitHub repository private and never expose `timeweb/catalog-seed.json`, `timeweb/private/config.php`, or a database backup in a public directory.
- `timeweb/private/.htaccess` denies web access to the generated credentials file. Do not remove it.
- Configure regular MySQL backups in Timeweb. The database stores customer personal data and order specifications.
- Before accepting real leads, add your actual operator details and privacy-policy text, verify the consent checkbox text, and test Telegram delivery.
- This is a separate deployment branch. It does not replace `main` until its static build and live-host smoke tests are confirmed.
- The homepage reads supported preselection values from the URL in the browser after load. The rest of the static routes are generated at build time.

### Deployment contents

- `out/` — static Next.js website (generated by the build).
- `timeweb/api/index.php` — PHP API for prices, leads, login, catalog, settings and lead journal.
- `timeweb/install.php` — one-time database installer; delete it after use.
- `timeweb/catalog-seed.json` — initial supplier catalog used by the installer; do not publish.
- `timeweb/.htaccess` — static route fallback and API rewrite.
- `timeweb/private/.htaccess` — protects database credentials generated by the installer.
