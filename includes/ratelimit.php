<?php
declare(strict_types=1);

/**
 * ОкнаВезде — файловый Rate Limiter для обычного виртуального хостинга (Timeweb).
 *
 * Реализация фиксированного окна от первой попытки на файлах с атомарной блокировкой flock().
 * Не требует memcached/redis/APCu и дополнительных PHP-расширений.
 *
 * Важно:
 * - Лимиты подобраны так, чтобы не блокировать легитимных пользователей.
 * - Если хранилище недоступно, функции возвращают «разрешено» (fail-open)
 *   и однократно пишут предупреждение в error_log — иначе сломавшийся
 *   диск/права заблокировали бы весь сайт.
 * - Ключ по умолчанию — IP-адрес клиента из REMOTE_ADDR (без доверия
 *   заголовку X-Forwarded-For, который посетитель может подделать).
 *
 * Использование:
 *   rl_hit('bucket', 10, 900);         // зафиксировать попытку; true — лимит не превышен
 *   rl_count('bucket');                // число попыток в текущем окне без записи
 *   rl_blocked('bucket', 10, 900);     // true — лимит уже исчерпан
 */

/** Каталог для файлов-счётчиков: вне корня сайта, если это возможно. */
function rl_storage_dir(): string {
    $configured = trim((string)cfg('storage_dir'));
    if ($configured !== '') {
        $dir = rtrim($configured, '/\\');
        return $dir;
    }
    static $dir = null;
    if ($dir !== null) return $dir;
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) && is_string($_SERVER['DOCUMENT_ROOT'])
        ? rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/') : '';
    if ($docRoot !== '' && dirname($docRoot) !== $docRoot) {
        $candidate = dirname($docRoot) . '/.oknavezde_data';
        if (is_dir($candidate) || @mkdir($candidate, 0700, true)) { $dir = $candidate; return $dir; }
    }
    // Запасной вариант: системный временный каталог с уникальным суффиксом.
    $tmp = rtrim(sys_get_temp_dir(), '/\\') . '/oknavezde-' . substr(hash('sha256', __DIR__), 0, 12);
    if (!is_dir($tmp)) @mkdir($tmp, 0700, true);
    $dir = $tmp;
    return $dir;
}

/** IP-адрес клиента; только REMOTE_ADDR, без доверия прокси-заголовкам. */
function rl_client_ip(): string {
    $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    return substr($ip, 0, 45);
}

/** Имя файла-счётчика для корзины и ключа. */
function rl_counter_file(string $bucket, string $key): string {
    return rl_storage_dir() . '/' . preg_replace('/[^a-z0-9_-]/', '', $bucket)
        . '-' . substr(hash('sha256', $key), 0, 32) . '.cnt';
}

/**
 * Вернуть текущее число попыток в окне без его увеличения.
 */
function rl_count(string $bucket, ?string $key = null): int {
    $key = ($key === null || $key === '') ? rl_client_ip() : $key;
    $file = rl_counter_file($bucket, $key);
    $fp = @fopen($file, 'c+');
    if (!$fp) return 0;
    $count = 0;
    if (@flock($fp, LOCK_EX)) {
        $data = @stream_get_contents($fp);
        if (is_string($data) && $data !== '') {
            $parts = explode('|', $data, 2);
            $count = max(0, (int)($parts[1] ?? 0));
        }
        @flock($fp, LOCK_UN);
    }
    fclose($fp);
    return $count;
}

/**
 * Увеличить счётчик попыток и вернуть true, если лимит не превышен.
 */
function rl_hit(string $bucket, int $limit, int $windowSeconds, ?string $key = null): bool {
    if ($limit <= 0) return false;
    if ($windowSeconds <= 0) return true;
    $key = ($key === null || $key === '') ? rl_client_ip() : $key;
    $file = rl_counter_file($bucket, $key);
    $fp = @fopen($file, 'c+');
    if (!$fp) {
        static $warned = [];
        if (empty($warned[$bucket])) {
            $warned[$bucket] = true;
            error_log('Rate limiter storage unavailable: ' . $file);
        }
        return true; // fail-open: не блокируем сайт из-за проблем хранилища
    }
    $now = time();
    $count = 0;
    $ok = true;
    $locked = false;
    for ($try = 0; $try < 3 && !$locked; $try++) {
        if (@flock($fp, LOCK_EX)) {
            $locked = true;
            $data = @stream_get_contents($fp);
            $ts = 0;
            if (is_string($data) && $data !== '') {
                $parts = explode('|', $data, 2);
                $ts = (int)($parts[0] ?? 0);
                $count = max(0, (int)($parts[1] ?? 0));
            }
            // Anchor the window to the first hit; later hits must not extend it.
            if ($ts <= 0 || $now < $ts || ($now - $ts) >= $windowSeconds) { $ts = $now; $count = 0; }
            $count++;
            $ok = $count <= $limit;
            @ftruncate($fp, 0);
            @rewind($fp);
            @fwrite($fp, $ts . '|' . $count);
            @fflush($fp);
            @flock($fp, LOCK_UN);
        } else {
            usleep(20000);
        }
    }
    fclose($fp);
    if (!$locked) return true; // не смогли заблокировать файл — не блокируем пользователя
    rl_gc_probabilistic();
    return $ok;
}

/** true — лимит уже исчерпан (проверка без увеличения счётчика). */
function rl_blocked(string $bucket, int $limit, int $windowSeconds, ?string $key = null): bool {
    $key = ($key === null || $key === '') ? rl_client_ip() : $key;
    $count = rl_count($bucket, $key);
    if ($count < $limit) return false;
    // Проверить возраст окна по метке времени в файле.
    $file = rl_counter_file($bucket, $key);
    $fp = @fopen($file, 'c+');
    if (!$fp) return false;
    $ts = 0;
    if (@flock($fp, LOCK_EX)) {
        $data = @stream_get_contents($fp);
        if (is_string($data) && $data !== '') {
            $parts = explode('|', $data, 2);
            $ts = (int)($parts[0] ?? 0);
        }
        @flock($fp, LOCK_UN);
    }
    fclose($fp);
    if (time() - $ts > $windowSeconds) return false;
    return true;
}

/** Вероятностная очистка устаревших файлов-счётчиков (раз в ~100 обращений). */
function rl_gc_probabilistic(): void {
    if (random_int(1, 100) !== 1) return;
    $dir = rl_storage_dir();
    $files = @glob($dir . '/*.cnt');
    if (!is_array($files)) return;
    $cutoff = time() - 86400;
    foreach ($files as $file) {
        $mtime = @filemtime($file);
        if ($mtime !== false && $mtime < $cutoff) @unlink($file);
    }
}
