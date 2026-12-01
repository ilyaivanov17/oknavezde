<?php
declare(strict_types=1);

/**
 * RSS 2.0-лента блога «ОкнаВезде».
 * Отдаёт последние опубликованные статьи (до 20) по адресу /feed.xml.
 */

require_once dirname(__DIR__, 2) . '/includes/blog.php';

header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=1800');

$items = [];
try {
    $pdo = db();
    $st = $pdo->prepare("SELECT p.title,p.slug,p.excerpt,p.publish_at FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id AND e.editorial_status='published' WHERE p.status='published' AND p.publish_at IS NOT NULL AND p.publish_at <= ? ORDER BY p.publish_at DESC,p.id DESC LIMIT 20");
    $st->execute([blog_now()]);
    $items = $st->fetchAll();
} catch (Throwable $e) {
    error_log('RSS feed failed: ' . $e->getMessage());
    http_response_code(500);
    echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>Блог ОкнаВезде</title><link>' . htmlspecialchars(site_url() . '/blog', ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</link><description>Лента временно недоступна</description></channel></rss>';
    exit;
}

$xml = static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
$pubDate = static function(string $datetime): string {
    $ts = strtotime($datetime . ' Europe/Moscow');
    return $ts !== false ? date(DATE_RSS, $ts) : '';
};

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title>Блог «ОкнаВезде» — пластиковые окна в Ярославле</title>
  <link><?=$xml(site_url() . '/blog')?></link>
  <description>Статьи о выборе пластиковых окон, профильных системах и комплектации. Продажа окон в Ярославле и Ярославской области.</description>
  <language>ru</language>
  <atom:link href="<?=$xml(site_url() . '/feed.xml')?>" rel="self" type="application/rss+xml"/>
<?php foreach ($items as $item): $url = blog_url((string)$item['slug']); $date = $pubDate((string)$item['publish_at']); ?>
  <item>
    <title><?=$xml((string)$item['title'])?></title>
    <link><?=$xml($url)?></link>
    <guid isPermaLink="true"><?=$xml($url)?></guid>
    <?php if ($date !== ''): ?><pubDate><?=$xml($date)?></pubDate><?php endif; ?>
    <description><?=$xml((string)($item['excerpt'] ?: ''))?></description>
  </item>
<?php endforeach; ?>
</channel>
</rss>
