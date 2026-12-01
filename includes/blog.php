<?php
declare(strict_types=1);

/** Blog helpers. Uses the existing PDO connection and admin session. */
function blog_now(): string {
    return (new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow')))->format('Y-m-d H:i:s');
}
function blog_url(string $path = ''): string { return site_url() . '/blog' . ($path !== '' ? '/' . ltrim($path, '/') : ''); }
function blog_slugify(string $value): string {
    $value = trim($value);
    $map = [
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'kh','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'shch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
        'А'=>'a','Б'=>'b','В'=>'v','Г'=>'g','Д'=>'d','Е'=>'e','Ё'=>'yo','Ж'=>'zh','З'=>'z','И'=>'i','Й'=>'y','К'=>'k','Л'=>'l','М'=>'m','Н'=>'n','О'=>'o','П'=>'p','Р'=>'r','С'=>'s','Т'=>'t','У'=>'u','Ф'=>'f','Х'=>'kh','Ц'=>'ts','Ч'=>'ch','Ш'=>'sh','Щ'=>'shch','Ъ'=>'','Ы'=>'y','Ь'=>'','Э'=>'e','Ю'=>'yu','Я'=>'ya'
    ];
    $value = strtr($value, $map);
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim(substr($value, 0, 180), '-') ?: 'article';
}
function blog_unique_slug(PDO $pdo, string $slug, ?int $excludeId = null): string {
    $base = blog_slugify($slug); $candidate = $base; $n = 2;
    while (true) {
        $sql = 'SELECT id FROM blog_posts WHERE slug = ?' . ($excludeId ? ' AND id <> ?' : '') . ' LIMIT 1';
        $st = $pdo->prepare($sql); $params = [$candidate]; if ($excludeId) $params[] = $excludeId; $st->execute($params);
        if (!$st->fetchColumn()) return $candidate;
        $suffix = '-' . $n++; $candidate = substr($base, 0, 180 - strlen($suffix)) . $suffix;
    }
}
function blog_categories(PDO $pdo): array {
    return $pdo->query('SELECT c.id, c.name, c.slug, m.description, m.meta_title, m.meta_description FROM blog_categories c LEFT JOIN blog_category_meta m ON m.category_id=c.id ORDER BY c.name')->fetchAll();
}
function blog_category_by_slug(PDO $pdo, string $slug): ?array {
    $st = $pdo->prepare('SELECT c.id, c.name, c.slug, m.description, m.meta_title, m.meta_description FROM blog_categories c LEFT JOIN blog_category_meta m ON m.category_id=c.id WHERE c.slug = ? LIMIT 1');
    $st->execute([$slug]); $row = $st->fetch(); return $row ?: null;
}
function blog_post_tags(PDO $pdo, int $postId): array {
    $st = $pdo->prepare('SELECT t.id, t.name, t.slug FROM blog_tags t INNER JOIN blog_post_tags pt ON pt.tag_id=t.id WHERE pt.post_id=? ORDER BY t.name');
    $st->execute([$postId]); return $st->fetchAll();
}
function blog_sanitise_html(string $html): string {
    $html = trim($html);
    if ($html === '') return '';
    if (!class_exists(DOMDocument::class)) {
        // Safe fallback for hosts without ext-dom: retain basic formatting, strip
        // every attribute, and remove anchors (their text remains visible).
        $html = preg_replace('~<\s*(script|style|iframe|object|embed|svg|math|form|textarea|select|button|video|audio)\b[^>]*>.*?<\s*/\s*\1\s*>~is', '', $html) ?? '';
        // Незакрытый <script> без пары — убрать остаток до конца строки.
        $html = preg_replace('~<\s*(script|style)\b[^>]*>(?:(?!<\s*/\s*\1\s*>).)*$~is', '', $html) ?? '';
        $allowed = '<p><br><h2><h3><ul><ol><li><strong><b><em><i><u><blockquote><hr>';
        $plain = strip_tags($html, $allowed);
        return preg_replace_callback('~<\s*(/?)\s*(p|br|h2|h3|ul|ol|li|strong|b|em|i|u|blockquote|hr)\b[^>]*>~i', static function (array $m): string {
            $tag = strtolower($m[2]);
            if (!empty($m[1]) && in_array($tag, ['br','hr'], true)) return '';
            return '<' . (!empty($m[1]) ? '/' : '') . $tag . '>';
        }, $plain) ?? '';
    }
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="utf-8" ?><div id="blog-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    $root = $dom->getElementsByTagName('div')->item(0);
    if (!$root) { libxml_clear_errors(); libxml_use_internal_errors($previous); return ''; }
    $allowed = ['div','p','br','h2','h3','ul','ol','li','strong','b','em','i','u','blockquote','a','hr'];
    $dropWithContents = ['script','style','iframe','object','embed','svg','math','form','input','button','textarea','select','video','audio'];
    $clean = function (DOMNode $node) use (&$clean, $allowed, $dropWithContents): void {
        if (!$node->hasChildNodes()) return;
        $children = [];
        foreach ($node->childNodes as $child) $children[] = $child;
        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, $dropWithContents, true)) { $node->removeChild($child); continue; }
                $clean($child);
                if (!in_array($tag, $allowed, true)) {
                    while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                    $node->removeChild($child);
                    continue;
                }
                $keep = [];
                if ($tag === 'a') $keep = ['href','title','target'];
                $attrs = [];
                foreach ($child->attributes as $attr) $attrs[] = $attr->name;
                foreach ($attrs as $attrName) if (!in_array(strtolower($attrName), $keep, true)) $child->removeAttribute($attrName);
                if ($tag === 'a') {
                    $href = trim($child->getAttribute('href'));
                    $unsafeHref = $href !== '' && (preg_match('/[\x00-\x20\x7f]/', $href) || str_starts_with($href, '//') || !preg_match('~^(https?://|mailto:|tel:|/|#)~i', $href));
                    if ($unsafeHref) $child->removeAttribute('href');
                    if ($child->getAttribute('target') === '_blank') $child->setAttribute('rel', 'nofollow noopener noreferrer');
                    else $child->removeAttribute('target');
                }
            }
        }
    };
    $clean($root);
    $out = '';
    foreach ($root->childNodes as $child) $out .= $dom->saveHTML($child);
    libxml_clear_errors(); libxml_use_internal_errors($previous);
    return $out;
}
function blog_upload_cover(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('Не удалось загрузить обложку. Повторите попытку.');
    if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Размер обложки должен быть не более 5 МБ.');
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) throw new RuntimeException('Некорректный файл обложки.');
    $finfo = new finfo(FILEINFO_MIME_TYPE); $mime = $finfo->file($tmp);
    $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Разрешены только изображения JPG, PNG и WebP.');
    $imageInfo = @getimagesize($tmp);
    if (!$imageInfo || ($imageInfo['mime'] ?? '') !== $mime || (int)$imageInfo[0] > 8000 || (int)$imageInfo[1] > 8000 || ((int)$imageInfo[0] * (int)$imageInfo[1]) > 25000000) throw new RuntimeException('Файл не является корректным изображением или имеет слишком большие размеры.');
    $dir = dirname(__DIR__) . '/uploads/blog';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Не удалось подготовить папку для обложек.');
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmp, $dir . '/' . $name)) throw new RuntimeException('Не удалось сохранить обложку на сервере.');
    return '/uploads/blog/' . $name;
}
function blog_delete_cover(?string $path): void {
    if (!$path || !preg_match('~^/uploads/blog/[a-f0-9]{32}\.(jpg|png|webp)$~', $path)) return;
    $file = dirname(__DIR__) . $path;
    if (is_file($file)) @unlink($file);
}
function blog_sync_tags(PDO $pdo, int $postId, string $rawTags): void {
    $pdo->prepare('DELETE FROM blog_post_tags WHERE post_id=?')->execute([$postId]);
    $names = preg_split('/[,;\n]+/u', $rawTags) ?: []; $seen = [];
    foreach ($names as $name) {
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)) ?? '');
        if ($name === '') continue;
        $name = text_substr($name, 0, 80);
        // blog_tags.slug — VARCHAR(100): обрезаем slug, чтобы длинные русские
        // названия не превышали колонку и не откатывали сохранение статьи.
        $slug = substr(blog_slugify($name), 0, 100);
        if (isset($seen[$slug])) continue; $seen[$slug] = true;
        // Существующий тег сохраняет своё имя при совпадении slug.
        $pdo->prepare('INSERT INTO blog_tags (name, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE name=name')->execute([$name, $slug]);
        $tagSt = $pdo->prepare('SELECT id FROM blog_tags WHERE slug=? LIMIT 1'); $tagSt->execute([$slug]); $tagId = (int)$tagSt->fetchColumn();
        if ($tagId) $pdo->prepare('INSERT IGNORE INTO blog_post_tags (post_id, tag_id) VALUES (?, ?)')->execute([$postId, $tagId]);
    }
}
function blog_get_post(PDO $pdo, int $id): ?array {
    $st = $pdo->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM blog_posts p LEFT JOIN blog_categories c ON c.id=p.category_id WHERE p.id=? LIMIT 1');
    $st->execute([$id]); $row = $st->fetch(); return $row ?: null;
}
function blog_format_date(?string $date): string {
    if (!$date) return '';
    try { return (new DateTimeImmutable($date, new DateTimeZone('Europe/Moscow')))->format('d.m.Y'); } catch (Throwable) { return ''; }
}

/**
 * Ориентировочное время чтения статьи в минутах (по русскоязычной норме
 * ~200 слов/мин; короткие статьи — минимум 1 минута).
 */
function blog_reading_time(string $content): int {
    $plain = trim(strip_tags((string)$content));
    if ($plain === '') return 1;
    $words = preg_match_all('/\S+/u', $plain, $m);
    $words = $words === false ? 0 : $words;
    return max(1, (int)ceil($words / 200));
}

/**
 * Ссылка «поделиться» для соцсетей/мессенджеров. Без внешних скриптов:
 * простые GET-эндпоинты провайдеров. $network ∈ {telegram, vk, whatsapp}.
 */
function blog_share_url(string $network, string $url, string $title): string {
    $url = (string)$url; $title = (string)$title;
    return match ($network) {
        'telegram' => 'https://t.me/share/url?url=' . rawurlencode($url) . '&text=' . rawurlencode($title),
        'vk' => 'https://vk.com/share.php?url=' . rawurlencode($url) . '&title=' . rawurlencode($title),
        'whatsapp' => 'https://wa.me/?text=' . rawurlencode($title . ' ' . $url),
        default => $url,
    };
}

/**
 * Похожие опубликованные статьи той же категории (не включая текущую).
 * Возвращает до $limit записей (id, title, slug, excerpt, cover_image, publish_at).
 */
function blog_related_posts(PDO $pdo, int $postId, ?int $categoryId, int $limit = 3): array {
    if ($limit < 1) return [];
    if ($categoryId === null || $categoryId <= 0) return [];
    $st = $pdo->prepare(
        "SELECT p.id, p.title, p.slug, p.excerpt, p.cover_image, p.publish_at
         FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id AND e.editorial_status='published'
         WHERE p.category_id = ? AND p.id <> ?
           AND p.status = 'published'
           AND p.publish_at IS NOT NULL AND p.publish_at <= ?
         ORDER BY p.publish_at DESC, p.id DESC
         LIMIT " . max(1, min(20, $limit))
    );
    $st->execute([$categoryId, $postId, blog_now()]);
    return $st->fetchAll();
}
