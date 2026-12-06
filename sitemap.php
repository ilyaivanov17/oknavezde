<?php
require __DIR__.'/includes/bootstrap.php';
require_once __DIR__.'/includes/blog.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=1800');

// Static URLs below are pages that have a real, maintained public purpose.
// Database-backed destinations are added only after their public records are verified.
$urls=['/','/catalog/apartment','/catalog/house','/catalog/balcony','/geography','/delivery','/installation','/about','/contacts','/plastic-windows-yaroslavl','/guide/choose-plastic-windows-yaroslavl'];
// /contacts is a maintained public page with owner-confirmed fallback phone/email.

$now=blog_now();
$blogRows=[]; $categoryRows=[]; $productRows=[]; $managedSeoRows=[]; $portfolioHasPublicItems=false; $reviewsHavePublicItems=false; $shopHasItems=false;
$profileTerms=['rehau'=>'REHAU','kbe'=>'KBE','brusbox'=>'BRUSBOX','proplex'=>'PROPLEX','novotex'=>'NOVOTEX','knipping'=>'KNIPPING','kommerling'=>'KOMMERLING','diamand'=>'DIAMAND'];
$availableProfileSlugs=[];
try { $pdo=db(); } catch (Throwable $e) { $pdo=null; error_log('Sitemap database connection failed: ' . $e->getMessage()); }
if ($pdo instanceof PDO) {
    try {
        $st=$pdo->prepare("SELECT p.slug,p.updated_at FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id AND e.editorial_status='published' WHERE p.status='published' AND p.publish_at IS NOT NULL AND p.publish_at<=? ORDER BY p.publish_at DESC");
        $st->execute([$now]); $blogRows=$st->fetchAll();
        $catSt=$pdo->prepare("SELECT c.slug FROM blog_categories c WHERE EXISTS (SELECT 1 FROM blog_posts p INNER JOIN blog_post_editorial e ON e.post_id=p.id AND e.editorial_status='published' WHERE p.category_id=c.id AND p.status='published' AND p.publish_at IS NOT NULL AND p.publish_at<=?) ORDER BY c.name");
        $catSt->execute([$now]); $categoryRows=$catSt->fetchAll();
    } catch (Throwable $e) { error_log('Sitemap blog query failed: ' . $e->getMessage()); }
    try {
        $shopHasItems=(bool)$pdo->query('SELECT 1 FROM price_items LIMIT 1')->fetchColumn();
        $productRows=$pdo->query("SELECT d.product_id FROM product_content_details d INNER JOIN price_items p ON p.id=d.product_id WHERE d.editorial_status='published' AND d.full_description IS NOT NULL AND d.full_description<>'' ORDER BY p.name")->fetchAll(PDO::FETCH_COLUMN);
        $profileNames=$pdo->query('SELECT name FROM price_items')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($profileTerms as $slug=>$term) {
            foreach ($profileNames as $profileName) {
                $profileName = (string)$profileName;
                if ($slug === 'rehau' && stripos($profileName, 'TERMO') !== false) continue;
                if (stripos($profileName,$term)!==false) { $availableProfileSlugs[]=$slug; break; }
            }
        }
    } catch (Throwable $e) { error_log('Sitemap shop/profile query failed: ' . $e->getMessage()); }
    try { $managedSeoRows=$pdo->query("SELECT slug,updated_at FROM seo_pages WHERE status='published' AND robots='index, follow' ORDER BY updated_at DESC")->fetchAll(); }
    catch (Throwable $e) { /* SEO pages migration may not yet be installed. */ }
    try { $portfolioHasPublicItems=(bool)$pdo->query("SELECT 1 FROM portfolio_items p INNER JOIN portfolio_item_editorial e ON e.item_id=p.id WHERE p.is_published=1 AND e.editorial_status='published' AND e.consent_status='granted' AND (p.image_url LIKE 'https://%' OR p.image_url LIKE 'http://%') LIMIT 1")->fetchColumn(); }
    catch (Throwable $e) { error_log('Sitemap portfolio query failed: ' . $e->getMessage()); }
    try { $reviewsHavePublicItems=(bool)$pdo->query("SELECT 1 FROM customer_reviews r INNER JOIN customer_review_publication_consents c ON c.review_id=r.id AND c.consent_status='granted' WHERE r.status='approved' LIMIT 1")->fetchColumn(); }
    catch (Throwable $e) { error_log('Sitemap reviews query failed: ' . $e->getMessage()); }
}

if ($shopHasItems) { $urls[]='/shop'; $urls[]='/profiles'; $urls[]='/profiles/compare'; }
foreach ($availableProfileSlugs as $slug) $urls[]='/profiles/'.$slug;
if ($blogRows) $urls[]='/blog';
if ($portfolioHasPublicItems) $urls[]='/portfolio';
if ($reviewsHavePublicItems) $urls[]='/reviews';

$xml=static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach(array_values(array_unique($urls)) as $u): ?><url><loc><?=$xml(site_url().$u)?></loc></url><?php endforeach; ?>
<?php foreach($managedSeoRows as $row): ?><url><loc><?=$xml(site_url().'/'.(string)$row['slug'])?></loc><lastmod><?=$xml(date('Y-m-d', strtotime((string)$row['updated_at'])))?></lastmod></url><?php endforeach; ?>
<?php foreach($categoryRows as $row): ?><url><loc><?=$xml(blog_url('category/' . (string)$row['slug']))?></loc></url><?php endforeach; ?>
<?php foreach($productRows as $productId): ?><url><loc><?=$xml(site_url().'/product/'.rawurlencode((string)$productId))?></loc></url><?php endforeach; ?>
<?php foreach($blogRows as $row): ?><url><loc><?=$xml(blog_url((string)$row['slug']))?></loc><lastmod><?=$xml(date('Y-m-d', strtotime((string)$row['updated_at'])))?></lastmod></url><?php endforeach; ?>
</urlset>
