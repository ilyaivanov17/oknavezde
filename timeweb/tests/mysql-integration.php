#!/usr/bin/env php
<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/rate-limit.php';

function integrationFail(string $message): never {
  fwrite(STDERR, "FAIL " . $message . PHP_EOL);
  exit(1);
}
function integrationAssert(bool $condition, string $message): void {
  if (!$condition) integrationFail($message);
  echo "PASS " . $message . PHP_EOL;
}
function integrationDb(): PDO {
  $host = getenv('DB_HOST') ?: '127.0.0.1';
  $port = getenv('DB_PORT') ?: '3306';
  $name = getenv('DB_NAME') ?: 'oknavezde_test';
  $user = getenv('DB_USER') ?: 'test';
  $password = getenv('DB_PASSWORD') ?: 'test';
  return new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
  );
}
function integrationPrepare(PDO $pdo): void {
  // This database is an isolated CI service, never a deployment database.
  $pdo->exec('DROP TABLE IF EXISTS api_rate_limits');
  $pdo->exec('DROP TABLE IF EXISTS leads');
  $pdo->exec('DROP TABLE IF EXISTS app_settings');
  $pdo->exec("CREATE TABLE app_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value LONGTEXT NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("CREATE TABLE leads (
    id VARCHAR(40) PRIMARY KEY,
    created_at VARCHAR(40) NOT NULL,
    status VARCHAR(20) NOT NULL,
    name VARCHAR(80) NOT NULL,
    phone VARCHAR(24) NOT NULL,
    comment TEXT NOT NULL,
    specification_json LONGTEXT NOT NULL,
    estimate_json LONGTEXT NOT NULL,
    INDEX idx_leads_created(created_at),
    INDEX idx_leads_status(status)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $legacy = $pdo->prepare(
    'INSERT INTO leads(id,created_at,status,name,phone,comment,specification_json,estimate_json) VALUES(?,?,?,?,?,?,?,?)'
  );
  $legacy->execute([
    'legacy-consent-check', gmdate('c'), 'new', 'Legacy row', '+10000000000', '',
    '{}', '{}'
  ]);
  $catalog = json_decode(
    (string)file_get_contents(dirname(__DIR__) . '/catalog-seed.json'),
    true,
    512,
    JSON_THROW_ON_ERROR
  );
  $put = $pdo->prepare('INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?)');
  $put->execute(['catalog', json_encode($catalog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
  $put->execute(['markup', json_encode(['single'=>30,'double'=>30,'blind'=>30,'balcony'=>30])]);
  echo "PASS created legacy schema and pre-migration lead" . PHP_EOL;
}
function integrationApplyMigration(PDO $pdo): void {
  $sql = (string)file_get_contents(dirname(__DIR__) . '/security-migration.sql');
  $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
  $statements = array_filter(array_map('trim', explode(';', $sql)));
  foreach ($statements as $statement) {
    // The operator-facing migration intentionally ends with a verification SELECT.
    // Drain result sets explicitly before issuing the next statement on this PDO connection.
    if (preg_match('/^SELECT\\b/i', $statement)) {
      $result = $pdo->query($statement);
      $result->fetchAll(PDO::FETCH_ASSOC);
      $result->closeCursor();
    } else {
      $pdo->exec($statement);
    }
  }
  echo "PASS applied security migration" . PHP_EOL;
}
function integrationVerify(PDO $pdo): void {
  $columns = $pdo->query('SHOW COLUMNS FROM leads')->fetchAll(PDO::FETCH_COLUMN);
  integrationAssert(in_array('consent_version', $columns, true), 'migration adds consent_version');
  integrationAssert(in_array('consent_at', $columns, true), 'migration adds consent_at');
  $table = $pdo->query("SHOW TABLES LIKE 'api_rate_limits'")->fetchColumn();
  integrationAssert($table === 'api_rate_limits', 'migration creates api_rate_limits table');

  $legacy = $pdo->query(
    "SELECT consent_version, consent_at FROM leads WHERE id='legacy-consent-check'"
  )->fetch();
  integrationAssert(is_array($legacy) && $legacy['consent_version'] === null && $legacy['consent_at'] === null,
    'migration preserves legacy leads without fabricating consent');

  $pdo->exec("SET time_zone = '+00:00'");
  $pdo->exec(
    "INSERT INTO leads(id,created_at,status,name,phone,comment,specification_json,estimate_json,consent_version,consent_at)
     VALUES('sql-consent-check',UTC_TIMESTAMP(),'new','Consent SQL test','+10000000001','','{}','{}','integration-v1',NOW())"
  );
  $evidence = $pdo->query(
    "SELECT consent_version, consent_at FROM leads WHERE id='sql-consent-check'"
  )->fetch();
  integrationAssert(
    is_array($evidence) && $evidence['consent_version'] === 'integration-v1' && !empty($evidence['consent_at']),
    'database stores consent version and timestamp'
  );
}
function integrationRateLimit(PDO $pdo): void {
  $fingerprint = hash('sha256', 'oknavezde-ci-fixed-window');
  $bucket = 'ci_window';
  $clear = $pdo->prepare('DELETE FROM api_rate_limits WHERE fingerprint=? AND bucket=?');
  $clear->execute([$fingerprint, $bucket]);
  $old = $pdo->prepare('INSERT INTO api_rate_limits(fingerprint,bucket,created_at) VALUES(?,?,?)');
  $old->execute([$fingerprint, $bucket, time() - 61]);
  integrationAssert(rateLimitAllowed($pdo, $fingerprint, $bucket, 1, 60), 'expired fixed-window entries no longer block a request');
  integrationAssert(!rateLimitAllowed($pdo, $fingerprint, $bucket, 1, 60), 'rate limiter blocks requests at the configured limit');

  $concurrentFingerprint = hash('sha256', 'oknavezde-ci-concurrent');
  $concurrentBucket = 'ci_concurrent';
  $clear->execute([$concurrentFingerprint, $concurrentBucket]);
  $limit = 3;
  $workers = 12;
  $children = [];
  for ($i = 0; $i < $workers; $i++) {
    $command = [PHP_BINARY, __FILE__, 'worker', $concurrentFingerprint, $concurrentBucket, (string)$limit];
    $pipes = [];
    $process = proc_open($command, [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
    if (!is_resource($process)) integrationFail('could not start concurrent rate-limit worker');
    fclose($pipes[0]);
    $children[] = ['process'=>$process, 'stdout'=>$pipes[1], 'stderr'=>$pipes[2]];
  }
  $allowed = 0;
  $completed = 0;
  foreach ($children as $child) {
    $output = trim((string)stream_get_contents($child['stdout']));
    $error = trim((string)stream_get_contents($child['stderr']));
    fclose($child['stdout']);
    fclose($child['stderr']);
    $exitCode = proc_close($child['process']);
    if ($exitCode !== 0 || !in_array($output, ['0','1'], true)) {
      integrationFail('concurrent worker failed: ' . $error);
    }
    $allowed += $output === '1' ? 1 : 0;
    $completed++;
  }
  integrationAssert($completed === $workers && $allowed === $limit,
    'parallel requests cannot exceed the shared rate limit');

  $lockedFingerprint = hash('sha256', 'oknavezde-ci-lock-timeout');
  $lockedBucket = 'ci_lock';
  $lockName = rateLimitLockName($lockedFingerprint, $lockedBucket);
  $holder = integrationDb();
  $hold = $holder->prepare('SELECT GET_LOCK(?, 0)');
  $hold->execute([$lockName]);
  integrationAssert((int)$hold->fetchColumn() === 1, 'test acquired advisory lock');
  $blocked = false;
  try {
    rateLimitAllowed(integrationDb(), $lockedFingerprint, $lockedBucket, 1, 60, 1);
  } catch (RateLimitLockUnavailable) {
    $blocked = true;
  } finally {
    $release = $holder->prepare('SELECT RELEASE_LOCK(?)');
    $release->execute([$lockName]);
  }
  integrationAssert($blocked, 'lock timeout fails closed instead of bypassing rate limiting');
}
function integrationConfigure(): void {
  $directory = dirname(__DIR__) . '/private';
  $configPath = $directory . '/config.php';
  if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
    integrationFail('cannot create private config directory');
  }
  $config = [
    'db_host'=>getenv('DB_HOST') ?: '127.0.0.1',
    'db_name'=>getenv('DB_NAME') ?: 'oknavezde_test',
    'db_user'=>getenv('DB_USER') ?: 'test',
    'db_password'=>getenv('DB_PASSWORD') ?: 'test',
    'admin_password_hash'=>password_hash('CI-only integration password', PASSWORD_DEFAULT),
    'telegram_bot_token'=>'',
    'telegram_chat_id'=>'',
    'consent_version'=>'ci-integration-v1'
  ];
  $written = file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n", LOCK_EX);
  if ($written === false || !chmod($configPath, 0600)) integrationFail('cannot write temporary test config');
  echo "PASS wrote temporary HTTP-test config" . PHP_EOL;
}
function integrationPayload(): void {
  $payload = [
    'name'=>'CI Integration Lead',
    'phone'=>'+49 111 222 3333',
    'comment'=>'Automated consent persistence test',
    'consent'=>true,
    'specification'=>[
      'construction'=>'single',
      'productId'=>'single-proplex-basis-58',
      'grade'=>'Эконом',
      'hardware'=>'VORNE',
      'width'=>1200,
      'height'=>1400,
      'doorWidth'=>600,
      'doorHeight'=>1200,
      'quantity'=>1,
      'glassPriority'=>'no_preference',
      'addOns'=>[]
    ]
  ];
  echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}
function integrationVerifyLead(PDO $pdo): void {
  $query = $pdo->prepare(
    'SELECT consent_version, consent_at FROM leads WHERE phone=? ORDER BY created_at DESC LIMIT 1'
  );
  $query->execute(['+49 111 222 3333']);
  $row = $query->fetch();
  integrationAssert(
    is_array($row) && $row['consent_version'] === 'ci-integration-v1' && !empty($row['consent_at']),
    'HTTP lead submission persists consent version and accepted-at timestamp'
  );
}

$mode = $argv[1] ?? 'verify';
try {
  if ($mode === 'payload') {
    integrationPayload();
    exit(0);
  }
  if ($mode === 'configure') {
    integrationConfigure();
    exit(0);
  }
  if ($mode === 'worker') {
    $pdo = integrationDb();
    $allowed = rateLimitAllowed($pdo, (string)($argv[2] ?? ''), (string)($argv[3] ?? ''), (int)($argv[4] ?? 0), 120);
    echo $allowed ? '1' : '0';
    exit(0);
  }
  $pdo = integrationDb();
  if ($mode === 'prepare') integrationPrepare($pdo);
  elseif ($mode === 'migrate') integrationApplyMigration($pdo);
  elseif ($mode === 'verify') {
    integrationVerify($pdo);
    integrationRateLimit($pdo);
  } elseif ($mode === 'verify-lead') integrationVerifyLead($pdo);
  else integrationFail('unknown mode: ' . $mode);
} catch (Throwable $error) {
  integrationFail(get_class($error) . ': ' . $error->getMessage());
}
