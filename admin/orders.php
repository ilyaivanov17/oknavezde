<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/store.php';
require_admin();
header('Cache-Control: no-store, private');
header('Pragma: no-cache');

$pageTitle = 'Заказы магазина — ОкнаВезде';
$robots = 'noindex, nofollow';
$notice = '';
$detailId = 0;
if (preg_match('~^/admin/orders/(\d+)$~', $path, $m)) $detailId = (int)$m[1];
try {
    $pdo = db();
    if (($_GET['export'] ?? '') === 'csv') {
        $all = $pdo->query('SELECT order_number,customer_name,phone,email,city,address,status,total_amount,items_count,created_at FROM shop_orders ORDER BY created_at DESC')->fetchAll();
        $csv = [];
        foreach ($all as $r) $csv[] = [(string)$r['order_number'],(string)$r['customer_name'],(string)$r['phone'],(string)($r['email'] ?? ''),(string)$r['city'],(string)($r['address'] ?? ''),(string)$r['status'],(string)$r['total_amount'],(string)$r['items_count'],(string)$r['created_at']];
        csv_response('orders-'.date('Ymd-His').'.csv', ['Номер','Имя','Телефон','Email','Город','Адрес','Статус','Сумма','Позиций','Дата'], $csv);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf() && isset($_POST['order_id'], $_POST['status'])) {
        $status = (string)$_POST['status'];
        $allowed = ['new','processing','confirmed','completed','cancelled'];
        if (in_array($status, $allowed, true)) {
            $st = $pdo->prepare('UPDATE shop_orders SET status=? WHERE id=?');
            $st->execute([$status, (int)$_POST['order_id']]);
            $notice = 'Статус заказа обновлён.';
            $detailId = (int)$_POST['order_id'];
        }
    }
    $order = null; $items = [];
    if ($detailId > 0) {
        $st = $pdo->prepare('SELECT * FROM shop_orders WHERE id=? LIMIT 1'); $st->execute([$detailId]); $order = $st->fetch() ?: null;
        if ($order) { $it = $pdo->prepare('SELECT * FROM shop_order_items WHERE order_id=? ORDER BY id'); $it->execute([$detailId]); $items=$it->fetchAll(); }
    }
    $rows = $pdo->query('SELECT id,order_number,customer_name,phone,city,status,total_amount,items_count,created_at FROM shop_orders ORDER BY created_at DESC LIMIT 300')->fetchAll();
} catch (Throwable $e) {
    error_log('Admin orders unavailable: '.$e->getMessage());
    $rows=[]; $order=null; $items=[]; $notice='Не удалось загрузить заказы. Проверьте подключение к базе данных, наличие таблиц магазина и журнал ошибок PHP.';
}
$statusNames = ['new'=>'Новый','processing'=>'В обработке','confirmed'=>'Подтверждён','completed'=>'Выполнен','cancelled'=>'Отменён'];
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="section"><div class="shell admin-wrap"><h1 class="inner-title">Заказы магазина</h1><p class="admin-nav"><a href="/admin/leads">Заявки</a> · <a href="/admin/prices">Цены и наценки</a> · <a href="/admin/catalog">Каталог цен</a> · <a href="/admin/blog">Блог</a> · <a href="/admin/orders">Заказы</a> · <a href="/admin/logout">Выйти</a></p>
<?php if($notice): ?><div class="content-note"><?=h($notice)?></div><?php endif; ?>
<?php if($order): ?>
<p><a class="text-link" href="/admin/orders">← Все заказы</a></p><div class="admin-card"><h2><?=h($order['order_number'])?></h2><div class="store-admin-customer"><p><strong>Покупатель:</strong> <?=h($order['customer_name'])?></p><p><strong>Телефон:</strong> <?=h($order['phone'])?></p><p><strong>Email:</strong> <?=h($order['email'] ?: 'Не указан')?></p><p><strong>Город:</strong> <?=h($order['city'])?></p><p><strong>Адрес:</strong> <?=h($order['address'] ?: 'Не указан')?></p><p><strong>Комментарий:</strong> <?=h($order['customer_comment'] ?: 'Нет')?></p><p><strong>Создан:</strong> <?=h($order['created_at'])?></p><p><strong>Согласие на обработку ПДн:</strong> <?php $consentVersion=trim((string)($order['consent_version'] ?? '')); $consentAt=trim((string)($order['consent_at'] ?? '')); echo h($consentVersion!=='' ? ('получено · версия текста '.$consentVersion.' · зафиксировано '.($consentAt!==''?$consentAt:'время не записано')) : 'не зафиксировано (заказ создан до R5 или колонки не добавлены)'); ?></p></div><h3>Состав заказа</h3><?php foreach($items as $item): $spec=json_decode((string)$item['specification'],true)?:[]; $estimate=json_decode((string)$item['estimate'],true)?:[]; ?><article class="store-admin-item"><strong><?=h($item['product_name'])?></strong><p><?=h(store_construction_label((string)$item['construction']))?> · <?=h((string)($estimate['grade']??''))?></p><p><?=h(store_spec_summary($spec))?></p><strong><?=h(money((float)$item['line_total']))?></strong></article><?php endforeach; ?><div class="store-admin-total">Предварительная сумма заказа: <strong><?=h(money((float)$order['total_amount']))?></strong></div><form method="post" class="store-status-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="order_id" value="<?=h($order['id'])?>"><label>Статус<select name="status"><?php foreach($statusNames as $key=>$label): ?><option value="<?=h($key)?>" <?=($order['status']===$key?'selected':'')?>><?=h($label)?></option><?php endforeach; ?></select></label><button class="button button-gold">Сохранить статус</button></form></div>
<?php else: ?>
<p><a class="button button-outline-dark" href="/admin/orders?export=csv">Экспорт в CSV</a></p>
<div class="admin-table-wrap"><table class="store-admin-table"><thead><tr><th>Дата</th><th>Номер</th><th>Покупатель</th><th>Телефон</th><th>Город</th><th>Позиций</th><th>Сумма</th><th>Статус</th><th></th></tr></thead><tbody><?php if(!$rows): ?><tr><td colspan="9">Заказов пока нет.</td></tr><?php else: foreach($rows as $r): ?><tr><td><?=h($r['created_at'])?></td><td><?=h($r['order_number'])?></td><td><?=h($r['customer_name'])?></td><td><?=h($r['phone'])?></td><td><?=h($r['city'])?></td><td><?=h($r['items_count'])?></td><td><?=h(money((float)$r['total_amount']))?></td><td><?=h($statusNames[$r['status']]??$r['status'])?></td><td><a href="/admin/orders/<?=h($r['id'])?>">Открыть</a></td></tr><?php endforeach; endif; ?></tbody></table></div>
<?php endif; ?>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
