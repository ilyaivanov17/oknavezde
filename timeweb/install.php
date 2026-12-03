<?php
declare(strict_types=1);
$done = false; $error = ''; $alreadyInstalled = is_file(__DIR__.'/private/config.php');
if ($_SERVER['REQUEST_METHOD']==='POST' && !$alreadyInstalled) {
  $host=trim((string)($_POST['db_host']??'localhost')); $name=trim((string)($_POST['db_name']??'')); $user=trim((string)($_POST['db_user']??'')); $pass=(string)($_POST['db_password']??'');
  $admin=(string)($_POST['admin_password']??''); $bot=trim((string)($_POST['telegram_bot_token']??'')); $chat=trim((string)($_POST['telegram_chat_id']??''));
  if ($name===''||$user===''||strlen($admin)<20) $error='Заполните реквизиты базы и задайте пароль администратора не короче 20 символов.';
  else {
    try {
      $pdo=new PDO('mysql:host='.$host.';dbname='.$name.';charset=utf8mb4',$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
      $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (setting_key VARCHAR(80) PRIMARY KEY, setting_value LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
      $pdo->exec("CREATE TABLE IF NOT EXISTS leads (id VARCHAR(40) PRIMARY KEY, created_at VARCHAR(40) NOT NULL, status VARCHAR(20) NOT NULL, name VARCHAR(80) NOT NULL, phone VARCHAR(24) NOT NULL, comment TEXT NOT NULL, specification_json LONGTEXT NOT NULL, estimate_json LONGTEXT NOT NULL, consent_version VARCHAR(40) NULL, consent_at TIMESTAMP NULL DEFAULT NULL, INDEX idx_leads_created(created_at), INDEX idx_leads_status(status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
      $pdo->exec("CREATE TABLE IF NOT EXISTS api_rate_limits (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, fingerprint CHAR(64) NOT NULL, bucket VARCHAR(24) NOT NULL, created_at INT UNSIGNED NOT NULL, INDEX idx_rate_fingerprint(fingerprint,bucket,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
      $seed=json_decode(file_get_contents(__DIR__.'/catalog-seed.json'),true,512,JSON_THROW_ON_ERROR);
      $put=$pdo->prepare('INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
      $put->execute(['catalog',json_encode($seed,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);
      $put->execute(['markup',json_encode(['single'=>30,'double'=>30,'blind'=>30,'balcony'=>30])]);
      $put->execute(['markup_updated_at',json_encode(gmdate('c'))]);
      $private=__DIR__.'/private';
      if (is_link($private) || (!is_dir($private) && !mkdir($private,0750,true) && !is_dir($private))) {
        throw new RuntimeException('Unable to create private configuration directory.');
      }
      $config="<?php\nreturn ".var_export(['db_host'=>$host,'db_name'=>$name,'db_user'=>$user,'db_password'=>$pass,'admin_password_hash'=>password_hash($admin, PASSWORD_DEFAULT),'telegram_bot_token'=>$bot,'telegram_chat_id'=>$chat,'consent_version'=>'timeweb-shared-v1'],true).";\n";
      $configPath=$private.'/config.php';
      $handle=fopen($configPath,'x');
      if ($handle===false) throw new RuntimeException('Configuration already exists or cannot be created.');
      $written=fwrite($handle,$config);
      $flushed=fflush($handle);
      fclose($handle);
      if ($written!==strlen($config) || !$flushed || !chmod($configPath,0600)) {
        @unlink($configPath);
        throw new RuntimeException('Unable to securely write private configuration.');
      }
      $done=true;
    } catch(Throwable $e) { $error='Не удалось подключиться или создать таблицы. Проверьте данные MySQL. Подробность записана в журнал PHP.'; error_log('Okna installer: '.$e->getMessage()); }
  }
}
?><!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Установка Окна Везде</title>
<style>body{font:16px/1.5 Arial,sans-serif;background:#f4f1eb;color:#252525;margin:0;padding:32px 16px}.card{max-width:620px;margin:auto;background:white;padding:28px;border-radius:16px}h1{margin-top:0}label{display:block;margin:14px 0 5px}input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #bbb;border-radius:8px}button{margin-top:22px;padding:13px 20px;background:#292824;color:white;border:0;border-radius:8px}.err{color:#a22}.ok{color:#176b3a}</style>
<div class="card"><h1>Установка «Окна Везде»</h1>
<?php if($alreadyInstalled && !$done): ?><p class="err">Приложение уже установлено. Удалите install.php с хостинга; повторная установка заблокирована.</p><?php elseif($done): ?><p class="ok">База данных подключена, заводской прайс и наценки импортированы.</p><p><strong>Срочно удалите файл install.php с хостинга.</strong> После этого откройте сайт и проверьте /api/prices и /admin.</p>
<?php else: ?><?php if($error): ?><p class="err"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></p><?php endif; ?>
<form method="post"><h3>База данных MySQL</h3>
<label>Хост базы данных</label><input name="db_host" value="localhost" required>
<label>Имя базы данных</label><input name="db_name" required>
<label>Пользователь базы</label><input name="db_user" required>
<label>Пароль базы</label><input type="password" name="db_password">
<h3>Доступ администратора</h3><label>Новый пароль администратора (минимум 20 символов)</label><input type="password" name="admin_password" minlength="20" required>
<h3>Telegram (можно заполнить позже)</h3><label>Токен бота</label><input name="telegram_bot_token"><label>Chat ID</label><input name="telegram_chat_id">
<button>Установить и импортировать прайс</button></form><?php endif; ?></div></html>