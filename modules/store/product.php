<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/store.php';
require_once dirname(__DIR__, 2) . '/includes/content_stage_b.php';

if (!preg_match('~^/product/([a-z0-9-]{1,100})$~', $path, $match)) {
    http_response_code(404); $robots='noindex, nofollow'; $noCanonical=true;
    $pageTitle='Товар не найден — ОкнаВезде';
    require dirname(__DIR__, 2) . '/includes/header.php';
    echo '<section class="section"><div class="shell"><h1 class="inner-title">Товар не найден</h1><a class="button button-gold" href="/shop">Открыть каталог</a></div></section>';
    require dirname(__DIR__, 2) . '/includes/footer.php'; exit;
}

$id=(string)$match[1];
try {
    $pdo=db();
    $st=$pdo->prepare("SELECT p.id,p.category,p.name,p.grade,pc.short_description,pc.image_url,pc.features,pc.advantages,d.full_description,d.applications,d.limitations,d.package_contents,d.image_alt,d.seo_title,d.seo_description,d.author_name,d.fact_checked_at,d.sources_json,d.faq_json,d.documents_json,d.related_product_ids_json,d.related_services_json,x.display_name AS reviewer_name,x.role_title AS reviewer_role,x.biography AS reviewer_biography,x.credentials AS reviewer_credentials,x.evidence_url AS reviewer_evidence_url FROM price_items p INNER JOIN product_content_details d ON d.product_id=p.id AND d.editorial_status='published' LEFT JOIN product_content pc ON pc.product_id=p.id LEFT JOIN content_experts x ON x.id=d.reviewer_expert_id WHERE p.id=? LIMIT 1");
    $st->execute([$id]); $product=$st->fetch()?:null;
} catch(Throwable $e) {
    error_log('Product detail lookup failed: '.$e->getMessage());
    http_response_code(503); $robots='noindex, nofollow'; $noCanonical=true;
    $pageTitle='Карточка товара временно недоступна — ОкнаВезде';
    require dirname(__DIR__, 2) . '/includes/header.php';
    echo '<section class="section"><div class="shell"><h1 class="inner-title">Карточка товара временно недоступна</h1><p>Не удалось загрузить подтверждённые сведения. Попробуйте позже.</p><a class="button button-gold" href="/shop">Вернуться в каталог</a></div></section>';
    require dirname(__DIR__, 2) . '/includes/footer.php'; exit;
}
if (!$product) {
    http_response_code(404); $robots='noindex, follow'; $noCanonical=true;
    $pageTitle='Карточка товара не найдена — ОкнаВезде';
    require dirname(__DIR__, 2) . '/includes/header.php';
    echo '<section class="section"><div class="shell"><h1 class="inner-title">Карточка товара пока не опубликована</h1><p>Подробное описание появится после технической проверки и одобрения.</p><a class="button button-gold" href="/shop">Открыть каталог</a></div></section>';
    require dirname(__DIR__, 2) . '/includes/footer.php'; exit;
}

$pageTitle=trim((string)($product['seo_title']??''))?:((string)$product['name'].' — характеристики и описание | ОкнаВезде');
$pageDescription=trim((string)($product['seo_description']??''))?:trim((string)($product['short_description']??''));
if($pageDescription==='')$pageDescription='Описание и подтверждённые сведения о позиции каталога «'.(string)$product['name'].'».';
$canonical=site_url().$path;
$robots='index, follow';
$categoryNames=store_categories();
$categoryLabel=$categoryNames[(string)$product['category']]??(string)$product['category'];
$features=stage_b_parse_lines((string)($product['features']??''),50,500);
$advantages=stage_b_parse_lines((string)($product['advantages']??''),50,500);
$sources=stage_b_json_array($product['sources_json']??'[]');
$faq=stage_b_json_array($product['faq_json']??'[]');
$productFaqEntities=[];
foreach($faq as $faqItem){
    if(!is_array($faqItem))continue;
    $question=trim((string)($faqItem['title']??$faqItem['question']??''));
    $answer=trim((string)($faqItem['value']??$faqItem['answer']??''));
    if($question!==''&&$answer!==''){
        $productFaqEntities[]=['@type'=>'Question','name'=>$question,'acceptedAnswer'=>['@type'=>'Answer','text'=>$answer]];
    }
}
$documents=stage_b_json_array($product['documents_json']??'[]');
$relatedIds=stage_b_json_array($product['related_product_ids_json']??'[]');
$relatedProducts=[];
$safeRelatedIds=array_values(array_filter($relatedIds,static fn($v)=>is_string($v)&&$v!==''&&strlen($v)<=100&&$v!==$id));
if($safeRelatedIds){$placeholders=implode(',',array_fill(0,count($safeRelatedIds),'?'));$relatedSt=$pdo->prepare("SELECT p.id,p.name,p.grade FROM price_items p INNER JOIN product_content_details d ON d.product_id=p.id AND d.editorial_status='published' WHERE p.id IN ($placeholders) ORDER BY p.name");$relatedSt->execute($safeRelatedIds);$relatedProducts=$relatedSt->fetchAll();}
$services=stage_b_json_array($product['related_services_json']??'[]');
// Editorially approved image_url has priority; sourced profile-section imagery is only a fallback.
$image=trim((string)($product['image_url']??''));
$imageScheme=strtolower((string)parse_url($image,PHP_URL_SCHEME));
if($image===''||!in_array($imageScheme,['http','https'],true)){
    $image=store_profile_image((string)$product['name']);
}
$imageScheme=strtolower((string)parse_url($image,PHP_URL_SCHEME));
$imageValid=$image!==''&&in_array($imageScheme,['http','https'],true);
if(!$imageValid)$image='';
$breadcrumb=breadcrumb_jsonld([['name'=>'Главная','url'=>site_url().'/'],['name'=>'Каталог','url'=>site_url().'/shop'],['name'=>$categoryLabel,'url'=>site_url().'/shop'],['name'=>(string)$product['name']]]);
$productSchema=['@context'=>'https://schema.org','@type'=>'Product','name'=>(string)$product['name'],'sku'=>(string)$product['id'],'category'=>$categoryLabel,'description'=>trim((string)($product['full_description']??''))?:$pageDescription,'url'=>$canonical];
if($imageValid)$productSchema['image']=[$image];
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<section class="section store-product-page">
  <div class="shell">
    <div class="store-breadcrumb"><a href="/">Главная</a><span>/</span><a href="/shop">Каталог</a><span>/</span><span><?=h($categoryLabel)?></span></div>
    <span class="eyebrow">ОКНАВЕЗДЕ / КАРТОЧКА ТОВАРА</span>
    <h1 class="inner-title"><?=h($product['name'])?></h1>
    <p class="store-product-meta-line"><?=h($categoryLabel)?> · <?=h($product['grade'])?></p>
    <?php if($imageValid): ?><img class="store-product-detail-image" src="<?=h($image)?>" alt="<?=h($product['image_alt']?:$product['name'])?>" fetchpriority="high"><?php endif; ?>
    <?php if(trim((string)($product['short_description']??''))!==''): ?><p class="section-intro wide"><?=h($product['short_description'])?></p><?php endif; ?>
    <?php if(trim((string)($product['full_description']??''))!==''): ?><section class="store-product-long-description"><h2>Описание</h2><p><?=nl2br(h($product['full_description']))?></p></section><?php endif; ?>
    <?php if($features||$advantages): ?><div class="store-config-details"><?php if($features): ?><div><h2>Характеристики</h2><ul><?php foreach($features as $feature): ?><li><?=h($feature)?></li><?php endforeach; ?></ul></div><?php endif; ?><?php if($advantages): ?><div><h2>Преимущества</h2><ul><?php foreach($advantages as $advantage): ?><li><?=h($advantage)?></li><?php endforeach; ?></ul></div><?php endif; ?></div><?php endif; ?>
    <?php foreach(['applications'=>'Применение','limitations'=>'Ограничения','package_contents'=>'Комплектация'] as $field=>$heading): if(trim((string)($product[$field]??''))!==''): ?><section class="store-product-extra"><h2><?=h($heading)?></h2><p><?=nl2br(h($product[$field]))?></p></section><?php endif; endforeach; ?>
    <?php if($faq): ?><section class="store-product-faq"><h2>Вопросы и ответы</h2><?php foreach($faq as $item): if(!is_array($item))continue;$q=trim((string)($item['title']??$item['question']??''));$a=trim((string)($item['value']??$item['answer']??''));if($q===''||$a==='')continue; ?><details><summary><?=h($q)?></summary><p><?=nl2br(h($a))?></p></details><?php endforeach; ?></section><?php endif; ?>
    <?php if($productFaqEntities): ?><script type="application/ld+json"><?=json_encode(['@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>$productFaqEntities],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><?php endif; ?>
    <?php if($sources): ?><section class="store-product-sources"><h2>Источники</h2><ul><?php foreach($sources as $item): if(!is_array($item)||!stage_b_http_url((string)($item['url']??'')))continue; ?><li><a href="<?=h($item['url'])?>" target="_blank" rel="noopener nofollow"><?=h($item['title']??$item['url'])?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
    <?php if($documents): ?><section class="store-product-documents"><h2>Документы</h2><ul><?php foreach($documents as $item): if(!is_array($item)||!stage_b_http_url((string)($item['url']??'')))continue; ?><li><a href="<?=h($item['url'])?>" target="_blank" rel="noopener"><?=h($item['title']??'Документ')?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
    <?php if(!empty($product['author_name'])||!empty($product['reviewer_name'])||!empty($product['fact_checked_at'])): ?><p class="store-product-review-meta"><?php if(!empty($product['author_name'])): ?>Автор: <?=h($product['author_name'])?> · <?php endif; ?><?php if(!empty($product['reviewer_name'])): ?>Проверил: <?=h($product['reviewer_name'])?><?=!empty($product['reviewer_role'])?' — '.h($product['reviewer_role']):''?> · <?php endif; ?><?php if(!empty($product['fact_checked_at'])): ?>Проверено: <?=h(date('d.m.Y',strtotime((string)$product['fact_checked_at'])))?><?php endif; ?></p><?php endif; ?>
    <?php if(!empty($product['reviewer_biography'])||!empty($product['reviewer_credentials'])||!empty($product['reviewer_evidence_url'])): ?><div class="store-product-reviewer"><strong>О рецензенте</strong><?php if(!empty($product['reviewer_biography'])): ?><p><?=h($product['reviewer_biography'])?></p><?php endif; ?><?php if(!empty($product['reviewer_credentials'])): ?><p><?=nl2br(h($product['reviewer_credentials']))?></p><?php endif; ?><?php if(!empty($product['reviewer_evidence_url'])&&stage_b_http_url((string)$product['reviewer_evidence_url'])): ?><a href="<?=h($product['reviewer_evidence_url'])?>" target="_blank" rel="noopener nofollow">Подтверждающие материалы рецензента</a><?php endif; ?></div><?php endif; ?>
    <?php if($relatedProducts||$services): ?><section class="store-product-related"><h2>Связанные товары и услуги</h2><ul><?php foreach($relatedProducts as $item): ?><li><a href="/product/<?=rawurlencode((string)$item['id'])?>"><?=h($item['name'].' · '.$item['grade'])?></a></li><?php endforeach; ?><?php foreach($services as $service): if(!is_array($service)||!stage_b_internal_url((string)($service['url']??'')))continue; ?><li><a href="<?=h($service['url'])?>"><?=h($service['label']??$service['url'])?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
    <div class="store-product-page-actions"><a class="button button-gold" href="/shop/configure?id=<?=rawurlencode((string)$product['id'])?>">Настроить конструкцию и рассчитать стоимость ↗</a><a class="text-link" href="/window-constructor/">Открыть визуальный конструктор ↗</a><a class="text-link" href="/shop">Вернуться в каталог</a></div><p class="content-note">Визуальный конструктор помогает подготовить предварительный эскиз. Производственные размеры, комплектацию и итоговую стоимость подтверждает менеджер.</p>
  </div>
</section>
<script type="application/ld+json"><?=json_encode($productSchema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
<?php if($faq): $faqSchema=[];foreach($faq as $item){if(!is_array($item))continue;$q=trim((string)($item['title']??$item['question']??''));$a=trim((string)($item['value']??$item['answer']??''));if($q!==''&&$a!=='')$faqSchema[]=['@type'=>'Question','name'=>$q,'acceptedAnswer'=>['@type'=>'Answer','text'=>$a]];}if($faqSchema): ?><script type="application/ld+json"><?=json_encode(['@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>$faqSchema],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><?php endif; endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
