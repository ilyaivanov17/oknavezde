<?php
declare(strict_types=1);
require_once __DIR__ . '/blog.php';

function seo_page_reserved_slugs(): array {
    return ['about','admin','api','assets','blog','cart','catalog','checkout','contacts','delivery','feed.xml','geography','guide','installation','order','plastic-windows-yaroslavl','portfolio','privacy','product','profiles','reviews','rss','search','shop','window-constructor'];
}
function seo_page_normalize_slug(string $raw): string {
    $slug = strtolower(trim($raw));
    $slug = trim($slug, "/ \t\n\r\0\x0B");
    if ($slug === '' || strlen($slug) > 180 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*)*$/D', $slug)) {
        throw new InvalidArgumentException('URL должен состоять из латинских букв, цифр и дефисов; вложенность разделяется символом /.');
    }
    $first = explode('/', $slug)[0];
    if (in_array($first, seo_page_reserved_slugs(), true)) throw new InvalidArgumentException('Этот раздел URL уже используется сайтом. Выберите другой адрес.');
    return $slug;
}
function seo_page_sanitize_content(string $html): string {
    if (text_length($html) > 100000) throw new InvalidArgumentException('Текст страницы слишком большой (максимум 100 000 символов).');
    return blog_sanitise_html($html);
}
function seo_page_find_public(PDO $pdo, string $path): ?array {
    $slug = trim($path, '/');
    if ($slug === '') return null;
    $st = $pdo->prepare("SELECT * FROM seo_pages WHERE slug=? AND status='published' LIMIT 1");
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ?: null;
}
