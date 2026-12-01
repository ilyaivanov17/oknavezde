<?php
declare(strict_types=1);

// Standalone public CAD workspace. Deliberately does not load the legacy calculator,
// database, CMS, or production configuration during this first UI/model stage.
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Конструктор окон — ОкнаВезде</title>
  <link rel="stylesheet" href="/window-constructor/assets/constructor.css?v=20261201-stage01-redesign-01">
  <link rel="stylesheet" href="/assets/site-redesign-r22.css?v=22">
  <script defer src="/window-constructor/assets/geometry.js?v=20261201-stage01-redesign-01"></script>
  <script defer src="/window-constructor/assets/constructor.js?v=20261201-stage01-redesign-01"></script>
<link rel="stylesheet" href="/assets/site-premium-beige-r26.css?v=26"></head>
<body>
  <header class="topbar">
    <a class="brand" href="/" aria-label="ОкнаВезде — на главную"><span class="brand-mark">О</span><span>ОкнаВезде <small>КОНСТРУКТОР ОКОН</small></span></a>
    <div class="topbar-actions">
      <span class="mode-label">Эскиз · предварительная геометрия</span>
      <a class="back-link" href="/window-constructor/">Рабочее место</a><a class="back-link" href="/window-constructor/projects.php">Проекты</a><a class="back-link" href="/">На сайт</a>
    </div>
  </header>

  <main class="workspace">
    <aside class="panel left-panel" aria-label="Параметры конструкции">
      <div class="panel-heading"><div><span class="eyebrow">01 / КОНСТРУКЦИЯ</span><h1>Параметры</h1></div></div>
      <section class="control-group">
        <h2>Габариты, мм</h2>
        <div class="field-grid">
          <label>Ширина<input id="model-width" type="number" min="1" max="20000" step="1" value="1800"></label>
          <label>Высота<input id="model-height" type="number" min="1" max="20000" step="1" value="1400"></label>
        </div>
        <p class="hint">Размеры задаются в миллиметрах. Привязка при перетаскивании — 10 мм. Производственные допуски не применяются.</p>
      </section>
      <section class="control-group">
        <h2>Разделение конструкции</h2>
        <div class="button-stack">
          <button class="tool-button" id="add-vertical" type="button">＋ Вертикальный импост</button>
          <button class="tool-button" id="add-horizontal" type="button">＋ Горизонтальный импост</button>
          <button class="tool-button danger-button" id="remove-mullion" type="button" disabled>Удалить выбранный импост</button>
        </div>
        <div class="field-grid compact-fields">
          <label>Позиция X, мм<input id="mullion-x" type="number" step="1" disabled></label>
          <label>Позиция Y, мм<input id="mullion-y" type="number" step="1" disabled></label>
        </div>
        <div class="field-grid compact-fields">
          <label>Начало сегмента, мм<input id="mullion-start" type="number" step="1" disabled></label>
          <label>Конец сегмента, мм<input id="mullion-end" type="number" step="1" disabled></label>
        </div>
        <p class="hint">Выберите импост на чертеже. Для частичного сегмента начало и конец должны попадать на раму или другой импост.</p>
        <div class="field-grid compact-fields">
          <label>Новый сегмент
            <select id="partial-orientation"><option value="vertical">Вертикальный</option><option value="horizontal">Горизонтальный</option></select>
          </label>
          <label>Координата оси, мм<input id="partial-position" type="number" min="1" step="1" value="900"></label>
        </div>
        <div class="field-grid compact-fields">
          <label>Начало, мм<input id="partial-start" type="number" min="0" step="1" value="0"></label>
          <label>Конец, мм<input id="partial-end" type="number" min="1" step="1" value="1400"></label>
        </div>
        <button class="tool-button" id="add-partial-mullion" type="button">＋ Добавить сегмент импоста</button>
      </section>
      <section class="control-group">
        <h2>Выбранная секция</h2>
        <div id="selection-empty" class="empty-note">Нажмите на секцию чертежа.</div>
        <div id="section-controls" hidden>
          <div class="selected-size" id="selected-section-size"></div>
          <label>Тип заполнения
            <select id="section-type">
              <option value="fixed">Глухая секция</option>
              <option value="turn-left">Поворотная · влево</option>
              <option value="turn-right">Поворотная · вправо</option>
              <option value="tilt-turn-left">Поворотно-откидная · влево</option>
              <option value="tilt-turn-right">Поворотно-откидная · вправо</option>
            </select>
          </label>
          <button class="tool-button" id="add-stulp" type="button">Создать штульповое деление</button>
          <div class="field-grid compact-fields">
            <label>Ширина секции, мм<input id="section-width" type="number" min="100" max="20000" step="1"></label>
            <label>Высота секции, мм<input id="section-height" type="number" min="100" max="20000" step="1"></label>
          </div>
          <p class="hint">Размер секции редактируется перемещением ближайшего импоста. Если граница совпадает с краем рамы, сначала добавьте импост.</p>
        </div>
      </section>
      <section class="control-group">
        <h2>Действия</h2>
        <div class="button-grid">
          <button class="tool-button" id="undo" type="button" disabled>↶ Отменить</button>
          <button class="tool-button" id="redo" type="button" disabled>↷ Повторить</button>
          <button class="tool-button" id="center-view" type="button">⊙ Центрировать</button>
          <button class="tool-button" id="reset-model" type="button">Сбросить эскиз</button>
        </div>
      </section>
      <div class="panel-footnote">Редактируются габариты изделия, положение импостов и размеры секций. Обозначение ПОТ показывает два самостоятельных режима одной створки: поворот вокруг боковой оси и откидывание вокруг нижней оси. Это эскизная схема, не производственный чертёж.</div>
    </aside>

    <section class="drawing-panel" aria-label="Рабочая область чертежа">
      <div class="drawing-toolbar">
        <div><span class="eyebrow">02 / ЧЕРТЁЖ</span><strong>Рабочая область</strong></div>
        <div class="toolbar-actions">
          <button id="view-2d" class="view-toggle active" type="button">2D</button><button id="view-3d" class="view-toggle" type="button">3D</button>
          <button id="zoom-out" type="button" aria-label="Уменьшить">−</button>
          <span id="zoom-label">100%</span>
          <button id="zoom-in" type="button" aria-label="Увеличить">＋</button>
          <button id="fit-view" type="button">Вписать</button>
        </div>
      </div>
      <div class="drawing-stage" id="drawing-stage">
        <svg id="window-drawing" viewBox="0 0 1000 760" role="img" aria-label="Параметрический чертёж оконной конструкции">
          <defs><pattern id="grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M 20 0 L 0 0 0 20" fill="none" stroke="#e9edf0" stroke-width="1"/></pattern></defs>
          <rect width="1000" height="760" fill="url(#grid)"/>
          <g id="drawing-content"></g>
        </svg>
        <div class="drawing-legend"><span><i class="legend-frame"></i> Рама</span><span><i class="legend-mullion"></i> Импост</span><span><i class="legend-glass"></i> Заполнение</span></div>
      </div>
      <div class="three-stage" id="three-stage" hidden><div class="three-head"><strong>CAD 3D-сборка · сеточная модель</strong><span>Потяните мышью, чтобы повернуть сборку</span></div><canvas id="window-3d" width="900" height="560" aria-label="Интерактивная объёмная модель окна"></canvas><div class="three-controls"><label>Режим створки <select id="three-mode" disabled><option value="closed">Закрытая сборка</option></select></label><label>Кинематика <input id="three-open" type="range" min="0" max="0" value="0" disabled><output id="three-angle">не реализована</output></label><button id="three-reset" type="button">Сбросить вид</button><button id="three-export-obj" type="button">Экспорт OBJ</button></div><small id="three-build-status" role="status">3D-сборка строится из CAD-сечений и геометрических путей. Реальная кинематика створок будет отдельным этапом.</small></div>
      <div class="drawing-status"><span id="status-message" role="status">Модель готова к редактированию</span><span id="model-summary">1800 × 1400 мм · 1 секция</span></div>
    </section>

    <aside class="panel right-panel" aria-label="Состав и состояние проекта">
      <div class="panel-heading"><div><span class="eyebrow">03 / МОДЕЛЬ</span><h2>Состав проекта</h2></div><span class="status-dot" title="Локальная модель"></span></div>
      <section class="control-group">
        <h3>Геометрия</h3>
        <dl class="summary-list">
          <div><dt>Габарит</dt><dd id="summary-size">1800 × 1400 мм</dd></div>
          <div><dt>Площадь проекции</dt><dd id="summary-area">2,52 м²</dd></div>
          <div><dt>Секций</dt><dd id="summary-sections">1</dd></div>
          <div><dt>Импостов</dt><dd id="summary-mullions">0</dd></div>
        </dl>
      </section>
      <section class="control-group">
        <h3>Секции</h3>
        <ul class="section-list" id="section-list"><li>Секция 1 · 1800 × 1400 мм</li></ul>
      </section>
      <section class="control-group">
        <h3>Топологические области</h3>
        <ul class="section-list" id="region-list"><li>Области рассчитываются по графу импостов.</li></ul>
        <label>Заполнение выбранной области
          <select id="region-type">
            <option value="fixed">Глухое заполнение</option>
            <option value="turn-left">Поворотное · влево</option>
            <option value="turn-right">Поворотное · вправо</option>
            <option value="tilt-turn-left">Поворотно-откидное · влево</option>
            <option value="tilt-turn-right">Поворотно-откидное · вправо</option>
          </select>
        </label>
        <p class="hint" id="region-details">Выберите полигон на чертеже. ID области сохраняется в модели v2.</p>
        <div class="field-grid">
          <label>Тип открывания<select id="region-sash-type"><option value="turn">Поворотное</option><option value="tilt">Откидное</option><option value="tilt-turn">Поворотно-откидное</option></select></label>
          <label>Сторона петель<select id="region-hinge-side"><option value="left">Слева</option><option value="right">Справа</option></select></label>
        </div>
        <div class="button-stack"><button class="tool-button" id="region-sash-save" type="button" disabled>Создать створку в области</button><button class="tool-button" id="region-sash-remove" type="button" disabled>Удалить створку области</button></div>
        <h4>Параметры профильной геометрии (мм)</h4>
        <div class="field-grid">
          <label>Монтажный зазор<input id="region-profile-clearance" type="number" min="0" max="30" step="1" value="5"></label>
          <label>Лицевая ширина профиля<input id="region-profile-face" type="number" min="45" max="150" step="1" value="60"></label>
          <label>Глубина профиля<input id="region-profile-depth" type="number" min="65" max="150" step="1" value="70"></label>
          <label>Толщина стеклопакета<input id="region-profile-glass" type="number" min="4" max="60" step="1" value="24"></label>
          <label>Глубина фальца<input id="region-profile-pocket" type="number" min="5" max="60" step="1" value="30"></label>
          <label>Заход стеклопакета<input id="region-profile-bite" type="number" min="5" max="30" step="1" value="15"></label>
        </div>
        <button class="tool-button" id="region-profile-save" type="button" disabled>Применить CAD-сечение створки</button>
        <p class="hint" id="region-profile-summary">Параметрическое CAD-сечение будет сохранено в створке как snapshot ревизии.</p>
        <div class="cad-section-preview" id="sash-cad-section-preview" aria-label="Поперечное сечение створочного профиля"></div>
        <button class="tool-button" id="frame-cad-profile-generate" type="button">Создать CAD-сечение рамы</button>
        <div class="cad-section-preview" id="frame-cad-section-preview" aria-label="Поперечное сечение рамного профиля"></div>
        <p class="hint">Показаны параметрические reference-сечения, камеры, фальц, штапик, уплотнители и армирование. Это не каталожный профиль производителя и не готовая 3D-деталь.</p>
      </section>
      <section class="control-group">
        <h3>Проверки модели</h3>
        <ul class="validation-list" id="validation-list"><li class="valid">✓ Структура геометрии корректна</li></ul>
        <p class="hint">Это структурные проверки модели, не проверка технологической допустимости изделия.</p>
      </section>
      <section class="control-group">
        <h3>Сохранение эскиза</h3>
        <div class="button-stack">
          <button class="primary-button" id="save-server" type="button">Сохранить в проект</button>
          <button class="tool-button" id="save-local" type="button">Сохранить на этом устройстве</button>
          <button class="tool-button" id="load-local" type="button">Открыть локальную копию</button>
          <button class="tool-button" id="import-json" type="button">Импорт JSON (v1 / v2)</button>
          <input id="import-file" type="file" accept="application/json,.json" hidden>
          <button class="tool-button" id="export-json" type="button">Экспорт модели JSON v2</button>
        </div>
        <p id="save-status" class="hint" aria-live="polite">Серверное сохранение доступно сотруднику после входа в панель управления.</p>
      </section>
      <section class="control-group catalog-config"><h3>Профиль и фурнитура</h3><label>Профильная система из каталога сайта<select id="profile-system"><option value="">Загрузка действующего каталога…</option></select></label><label>Фурнитура<select id="hardware-brand"><option value="">Сначала выберите профиль</option></select></label><p class="hint" id="profile-status">Выбор сохраняется в изделии при сохранении чертежа. Доступны только позиции действующего каталога.</p></section>
      <section class="control-group addons-config"><h3>Дополнительная комплектация</h3><label>Категория<select id="addon-kind"><option value="sill">Подоконник</option><option value="flashing">Отлив</option><option value="mosquito">Москитная сетка</option><option value="slopes">Откосы</option><option value="extension">Доборный профиль / расширитель</option><option value="hardware">Дополнительная фурнитура</option><option value="ventilation">Вентиляционный клапан</option><option value="blinds">Жалюзи / декоративная раскладка</option><option value="service">Работа / услуга</option></select></label><label>Исполнение / описание<input id="addon-option" type="text" maxlength="120" placeholder="Например: рамочная, белая"></label><div class="field-grid"><label>Ширина, мм<input id="addon-width" type="number" min="0" step="1"></label><label>Высота / длина, мм<input id="addon-height" type="number" min="0" step="1"></label></div><div class="field-grid"><label>Количество<input id="addon-quantity" type="number" min="1" max="100" value="1"></label><label>Цвет<input id="addon-color" type="text" maxlength="60" placeholder="Белый"></label></div><button class="tool-button" id="addon-add" type="button">＋ Добавить комплектацию</button><ul id="addon-list" class="addon-list"><li>Дополнительные позиции не добавлены.</li></ul><p class="hint">Позиции сохраняются в составе изделия. Цены не назначаются автоматически, пока нет подтверждённых строк в прайсе.</p></section>
      <div class="notice"><strong>Важно</strong><p>Чертёж является предварительным эскизом. Он не содержит подтверждённых производственных размеров, узлов обработки или расчёта стоимости.</p></div>
    </aside>
  </main>
  <footer class="app-footer">ОкнаВезде · Конструктор изделий · <a href="/window-constructor/">Рабочее место</a> · Предварительный геометрический режим</footer>
</body>
</html>
