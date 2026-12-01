<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/blog.php';
require_once dirname(__DIR__, 2) . '/includes/content_stage_b.php';

$pdo = null;
try {
    $pdo = db();
    $pdo->query('SELECT id,name,slug FROM blog_categories LIMIT 0');
    $pdo->query('SELECT category_id,description,meta_title,meta_description FROM blog_category_meta LIMIT 0');
    $pdo->query('SELECT id,title,slug,excerpt,content,cover_image,category_id,status,publish_at,seo_title,seo_description,updated_at FROM blog_posts LIMIT 0');
    $pdo->query('SELECT id,name,slug FROM blog_tags LIMIT 0');
    $pdo->query('SELECT post_id,tag_id FROM blog_post_tags LIMIT 0');
    $pdo->query('SELECT post_id,editorial_status,sources_json,faq_json,cover_alt,reading_time_minutes FROM blog_post_editorial LIMIT 0');
    $pdo->query('SELECT id,display_name,role_title FROM content_experts LIMIT 0');
}
catch (Throwable $e) { error_log('Blog database connection error: ' . $e->getMessage()); http_response_code(503); $noCanonical=true; $canonical=''; $pageTitle='Блог временно недоступен — ОкнаВезде'; $pageDescription='Раздел блога временно недоступен.'; $robots='noindex, nofollow'; require dirname(__DIR__, 2) . '/includes/header.php'; echo '<section class="section"><div class="shell"><h1 class="inner-title">Блог временно недоступен</h1><p class="section-intro">Пожалуйста, зайдите позже.</p></div></section>'; require dirname(__DIR__, 2) . '/includes/footer.php'; exit; }

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/blog', PHP_URL_PATH) ?: '/blog');
$path = rtrim($path, '/') ?: '/blog';
$now = blog_now();
$perPage = 12;
$page = max(1, min(10000, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;
$category = null;
$post = null;
$isArticle = false;
$isNotFound = false;

if ($path === '/blog') {
    $where = "p.status='published' AND p.publish_at IS NOT NULL AND p.publish_at <= :now AND e.editorial_status='published'";
    $countSt = $pdo->prepare("SELECT COUNT(*) FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id WHERE $where"); $countSt->execute(['now'=>$now]); $total = (int)$countSt->fetchColumn();
    $st = $pdo->prepare("SELECT p.id,p.title,p.slug,p.excerpt,p.cover_image,p.publish_at,p.category_id,c.name AS category_name,c.slug AS category_slug,e.cover_alt FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id LEFT JOIN blog_categories c ON c.id=p.category_id WHERE $where ORDER BY p.publish_at DESC,p.id DESC LIMIT :limit OFFSET :offset");
    $st->bindValue(':now', $now); $st->bindValue(':limit', $perPage, PDO::PARAM_INT); $st->bindValue(':offset', $offset, PDO::PARAM_INT); $st->execute(); $posts = $st->fetchAll();
    $categories = blog_categories($pdo);
    if ($total === 0) $robots = 'noindex, follow';
    $pageTitle = 'Блог о пластиковых окнах — ОкнаВезде';
    $pageDescription = 'Полезные статьи о выборе пластиковых окон, профильных системах, стеклопакетах и фурнитуре. Советы покупателям в Ярославле и области.';
    $canonical = blog_url() . ($page > 1 ? '?page=' . $page : '');
    $heading = 'Блог об окнах';
    $intro = 'Разбираемся в профильных системах, стеклопакетах и комплектации, чтобы вам было проще выбрать окна для покупки.';
} elseif (preg_match('~^/blog/category/([a-z0-9-]+)$~', $path, $m)) {
    $category = blog_category_by_slug($pdo, $m[1]);
    if (!$category) $isNotFound = true;
    else {
        $where = "p.category_id = :category AND p.status='published' AND p.publish_at IS NOT NULL AND p.publish_at <= :now AND e.editorial_status='published'";
        $countSt = $pdo->prepare("SELECT COUNT(*) FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id WHERE $where"); $countSt->execute(['category'=>$category['id'],'now'=>$now]); $total = (int)$countSt->fetchColumn();
        $st = $pdo->prepare("SELECT p.id,p.title,p.slug,p.excerpt,p.cover_image,p.publish_at,p.category_id,c.name AS category_name,c.slug AS category_slug,e.cover_alt FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id LEFT JOIN blog_categories c ON c.id=p.category_id WHERE $where ORDER BY p.publish_at DESC,p.id DESC LIMIT :limit OFFSET :offset");
        $st->bindValue(':category', (int)$category['id'], PDO::PARAM_INT); $st->bindValue(':now', $now); $st->bindValue(':limit', $perPage, PDO::PARAM_INT); $st->bindValue(':offset', $offset, PDO::PARAM_INT); $st->execute(); $posts = $st->fetchAll();
        $categories = blog_categories($pdo);
        if ($total === 0) $robots = 'noindex, follow';
        $pageTitle = trim((string)($category['meta_title'] ?? '')) ?: ($category['name'] . ' — статьи о пластиковых окнах | ОкнаВезде');
        $pageDescription = trim((string)($category['meta_description'] ?? '')) ?: (trim((string)($category['description'] ?? '')) ?: ('Статьи категории «' . $category['name'] . '»: полезная информация о выборе и покупке пластиковых окон.'));
        $canonical = blog_url('category/' . $category['slug']) . ($page > 1 ? '?page=' . $page : '');
        $heading = $category['name'];
        $intro = trim((string)($category['description'] ?? '')) ?: 'Материалы этой категории помогут разобраться в особенностях оконных конструкций и их комплектации.';
    }
} elseif (preg_match('~^/blog/([a-z0-9-]+)$~', $path, $m)) {
    $st = $pdo->prepare("SELECT p.*,c.name AS category_name,c.slug AS category_slug,e.author_name,e.reviewer_expert_id,e.fact_checked_at,e.cover_alt,e.reading_time_minutes,e.sources_json,e.faq_json,e.related_product_ids_json,e.related_services_json,x.display_name AS reviewer_name,x.role_title AS reviewer_role,x.biography AS reviewer_biography,x.credentials AS reviewer_credentials,x.evidence_url AS reviewer_evidence_url FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id AND e.editorial_status='published' LEFT JOIN blog_categories c ON c.id=p.category_id LEFT JOIN content_experts x ON x.id=e.reviewer_expert_id WHERE p.slug=? AND p.status='published' AND p.publish_at IS NOT NULL AND p.publish_at <= ? LIMIT 1");
    $st->execute([$m[1], $now]); $post = $st->fetch() ?: null;
    if (!$post) $isNotFound = true;
    else {
        $isArticle = true;
        $tags = blog_post_tags($pdo, (int)$post['id']);
        $postSources=stage_b_json_array($post['sources_json']??'[]');
        $postFaq=stage_b_json_array($post['faq_json']??'[]');
        $postRelatedIds=stage_b_json_array($post['related_product_ids_json']??'[]');
        $postRelatedServices=stage_b_json_array($post['related_services_json']??'[]');
        $postRelatedProducts=[];
        if($postRelatedIds){$safeIds=array_values(array_filter($postRelatedIds,static fn($v)=>is_string($v)&&$v!==''&&strlen($v)<=100));if($safeIds){$ph=implode(',',array_fill(0,count($safeIds),'?'));$rp=$pdo->prepare("SELECT p.id,p.name,p.grade FROM price_items p INNER JOIN product_content_details d ON d.product_id=p.id AND d.editorial_status='published' WHERE p.id IN ($ph) ORDER BY p.name");$rp->execute($safeIds);$postRelatedProducts=$rp->fetchAll();}}
        $pageTitle = trim((string)($post['seo_title'] ?? '')) ?: ($post['title'] . ' | Блог ОкнаВезде');
        $pageDescription = trim((string)($post['seo_description'] ?? '')) ?: (trim((string)$post['excerpt']) ?: 'Полезная статья о пластиковых окнах от компании «ОкнаВезде».');
        $canonical = blog_url($post['slug']);
        $ogType = 'article';
        if (!empty($post['cover_image'])) $ogImage = site_url() . $post['cover_image'];
    }
} else { $isNotFound = true; }

if ($isNotFound) {
    http_response_code(404); $pageTitle='Страница не найдена — ОкнаВезде'; $pageDescription='Запрошенная страница блога не найдена.'; $canonical=''; $noCanonical=true; $robots='noindex, nofollow';
    require dirname(__DIR__, 2) . '/includes/header.php';
    echo '<section class="section"><div class="shell"><span class="eyebrow">БЛОГ / 404</span><h1 class="inner-title">Статья не найдена</h1><p class="section-intro wide">Возможно, публикация была удалена или адрес изменился.</p><p><a class="button button-gold" href="/blog">Вернуться в блог</a></p></div></section>';
    require dirname(__DIR__, 2) . '/includes/footer.php'; exit;
}

if ($isArticle) {
    $crumbItems = [['name'=>'Главная','url'=>site_url().'/'],['name'=>'Блог','url'=>blog_url()]];
    if (!empty($post['category_slug'])) $crumbItems[] = ['name'=>(string)$post['category_name'],'url'=>blog_url('category/'.$post['category_slug'])];
    $crumbItems[] = ['name'=>(string)$post['title']];
    $breadcrumb = breadcrumb_jsonld($crumbItems);
}
require dirname(__DIR__, 2) . '/includes/header.php';
if ($isArticle):
    $date = blog_format_date((string)$post['publish_at']);
    $readingMinutes = (int)($post['reading_time_minutes']??0)>0?(int)$post['reading_time_minutes']:blog_reading_time((string)$post['content']);
    $shareUrl = $canonical;
    $shareTitle = (string)$post['title'];
    $related = $pdo ? blog_related_posts($pdo, (int)$post['id'], (int)($post['category_id'] ?? 0), 3) : [];
    $categoryLink = !empty($post['category_slug']) ? '<a href="' . h(blog_url('category/' . $post['category_slug'])) . '">' . h($post['category_name']) . '</a>' : '';
    $articleData = ['@context'=>'https://schema.org','@type'=>'Article','headline'=>(string)$post['title'],'datePublished'=>date(DATE_ATOM, strtotime((string)$post['publish_at'] . ' Europe/Moscow')),'dateModified'=>date(DATE_ATOM, strtotime((string)$post['updated_at'] . ' Europe/Moscow')),'mainEntityOfPage'=>$canonical,'publisher'=>['@type'=>'Organization','name'=>'ОкнаВезде','url'=>site_url()]];
    if (!empty($post['cover_image'])) $articleData['image'] = [site_url() . $post['cover_image']];
    if (!empty($post['author_name'])) $articleData['author'] = ['@type'=>'Person','name'=>(string)$post['author_name']];
    ?>
    <section class="blog-article-top"><div class="shell"><div class="blog-breadcrumb"><a href="/">Главная</a><span>/</span><a href="/blog">Блог</a><?php if ($categoryLink): ?><span>/</span><?=$categoryLink?><?php endif; ?></div><div class="blog-article-meta"><?=$categoryLink ? '<span class="blog-category-chip">' . $categoryLink . '</span>' : ''?><time datetime="<?=h(date('c', strtotime((string)$post['publish_at'] . ' Europe/Moscow')) )?>"><?=h($date)?></time><span class="blog-reading-time"><?=h('· '.$readingMinutes.' мин чтения')?></span></div><h1 class="blog-article-title"><?=h($post['title'])?></h1><?php if (!empty($post['excerpt'])): ?><p class="blog-article-excerpt"><?=h($post['excerpt'])?></p><?php endif; ?><?php if (!empty($post['author_name']) || !empty($post['reviewer_name']) || !empty($post['fact_checked_at'])): ?><p class="blog-editorial-byline"><?php if(!empty($post['author_name'])): ?>Автор: <?=h($post['author_name'])?> · <?php endif; ?><?php if(!empty($post['reviewer_name'])): ?>Проверил: <?=h($post['reviewer_name'])?><?=!empty($post['reviewer_role'])?' — '.h($post['reviewer_role']):''?> · <?php endif; ?><?php if(!empty($post['fact_checked_at'])): ?>Техническая проверка: <?=h(date('d.m.Y',strtotime((string)$post['fact_checked_at'])))?><?php endif; ?></p><?php endif; ?><?php if(!empty($post['reviewer_biography'])||!empty($post['reviewer_credentials'])||!empty($post['reviewer_evidence_url'])): ?><div class="blog-reviewer-profile"><strong>О рецензенте</strong><?php if(!empty($post['reviewer_biography'])): ?><p><?=h($post['reviewer_biography'])?></p><?php endif; ?><?php if(!empty($post['reviewer_credentials'])): ?><p><?=nl2br(h($post['reviewer_credentials']))?></p><?php endif; ?><?php if(!empty($post['reviewer_evidence_url'])&&stage_b_http_url((string)$post['reviewer_evidence_url'])): ?><a href="<?=h($post['reviewer_evidence_url'])?>" target="_blank" rel="noopener nofollow">Подтверждающие материалы рецензента</a><?php endif; ?></div><?php endif; ?><?php if (!empty($post['cover_image'])): ?><img class="blog-article-cover" src="<?=h($post['cover_image'])?>" alt="<?=h($post['cover_alt'] ?: $post['title'])?>" fetchpriority="high"><?php endif; ?></div></section>
    <section class="section blog-reading"><div class="shell blog-reading-shell"><article class="blog-content"><?=blog_sanitise_html((string)$post['content'])?></article>
    <?php if($postSources): ?><section class="blog-sources"><h2>Источники и материалы</h2><ul><?php foreach($postSources as $source): if(!is_array($source)||!stage_b_http_url((string)($source['url']??'')))continue; ?><li><a href="<?=h($source['url'])?>" target="_blank" rel="noopener nofollow"><?=h($source['title']??$source['url'])?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
    <?php if($postFaq): ?><section class="blog-faq"><h2>Вопросы и ответы</h2><?php foreach($postFaq as $faq): if(!is_array($faq))continue; $question=trim((string)($faq['title']??$faq['question']??''));$answer=trim((string)($faq['value']??$faq['answer']??''));if($question===''||$answer==='')continue; ?><details><summary><?=h($question)?></summary><p><?=nl2br(h($answer))?></p></details><?php endforeach; ?></section><?php endif; ?>
    <?php if($postRelatedProducts||$postRelatedServices): ?><section class="blog-related-products"><h2>Связанные товары и услуги</h2><ul><?php foreach($postRelatedProducts as $product): ?><li><a href="/product/<?=rawurlencode((string)$product['id'])?>"><?=h($product['name'].' · '.$product['grade'])?></a></li><?php endforeach; ?><?php foreach($postRelatedServices as $service): if(!is_array($service)||!stage_b_internal_url((string)($service['url']??'')))continue; ?><li><a href="<?=h($service['url'])?>"><?=h($service['label']??$service['url'])?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
    <div class="blog-article-toolbar"><span class="blog-toolbar-label">Поделиться:</span><a class="blog-share" rel="noopener nofollow" target="_blank" href="<?=h(blog_share_url('telegram',$shareUrl,$shareTitle))?>">Telegram</a><a class="blog-share" rel="noopener nofollow" target="_blank" href="<?=h(blog_share_url('vk',$shareUrl,$shareTitle))?>">ВКонтакте</a><a class="blog-share" rel="noopener nofollow" target="_blank" href="<?=h(blog_share_url('whatsapp',$shareUrl,$shareTitle))?>">WhatsApp</a></div>
    <?php if ($tags): ?><div class="blog-tags"><span>Теги:</span><?php foreach ($tags as $tag): ?><span class="blog-tag"><?=h($tag['name'])?></span><?php endforeach; ?></div><?php endif; ?>
    <?php if ($related): ?><div class="blog-related"><h2>Похожие статьи</h2><div class="blog-grid blog-grid-compact"><?php foreach ($related as $rel): ?><article class="blog-card"><a class="blog-card-image" href="<?=h(blog_url($rel['slug']))?>"><?php if (!empty($rel['cover_image'])): ?><img src="<?=h($rel['cover_image'])?>" alt="<?=h($rel['title'])?>" loading="lazy"><?php else: ?><span class="blog-card-placeholder">ОКНАВЕЗДЕ</span><?php endif; ?></a><div class="blog-card-body"><h2><a href="<?=h(blog_url($rel['slug']))?>"><?=h($rel['title'])?></a></h2><p><?=h($rel['excerpt'])?></p><a class="blog-card-more" href="<?=h(blog_url($rel['slug']))?>">Читать статью <span>↗</span></a></div></article><?php endforeach; ?></div></div><?php endif; ?>
    <div class="blog-article-bottom"><a class="text-link" href="/blog">← Все статьи блога</a><span>Продажа окон в Ярославле и Ярославской области</span></div><div class="content-note"><strong>Обратите внимание:</strong> «ОкнаВезде» занимается продажей оконных конструкций. Монтаж возможен по индивидуальному согласованию.</div></div></section>
    <script type="application/ld+json"><?=json_encode($articleData, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
    <?php $faqEntities=[];foreach($postFaq as $faq){if(!is_array($faq))continue;$q=trim((string)($faq['title']??$faq['question']??''));$a=trim((string)($faq['value']??$faq['answer']??''));if($q!==''&&$a!=='')$faqEntities[]=['@type'=>'Question','name'=>$q,'acceptedAnswer'=>['@type'=>'Answer','text'=>$a]];}if($faqEntities): ?><script type="application/ld+json"><?=json_encode(['@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>$faqEntities],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><?php endif; ?>
<?php else: ?>
    <section class="blog-hero"><div class="shell"><div class="blog-breadcrumb"><a href="/">Главная</a><span>/</span><span>Блог</span></div><span class="eyebrow">ОКНАВЕЗДЕ / ПОЛЕЗНЫЕ МАТЕРИАЛЫ</span><h1 class="inner-title"><?=h($heading)?></h1><p class="section-intro wide"><?=h($intro)?></p><nav class="blog-category-nav" aria-label="Категории блога"><a class="<?=!$category?'is-active':''?>" href="/blog">Все статьи</a><?php foreach ($categories as $cat): ?><a class="<?=($category && (int)$category['id']===(int)$cat['id'])?'is-active':''?>" href="<?=h(blog_url('category/' . $cat['slug']))?>"><?=h($cat['name'])?></a><?php endforeach; ?></nav></div></section>
    <section class="section blog-listing"><div class="shell"><div class="blog-listing-head"><span class="eyebrow"><?=number_format((int)$total, 0, ',', ' ')?> МАТЕРИАЛОВ</span><?php if ($category): ?><a class="text-link" href="/blog">Показать все статьи →</a><?php endif; ?></div>
    <?php if (!$posts): ?><div class="blog-empty"><h2>Публикаций пока нет</h2><p>Новые материалы появятся здесь после публикации.</p></div><?php else: ?><div class="blog-grid"><?php foreach ($posts as $item): ?><article class="blog-card"><a class="blog-card-image" href="<?=h(blog_url($item['slug']))?>"><?php if (!empty($item['cover_image'])): ?><img src="<?=h($item['cover_image'])?>" alt="<?=h($item['cover_alt'] ?: $item['title'])?>" loading="lazy"><?php else: ?><span class="blog-card-placeholder">ОКНАВЕЗДЕ</span><?php endif; ?></a><div class="blog-card-body"><?php if (!empty($item['category_name'])): ?><a class="blog-card-category" href="<?=h(blog_url('category/' . $item['category_slug']))?>"><?=h($item['category_name'])?></a><?php endif; ?><time datetime="<?=h(date('c', strtotime((string)$item['publish_at'] . ' Europe/Moscow')) )?>"><?=h(blog_format_date((string)$item['publish_at']))?></time><h2><a href="<?=h(blog_url($item['slug']))?>"><?=h($item['title'])?></a></h2><p><?=h($item['excerpt'])?></p><a class="blog-card-more" href="<?=h(blog_url($item['slug']))?>">Читать статью <span>↗</span></a></div></article><?php endforeach; ?></div><?php endif; ?>
    <?php $pages=(int)ceil(((int)$total)/$perPage); if ($pages>1): ?><nav class="blog-pagination" aria-label="Страницы блога"><?php if ($page>1): ?><a href="?page=<?=$page-1?>">← Назад</a><?php endif; ?><span>Страница <?=h($page)?> из <?=h($pages)?></span><?php if ($page<$pages): ?><a href="?page=<?=$page+1?>">Далее →</a><?php endif; ?></nav><?php endif; ?></div></section>
<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
