<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

function respond(array $data, int $status = 200): never {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
function body(): array {
  $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
  if ($contentLength > 65536) respond(['error' => 'payload_too_large'], 413);
  $raw = file_get_contents('php://input');
  if ($raw === false || strlen($raw) > 65536) respond(['error' => 'payload_too_large'], 413);
  $value = json_decode($raw, true);
  if (!is_array($value)) respond(['error' => 'invalid_json'], 400);
  return $value;
}
function db(): PDO {
  static $pdo = null;
  if ($pdo instanceof PDO) return $pdo;
  $file = dirname(__DIR__) . '/private/config.php';
  if (!is_file($file)) respond(['error' => 'not_installed'], 503);
  $cfg = require $file;
  $pdo = new PDO(
    'mysql:host=' . $cfg['db_host'] . ';dbname=' . $cfg['db_name'] . ';charset=utf8mb4',
    $cfg['db_user'], $cfg['db_password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
  );
  $pdo->exec("SET time_zone = '+00:00'");
  return $pdo;
}
function textLength(string $value): int {
  $length = preg_match_all('/./us', $value, $matches);
  return $length === false ? strlen($value) : $length;
}
function tableHasColumns(PDO $pdo, string $table, array $columns): bool {
  if ($table !== 'leads' || $columns === []) return false;
  static $cache = [];
  $key = $table . ':' . implode(',', $columns);
  if (array_key_exists($key, $cache)) return $cache[$key];
  $placeholders = implode(',', array_fill(0, count($columns), '?'));
  $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN ($placeholders)");
  $q->execute(array_merge([$table], array_values($columns)));
  $cache[$key] = (int)$q->fetchColumn() === count($columns);
  return $cache[$key];
}
function requestIsSecure(): bool {
  $https = strtolower((string)($_SERVER['HTTPS'] ?? ''));
  $scheme = strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? ''));
  return $https === 'on' || $https === '1' || $scheme === 'https' || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}
function requireSameOrigin(): void {
  $origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
  $host = (string)($_SERVER['HTTP_HOST'] ?? '');
  $scheme = requestIsSecure() ? 'https' : 'http';
  $expected = $host !== '' ? parse_url($scheme . '://' . $host) : false;
  $actual = $origin !== '' ? parse_url($origin) : false;
  if (!is_array($expected) || !is_array($actual) || !isset($actual['scheme'], $actual['host']) ||
      strtolower((string)$actual['scheme']) !== $scheme ||
      strcasecmp((string)$actual['host'], (string)($expected['host'] ?? '')) !== 0) {
    respond(['error'=>'csrf_rejected'],403);
  }
  $defaultPort = $scheme === 'https' ? 443 : 80;
  if (($actual['port'] ?? $defaultPort) !== ($expected['port'] ?? $defaultPort)) {
    respond(['error'=>'csrf_rejected'],403);
  }
}
function utcTimestampIso(mixed $value): ?string {
  $raw = trim((string)$value);
  if ($raw === '') return null;
  $timestamp = strtotime($raw . ' UTC');
  return $timestamp === false ? null : gmdate('c', $timestamp);
}
function setting(string $key, mixed $default): mixed {
  $q = db()->prepare('SELECT setting_value FROM app_settings WHERE setting_key=?');
  $q->execute([$key]);
  $row = $q->fetch();
  if (!$row) return $default;
  $value = json_decode((string)$row['setting_value'], true);
  return $value ?? $default;
}
function saveSetting(string $key, mixed $value): void {
  $q = db()->prepare('INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
  $q->execute([$key, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
}
function enforceRateLimit(string $bucket, int $limit, int $windowSeconds): void {
  $cfg = require dirname(__DIR__) . '/private/config.php';
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
  $fingerprint = hash_hmac('sha256', $bucket . '|' . $ip, $cfg['admin_password_hash']);
  $pdo = db();

  // Serialize checks for the same client and bucket. A plain SELECT followed by
  // INSERT lets concurrent requests all pass the limit before any insert lands.
  // MySQL/MariaDB advisory lock names are limited to 64 characters.
  $lockName = 'okna_rl_' . substr(hash('sha256', $fingerprint . '|' . $bucket), 0, 48);
  $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, 3)');
  $lockStmt->execute([$lockName]);
  if ((int)$lockStmt->fetchColumn() !== 1) {
    error_log('Rate limiter lock unavailable for bucket: ' . $bucket);
    respond(['error'=>'rate_limit_unavailable'],503);
  }

  $allowed = false;
  try {
    $cutoff = time() - $windowSeconds;
    $q = $pdo->prepare('SELECT COUNT(*) FROM api_rate_limits WHERE fingerprint=? AND bucket=? AND created_at>=?');
    $q->execute([$fingerprint, $bucket, $cutoff]);
    $count = (int)$q->fetchColumn();

    if ($count < $limit) {
      $insert = $pdo->prepare('INSERT INTO api_rate_limits(fingerprint,bucket,created_at) VALUES(?,?,?)');
      $insert->execute([$fingerprint, $bucket, time()]);
      $allowed = true;
    }

    // Only remove rows older than a full day; current endpoint windows are shorter.
    if (random_int(1,50) === 1) {
      $pdo->prepare('DELETE FROM api_rate_limits WHERE created_at < ?')->execute([time()-86400]);
    }
  } finally {
    try {
      $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
      $release->execute([$lockName]);
    } catch (Throwable $releaseError) {
      error_log('Rate limiter lock release failed: ' . $releaseError->getMessage());
    }
  }

  if (!$allowed) respond(['error'=>'rate_limited'],429);
}
function catalog(): array { return setting('catalog', ['single'=>[],'double'=>[],'blind'=>[],'balcony'=>[],'updatedAt'=>gmdate('c')]); }
function markup(): array { return setting('markup', ['single'=>30,'double'=>30,'blind'=>30,'balcony'=>30]); }
function isAdmin(): bool {
  $token = $_COOKIE['okna_admin_session'] ?? '';
  if (!is_string($token) || !preg_match('/^(\d+)\.([a-f0-9]{64})$/', $token, $m)) return false;
  $cfg = require dirname(__DIR__) . '/private/config.php';
  return (int)$m[1] > time() && hash_equals(hash_hmac('sha256', $m[1], $cfg['admin_password_hash']), $m[2]);
}
function requireAdmin(): void { if (!isAdmin()) respond(['error'=>'unauthorized'],401); }
function publicPrices(): array {
  $c=catalog(); $m=markup();
  foreach (['single','double'] as $type) foreach ($c[$type] as &$row) foreach ($row['hardwarePrices'] as $key=>$price) $row['hardwarePrices'][$key]=round((float)$price*(1+$m[$type]/100),2);
  unset($row);
  foreach ($c['blind'] as &$row) $row['pricePerSqm']=round((float)$row['pricePerSqm']*(1+$m['blind']/100),2);
  unset($row);
  foreach ($c['balcony'] as &$row) $row['pricePerUnit']=round((float)$row['pricePerUnit']*(1+$m['balcony']/100),2);
  unset($row);
  return $c;
}
function telegram(string $text): bool {
  $cfg=require dirname(__DIR__).'/private/config.php';
  if (!$cfg['telegram_bot_token'] || !$cfg['telegram_chat_id']) return false;
  $url='https://api.telegram.org/bot'.$cfg['telegram_bot_token'].'/sendMessage';
  $payload=json_encode(['chat_id'=>$cfg['telegram_chat_id'],'text'=>$text,'parse_mode'=>'HTML','disable_web_page_preview'=>true]);
  $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n",'content'=>$payload,'timeout'=>8,'ignore_errors'=>true]]);
  $result=@file_get_contents($url,false,$ctx);
  $decoded=json_decode($result ?: '',true);
  return is_array($decoded) && ($decoded['ok'] ?? false) === true;
}
function tg(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function rub(float $n): string { return number_format($n,0,',',' ') . ' ₽'; }

$path=trim((string)($_GET['route'] ?? ''),'/');
$method=$_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
  if ($path==='prices' && $method==='GET') respond(publicPrices());
  if ($path==='leads' && $method==='POST') {
    enforceRateLimit('lead_submit', 5, 3600);
    $b=body();
    if (!empty($b['website'])) respond(['ok'=>true]);
    $name=trim((string)($b['name']??'')); $phone=trim((string)($b['phone']??'')); $comment=trim((string)($b['comment']??''));
    $digits=preg_replace('/\D/','',$phone);
    if (textLength($name)<2 || textLength($name)>80 || strlen($digits)<10 || strlen($digits)>15 || textLength($phone)>24 || textLength($comment)>1000 || ($b['consent']??false)!==true) respond(['error'=>'invalid_fields'],400);
    $s=$b['specification']??null;
    if (!is_array($s)) respond(['error'=>'invalid_specification'],400);
    $type=$s['construction']??''; $grades=['Эконом','Комфорт','Бизнес']; $hardware=['VORNE','UPT','ROTO'];
    if (!in_array($type,['single','double','blind','balcony'],true) || !in_array($s['grade']??'', $grades,true)) respond(['error'=>'invalid_specification'],400);
    foreach (['width'=>[300,6000],'height'=>[300,3500],'doorWidth'=>[300,1500],'doorHeight'=>[1200,3000],'quantity'=>[1,20]] as $key=>$range) {
      $v=$s[$key]??null; if (!is_int($v) || $v<$range[0] || $v>$range[1]) respond(['error'=>'invalid_specification'],400);
    }
    if (!in_array($s['hardware']??'',array_merge($hardware,['']),true) || !in_array($s['glassPriority']??'', ['no_preference','warmth','quiet'],true) || !is_array($s['addOns']??null) || count($s['addOns'])>3) respond(['error'=>'invalid_specification'],400);
    foreach ($s['addOns'] as $addOn) if (!is_string($addOn) || !in_array($addOn,['mosquito_net','sill','child_lock'],true)) respond(['error'=>'invalid_specification'],400);
    $c=catalog(); $m=markup(); $product=null; $base=0.0; $hardwareName='Без фурнитуры'; $unit='за конструкцию'; $area=null;
    if ($type==='single'||$type==='double') {
      foreach ($c[$type] as $row) if (($row['id']??'')===($s['productId']??'')) {$product=$row;break;}
      if (!$product || $product['grade']!==$s['grade'] || !isset($product['hardwarePrices'][$s['hardware']??''])) respond(['error'=>'invalid_price_option'],400);
      $base=(float)$product['hardwarePrices'][$s['hardware']]; $hardwareName=$s['hardware']; $unit='м²'; $area=$s['width']*$s['height']/1000000;
    } elseif ($type==='blind') {
      foreach ($c['blind'] as $row) if (($row['id']??'')===($s['productId']??'')) {$product=$row;break;}
      if (!$product || $product['grade']!==$s['grade'] || ($s['hardware']??'')!=='') respond(['error'=>'invalid_price_option'],400);
      $base=(float)$product['pricePerSqm']; $unit='м²'; $area=$s['width']*$s['height']/1000000;
    } else {
      foreach ($c['balcony'] as $row) if (($row['id']??'')===($s['balconyOptionId']??'')) {$product=$row;break;}
      if (!$product || $product['grade']!==$s['grade']) respond(['error'=>'invalid_price_option'],400);
      $base=(float)$product['pricePerUnit']; $hardwareName=(string)$product['hardware'];
    }
    $rate=$base*(1+(float)$m[$type]/100); $supplierUnit=$area===null?$base:$base*$area;
    $supplierTotal=$supplierUnit*$s['quantity']; $retailUnit=round($supplierUnit*(1+(float)$m[$type]/100)); $retailTotal=$retailUnit*$s['quantity'];
    $estimate=['productName'=>$product['name'],'grade'=>$product['grade'],'hardwareName'=>$hardwareName,'unitName'=>$unit,'areaSqm'=>$area,'baseRate'=>$base,'supplierTotal'=>$supplierTotal,'retailRate'=>$rate,'retailPerUnit'=>$retailUnit,'retailTotal'=>$retailTotal,'markupPercent'=>(float)$m[$type]];
    $pdo = db();
    if (!tableHasColumns($pdo, 'leads', ['consent_version', 'consent_at'])) {
      respond(['error'=>'consent_storage_unavailable','message'=>'Форма временно недоступна. Обновите базу данных и повторите попытку.'],503);
    }
    $cfg = require dirname(__DIR__) . '/private/config.php';
    $consentVersion = trim((string)($cfg['consent_version'] ?? 'timeweb-shared-v1'));
    if ($consentVersion === '' || strlen($consentVersion) > 40) {
      respond(['error'=>'consent_storage_unavailable'],503);
    }
    $id=bin2hex(random_bytes(16)); $created=gmdate('c'); $status='new';
    $q=$pdo->prepare('INSERT INTO leads(id,created_at,status,name,phone,comment,specification_json,estimate_json,consent_version,consent_at) VALUES(?,?,?,?,?,?,?,?,?,NOW())');
    $q->execute([$id,$created,$status,$name,$phone,$comment,json_encode($s,JSON_UNESCAPED_UNICODE),json_encode($estimate,JSON_UNESCAPED_UNICODE),$consentVersion]);
    $text="<b>Новая заявка · Окна Везде</b>\nИмя: ".tg($name)."\nТелефон: ".tg($phone)."\nТип: ".$type."\nПрофиль: ".tg((string)$product['name'])."\nКласс: ".tg((string)$product['grade'])."\nФурнитура: ".tg($hardwareName)."\nРазмер: ".$s['width']." × ".$s['height']." мм\nКоличество: ".$s['quantity']."\nБазовый цвет: ".tg((string)($s['frameColor']??'white'))."\nОтделка: ".tg((string)($s['profileFinishId']??'не выбрана'))."\nЗакупка: ".rub($supplierTotal)."\nПредварительная розница: ".rub($retailTotal)."\nКомментарий: ".tg($comment);
    $sent=telegram($text);
    respond(['ok'=>true,'retailTotal'=>round($retailTotal/100)*100,'leadId'=>$id,'consentVersion'=>$consentVersion,'notification'=>$sent?'sent':'saved_without_telegram']);
  }
  if ($path==='admin/login' && $method==='POST') {
    requireSameOrigin();
    enforceRateLimit('admin_login', 8, 900);
    $b=body(); $cfg=require dirname(__DIR__).'/private/config.php';
    if (empty($cfg['admin_password_hash'])) respond(['error'=>'admin_not_configured'],503);
    if (!is_string($b['password']??null) || !password_verify($b['password'],$cfg['admin_password_hash'])) respond(['error'=>'invalid_password'],401);
    $exp=time()+43200; $token=$exp.'.'.hash_hmac('sha256',(string)$exp,$cfg['admin_password_hash']);
    setcookie('okna_admin_session',$token,['expires'=>$exp,'path'=>'/','secure'=>requestIsSecure(),'httponly'=>true,'samesite'=>'Strict']);
    respond(['ok'=>true]);
  }
  if ($path==='admin/login' && $method==='DELETE') {
    requireSameOrigin();
    setcookie('okna_admin_session','',['expires'=>1,'path'=>'/','secure'=>requestIsSecure(),'httponly'=>true,'samesite'=>'Strict']); respond(['ok'=>true]);
  }
  if (str_starts_with($path,'admin/')) {
    requireAdmin();
    if (in_array($method,['POST','PUT','PATCH','DELETE'],true)) requireSameOrigin();
  }
  if ($path==='admin/settings' && $method==='GET') respond(['markup'=>markup(),'updatedAt'=>setting('markup_updated_at',gmdate('c'))]);
  if ($path==='admin/settings' && $method==='PATCH') {
    $b=body(); $m=$b['markup']??null;
    if (!is_array($m)) respond(['error'=>'invalid_settings'],400);
    foreach (['single','double','blind','balcony'] as $k) if (!isset($m[$k]) || !is_numeric($m[$k]) || (float)$m[$k]<0 || (float)$m[$k]>200) respond(['error'=>'invalid_settings'],400);
    $m=array_map(fn($v)=>round((float)$v,2),$m); saveSetting('markup',$m); saveSetting('markup_updated_at',gmdate('c')); respond(['markup'=>$m,'updatedAt'=>gmdate('c')]);
  }
  if ($path==='admin/catalog' && $method==='GET') respond(catalog());
  if ($path==='admin/catalog' && $method==='PATCH') {
    $b=body(); $new=$b['catalog']??null; $old=catalog();
    if (!is_array($new)) respond(['error'=>'invalid_catalog'],400);
    foreach (['single','double','blind','balcony'] as $k) if (!is_array($new[$k]??null) || count($new[$k])!==count($old[$k])) respond(['error'=>'invalid_catalog'],400);
    $allowed=[]; foreach ($old as $k=>$rows) if (is_array($rows)) foreach ($rows as $row) $allowed[$row['id']]=$k;
    $seen=[];
    foreach (['single','double','blind','balcony'] as $k) foreach ($new[$k] as $row) {
      if (!is_array($row) || !isset($allowed[$row['id']]) || $allowed[$row['id']]!==$k || isset($seen[$row['id']]) || !is_string($row['name']??null) || trim($row['name'])==='' || !in_array($row['grade']??'', ['Эконом','Комфорт','Бизнес'],true)) respond(['error'=>'invalid_catalog'],400);
      $seen[$row['id']]=true;
      if ($k==='single'||$k==='double') { if (!is_array($row['hardwarePrices']??null) || !$row['hardwarePrices']) respond(['error'=>'invalid_catalog'],400); foreach($row['hardwarePrices'] as $hw=>$p) if(!in_array($hw,['VORNE','UPT','ROTO'],true)||!is_numeric($p)||(float)$p<=0||(float)$p>1000000) respond(['error'=>'invalid_catalog'],400); }
      if ($k==='blind' && (!is_numeric($row['pricePerSqm']??null)||(float)$row['pricePerSqm']<=0)) respond(['error'=>'invalid_catalog'],400);
      if ($k==='balcony' && (!is_numeric($row['pricePerUnit']??null)||(float)$row['pricePerUnit']<=0)) respond(['error'=>'invalid_catalog'],400);
    }
    $new['updatedAt']=gmdate('c'); saveSetting('catalog',$new); respond($new);
  }
  if ($path==='admin/leads' && $method==='GET') {
    $rows=db()->query('SELECT * FROM leads ORDER BY created_at DESC LIMIT 1000')->fetchAll();
    $out=[]; foreach($rows as $r) $out[]=['id'=>$r['id'],'createdAt'=>$r['created_at'],'status'=>$r['status'],'name'=>$r['name'],'phone'=>$r['phone'],'comment'=>$r['comment'],'consentVersion'=>$r['consent_version']??null,'consentAt'=>utcTimestampIso($r['consent_at']??null),'specification'=>json_decode($r['specification_json'],true),'estimate'=>json_decode($r['estimate_json'],true)];
    respond($out);
  }
  if ($path==='admin/leads' && $method==='PATCH') {
    $b=body(); if (!is_string($b['id']??null)||!in_array($b['status']??'', ['new','contacted','closed'],true)) respond(['error'=>'invalid_fields'],400);
    $q=db()->prepare('UPDATE leads SET status=? WHERE id=?'); $q->execute([$b['status'],$b['id']]);
    if (!$q->rowCount()) { $check=db()->prepare('SELECT id FROM leads WHERE id=?');$check->execute([$b['id']]);if(!$check->fetch())respond(['error'=>'not_found'],404);}
    $q=db()->prepare('SELECT * FROM leads WHERE id=?');$q->execute([$b['id']]);$r=$q->fetch();
    respond(['id'=>$r['id'],'createdAt'=>$r['created_at'],'status'=>$r['status'],'name'=>$r['name'],'phone'=>$r['phone'],'comment'=>$r['comment'],'consentVersion'=>$r['consent_version']??null,'consentAt'=>utcTimestampIso($r['consent_at']??null),'specification'=>json_decode($r['specification_json'],true),'estimate'=>json_decode($r['estimate_json'],true)]);
  }
  respond(['error'=>'not_found'],404);
} catch (Throwable $e) {
  error_log('Okna API: '.$e->getMessage());
  respond(['error'=>'server_error'],500);
}
