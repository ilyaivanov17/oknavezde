<?php
declare(strict_types=1);

/**
 * Raised when the database cannot provide the serialization lock.
 * Callers must fail closed instead of processing an unthrottled request.
 */
final class RateLimitLockUnavailable extends RuntimeException {}

/** Return the bounded MySQL advisory-lock name for one client/bucket pair. */
function rateLimitLockName(string $fingerprint, string $bucket): string {
  return 'okna_rl_' . substr(hash('sha256', $fingerprint . '|' . $bucket), 0, 48);
}

/**
 * Atomically check and record a fixed-window request.
 *
 * The lock is scoped to the fingerprint and bucket, so unrelated clients do
 * not block each other. The first request timestamp is not rewritten: the
 * endpoint window is measured against the current time, not extended by hits.
 */
function rateLimitAllowed(
  PDO $pdo,
  string $fingerprint,
  string $bucket,
  int $limit,
  int $windowSeconds,
  int $lockTimeoutSeconds = 3
): bool {
  if (!preg_match('/^[a-f0-9]{64}$/', $fingerprint) ||
      $bucket === '' || strlen($bucket) > 24 ||
      $limit < 1 || $windowSeconds < 1 ||
      $lockTimeoutSeconds < 0 || $lockTimeoutSeconds > 10) {
    throw new InvalidArgumentException('Invalid rate-limit parameters.');
  }

  $lockName = rateLimitLockName($fingerprint, $bucket);
  $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, ?)');
  $lockStmt->execute([$lockName, $lockTimeoutSeconds]);
  if ((int)$lockStmt->fetchColumn() !== 1) {
    throw new RateLimitLockUnavailable('Unable to acquire rate-limit lock.');
  }

  $allowed = false;
  try {
    $cutoff = time() - $windowSeconds;
    $query = $pdo->prepare(
      'SELECT COUNT(*) FROM api_rate_limits WHERE fingerprint=? AND bucket=? AND created_at>=?'
    );
    $query->execute([$fingerprint, $bucket, $cutoff]);
    $count = (int)$query->fetchColumn();

    if ($count < $limit) {
      $insert = $pdo->prepare(
        'INSERT INTO api_rate_limits(fingerprint,bucket,created_at) VALUES(?,?,?)'
      );
      $insert->execute([$fingerprint, $bucket, time()]);
      $allowed = true;
    }

    // Endpoint windows are shorter than a day; retain enough history for them.
    if (random_int(1, 50) === 1) {
      $pdo->prepare('DELETE FROM api_rate_limits WHERE created_at < ?')
        ->execute([time() - 86400]);
    }
  } finally {
    try {
      $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
      $release->execute([$lockName]);
      if ((int)$release->fetchColumn() !== 1) {
        error_log('Rate limiter advisory lock was not released.');
      }
    } catch (Throwable $releaseError) {
      error_log('Rate limiter lock release failed: ' . $releaseError->getMessage());
    }
  }

  return $allowed;
}
