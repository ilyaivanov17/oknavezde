<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/lib/material-takeoff.php';
require_once dirname(__DIR__) . '/lib/production-rules.php';
require_once dirname(__DIR__) . '/lib/quotes.php';
require_once dirname(__DIR__) . '/lib/geometry-validator.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function wc_fail(string $code, string $message, int $status = 400): never {
  json_response(['ok' => false, 'error' => ['code' => $code, 'message' => $message]], $status);
}
function wc_body(): array {
  $raw = file_get_contents('php://input');
  if ($raw === false || strlen($raw) > 2_000_000) wc_fail('BODY_TOO_LARGE', 'Размер запроса превышает допустимый предел.', 413);
  $data = json_decode($raw, true);
  if (!is_array($data)) wc_fail('INVALID_JSON', 'Ожидается JSON-объект.');
  return $data;
}
function wc_text(mixed $value, int $max, string $field, bool $required = false): ?string {
  if (!is_string($value)) $value = $value === null ? '' : (string)$value;
  $value = trim($value);
  if ($required && $value === '') wc_fail('VALIDATION', "Поле «{$field}» обязательно.");
  if (text_length($value) > $max) wc_fail('VALIDATION', "Поле «{$field}» слишком длинное.");
  return $value === '' ? null : $value;
}


// На первом этапе серверные операции доступны только сотрудникам с существующей админ-сессией.
if (!admin_logged_in()) wc_fail('AUTH_REQUIRED', 'Требуется вход сотрудника.', 401);

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = (string)($_GET['action'] ?? 'projects');
if ($method === 'GET' && $action === 'csrf') {
  json_response(['ok' => true, 'csrf' => csrf_token()]);
}
if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
  $headerToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
  if ($headerToken === '' || !hash_equals(csrf_token(), $headerToken)) wc_fail('CSRF', 'Проверка безопасности не пройдена.', 403);
}

try {
  $pdo = db();
  if ($method === 'GET' && $action === 'projects') {
    $stmt = $pdo->query("SELECT id, project_no, title, client_name, status, currency, created_at, updated_at FROM wc_projects WHERE status <> 'archived' ORDER BY updated_at DESC LIMIT 100");
    json_response(['ok' => true, 'projects' => $stmt->fetchAll()]);
  }

  // Read the live site catalogue directly. No duplicate or invented products are created.
  if ($method === 'GET' && $action === 'catalog') {
    $stmt = $pdo->query("SELECT id, category, name, grade, hardware_prices, price_per_sqm, hardware, price_per_unit FROM price_items ORDER BY FIELD(category,'single','double','blind','balcony'), name");
    $catalog = [];
    foreach ($stmt->fetchAll() as $row) {
      $decoded = json_decode((string)($row['hardware_prices'] ?? '{}'), true);
      $catalog[] = [
        'id' => (string)$row['id'],
        'category' => (string)$row['category'],
        'name' => (string)$row['name'],
        'grade' => (string)$row['grade'],
        'hardware_prices' => is_array($decoded) ? $decoded : new stdClass(),
        'price_per_sqm' => $row['price_per_sqm'] === null ? null : (string)$row['price_per_sqm'],
        'hardware' => $row['hardware'] === null ? null : (string)$row['hardware'],
        'price_per_unit' => $row['price_per_unit'] === null ? null : (string)$row['price_per_unit'],
      ];
    }
    $settings = [];
    foreach ($pdo->query('SELECT category, markup FROM pricing_settings ORDER BY category')->fetchAll() as $setting) {
      $settings[(string)$setting['category']] = (string)$setting['markup'];
    }
    json_response(['ok' => true, 'items' => $catalog, 'pricing_settings' => $settings, 'source' => 'price_items']);
  }

  if ($method === 'POST' && $action === 'projects') {
    $data = wc_body();
    $title = wc_text($data['title'] ?? null, 190, 'Название проекта', true);
    $clientName = wc_text($data['client_name'] ?? null, 190, 'Клиент');
    $phone = wc_text($data['client_phone'] ?? null, 40, 'Телефон');
    $email = wc_text($data['client_email'] ?? null, 190, 'Email');
    if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) wc_fail('VALIDATION', 'Некорректный email.');
    $address = wc_text($data['install_address'] ?? null, 5000, 'Адрес монтажа');
    $notes = wc_text($data['staff_notes'] ?? null, 10000, 'Внутренний комментарий');
    $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
    $stmt = $pdo->prepare('INSERT INTO wc_projects (title, client_name, client_phone, client_email, install_address, staff_notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$title, $clientName, $phone, $email, $address, $notes, $actor]);
    $id = (int)$pdo->lastInsertId();
    $projectNo = 'ПР-' . date('ym') . '-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
    $pdo->prepare('UPDATE wc_projects SET project_no=? WHERE id=?')->execute([$projectNo, $id]);
    json_response(['ok' => true, 'project_id' => $id, 'project_no' => $projectNo], 201);
  }

  if ($method === 'GET' && $action === 'project') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) wc_fail('VALIDATION', 'Не указан корректный ID проекта.');
    $stmt = $pdo->prepare('SELECT id, project_no, title, client_name, client_phone, client_email, install_address, status, currency, staff_notes, created_at, updated_at FROM wc_projects WHERE id = ?');
    $stmt->execute([$id]);
    $project = $stmt->fetch();
    if (!$project) wc_fail('NOT_FOUND', 'Проект не найден.', 404);
    $items = $pdo->prepare('SELECT i.id, i.project_id, i.item_no, i.product_type, i.title, i.current_revision_id, i.created_at, i.updated_at, s.source_catalog_id, s.snapshot_json AS catalog_snapshot_json, mt.id AS last_takeoff_id, mt.result_snapshot_json AS last_takeoff_snapshot_json, mt.quantity AS last_takeoff_quantity, c.id AS last_calculation_id, c.status AS last_calculation_status, c.quote_total AS last_quote_total, c.result_snapshot_json AS last_result_snapshot_json, c.input_snapshot_json AS last_input_snapshot_json FROM wc_project_items i LEFT JOIN wc_item_catalog_selections s ON s.item_id = i.id LEFT JOIN wc_material_takeoffs mt ON mt.id = (SELECT mt2.id FROM wc_material_takeoffs mt2 WHERE mt2.revision_id=i.current_revision_id ORDER BY mt2.created_at DESC, mt2.id DESC LIMIT 1) LEFT JOIN wc_calculations c ON c.id = (SELECT c2.id FROM wc_calculations c2 JOIN wc_item_revisions r2 ON r2.id=c2.revision_id WHERE r2.id=i.current_revision_id ORDER BY c2.created_at DESC, c2.id DESC LIMIT 1) WHERE i.project_id = ? ORDER BY i.item_no');
    $items->execute([$id]);
    $itemRows = $items->fetchAll();
    foreach ($itemRows as &$itemRow) {
      $itemRow['catalog_selection'] = null;
      if (!empty($itemRow['source_catalog_id']) && !empty($itemRow['catalog_snapshot_json'])) {
        $snapshot = json_decode((string)$itemRow['catalog_snapshot_json'], true);
        if (is_array($snapshot)) $itemRow['catalog_selection'] = $snapshot;
      }
      $itemRow['last_takeoff'] = null;
      if (!empty($itemRow['last_takeoff_id']) && !empty($itemRow['last_takeoff_snapshot_json'])) {
        $takeoffSnapshot = json_decode((string)$itemRow['last_takeoff_snapshot_json'], true);
        if (is_array($takeoffSnapshot)) $itemRow['last_takeoff'] = ['id'=>(int)$itemRow['last_takeoff_id'], 'quantity'=>(int)$itemRow['last_takeoff_quantity'], 'result'=>$takeoffSnapshot];
      }
      $itemRow['last_calculation'] = null;
      if (!empty($itemRow['last_calculation_id']) && !empty($itemRow['last_result_snapshot_json'])) {
        $resultSnapshot = json_decode((string)$itemRow['last_result_snapshot_json'], true);
        $inputSnapshot = json_decode((string)($itemRow['last_input_snapshot_json'] ?? ''), true);
        if (is_array($resultSnapshot) && is_array($inputSnapshot)) {
          $currentSelection = $itemRow['catalog_selection'];
          $calculatedSelection = $inputSnapshot['catalog_selection'] ?? null;
          if ($currentSelection !== null && $calculatedSelection === $currentSelection) {
            $itemRow['last_calculation'] = [
              'id' => (int)$itemRow['last_calculation_id'],
              'status' => (string)$itemRow['last_calculation_status'],
              'quote_total' => $itemRow['last_quote_total'] === null ? null : (string)$itemRow['last_quote_total'],
              'result' => $resultSnapshot,
              'input' => $inputSnapshot,
            ];
          }
        }
      }
      unset($itemRow['source_catalog_id'], $itemRow['catalog_snapshot_json'], $itemRow['last_takeoff_id'], $itemRow['last_takeoff_snapshot_json'], $itemRow['last_takeoff_quantity'], $itemRow['last_calculation_id'], $itemRow['last_calculation_status'], $itemRow['last_quote_total'], $itemRow['last_result_snapshot_json'], $itemRow['last_input_snapshot_json']);
    }
    unset($itemRow);
    json_response(['ok' => true, 'project' => $project, 'items' => $itemRows]);
  }

  if ($method === 'GET' && $action === 'item') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) wc_fail('VALIDATION', 'Не указан корректный ID изделия.');
    $stmt = $pdo->prepare('SELECT i.id, i.project_id, i.item_no, i.product_type, i.title, i.current_revision_id, p.title AS project_title FROM wc_project_items i JOIN wc_projects p ON p.id=i.project_id WHERE i.id=?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) wc_fail('NOT_FOUND', 'Изделие не найдено.', 404);
    $revision = null;
    if (!empty($item['current_revision_id'])) {
      $rev = $pdo->prepare('SELECT id, revision_no, model_version, configuration_json, validation_status, created_at FROM wc_item_revisions WHERE id=? AND item_id=?');
      $rev->execute([(int)$item['current_revision_id'], $id]);
      $revision = $rev->fetch() ?: null;
      if ($revision) $revision['configuration'] = json_decode((string)$revision['configuration_json'], true);
      unset($revision['configuration_json']);
    }
    json_response(['ok' => true, 'item' => $item, 'revision' => $revision]);
  }

  if ($method === 'POST' && $action === 'items') {
    $data = wc_body();
    $projectId = filter_var($data['project_id'] ?? null, FILTER_VALIDATE_INT);
    $type = (string)($data['product_type'] ?? '');
    $types = ['pvc_window','balcony_block','door','sliding','mosquito_net','sill_flashings'];
    if (!$projectId || $projectId < 1 || !in_array($type, $types, true)) wc_fail('VALIDATION', 'Проверьте проект и тип изделия.');
    $title = wc_text($data['title'] ?? null, 190, 'Название изделия', true);
    $pdo->beginTransaction();
    $check = $pdo->prepare('SELECT id FROM wc_projects WHERE id = ? AND status NOT IN (\'archived\',\'closed\') FOR UPDATE');
    $check->execute([$projectId]);
    if (!$check->fetch()) { $pdo->rollBack(); wc_fail('NOT_FOUND', 'Активный проект не найден.', 404); }
    $next = $pdo->prepare('SELECT COALESCE(MAX(item_no),0)+1 FROM wc_project_items WHERE project_id = ?');
    $next->execute([$projectId]);
    $itemNo = (int)$next->fetchColumn();
    $insert = $pdo->prepare('INSERT INTO wc_project_items (project_id,item_no,product_type,title) VALUES (?,?,?,?)');
    $insert->execute([$projectId,$itemNo,$type,$title]);
    $pdo->prepare('UPDATE wc_projects SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$projectId]);
    $itemId = (int)$pdo->lastInsertId();
    $pdo->commit();
    json_response(['ok' => true, 'item_id' => $itemId, 'item_no' => $itemNo], 201);
  }

  if ($method === 'POST' && $action === 'selection') {
    $data = wc_body();
    $itemId = filter_var($data['item_id'] ?? null, FILTER_VALIDATE_INT);
    $catalogId = wc_text($data['catalog_item_id'] ?? null, 100, 'Позиция каталога', true);
    if (!$itemId || $itemId < 1) wc_fail('VALIDATION', 'Не указано изделие.');
    $itemStmt = $pdo->prepare('SELECT id, project_id, product_type FROM wc_project_items WHERE id = ?');
    $itemStmt->execute([$itemId]);
    $projectItem = $itemStmt->fetch();
    if (!$projectItem) wc_fail('NOT_FOUND', 'Изделие не найдено.', 404);
    $catalogStmt = $pdo->prepare('SELECT id, category, name, grade, hardware_prices, price_per_sqm, hardware, price_per_unit FROM price_items WHERE id = ? LIMIT 1');
    $catalogStmt->execute([$catalogId]);
    $catalogItem = $catalogStmt->fetch();
    if (!$catalogItem) wc_fail('NOT_FOUND', 'Позиция каталога не найдена.', 404);
    $allowed = [
      'pvc_window' => ['single','double','blind'],
      'balcony_block' => ['balcony'],
    ];
    $type = (string)$projectItem['product_type'];
    if (!isset($allowed[$type])) wc_fail('CATALOG_NOT_MAPPED', 'Для этого типа изделия в существующем каталоге сайта пока нет подтверждённой категории.', 422);
    if (!in_array((string)$catalogItem['category'], $allowed[$type], true)) wc_fail('INCOMPATIBLE_CATALOG_ITEM', 'Эта позиция каталога не соответствует типу изделия.', 422);
    $prices = json_decode((string)($catalogItem['hardware_prices'] ?? '{}'), true);
    $snapshot = [
      'id' => (string)$catalogItem['id'],
      'category' => (string)$catalogItem['category'],
      'name' => (string)$catalogItem['name'],
      'grade' => (string)$catalogItem['grade'],
      'hardware_prices' => is_array($prices) ? $prices : [],
      'price_per_sqm' => $catalogItem['price_per_sqm'] === null ? null : (string)$catalogItem['price_per_sqm'],
      'hardware' => $catalogItem['hardware'] === null ? null : (string)$catalogItem['hardware'],
      'price_per_unit' => $catalogItem['price_per_unit'] === null ? null : (string)$catalogItem['price_per_unit'],
    ];
    $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
    $save = $pdo->prepare('INSERT INTO wc_item_catalog_selections (item_id, source_catalog_id, source_category, snapshot_json, selected_by) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE source_catalog_id=VALUES(source_catalog_id), source_category=VALUES(source_category), snapshot_json=VALUES(snapshot_json), selected_by=VALUES(selected_by), updated_at=CURRENT_TIMESTAMP');
    $save->execute([$itemId, (string)$catalogItem['id'], (string)$catalogItem['category'], $snapshotJson, $actor]);
    $pdo->prepare('UPDATE wc_projects p JOIN wc_project_items i ON i.project_id=p.id SET p.updated_at=CURRENT_TIMESTAMP WHERE i.id=?')->execute([$itemId]);
    json_response(['ok' => true, 'selection' => $snapshot]);
  }

  if ($method === 'POST' && $action === 'selection-remove') {
    $data = wc_body();
    $itemId = filter_var($data['item_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$itemId || $itemId < 1) wc_fail('VALIDATION', 'Не указано изделие.');
    $stmt = $pdo->prepare('DELETE FROM wc_item_catalog_selections WHERE item_id = ?');
    $stmt->execute([$itemId]);
    $pdo->prepare('UPDATE wc_projects p JOIN wc_project_items i ON i.project_id=p.id SET p.updated_at=CURRENT_TIMESTAMP WHERE i.id=?')->execute([$itemId]);
    json_response(['ok' => true, 'removed' => $stmt->rowCount() > 0]);
  }

  if ($method === 'GET' && $action === 'quote-list') {
    $projectId = filter_input(INPUT_GET, 'project_id', FILTER_VALIDATE_INT);
    if (!$projectId || $projectId < 1) wc_fail('VALIDATION', 'Не указан проект.');
    $stmt = $pdo->prepare('SELECT id, quote_no, version_no, status, currency, subtotal, discount_percent, discount_amount, total, valid_until, created_at, published_at FROM wc_quotes WHERE project_id=? ORDER BY version_no DESC');
    $stmt->execute([$projectId]);
    json_response(['ok'=>true,'quotes'=>$stmt->fetchAll()]);
  }

  if ($method === 'POST' && $action === 'quote-create') {
    $data = wc_body();
    $projectId = filter_var($data['project_id'] ?? null, FILTER_VALIDATE_INT);
    $discountPercent = filter_var($data['discount_percent'] ?? 0, FILTER_VALIDATE_FLOAT);
    $validDays = filter_var($data['valid_days'] ?? 14, FILTER_VALIDATE_INT);
    if (!$projectId || $projectId < 1) wc_fail('VALIDATION', 'Не указан проект.');
    if ($discountPercent === false || $discountPercent < 0 || $discountPercent > 50) wc_fail('VALIDATION', 'Скидка должна быть от 0 до 50%.');
    if (!$validDays || $validDays < 1 || $validDays > 90) wc_fail('VALIDATION', 'Срок действия должен быть от 1 до 90 дней.');
    $clientMessage = wc_text($data['client_message'] ?? null, 3000, 'Сообщение клиенту');
    $projectStmt = $pdo->prepare('SELECT id, project_no, title, client_name, client_phone, client_email, install_address, currency FROM wc_projects WHERE id=? AND status NOT IN (\'archived\',\'closed\')');
    $projectStmt->execute([$projectId]);
    $project = $projectStmt->fetch();
    if (!$project) wc_fail('NOT_FOUND', 'Активный проект не найден.', 404);
    $lineStmt = $pdo->prepare("SELECT i.id AS item_id, i.item_no, i.product_type, i.title, i.current_revision_id, r.revision_no, r.configuration_json, c.id AS calculation_id, c.quote_total, c.currency AS calc_currency, c.result_snapshot_json, c.input_snapshot_json FROM wc_project_items i LEFT JOIN wc_item_revisions r ON r.id=i.current_revision_id LEFT JOIN wc_calculations c ON c.id=(SELECT c2.id FROM wc_calculations c2 WHERE c2.revision_id=i.current_revision_id ORDER BY c2.created_at DESC,c2.id DESC LIMIT 1) WHERE i.project_id=? ORDER BY i.item_no");
    $lineStmt->execute([$projectId]);
    $sourceLines = $lineStmt->fetchAll();
    if (!$sourceLines) wc_fail('QUOTE_EMPTY', 'Добавьте изделия в проект перед созданием предложения.', 422);
    $lines = []; $lineTotals = []; $currency = 'RUB';
    foreach ($sourceLines as $sourceLine) {
      if (empty($sourceLine['current_revision_id']) || empty($sourceLine['calculation_id']) || $sourceLine['quote_total'] === null) {
        wc_fail('QUOTE_CALCULATION_MISSING', 'Для изделия №' . (int)$sourceLine['item_no'] . ' нет расчёта по текущей версии чертежа. Выполните расчёт и повторите.', 422);
      }
      if ((string)$sourceLine['calc_currency'] !== 'RUB') wc_fail('QUOTE_CURRENCY_MISMATCH', 'Все изделия в предложении должны иметь одну валюту RUB.', 422);
      $input = json_decode((string)$sourceLine['input_snapshot_json'], true);
      $result = json_decode((string)$sourceLine['result_snapshot_json'], true);
      if (!is_array($input) || !is_array($result)) wc_fail('QUOTE_SNAPSHOT_INVALID', 'Не удалось прочитать расчёт изделия №' . (int)$sourceLine['item_no'] . '.', 422);
      $lineTotal = round((float)$sourceLine['quote_total'], 2);
      if ($lineTotal < 0) wc_fail('QUOTE_AMOUNT_INVALID', 'Расчёт содержит некорректную сумму.', 422);
      $publicLine = wc_quote_public_line($sourceLine, $input, $result);
      // Freeze a customer-safe drawing model into the quote snapshot so the PDF
      // always shows the exact geometry that was priced, even if the project changes later.
      $drawing = json_decode((string)($sourceLine['configuration_json'] ?? ''), true);
      if (is_array($drawing) && is_array($drawing['frame'] ?? null)) {
        $frame = $drawing['frame'];
        $publicLine['drawing_model'] = [
          'frame'=>['width'=>(int)($frame['width'] ?? 0),'height'=>(int)($frame['height'] ?? 0)],
          'sections'=>array_values(array_map(static fn($v)=>[
            'x'=>(float)($v['x'] ?? 0),'y'=>(float)($v['y'] ?? 0),
            'width'=>(float)($v['width'] ?? 0),'height'=>(float)($v['height'] ?? 0),
            'fill'=>in_array(($v['fill'] ?? 'fixed'),['fixed','turn-left','turn-right','tilt-turn-left','tilt-turn-right'],true)?$v['fill']:'fixed'
          ], array_filter(is_array($drawing['sections'] ?? null)?$drawing['sections']:[], 'is_array'))),
          'mullions'=>array_values(array_map(static fn($v)=>[
            'orientation'=>($v['orientation'] ?? '')==='horizontal'?'horizontal':'vertical','position'=>(float)($v['position'] ?? 0)
          ], array_filter(is_array($drawing['mullions'] ?? null)?$drawing['mullions']:[], 'is_array')))
        ];
      }
      $publicLine['line_total'] = $lineTotal;
      $publicLine['unit_price'] = round($lineTotal / max(1, $publicLine['quantity']), 2);
      $publicLine['revision_no'] = (int)$sourceLine['revision_no'];
      $lines[] = ['source'=>$sourceLine,'public'=>$publicLine];
      $lineTotals[] = $lineTotal;
    }
    try { $totals = wc_quote_totals($lineTotals, (float)$discountPercent); }
    catch (InvalidArgumentException $e) { wc_fail('QUOTE_TOTALS_INVALID', $e->getMessage(), 422); }
    $versionStmt = $pdo->prepare('SELECT COALESCE(MAX(version_no),0)+1 FROM wc_quotes WHERE project_id=?');
    $versionStmt->execute([$projectId]);
    $version = (int)$versionStmt->fetchColumn();
    $quoteNo = 'КП-' . date('ym') . '-' . str_pad((string)$projectId, 5, '0', STR_PAD_LEFT) . '-' . $version;
    $validUntil = (new DateTimeImmutable('today'))->modify('+' . (int)$validDays . ' days')->format('Y-m-d');
    $publicLines = array_map(static fn($line) => $line['public'], $lines);
    $snapshot = [
      'schema'=>'oknavse.quote.v1', 'project'=>[
        'project_no'=>(string)($project['project_no'] ?? ''), 'title'=>(string)$project['title'],
        'client_name'=>(string)($project['client_name'] ?? ''), 'client_phone'=>(string)($project['client_phone'] ?? ''),
        'client_email'=>(string)($project['client_email'] ?? ''), 'install_address'=>(string)($project['install_address'] ?? '')
      ],
      'lines'=>$publicLines, 'currency'=>$currency, 'totals'=>$totals,
      'client_message'=>$clientMessage, 'valid_until'=>$validUntil,
      'notice'=>'Стоимость сформирована по расчётным данным сайта. Перед изготовлением размеры, комплектация и технологические параметры подлежат отдельной проверке.'
    ];
    $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
    $pdo->beginTransaction();
    $insert = $pdo->prepare("INSERT INTO wc_quotes (project_id,quote_no,version_no,status,currency,subtotal,discount_percent,discount_amount,total,valid_until,client_message,snapshot_json,created_by) VALUES (?,?,?,'draft',?,?,?,?,?,?,?,?,?)");
    $insert->execute([$projectId,$quoteNo,$version,$currency,$totals['subtotal'],$totals['discount_percent'],$totals['discount_amount'],$totals['total'],$validUntil,$clientMessage,json_encode($snapshot, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),$actor]);
    $quoteId = (int)$pdo->lastInsertId();
    $insertLine = $pdo->prepare('INSERT INTO wc_quote_lines (quote_id,item_id,revision_id,calculation_id,line_no,quantity,unit_price,line_total,snapshot_json) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($lines as $index=>$line) {
      $pub = $line['public']; $src = $line['source'];
      $insertLine->execute([$quoteId,(int)$src['item_id'],(int)$src['current_revision_id'],(int)$src['calculation_id'],$index+1,$pub['quantity'],$pub['unit_price'],$pub['line_total'],json_encode($pub,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
    }
    $pdo->prepare('UPDATE wc_projects SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$projectId]);
    $pdo->commit();
    json_response(['ok'=>true,'quote_id'=>$quoteId,'quote_no'=>$quoteNo,'status'=>'draft','totals'=>$totals],201);
  }

  if ($method === 'POST' && $action === 'quote-publish') {
    $data = wc_body();
    $quoteId = filter_var($data['quote_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$quoteId || $quoteId < 1) wc_fail('VALIDATION', 'Не указано коммерческое предложение.');
    if (($data['confirm_prices'] ?? false) !== true) wc_fail('MANAGER_CONFIRMATION_REQUIRED', 'Перед публикацией подтвердите проверку цен менеджером.', 422);
    $quoteStmt = $pdo->prepare("SELECT id, status, valid_until FROM wc_quotes WHERE id=?");
    $quoteStmt->execute([$quoteId]);
    $quote = $quoteStmt->fetch();
    if (!$quote) wc_fail('NOT_FOUND', 'Коммерческое предложение не найдено.', 404);
    if ($quote['status'] !== 'draft') wc_fail('QUOTE_NOT_DRAFT', 'Публиковать можно только черновик предложения.', 409);
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = (new DateTimeImmutable((string)$quote['valid_until'] . ' 23:59:59'))->format('Y-m-d H:i:s');
    $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE wc_quote_access SET revoked_at=CURRENT_TIMESTAMP WHERE quote_id=? AND revoked_at IS NULL')->execute([$quoteId]);
    $pdo->prepare('INSERT INTO wc_quote_access (quote_id,token_hash,expires_at) VALUES (?,?,?)')->execute([$quoteId,$tokenHash,$expiresAt]);
    $pdo->prepare("UPDATE wc_quotes SET status='published',published_by=?,published_at=CURRENT_TIMESTAMP WHERE id=? AND status='draft'")->execute([$actor,$quoteId]);
    $pdo->commit();
    $url = '/window-constructor/quote-view.php?token=' . rawurlencode($token);
    json_response(['ok'=>true,'quote_id'=>$quoteId,'status'=>'published','url'=>$url,'expires_at'=>$expiresAt]);
  }

  if ($method === 'POST' && $action === 'duplicate-item') {
    $data = wc_body();
    $itemId = filter_var($data['item_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$itemId || $itemId < 1) wc_fail('VALIDATION', 'Не указано изделие для копирования.');
    $pdo->beginTransaction();
    $sourceStmt = $pdo->prepare('SELECT i.*, p.status AS project_status FROM wc_project_items i JOIN wc_projects p ON p.id=i.project_id WHERE i.id=? FOR UPDATE');
    $sourceStmt->execute([$itemId]);
    $source = $sourceStmt->fetch();
    if (!$source || in_array((string)$source['project_status'], ['closed','archived'], true)) { $pdo->rollBack(); wc_fail('NOT_FOUND', 'Активное изделие не найдено.', 404); }
    $nextStmt = $pdo->prepare('SELECT COALESCE(MAX(item_no),0)+1 FROM wc_project_items WHERE project_id=?');
    $nextStmt->execute([(int)$source['project_id']]);
    $nextNo = (int)$nextStmt->fetchColumn();
    $newTitleRaw = (string)$source['title'] . ' (копия)';
    $newTitle = function_exists('mb_substr') ? mb_substr($newTitleRaw, 0, 190) : substr($newTitleRaw, 0, 190);
    $insertItem = $pdo->prepare('INSERT INTO wc_project_items (project_id,item_no,product_type,title) VALUES (?,?,?,?)');
    $insertItem->execute([(int)$source['project_id'],$nextNo,(string)$source['product_type'],$newTitle]);
    $newItemId = (int)$pdo->lastInsertId();
    $selectionStmt = $pdo->prepare('SELECT source_catalog_id,source_category,snapshot_json,selected_by FROM wc_item_catalog_selections WHERE item_id=?');
    $selectionStmt->execute([$itemId]);
    $selection = $selectionStmt->fetch();
    if ($selection) $pdo->prepare('INSERT INTO wc_item_catalog_selections (item_id,source_catalog_id,source_category,snapshot_json,selected_by) VALUES (?,?,?,?,?)')->execute([$newItemId,$selection['source_catalog_id'],$selection['source_category'],$selection['snapshot_json'],(string)($_SESSION['okna_admin_user'] ?? 'admin')]);
    if (!empty($source['current_revision_id'])) {
      $revStmt = $pdo->prepare('SELECT model_version,configuration_json,geometry_json,validation_status FROM wc_item_revisions WHERE id=? AND item_id=?');
      $revStmt->execute([(int)$source['current_revision_id'],$itemId]);
      $rev = $revStmt->fetch();
      if ($rev) {
        $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
        $pdo->prepare('INSERT INTO wc_item_revisions (item_id,revision_no,model_version,configuration_json,geometry_json,validation_status,created_by) VALUES (?,1,?,?,?,?,?)')->execute([$newItemId,(int)$rev['model_version'],$rev['configuration_json'],$rev['geometry_json'],$rev['validation_status'],$actor]);
        $newRevisionId = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE wc_project_items SET current_revision_id=? WHERE id=?')->execute([$newRevisionId,$newItemId]);
      }
    }
    $pdo->prepare('UPDATE wc_projects SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([(int)$source['project_id']]);
    $pdo->commit();
    json_response(['ok'=>true,'item_id'=>$newItemId,'item_no'=>$nextNo,'title'=>$newTitle],201);
  }

  if ($method === 'GET' && $action === 'production-readiness') {
    $itemId = filter_input(INPUT_GET, 'item_id', FILTER_VALIDATE_INT);
    if (!$itemId || $itemId < 1) wc_fail('VALIDATION', 'Не указано корректное изделие.');
    $itemStmt = $pdo->prepare('SELECT id, product_type, current_revision_id FROM wc_project_items WHERE id=?');
    $itemStmt->execute([$itemId]);
    $item = $itemStmt->fetch();
    if (!$item) wc_fail('NOT_FOUND', 'Изделие не найдено.', 404);
    if (empty($item['current_revision_id'])) wc_fail('REVISION_REQUIRED', 'Сначала сохраните геометрию изделия.', 422);
    $revStmt = $pdo->prepare('SELECT id, revision_no, configuration_json FROM wc_item_revisions WHERE id=? AND item_id=?');
    $revStmt->execute([(int)$item['current_revision_id'], $itemId]);
    $revision = $revStmt->fetch();
    if (!$revision) wc_fail('REVISION_NOT_FOUND', 'Сохранённая геометрия не найдена.', 404);
    $model = json_decode((string)$revision['configuration_json'], true);
    if (!is_array($model)) wc_fail('INVALID_MODEL', 'Не удалось прочитать геометрию изделия.', 422);
    $selectionStmt = $pdo->prepare('SELECT source_catalog_id, snapshot_json FROM wc_item_catalog_selections WHERE item_id=?');
    $selectionStmt->execute([$itemId]);
    $selectionRow = $selectionStmt->fetch();
    if (!$selectionRow) wc_fail('CATALOG_SELECTION_REQUIRED', 'Сначала выберите позицию из действующего каталога.', 422);
    $selection = wc_decode_rule_json($selectionRow['snapshot_json'] ?? null);
    $ruleStmt = $pdo->prepare("SELECT id, version_no, status, source_reference, source_revision, profile_rules_json, glazing_rules_json, hardware_rules_json FROM wc_production_rule_sets WHERE catalog_item_id=? AND status='active' ORDER BY version_no DESC LIMIT 1");
    $ruleStmt->execute([(string)$selectionRow['source_catalog_id']]);
    $ruleRow = $ruleStmt->fetch();
    $profileRules = $ruleRow ? wc_decode_rule_json($ruleRow['profile_rules_json']) : [];
    $glazingRules = $ruleRow ? wc_decode_rule_json($ruleRow['glazing_rules_json']) : [];
    $hardwareRules = $ruleRow ? wc_decode_rule_json($ruleRow['hardware_rules_json']) : [];
    $gaps = wc_production_rule_gaps($profileRules, $glazingRules, $hardwareRules, $model, $selection);
    if (!$ruleRow) {
      array_unshift($gaps, ['code'=>'active_rule_set_missing','label'=>'Утверждённая технологическая карта','reason'=>'Для выбранной позиции каталога ещё нет активного набора производственных правил.']);
    }
    $status = !$ruleRow ? 'blocked_missing_rules' : (count($gaps) ? 'rules_incomplete' : 'rules_configured_engine_validation_pending');
    json_response([
      'ok'=>true,
      'status'=>$status,
      'item_id'=>(int)$itemId,
      'revision_id'=>(int)$revision['id'],
      'revision_no'=>(int)$revision['revision_no'],
      'catalog_item_id'=>(string)$selectionRow['source_catalog_id'],
      'rule_set'=>$ruleRow ? ['id'=>(int)$ruleRow['id'],'version'=>(int)$ruleRow['version_no'],'source_reference'=>(string)$ruleRow['source_reference'],'source_revision'=>$ruleRow['source_revision']] : null,
      'missing_rules'=>$gaps,
      'production_calculation_enabled'=>false,
      'notice'=>'Производственный расчёт не запускается, пока не внесены и не проверены технологические правила конкретной профильной системы, стеклопакета и комплекта фурнитуры.'
    ]);
  }

  if ($method === 'POST' && $action === 'production-rule-draft') {
    $data = wc_body();
    $catalogItemId = wc_text($data['catalog_item_id'] ?? null, 100, 'Позиция каталога', true);
    $sourceReference = wc_text($data['source_reference'] ?? null, 500, 'Источник технологических правил', true);
    $sourceRevision = wc_text($data['source_revision'] ?? null, 120, 'Редакция источника');
    $notes = wc_text($data['notes'] ?? null, 5000, 'Комментарий');
    $profileRules = $data['profile_rules'] ?? null;
    $glazingRules = $data['glazing_rules'] ?? null;
    $hardwareRules = $data['hardware_rules'] ?? null;
    if (!is_array($profileRules) || !is_array($glazingRules) || !is_array($hardwareRules)) wc_fail('VALIDATION', 'Нужны три JSON-объекта: profile_rules, glazing_rules и hardware_rules.');
    $catalogStmt = $pdo->prepare('SELECT id FROM price_items WHERE id=?');
    $catalogStmt->execute([$catalogItemId]);
    if (!$catalogStmt->fetch()) wc_fail('CATALOG_ITEM_NOT_FOUND', 'Позиция отсутствует в действующем каталоге сайта.', 404);
    $encoded = [];
    foreach ([$profileRules,$glazingRules,$hardwareRules] as $ruleObject) {
      $json = json_encode($ruleObject, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
      if (strlen($json) > 500000) wc_fail('RULES_TOO_LARGE', 'Один из наборов правил превышает 500 КБ.', 413);
      $encoded[] = $json;
    }
    $pdo->beginTransaction();
    $catalogLock = $pdo->prepare('SELECT id FROM price_items WHERE id=? FOR UPDATE');
    $catalogLock->execute([$catalogItemId]);
    if (!$catalogLock->fetch()) { $pdo->rollBack(); wc_fail('CATALOG_ITEM_NOT_FOUND', 'Позиция отсутствует в действующем каталоге сайта.', 404); }
    $versionStmt = $pdo->prepare('SELECT COALESCE(MAX(version_no),0)+1 FROM wc_production_rule_sets WHERE catalog_item_id=?');
    $versionStmt->execute([$catalogItemId]);
    $version = (int)$versionStmt->fetchColumn();
    $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
    $insert = $pdo->prepare("INSERT INTO wc_production_rule_sets (catalog_item_id,version_no,status,source_reference,source_revision,profile_rules_json,glazing_rules_json,hardware_rules_json,notes,created_by) VALUES (?,?,'draft',?,?,?,?,?,?,?)");
    $insert->execute([$catalogItemId,$version,$sourceReference,$sourceRevision,$encoded[0],$encoded[1],$encoded[2],$notes,$actor]);
    $ruleId = (int)$pdo->lastInsertId();
    $audit = $pdo->prepare('INSERT INTO wc_production_rule_audit (rule_set_id,action,actor,details_json) VALUES (?,?,?,?)');
    $audit->execute([$ruleId,'draft_created',$actor,json_encode(['version'=>$version,'source_reference'=>$sourceReference], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    $pdo->commit();
    json_response(['ok'=>true,'rule_set_id'=>$ruleId,'version'=>$version,'status'=>'draft','notice'=>'Черновик сохранён. Он не участвует в производственном расчёте до проверки и отдельного утверждения.'],201);
  }

  if ($method === 'POST' && $action === 'material-takeoff') {
    $data = wc_body();
    $itemId = filter_var($data['item_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($data['quantity'] ?? 1, FILTER_VALIDATE_INT);
    if (!$itemId || $itemId < 1) wc_fail('VALIDATION', 'Не указано изделие.');
    if (!$quantity || $quantity < 1 || $quantity > 20) wc_fail('VALIDATION', 'Количество должно быть от 1 до 20.', 422);
    $itemStmt = $pdo->prepare('SELECT id, project_id, current_revision_id FROM wc_project_items WHERE id=?');
    $itemStmt->execute([$itemId]);
    $projectItem = $itemStmt->fetch();
    if (!$projectItem) wc_fail('NOT_FOUND', 'Изделие не найдено.', 404);
    if (empty($projectItem['current_revision_id'])) wc_fail('REVISION_REQUIRED', 'Сначала сохраните геометрию изделия.', 422);
    $revisionStmt = $pdo->prepare('SELECT id, revision_no, model_version, configuration_json FROM wc_item_revisions WHERE id=? AND item_id=?');
    $revisionStmt->execute([(int)$projectItem['current_revision_id'], $itemId]);
    $revision = $revisionStmt->fetch();
    if (!$revision) wc_fail('REVISION_NOT_FOUND', 'Сохранённая геометрия не найдена.', 404);
    $model = json_decode((string)$revision['configuration_json'], true);
    if (!is_array($model) || ($model['schema'] ?? '') !== 'oknavse.window-model' || (int)($model['modelVersion'] ?? 0) !== 2 || ($model['unit'] ?? '') !== 'mm') wc_fail('INVALID_MODEL', 'Ожидается геометрическая модель v2 в миллиметрах.');
    try { $result = wc_build_material_takeoff($model, (int)$quantity); }
    catch (InvalidArgumentException $e) { wc_fail('INVALID_MODEL', $e->getMessage(), 422); }
    $inputSnapshot = ['item_id'=>(int)$itemId,'revision_id'=>(int)$revision['id'],'revision_no'=>(int)$revision['revision_no'],'model_version'=>2,'quantity'=>(int)$quantity,'formula_version'=>'axis_geometry_v1'];
    $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
    $insert = $pdo->prepare('INSERT INTO wc_material_takeoffs (revision_id,quantity,calculation_version,status,input_snapshot_json,result_snapshot_json,created_by) VALUES (?,?,?, ?,?,?,?)');
    $insert->execute([(int)$revision['id'],(int)$quantity,'axis_geometry_v1','geometry_takeoff_unverified',json_encode($inputSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),$actor]);
    $takeoffId = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE wc_projects p JOIN wc_project_items i ON i.project_id=p.id SET p.updated_at=CURRENT_TIMESTAMP WHERE i.id=?')->execute([$itemId]);
    json_response(['ok'=>true,'takeoff_id'=>$takeoffId,'result'=>$result],201);
  }

  if ($method === 'POST' && $action === 'calculate') {
    $data = wc_body();
    $itemId = filter_var($data['item_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$itemId || $itemId < 1) wc_fail('VALIDATION', 'Не указано изделие.');
    $itemStmt = $pdo->prepare('SELECT id, project_id, product_type, current_revision_id FROM wc_project_items WHERE id=?');
    $itemStmt->execute([$itemId]);
    $projectItem = $itemStmt->fetch();
    if (!$projectItem) wc_fail('NOT_FOUND', 'Изделие не найдено.', 404);
    if (empty($projectItem['current_revision_id'])) wc_fail('REVISION_REQUIRED', 'Сначала сохраните геометрию изделия.', 422);
    $revisionStmt = $pdo->prepare('SELECT id, revision_no, model_version, configuration_json FROM wc_item_revisions WHERE id=? AND item_id=?');
    $revisionStmt->execute([(int)$projectItem['current_revision_id'], $itemId]);
    $revision = $revisionStmt->fetch();
    if (!$revision) wc_fail('REVISION_NOT_FOUND', 'Сохранённая геометрия не найдена.', 404);
    $configuration = json_decode((string)$revision['configuration_json'], true);
    if (!is_array($configuration) || !is_array($configuration['frame'] ?? null)) wc_fail('INVALID_MODEL', 'Геометрическая модель не прошла проверку.');
    $width = filter_var($configuration['frame']['width'] ?? null, FILTER_VALIDATE_INT);
    $height = filter_var($configuration['frame']['height'] ?? null, FILTER_VALIDATE_INT);
    if (!$width || $width < 300 || $width > 6000 || !$height || $height < 300 || $height > 3500) {
      wc_fail('DIMENSIONS_OUT_OF_RANGE', 'Для текущего прайса ширина должна быть 300–6000 мм, высота — 300–3500 мм.', 422);
    }
    $selectionStmt = $pdo->prepare('SELECT source_catalog_id, snapshot_json FROM wc_item_catalog_selections WHERE item_id=?');
    $selectionStmt->execute([$itemId]);
    $selectionRow = $selectionStmt->fetch();
    if (!$selectionRow) wc_fail('CATALOG_SELECTION_REQUIRED', 'Сначала выберите позицию действующего каталога.', 422);
    $selection = json_decode((string)$selectionRow['snapshot_json'], true);
    if (!is_array($selection) || (string)($selection['id'] ?? '') !== (string)$selectionRow['source_catalog_id']) wc_fail('CATALOG_SNAPSHOT_INVALID', 'Снимок выбранной позиции каталога повреждён.', 422);
    $allowed = [
      'pvc_window' => ['single','double','blind'],
      'balcony_block' => ['balcony'],
    ];
    $productType = (string)$projectItem['product_type'];
    $category = (string)($selection['category'] ?? '');
    if (!isset($allowed[$productType]) || !in_array($category, $allowed[$productType], true)) {
      wc_fail('CALCULATION_NOT_SUPPORTED', 'Для этого типа изделия и категории пока нет подтверждённой формулы расчёта.', 422);
    }
    $quantity = filter_var($data['quantity'] ?? 1, FILTER_VALIDATE_INT);
    if (!$quantity || $quantity < 1 || $quantity > 20) wc_fail('VALIDATION', 'Количество должно быть от 1 до 20.', 422);
    $sashCount = (string)($data['sash_count'] ?? 'two');
    if (!in_array($sashCount, ['one','two','three'], true)) wc_fail('VALIDATION', 'Некорректное количество створок.', 422);
    $glass = (string)($data['glass'] ?? 'single');
    if (!in_array($glass, ['single','double'], true)) wc_fail('VALIDATION', 'Некорректный тип стеклопакета.', 422);
    $finish = (string)($data['finish'] ?? 'none');
    if (!in_array($finish, ['none','one-side','two-sides'], true)) wc_fail('VALIDATION', 'Некорректная отделка профиля.', 422);
    $hardware = wc_text($data['hardware'] ?? null, 40, 'Фурнитура') ?? '';
    $hardwarePrices = is_array($selection['hardware_prices'] ?? null) ? $selection['hardware_prices'] : [];
    if (in_array($category, ['single','double'], true) && ($hardware === '' || !array_key_exists($hardware, $hardwarePrices))) {
      wc_fail('HARDWARE_REQUIRED', 'Выберите фурнитуру, доступную для этой позиции каталога.', 422);
    }
    if ($category === 'blind') $hardware = '';
    $product = ['id'=>(string)$selection['id'],'name'=>(string)$selection['name'],'grade'=>(string)$selection['grade']];
    if (in_array($category, ['single','double'], true)) $product['hardwarePrices'] = $hardwarePrices;
    if ($category === 'blind') $product['pricePerSqm'] = (float)($selection['price_per_sqm'] ?? 0);
    if ($category === 'balcony') {
      $product['hardware'] = (string)($selection['hardware'] ?? '');
      $product['pricePerUnit'] = (float)($selection['price_per_unit'] ?? 0);
    }
    $catalogForCalculation = ['single'=>[],'double'=>[],'blind'=>[],'balcony'=>[]];
    $catalogForCalculation[$category][] = $product;
    $spec = [
      'construction'=>$category,
      'productId'=>(string)$selection['id'],
      'balconyOptionId'=>(string)$selection['id'],
      'grade'=>(string)$selection['grade'],
      'hardware'=>$hardware,
      'width'=>$width,
      'height'=>$height,
      'quantity'=>$quantity,
      'sashCount'=>$sashCount,
      'glass'=>$glass,
      'profileFinishCategory'=>$finish,
    ];
    $markup = get_markup($pdo);
    $pricingOptions = get_pricing_options($pdo);
    $estimate = calculate_estimate($spec, $catalogForCalculation, $markup, $pricingOptions);
    if (!$estimate) wc_fail('ESTIMATE_UNAVAILABLE', 'По выбранной позиции и параметрам не удалось получить расчёт.', 422);
    $inputSnapshot = [
      'item_id'=>(int)$itemId,
      'revision_id'=>(int)$revision['id'],
      'revision_no'=>(int)$revision['revision_no'],
      'geometry'=>['width_mm'=>$width,'height_mm'=>$height],
      'catalog_selection'=>$selection,
      'spec'=>$spec,
      'markup'=>$markup,
      'pricing_options'=>$pricingOptions,
      'formula_version'=>'existing-site-calculate_estimate-v1',
    ];
    $resultSnapshot = [
      'status'=>'estimate_unverified',
      'product_name'=>(string)$estimate['productName'],
      'grade'=>(string)$estimate['grade'],
      'hardware_name'=>(string)$estimate['hardwareName'],
      'unit_name'=>(string)$estimate['unitName'],
      'area_sqm'=>$estimate['areaSqm'],
      'catalog_base_total'=>(float)$estimate['supplierTotal'],
      'suggested_quote_total'=>(float)$estimate['retailTotal'],
      'suggested_quote_per_unit'=>(float)$estimate['retailPerUnit'],
      'markup_percent'=>(float)$estimate['markupPercent'],
      'formula_version'=>'existing-site-calculate_estimate-v1',
      'notice'=>'Предварительная оценка по существующему калькулятору сайта; не является производственной себестоимостью или утверждённой сметой.',
    ];
    $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
    $insert = $pdo->prepare("INSERT INTO wc_calculations (revision_id,calculation_version,status,materials_cost,operations_cost,overhead_cost,total_cost,markup_amount,quote_total,currency,input_snapshot_json,result_snapshot_json,created_by) VALUES (?,?, 'estimate_unverified',NULL,NULL,NULL,NULL,NULL,?,'RUB',?,?,?)");
    $insert->execute([
      (int)$revision['id'],
      'existing-site-v1',
      number_format((float)$estimate['retailTotal'], 2, '.', ''),
      json_encode($inputSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
      json_encode($resultSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
      $actor,
    ]);
    $calculationId = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE wc_projects p JOIN wc_project_items i ON i.project_id=p.id SET p.updated_at=CURRENT_TIMESTAMP WHERE i.id=?')->execute([$itemId]);
    json_response(['ok'=>true,'calculation_id'=>$calculationId,'status'=>'estimate_unverified','result'=>$resultSnapshot], 201);
  }

  if ($method === 'POST' && $action === 'revision') {
    $data = wc_body();
    $itemId = filter_var($data['item_id'] ?? null, FILTER_VALIDATE_INT);
    $config = $data['configuration'] ?? null;
    if (!$itemId || $itemId < 1 || !is_array($config)) wc_fail('VALIDATION', 'Не указано изделие или конфигурация.');
    $encoded = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (strlen($encoded) > 1_500_000) wc_fail('CONFIG_TOO_LARGE', 'Конфигурация слишком большая.', 413);
    if (($config['schema'] ?? '') !== 'oknavse.window-model' || !in_array((int)($config['modelVersion'] ?? 0), [2], true) || ($config['unit'] ?? '') !== 'mm') {
      wc_fail('INVALID_MODEL', 'Ожидается модель геометрии oknavse.window-model v2 в миллиметрах.');
    }
    foreach (['frame','mullions','sections','openings','sashes','connections'] as $requiredKey) {
      if (!array_key_exists($requiredKey, $config)) wc_fail('INVALID_MODEL', 'В модели отсутствует обязательная структура: ' . $requiredKey);
    }
    if (!is_array($config['frame']) || !is_array($config['mullions']) || !is_array($config['sections']) || !is_array($config['openings']) || !is_array($config['sashes']) || !is_array($config['connections'])) {
      wc_fail('INVALID_MODEL', 'Структуры геометрической модели имеют неверный формат.');
    }
    $width = filter_var($config['frame']['width'] ?? null, FILTER_VALIDATE_FLOAT);
    $height = filter_var($config['frame']['height'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($width === false || $height === false || $width <= 0 || $height <= 0 || $width > 20000 || $height > 20000) {
      wc_fail('INVALID_MODEL', 'Габариты должны быть в диапазоне от 1 до 20 000 мм.');
    }
    foreach (['mullions'=>500,'sections'=>1000,'openings'=>1000,'sashes'=>1000,'connections'=>500] as $key=>$limit) {
      if (count($config[$key]) > $limit) wc_fail('INVALID_MODEL', 'Превышено допустимое количество элементов геометрии.');
      foreach ($config[$key] as $entry) if (!is_array($entry)) wc_fail('INVALID_MODEL', 'Элемент геометрии имеет неверный формат.');
    }
    $topologyErrors = wc_geometry_topology_errors($config);
    if ($topologyErrors) wc_fail('INVALID_GEOMETRY', $topologyErrors[0], 422);
    $pdo->beginTransaction();
    $item = $pdo->prepare('SELECT id FROM wc_project_items WHERE id = ? FOR UPDATE');
    $item->execute([$itemId]);
    if (!$item->fetch()) { $pdo->rollBack(); wc_fail('NOT_FOUND', 'Изделие не найдено.', 404); }
    $max = $pdo->prepare('SELECT COALESCE(MAX(revision_no),0)+1 FROM wc_item_revisions WHERE item_id = ?');
    $max->execute([$itemId]);
    $revisionNo = (int)$max->fetchColumn();
    $actor = (string)($_SESSION['okna_admin_user'] ?? 'admin');
    $insert = $pdo->prepare("INSERT INTO wc_item_revisions (item_id,revision_no,model_version,configuration_json,geometry_json,validation_status,created_by) VALUES (?,?,2,?,?,'valid_sketch',?)");
    $insert->execute([$itemId,$revisionNo,$encoded,$encoded,$actor]);
    $revisionId = (int)$pdo->lastInsertId();
    $update = $pdo->prepare('UPDATE wc_project_items SET current_revision_id = ? WHERE id = ?');
    $update->execute([$revisionId,$itemId]);
    $pdo->prepare('UPDATE wc_projects p JOIN wc_project_items i ON i.project_id=p.id SET p.updated_at=CURRENT_TIMESTAMP WHERE i.id=?')->execute([$itemId]);
    $pdo->commit();
    json_response(['ok' => true, 'revision_id' => $revisionId, 'revision_no' => $revisionNo], 201);
  }

  wc_fail('NOT_FOUND', 'Неизвестный API-маршрут.', 404);
} catch (Throwable $e) {
  if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
  error_log('[window-constructor-api] ' . $e->getMessage());
  wc_fail('SERVER_ERROR', 'Не удалось выполнить операцию. Проверьте установку миграции и журнал сервера.', 500);
}
