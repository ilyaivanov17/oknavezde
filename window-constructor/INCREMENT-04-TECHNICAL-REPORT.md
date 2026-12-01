# Технический отчёт — инкремент 04

Дата: 2026-11-30
Основа: `edarobota-window-constructor-region-sash-increment-03(1).zip`
Рабочая копия: отдельный каталог `edarobota_increment04_work`
Версия модели: v2 (без повышения версии)

## Реализовано

1. Добавлен расчёт плановой геометрии полигональной створки.
2. Добавлены профильные параметры: монтажный зазор, лицевая ширина, глубина профиля, толщина стеклопакета, глубина фальца и заход стеклопакета.
3. Реализовано внутреннее смещение произвольного простого полигона с проверкой вырождения, инверсии, самопересечения и недостаточной площади.
4. Рассчитываются внешний контур створки, внутренний световой контур, контур панели стеклопакета, площади, периметры, bounding boxes и длины сторон профиля.
5. Добавлены операции `deriveSashGeometry` и `setSashProfile`.
6. Интерфейс позволяет редактировать профильные параметры и показывает расчётные контуры на 2D-чертёже.
7. JavaScript и PHP валидируют одинаковые диапазоны параметров профиля и согласованность глубины фальца/толщины стеклопакета.
8. Схема `MODEL-SCHEMA-v2.json` допускает необязательный объект `sash.profile`.
9. Старые v2 створки без `profile` остаются структурно допустимыми.
10. Обновлены cache-busting версии JS assets редактора.

## Изменённые файлы

- `window-constructor/assets/geometry.js`
- `window-constructor/assets/constructor.js`
- `window-constructor/editor.php`
- `window-constructor/lib/geometry-validator.php`
- `window-constructor/MODEL-SCHEMA-v2.json`
- `window-constructor/GEOMETRY-ENGINE.md`
- `window-constructor/tests/geometry-smoke.js`
- `window-constructor/tests/geometry-validator-smoke.php`

## Новые документы

- `window-constructor/CHANGELOG-GEOMETRY-SASH-PROFILE-04.md`
- `window-constructor/INCREMENT-04-TECHNICAL-REPORT.md`
- `window-constructor/INCREMENT-04-MANIFEST.txt`

## Проверки

- `node --check` для JS-файлов конструктора: PASS.
- `geometry-smoke.js`: PASS.
- `geometry-topology-smoke.js`: PASS.
- PHP lint: PASS (43 PHP files).
- `geometry-validator-smoke.php`: PASS.
- `material-takeoff-smoke.php`: PASS.
- `production-rules-smoke.php`: PASS.
- `quotes-smoke.php`: PASS.
- `quote-drawing-smoke.php`: PASS.
- `php tests/php/run_tests.php`: PASS (77 тестов, 0 ошибок).
- `python3 tests/qa_smoke.py .`: PASS.
- Сквозная JS → PHP проверка модели v2 с полигональной створкой и профильными параметрами: PASS.
- JSON Schema validation: PASS для legacy секционной модели и новой полигональной створки с профилем.
- HTTP smoke: редактор отдан локальным PHP-сервером с HTTP 200; поля профиля присутствуют; JS asset совпадает с рабочей копией.
- Браузерная визуальная проверка: NOT VERIFIED — Chromium headless не завершил запуск в отведённое время. Не считается PASS.

## Не выполнено / ограничения

- CAD-поперечники и объёмная экструзия профилей не реализованы.
- Угловые соединения, углы реза, армирование, уплотнители, отдельная геометрия штапика и производственные припуски не реализованы.
- Реальные траектории открывания, 3D-кинематика, петли и столкновения не реализованы.
- Для вогнутых/сложных полигонов смещение, приводящее к самопересечению или нескольким раздельным контурам, отклоняется, а не пытается автоматически разбиваться.

## Безопасность

Работа велась в отдельной копии. Production, БД и SQL-миграции не затрагивались. Деплой не выполнялся.
