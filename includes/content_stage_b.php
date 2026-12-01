<?php
declare(strict_types=1);

/** Stage B helpers: safe parsing and editorial state transitions. */
function stage_b_json_array(mixed $value): array {
    if (is_array($value)) return $value;
    if (!is_string($value) || trim($value) === '') return [];
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
}

function stage_b_parse_lines(string $value, int $maxItems = 50, int $maxLength = 2000): array {
    $lines = preg_split('/\R/u', $value) ?: [];
    $out = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $line = text_substr($line, 0, $maxLength);
        $out[] = $line;
        if (count($out) >= $maxItems) break;
    }
    return $out;
}

function stage_b_parse_pairs(string $value, int $maxItems = 30, int $maxPartLength = 2000): array {
    $out = [];
    foreach (stage_b_parse_lines($value, $maxItems, $maxPartLength * 2 + 10) as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') continue;
        $out[] = [
            'title' => text_substr($parts[0], 0, min(500, $maxPartLength)),
            'value' => text_substr($parts[1], 0, $maxPartLength),
        ];
    }
    return $out;
}

function stage_b_http_url(string $url): bool {
    if ($url === '' || strlen($url) > 1000 || !filter_var($url, FILTER_VALIDATE_URL)) return false;
    return in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function stage_b_internal_url(string $url): bool {
    if ($url === '' || strlen($url) > 255 || !str_starts_with($url, '/') || str_starts_with($url, '//') || str_contains($url, "\r") || str_contains($url, "\n")) return false;
    $path = (string)(parse_url($url, PHP_URL_PATH) ?: '/');
    return !preg_match('~^/(?:admin|api|cart|checkout|order)(?:/|$)~i', $path);
}

function stage_b_transition_allowed(string $from, string $to): bool {
    $allowed = [
        '' => ['draft'],
        'draft' => ['draft', 'in_review'],
        'in_review' => ['in_review', 'draft', 'approved', 'rejected'],
        'approved' => ['approved', 'in_review', 'published'],
        'published' => ['published', 'in_review', 'draft'],
        'rejected' => ['rejected', 'draft', 'in_review'],
    ];
    return in_array($to, $allowed[$from] ?? [], true);
}

function stage_b_workflow_event(PDO $pdo, string $type, string $key, ?string $from, string $to, string $note = ''): void {
    $allowedTypes = ['blog_post', 'product', 'portfolio_item', 'customer_review'];
    if (!in_array($type, $allowedTypes, true) || $key === '' || strlen($key) > 100) return;
    $st = $pdo->prepare('INSERT INTO content_workflow_history (entity_type,entity_key,from_status,to_status,note,changed_by) VALUES (?,?,?,?,?,?)');
    $st->execute([$type, $key, $from, $to, $note !== '' ? text_substr($note, 0, 500) : null, 'admin']);
}

function stage_b_pairs_to_text(array $items): string {
    $lines = [];
    foreach ($items as $item) {
        if (!is_array($item)) continue;
        $title = trim((string)($item['title'] ?? $item['question'] ?? ''));
        $value = trim((string)($item['value'] ?? $item['answer'] ?? $item['url'] ?? ''));
        if ($title !== '' && $value !== '') $lines[] = $title . ' | ' . $value;
    }
    return implode("\n", $lines);
}
