<?php
declare(strict_types=1);

/**
 * Canonical entry point for the window constructor.
 *
 * The old index page was a reduced prototype, but it loaded the full
 * constructor.js bundle. That bundle expects the complete editor DOM from
 * editor.php; missing controls caused a null.addEventListener exception
 * before the first render. Keep old URLs working by routing every entry
 * through the single, complete editor.
 */
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store');

$params = [];
foreach (['project_id', 'item_id'] as $key) {
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    if ($value !== null && $value !== false && $value > 0) {
        $params[$key] = $value;
    }
}

$target = '/window-constructor/editor.php';
if ($params !== []) {
    $target .= '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

header('Location: ' . $target, true, 302);
exit;
