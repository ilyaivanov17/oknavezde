<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store');
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Универсальная смета — ОкнаВезде</title><link rel="stylesheet" href="/window-constructor/assets/estimate.css"><script defer src="/window-constructor/assets/estimate.js"></script><link rel="stylesheet" href="/assets/site-premium-beige-r26.css?v=26"></head><body>
<header><a href="/" class="brand">ОКНАВЕЗДЕ <small>УНИВЕРСАЛЬНАЯ СМЕТА</small></a><nav><a href="/">На сайт</a><a href="/window-constructor/">Конструктор окна</a></nav></header>
<main><section class="intro"><span>СВОБОДНЫЙ РАСЧЁТ</span><h1>Рассчитайте любую комплектацию</h1><p>Добавляйте изделия, материалы, услуги и работы. Можно считать по штукам, квадратным и погонным метрам, комплектам или вручную заданному количеству. Доступно всем посетителям, без регистрации.</p></section>
<section class="workspace"><div class="editor"><div class="editor-head"><h2>Позиции сметы</h2><button id="add-line" type="button">＋ Добавить позицию</button></div><div id="lines" aria-live="polite"></div><p class="note">Укажите цену за выбранную единицу. Для цен по каталогу сайта используйте основной калькулятор: <a href="/#selection">Рассчитать окно по каталогу</a>. Этот инструмент считает по введённым вами ставкам и не подменяет технологический расчёт производства.</p></div><aside class="totals"><h2>Итого</h2><div class="total" id="grand-total">0 ₽</div><div id="total-lines">0 позиций</div><label>Скидка, % <input id="discount" type="number" min="0" max="100" step="0.5" value="0"></label><div class="total-row"><span>Скидка</span><strong id="discount-total">0 ₽</strong></div><div class="total-row final"><span>К оплате</span><strong id="pay-total">0 ₽</strong></div><div class="actions"><button id="print" type="button">Скачать / печать PDF</button><button id="export" type="button">Экспорт сметы JSON</button><label class="import">Импорт сметы JSON<input id="import-file" type="file" accept=".json,application/json"></label></div><p class="note">Смета сохраняется в браузере на этом устройстве. PDF создаётся через системное окно печати браузера.</p></aside></section>
</main><footer>ОкнаВезде · Универсальная предварительная смета</footer></body></html>
