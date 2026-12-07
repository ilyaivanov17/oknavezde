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

/**
 * Checks whether a blog article contains the minimum editorial data required
 * to enter review. Kept pure so the rules are testable without a database.
 */
/**
 * Explicit confirmation guard for externally visible state changes.
 * Requiring a posted affirmative control also protects requests with JS disabled.
 */
function stage_b_transition_confirmation_errors(string $from, string $to, array $input): array {
    $errors = [];
    if ($to === 'published' && (string)($input['confirm_publish'] ?? '') !== '1') {
        $errors[] = 'confirm_publish';
    }
    if ($from === 'published' && $to === 'draft' && (string)($input['confirm_unpublish'] ?? '') !== '1') {
        $errors[] = 'confirm_unpublish';
    }
    return $errors;
}

function stage_b_blog_review_errors(array $post): array {
    $errors = [];
    $title = trim((string)($post['title'] ?? ''));
    $slug = trim((string)($post['slug'] ?? ''));
    $content = trim(strip_tags((string)($post['content'] ?? '')));
    if ($title === '' || text_length($title) > 250) $errors[] = 'заголовок';
    if ($slug === '' || strlen($slug) > 190 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) $errors[] = 'корректный адрес (slug)';
    if ($content === '') $errors[] = 'текст статьи';
    if ((int)($post['category_id'] ?? 0) <= 0) $errors[] = 'категория';
    return $errors;
}

/**
 * Full publication gate. Both approval and publication use the same checks,
 * so an article cannot be approved in a state that cannot be published.
 */
function stage_b_blog_publication_errors(array $post, array $editorial): array {
    $errors = stage_b_blog_review_errors($post);
    if (trim((string)($post['seo_title'] ?? '')) === '') $errors[] = 'SEO Title';
    if (trim((string)($post['seo_description'] ?? '')) === '') $errors[] = 'SEO Description';

    $sources = stage_b_json_array($editorial['sources_json'] ?? []);
    $validSources = 0;
    foreach ($sources as $source) {
        if (!is_array($source)) continue;
        $label = trim((string)($source['title'] ?? ''));
        $url = trim((string)($source['url'] ?? $source['value'] ?? ''));
        if ($label !== '' && stage_b_http_url($url)) $validSources++;
    }
    if ($validSources === 0) $errors[] = 'хотя бы один источник с названием и HTTP(S)-ссылкой';

    $faq = stage_b_json_array($editorial['faq_json'] ?? []);
    $validFaq = 0;
    foreach ($faq as $item) {
        if (!is_array($item)) continue;
        $question = trim((string)($item['title'] ?? $item['question'] ?? ''));
        $answer = trim((string)($item['value'] ?? $item['answer'] ?? ''));
        if ($question !== '' && $answer !== '') $validFaq++;
    }
    if ($validFaq === 0) $errors[] = 'хотя бы один полный вопрос и ответ FAQ';

    if ((int)($editorial['reviewer_expert_id'] ?? 0) <= 0) $errors[] = 'эксперт-рецензент';
    $factDate = trim((string)($editorial['fact_checked_at'] ?? ''));
    $parsedDate = $factDate !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $factDate, new DateTimeZone('Europe/Moscow')) : false;
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $factDate) {
        $errors[] = 'дата технической проверки';
    } elseif ($parsedDate > new DateTimeImmutable('today', new DateTimeZone('Europe/Moscow'))) {
        $errors[] = 'дата технической проверки не может быть в будущем';
    }
    if (trim((string)($post['cover_image'] ?? '')) !== '' && trim((string)($editorial['cover_alt'] ?? '')) === '') {
        $errors[] = 'ALT изображения обложки';
    }
    return array_values(array_unique($errors));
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
