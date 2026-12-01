<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/store.php';
require_once dirname(__DIR__, 2) . '/includes/blog.php';

$query = text_substr(trim(strip_tags((string)($_GET['q'] ?? ''))), 0, 80);
$products = [];
$articles = [];
$searchError = false;

if ($query !== '' && text_length($query) >= 2) {
    try {
        $pdo = db();
        $escapedQuery = escape_like_pattern($query);
        $like = '%' . $escapedQuery . '%';
        $productSt = $pdo->prepare("SELECT id, category, name, grade FROM price_items WHERE name LIKE ? ESCAPE '!' OR grade LIKE ? ESCAPE '!' ORDER BY name LIMIT 20");
        $productSt->execute([$like, $like]);
        $products = $productSt->fetchAll();
    } catch (Throwable $e) {
        $searchError = true;
        error_log('Site search product lookup failed: ' . $e->getMessage());
    }

    try {
        $pdo = $pdo ?? db();
        $articleSt = $pdo->prepare("SELECT p.title,p.slug,p.excerpt,p.publish_at FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id AND e.editorial_status='published' WHERE (p.title LIKE ? ESCAPE '!' OR p.excerpt LIKE ? ESCAPE '!' OR p.content LIKE ? ESCAPE '!') AND p.status='published' AND p.publish_at IS NOT NULL AND p.publish_at <= ? ORDER BY p.publish_at DESC LIMIT 10");
        $articleSt->execute([$like, $like, $like, blog_now()]);
        $articles = $articleSt->fetchAll();
    } catch (Throwable $e) {
        // The product results remain usable even if the optional blog tables are not installed.
        $searchError = true;
        error_log('Site search blog lookup failed: ' . $e->getMessage());
    }
}

$pageTitle = $query !== '' ? 'Поиск: ' . $query . ' — ОкнаВезде' : 'Поиск по сайту — ОкнаВезде';
$pageDescription = 'Поиск по каталогу окон и опубликованным статьям сайта «ОкнаВезде».';
$canonical = site_url() . '/search';
$robots = 'noindex, follow';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="section"><div class="shell">
  <span class="eyebrow">ОКНАВЕЗДЕ / ПОИСК</span>
  <h1 class="inner-title">Поиск по сайту</h1>
  <form class="site-search-page" action="/search" method="get" role="search">
    <label for="search-query">Что ищете?</label>
    <div><input id="search-query" type="search" name="q" maxlength="80" minlength="2" value="<?=h($query)?>" placeholder="Например, двухстворчатое окно" required><button class="button button-gold" type="submit">Найти</button></div>
  </form>
  <?php if ($query === ''): ?>
    <p class="section-intro wide">Введите не менее двух символов для поиска по товарам каталога и опубликованным статьям.</p>
  <?php elseif (text_length($query) < 2): ?>
    <p class="content-note">Слишком короткий запрос. Введите не менее двух символов.</p>
  <?php else: ?>
    <p class="section-intro wide">Результаты по запросу: <strong><?=h($query)?></strong></p>
    <?php if ($searchError): ?><p class="content-note">Часть результатов временно недоступна. Попробуйте открыть каталог напрямую.</p><?php endif; ?>
    <?php if (!$products && !$articles): ?><div class="blog-empty"><h2>Ничего не найдено</h2><p>Попробуйте изменить запрос или просмотрите каталог окон.</p><a class="button button-gold" href="/shop">Открыть каталог ↗</a></div><?php endif; ?>
    <?php if ($products): ?><h2>Товары каталога</h2><div class="product-grid compact-grid">
      <?php foreach ($products as $product): ?><a class="product-card" href="/shop/configure?id=<?=rawurlencode((string)$product['id'])?>"><span><?=h(store_construction_label((string)$product['category']))?></span><h3><?=h($product['name'])?></h3><p>Класс: <?=h($product['grade'])?></p><b>Настроить →</b></a><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($articles): ?><h2 class="search-section-title">Статьи блога</h2><div class="search-article-list">
      <?php foreach ($articles as $article): ?><article><h3><a href="<?=h(blog_url((string)$article['slug']))?>"><?=h($article['title'])?></a></h3><?php if (!empty($article['excerpt'])): ?><p><?=h($article['excerpt'])?></p><?php endif; ?></article><?php endforeach; ?>
    </div><?php endif; ?>
  <?php endif; ?>
</div></section>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
