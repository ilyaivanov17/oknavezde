<?php
declare(strict_types=1);

/**
 * ОкнаВезде — интеграционные проверки БД (ТОЛЬКО ЧТЕНИЕ).
 *
 * Запуск на staging-копии с настроенным config.php:
 *   php tests/php/run_db_tests.php
 *
 * Скрипт НЕ пишет данные, НЕ создаёт заказы/заявки и НЕ отправляет уведомления.
 * Требует рабочего PDO-подключения из config.php и установленных таблиц.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/store.php';

$GLOBALS['__run'] = 0;
$GLOBALS['__fail'] = 0;
function db_assert(string $name, bool $cond, string $detail = ''): void {
    $GLOBALS['__run']++;
    if (!$cond) { $GLOBALS['__fail']++; echo "FAIL: {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n"; }
    else { echo "PASS: {$name}\n"; }
}

try {
    $pdo = db();
} catch (Throwable $e) {
    echo "ОШИБКА ПОДКЛЮЧЕНИЯ: {$e->getMessage()}\n";
    echo "Проверьте config.php и доступность MySQL на staging-копии.\n";
    exit(2);
}

// 1. Таблицы
foreach (['price_items', 'pricing_settings', 'leads'] as $t) {
    try { $pdo->query("SELECT 1 FROM {$t} LIMIT 0"); db_assert("таблица {$t}", true); }
    catch (Throwable $e) { db_assert("таблица {$t}", false, $e->getMessage()); }
}
foreach (['shop_orders', 'shop_order_items'] as $t) {
    try { $pdo->query("SELECT 1 FROM {$t} LIMIT 0"); db_assert("таблица {$t}", true); }
    catch (Throwable $e) { db_assert("таблица {$t}", false, 'магазин не установлен: ' . $e->getMessage()); }
}

// 2. Колонки согласия (миграция R5)
db_assert('колонки согласия в shop_orders', table_has_columns($pdo, 'shop_orders', ['consent_version', 'consent_at']));
db_assert('колонки согласия в leads', table_has_columns($pdo, 'leads', ['consent_version', 'consent_at']));

// 3. Каталог и наценки
$catalog = get_catalog($pdo);
$markup = get_markup($pdo);
$total = 0;
foreach ($catalog as $cat => $rows) $total += count($rows);
db_assert('каталог непустой (74 позиции)', $total === 74, "получено {$total}");
db_assert('наценки для 4 категорий', count($markup) === 4);

// 4. Сквозной расчёт на реальных данных (без записи)
$checked = 0;
foreach ($catalog['single'] as $row) {
    $hw = array_key_first($row['hardwarePrices'] ?? []);
    if ($hw === null) continue;
    $e = calculate_estimate(['construction' => 'single', 'productId' => $row['id'], 'grade' => $row['grade'], 'hardware' => $hw, 'width' => 1400, 'height' => 1400, 'quantity' => 1], $catalog, $markup);
    if ($e !== null && $e['retailTotal'] > 0) $checked++;
}
db_assert('расчёт single-позиций > 0', $checked > 0, "проверено {$checked}");

// 5. Запросы, используемые публичными страницами
try {
    $pdo->query("SELECT id,category,name,grade FROM price_items ORDER BY FIELD(category,'single','double','blind','balcony'),name")->fetchAll();
    db_assert('запрос каталога магазина', true);
} catch (Throwable $e) { db_assert('запрос каталога магазина', false, $e->getMessage()); }

echo "\n====================================\n";
echo "Проверок: {$GLOBALS['__run']}, ошибок: {$GLOBALS['__fail']}\n";
exit($GLOBALS['__fail'] > 0 ? 1 : 0);
