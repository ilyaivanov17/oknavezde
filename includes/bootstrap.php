<?php
declare(strict_types=1);

// Harden the session before it is started. This does not depend on or change config.php.
if (session_status() !== PHP_SESSION_ACTIVE) {
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  ini_set('session.cookie_httponly', '1');
  // Detect HTTPS reliably on shared hosting, including behind a TLS-terminating proxy.
  $httpsValue = strtolower((string)($_SERVER['HTTPS'] ?? ''));
  $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
  $isHttps = $httpsValue === 'on' || $httpsValue === '1'
    || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443
    || strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https'
    || ($forwardedProto !== '' && str_contains($forwardedProto, 'https'));
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}

if (!headers_sent()) {
  header('X-Content-Type-Options: nosniff');
  header('X-Frame-Options: SAMEORIGIN');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}
$configFile = dirname(__DIR__) . '/config.php';
$config = is_file($configFile) ? require $configFile : require dirname(__DIR__) . '/config.example.php';
function cfg(string $key, mixed $default = ''): mixed { global $config; return $config[$key] ?? $default; }
require_once __DIR__ . '/ratelimit.php';
function db(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;
  $c = cfg('db', []);
  $dsn = 'mysql:host=' . ($c['host'] ?? 'localhost') . ';dbname=' . ($c['name'] ?? '') . ';charset=' . ($c['charset'] ?? 'utf8mb4');
  $pdo = new PDO($dsn, (string)($c['user'] ?? ''), (string)($c['password'] ?? ''), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]);
  return $pdo;
}
function h(string|int|float|null $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
/** Экранирование спецсимволов LIKE (! % _) для использования с ESCAPE '!'. */
function escape_like_pattern(string $value): string {
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
}
/** JSON-LD BreadcrumbList из реальных элементов навигации страницы. */
function breadcrumb_jsonld(array $items): string {
    $list = []; $position = 1;
    foreach ($items as $item) {
        $entry = ['@type' => 'ListItem', 'position' => $position, 'name' => (string)($item['name'] ?? '')];
        if (!empty($item['url'])) $entry['item'] = (string)$item['url'];
        $list[] = $entry;
        $position++;
    }
    return json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
function text_length(string $value): int {
  if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
  $count = preg_match_all('/./us', $value, $matches);
  return $count === false ? strlen($value) : $count;
}
function text_substr(string $value, int $start, int $length): string {
  if (function_exists('mb_substr')) return mb_substr($value, $start, $length, 'UTF-8');
  $chars = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
  if ($chars === false) return substr($value, $start, $length);
  return implode('', array_slice($chars, $start, $length));
}
function json_response(array $data, int $status = 200): never {
  http_response_code($status); header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store'); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
/**
 * Treat spreadsheet-formula prefixes as literal text in exported CSV cells.
 * Leading Unicode separators, BOMs, whitespace and control characters are
 * stripped only for detection; the original value is preserved after prefixing
 * an apostrophe so spreadsheet applications do not evaluate the cell.
 */
function csv_safe_cell(mixed $value): string {
  $cell = (string)($value ?? '');
  if ($cell === '') return '';
  $probe = preg_replace('/^[\p{Z}\p{C}\s]+/u', '', $cell);
  if ($probe === null) return "'" . $cell;
  if (preg_match('/^[=+\-@]/u', $probe) === 1 || preg_match('/^[\x00-\x20\x7f]/', $cell) === 1) {
    return "'" . $cell;
  }
  return $cell;
}
/** Выгрузка CSV (разделитель «;», BOM для корректного открытия в Excel). */
function csv_response(string $filename, array $header, array $rows): never {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="' . $filename . '"');
  header('Cache-Control: no-store');
  $out = fopen('php://output', 'w');
  fwrite($out, "\xEF\xBB\xBF");
  fputcsv($out, array_map('csv_safe_cell', $header), ';');
  foreach ($rows as $row) fputcsv($out, array_map('csv_safe_cell', array_values($row)), ';');
  fclose($out);
  exit;
}
function admin_logged_in(): bool { return !empty($_SESSION['okna_admin']); }
function require_admin(): void { if (!admin_logged_in()) { header('Location: /admin'); exit; } }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24)); return $_SESSION['csrf']; }
function verify_csrf(): bool { return isset($_POST['csrf']) && hash_equals(csrf_token(), (string)$_POST['csrf']); }
function money(float $n): string { return number_format($n, 0, ',', ' ') . ' ₽'; }
function site_url(): string { return rtrim((string)cfg('site_url', 'https://edarabota.ru'), '/'); }
function consent_version(): string { return (string)cfg('consent_version', '2026-11-24-v1'); }

/**
 * Серверная проверка телефона: нормализация пробелов, допустимые разделители,
 * 10–15 цифр. Возвращает ['phone' => ..., 'digits' => ...] или null при ошибке.
 */
function validate_phone(string $raw): ?array {
    $phone = trim($raw);
    $phone = preg_replace('/[\x00-\x1F\x7F]/u', '', $phone) ?? '';
    $phone = preg_replace('/\s+/u', ' ', $phone) ?? $phone;
    $phone = trim($phone);
    if (preg_match('/^\+?[0-9\s().-]{10,24}$/D', $phone) !== 1) return null;
    if (text_length($phone) > 24) return null;
    $digits = preg_replace('/\D/', '', $phone) ?? '';
    if (strlen($digits) < 10 || strlen($digits) > 15) return null;
    return ['phone' => $phone, 'digits' => $digits];
}

/**
 * Проверить наличие всех перечисленных колонок в таблице текущей БД.
 * Защищает от сохранения заявки/заказа, если обязательная миграция R5
 * (версия текста согласия и время согласия) ещё не установлена.
 */
function table_has_columns(PDO $pdo, string $table, array $columns): bool {
    static $cache = [];
    if ($columns === []) return true;
    $key = $table . ':' . implode(',', $columns);
    if (array_key_exists($key, $cache)) return $cache[$key];
    $placeholders = implode(',', array_fill(0, count($columns), '?'));
    $st = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN ($placeholders)");
    $st->execute(array_merge([$table], array_values($columns)));
    $cache[$key] = ((int)$st->fetchColumn()) === count($columns);
    return $cache[$key];
}
function get_markup(PDO $pdo): array {
  $out = ['single'=>30.0,'double'=>30.0,'blind'=>30.0,'balcony'=>30.0];
  foreach ($pdo->query('SELECT category, markup FROM pricing_settings') as $r) $out[$r['category']] = (float)$r['markup'];
  return $out;
}
/**
 * Опции расчёта (наценки за стеклопакет/ламинацию и коэффициенты створок).
 * Значения редактируются в админке; если таблица ещё не создана — возвращаются
 * стартовые значения по умолчанию.
 */
function get_pricing_options(PDO $pdo): array {
  $defaults = [
    'glass_double_surcharge' => 800.0,
    'lamination_one_surcharge' => 2100.0,
    'lamination_two_surcharge' => 3900.0,
    'sash_factor_one' => 0.85,
    'sash_factor_two' => 1.0,
    'sash_factor_three' => 1.15,
  ];
  try {
    $row = $pdo->query('SELECT glass_double_surcharge, lamination_one_surcharge, lamination_two_surcharge, sash_factor_one, sash_factor_two, sash_factor_three FROM pricing_options WHERE id = 1')->fetch();
    if (!$row) return $defaults;
    foreach ($defaults as $key => $value) $defaults[$key] = (float)($row[$key] ?? $value);
    return $defaults;
  } catch (Throwable $e) {
    return $defaults;
  }
}
function get_catalog(PDO $pdo): array {
  $out=['single'=>[],'double'=>[],'blind'=>[],'balcony'=>[]];
  foreach ($pdo->query('SELECT * FROM price_items ORDER BY name') as $r) {
    $row=['id'=>$r['id'],'name'=>$r['name'],'grade'=>$r['grade']];
    if ($r['category']==='single' || $r['category']==='double') $row['hardwarePrices']=json_decode((string)$r['hardware_prices'],true) ?: [];
    if ($r['category']==='blind') $row['pricePerSqm']=(float)$r['price_per_sqm'];
    if ($r['category']==='balcony') { $row['hardware']=$r['hardware']; $row['pricePerUnit']=(float)$r['price_per_unit']; }
    $out[$r['category']][]=$row;
  }
  return $out;
}
function calculate_estimate(array $spec, array $catalog, array $markup, ?array $options = null): ?array {
  $cat=$spec['construction'] ?? '';
  if (!in_array($cat,['single','double','blind','balcony'],true)) return null;
  $rows=$catalog[$cat] ?? [];
  $product=null;
  foreach ($rows as $row) if (($row['id'] ?? '') === ($cat==='balcony' ? ((string)($spec['balconyOptionId'] ?? $spec['productId'] ?? '')) : ($spec['productId'] ?? ''))) { $product=$row; break; }
  if (!$product || ($product['grade'] ?? '') !== ($spec['grade'] ?? '')) return null;
  $baseRate=0.0; $unit='м²'; $area=null; $hardwareName='Без фурнитуры';
  if ($cat==='single' || $cat==='double') {
    $hw=$spec['hardware'] ?? ''; if (!isset($product['hardwarePrices'][$hw])) return null;
    $baseRate=(float)$product['hardwarePrices'][$hw]; $hardwareName=$hw;
    $width=filter_var($spec['width'] ?? null, FILTER_VALIDATE_INT);
    $height=filter_var($spec['height'] ?? null, FILTER_VALIDATE_INT);
    if (!$width || !$height) return null;
    $area=($width*$height)/1000000;
  } elseif ($cat==='blind') {
    if (($spec['hardware'] ?? '')!=='') return null;
    $baseRate=(float)$product['pricePerSqm'];
    $width=filter_var($spec['width'] ?? null, FILTER_VALIDATE_INT);
    $height=filter_var($spec['height'] ?? null, FILTER_VALIDATE_INT);
    if (!$width || !$height) return null;
    $area=($width*$height)/1000000;
  } else { $baseRate=(float)$product['pricePerUnit']; $unit='за комплект'; $hardwareName=(string)$product['hardware']; }
  if ($baseRate<=0 || ($area!==null && $area<=0)) return null;
  $percent=(float)($markup[$cat] ?? 30); $quantity=(int)($spec['quantity'] ?? 1);
  if ($quantity < 1 || $quantity > 20) return null;
  $options=$options ?? [];
  $supplierPerUnit=$area===null?$baseRate:$baseRate*$area;
  $retailRate=$baseRate*(1+$percent/100);
  // Факторы применяются только к площадным конструкциям (single/double/blind).
  if ($area !== null) {
    // Количество створок меняет цену только у створчатых окон.
    if ($cat==='single' || $cat==='double') {
      $sash=(string)($spec['sashCount'] ?? 'two');
      $sashFactor = match($sash) {
        'one' => (float)($options['sash_factor_one'] ?? 0.85),
        'three' => (float)($options['sash_factor_three'] ?? 1.15),
        default => (float)($options['sash_factor_two'] ?? 1.0),
      };
      $retailRate *= $sashFactor;
    }
    // Двухкамерный стеклопакет дороже однокамерного.
    if (($spec['glass'] ?? 'single') === 'double') $retailRate += (float)($options['glass_double_surcharge'] ?? 800.0);
    // Ламинация/покраска профиля — наценка за м².
    $finish=(string)($spec['profileFinishCategory'] ?? 'none');
    if ($finish === 'one-side') $retailRate += (float)($options['lamination_one_surcharge'] ?? 2100.0);
    elseif ($finish === 'two-sides') $retailRate += (float)($options['lamination_two_surcharge'] ?? 3900.0);
  }
  $retailPerUnit=round($area===null ? $retailRate : $retailRate*$area);
  return ['productName'=>$product['name'],'grade'=>$product['grade'],'hardwareName'=>$hardwareName,'unitName'=>$unit,'areaSqm'=>$area,'baseRate'=>$baseRate,'supplierTotal'=>$supplierPerUnit*$quantity,'retailRate'=>$retailRate,'retailPerUnit'=>$retailPerUnit,'retailTotal'=>$retailPerUnit*$quantity,'markupPercent'=>$percent];
}
function send_telegram(string $message): bool {
  $token=(string)cfg('telegram_bot_token'); $chat=(string)cfg('telegram_chat_id');
  if ($token==='' || $chat==='') return false;
  $url='https://api.telegram.org/bot'.$token.'/sendMessage';
  $context=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json
",'content'=>json_encode(['chat_id'=>$chat,'text'=>$message,'parse_mode'=>'HTML'],'UTF-8'),'timeout'=>8,'ignore_errors'=>true]]);
  $result=@file_get_contents($url,false,$context);
  if ($result===false) return false;
  $json=json_decode($result,true); return !empty($json['ok']);
}
