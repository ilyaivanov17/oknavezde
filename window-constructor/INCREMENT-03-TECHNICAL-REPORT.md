# Технический отчёт — инкремент 03

Дата: 2026-11-30
Основа: загруженный `edarobota-window-constructor-topology-increment-02.zip`
Рабочая копия: `edarobota_work_latest/public_html`
Версия модели: v2 (без повышения версии)

## Реализовано

1. Добавлена полигональная принадлежность проёма через `regionId`; legacy `sectionId` сохранён.
2. Проём полигональной области хранит копию полигона владельца и его bounding box.
3. Реализовано создание одной створки на полигональную область.
4. Реализованы типы `turn`, `tilt`, `tilt-turn` и сторона петель `left`/`right`.
5. Реализованы изменение параметров и удаление створки с зависимыми объектами.
6. Реализована синхронизация геометрии при изменении размеров и топологии.
7. При исчезновении региона-владельца зависимые проём, створки и соединения удаляются каскадно.
8. Добавлены интерфейсные настройки и условная 2D-графика.
9. JS-валидатор, PHP-валидатор и JSON Schema v2 расширены согласованными ограничениями.
10. Существующий секционный сценарий и штульповые створки оставлены без изменения структуры.

## Изменённые файлы

- `window-constructor/assets/geometry.js`
- `window-constructor/assets/constructor.js`
- `window-constructor/editor.php`
- `window-constructor/lib/geometry-validator.php`
- `window-constructor/MODEL-SCHEMA-v2.json`
- `window-constructor/tests/geometry-smoke.js`
- `window-constructor/tests/geometry-validator-smoke.php`

## Новые отчёты

- `window-constructor/CHANGELOG-GEOMETRY-REGION-SASH-03.md`
- `window-constructor/INCREMENT-03-TECHNICAL-REPORT.md`

## Проверки

Все перечисленные ниже проверки пройдены:

- JS syntax checks;
- `geometry-smoke.js`;
- `geometry-topology-smoke.js`;
- PHP lint;
- `geometry-validator-smoke.php`;
- `material-takeoff-smoke.php`;
- `production-rules-smoke.php`;
- `quotes-smoke.php`;
- `quote-drawing-smoke.php`;
- `php tests/php/run_tests.php` — 77/77;
- `python3 tests/qa_smoke.py .`;
- сквозная генерация модели в JS и проверка той же JSON-модели PHP-валидатором;
- JSON Schema validation для legacy и polygon sash payloads.
- HTTP smoke: редактор отдан PHP-сервером, элементы управления присутствуют, JS asset отдаётся с cache-busting query string.

## Не выполнено / ограничения

- Браузерная проверка интерфейса не завершена: headless Chromium зависает в среде. Не считается успешной.
- 2D-дуга условная; траектория реального открывания не рассчитывается.
- Нет 3D-кинематики, реальной модели профилей, петель и фурнитуры, монтажных зазоров или проверки столкновений.
- В этом инкременте одна створка привязывается к одной области; штульповая пара для произвольных полигонов не реализована.
- Серверная интеграция с БД не проверялась: миграции и база данных не затрагивались.

## Безопасность

Работа велась только в отдельной рабочей копии. Production, БД и миграции не затрагивались. Деплой не выполнялся.
