<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/blog.php';
require_once __DIR__ . '/../includes/content_stage_b.php';
require_admin();
$pdo = null; $setupError = '';
try {
    $pdo = db();
    $pdo->query('SELECT id,name,slug FROM blog_categories LIMIT 0');
    $pdo->query('SELECT category_id,description,meta_title,meta_description FROM blog_category_meta LIMIT 0');
    $pdo->query('SELECT id,title,slug,excerpt,content,cover_image,category_id,status,publish_at,seo_title,seo_description,updated_at FROM blog_posts LIMIT 0');
    $pdo->query('SELECT id,name,slug FROM blog_tags LIMIT 0');
    $pdo->query('SELECT post_id,tag_id FROM blog_post_tags LIMIT 0');
    $pdo->query('SELECT post_id,editorial_status,author_name,reviewer_expert_id,fact_checked_at,cover_alt,reading_time_minutes,sources_json,faq_json,related_product_ids_json,related_services_json FROM blog_post_editorial LIMIT 0');
    $pdo->query('SELECT id,display_name,role_title FROM content_experts LIMIT 0');
    $pdo->query('SELECT id,entity_type,entity_key,to_status FROM content_workflow_history LIMIT 0');
} catch (Throwable $e) { error_log('Blog setup check failed: ' . $e->getMessage()); $setupError = 'База контента ещё не подготовлена. Проверьте установку Stage B и таблиц редакционного процесса, затем обновите страницу.'; }
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/admin/blog', PHP_URL_PATH) ?: '/admin/blog');
$sub = trim(substr($path, strlen('/admin/blog')), '/');
$parts = $sub === '' ? [] : explode('/', $sub);
$section = $parts[0] ?? 'list';
$id = isset($parts[1]) && ctype_digit($parts[1]) ? (int)$parts[1] : 0;
$error = '';
$notice = '';

function blog_admin_redirect(string $to = '/admin/blog'): never { header('Location: ' . $to); exit; }
function blog_admin_safe_excerpt(string $value): string {
    $value = trim(strip_tags($value));
    return text_substr($value, 0, 500);
}
function blog_category_unique_slug(PDO $pdo, string $slug, ?int $excludeId = null): string {
    $base = blog_slugify($slug); $candidate = $base; $n = 2;
    while (true) {
        $sql = 'SELECT id FROM blog_categories WHERE slug=?' . ($excludeId ? ' AND id<>?' : '') . ' LIMIT 1';
        $st=$pdo->prepare($sql); $args=[$candidate]; if ($excludeId) $args[]=$excludeId; $st->execute($args);
        if (!$st->fetchColumn()) return $candidate;
        $suffix='-'.$n++; $candidate=substr($base,0,160-strlen($suffix)).$suffix;
    }
}

if (!$setupError && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { $error = 'Сессия формы устарела. Обновите страницу и повторите действие.'; }
    else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if (isset($_POST['preview'])) {
                $title = trim((string)($_POST['title'] ?? ''));
                if ($title === '' || text_length($title) > 255) throw new RuntimeException('Для предпросмотра укажите заголовок длиной не более 255 символов.');
                $rawContent = (string)($_POST['content'] ?? '');
                if (strlen($rawContent) > 2 * 1024 * 1024) throw new RuntimeException('Текст статьи слишком большой (лимит 2 МБ).');
                $content = blog_sanitise_html($rawContent);
                if (trim(strip_tags($content)) === '') throw new RuntimeException('Добавьте текст статьи перед предпросмотром.');
                $categoryId = (int)($_POST['category_id'] ?? 0);
                $categoryName = ''; $categorySlug = '';
                if ($categoryId > 0) {
                    $catSt = $pdo->prepare('SELECT name,slug FROM blog_categories WHERE id=? LIMIT 1');
                    $catSt->execute([$categoryId]); $cat = $catSt->fetch();
                    if (!$cat) throw new RuntimeException('Выбранная категория не найдена.');
                    $categoryName = (string)$cat['name']; $categorySlug = (string)$cat['slug'];
                }
                $postId = max(0, (int)($_POST['post_id'] ?? 0));
                $existing = $postId ? blog_get_post($pdo, $postId) : null;
                if ($postId && !$existing) throw new RuntimeException('Статья для предпросмотра не найдена.');
                if (!isset($_SESSION['blog_previews']) || !is_array($_SESSION['blog_previews'])) $_SESSION['blog_previews'] = [];
                foreach ($_SESSION['blog_previews'] as $oldKey => $oldPreview) {
                    if (!is_array($oldPreview) || (int)($oldPreview['expires'] ?? 0) < time()) unset($_SESSION['blog_previews'][$oldKey]);
                }
                $previewKey = bin2hex(random_bytes(24));
                $_SESSION['blog_previews'][$previewKey] = [
                    'expires' => time() + 900,
                    'title' => $title,
                    'excerpt' => blog_admin_safe_excerpt((string)($_POST['excerpt'] ?? '')),
                    'content' => $content,
                    'category_name' => $categoryName,
                    'category_slug' => $categorySlug,
                    'cover_image' => $existing['cover_image'] ?? null,
                    'preview_created' => blog_now(),
                ];
                if (count($_SESSION['blog_previews']) > 5) $_SESSION['blog_previews'] = array_slice($_SESSION['blog_previews'], -5, null, true);
                blog_admin_redirect('/admin/blog/preview?key=' . rawurlencode($previewKey));
            }
            if ($action === 'save_post') {
                $postId = max(0, (int)($_POST['post_id'] ?? 0));
                $title = trim((string)($_POST['title'] ?? ''));
                if ($title === '' || text_length($title) > 250) throw new RuntimeException('Укажите заголовок длиной не более 250 символов.');
                $slugInput = trim((string)($_POST['slug'] ?? '')) ?: $title;
                $slug = blog_unique_slug($pdo, $slugInput, $postId ?: null);
                $excerpt = blog_admin_safe_excerpt((string)($_POST['excerpt'] ?? ''));
                $rawContent = (string)($_POST['content'] ?? '');
                if (strlen($rawContent) > 2 * 1024 * 1024) throw new RuntimeException('Текст статьи слишком большой (лимит 2 МБ).');
                $content = blog_sanitise_html($rawContent);
                if (trim(strip_tags($content)) === '') throw new RuntimeException('Добавьте текст статьи.');
                $categoryId = (int)($_POST['category_id'] ?? 0);
                if ($categoryId <= 0) throw new RuntimeException('Выберите категорию статьи. В production категория обязательна.');
                $check=$pdo->prepare('SELECT id FROM blog_categories WHERE id=?'); $check->execute([$categoryId]);
                if (!$check->fetchColumn()) throw new RuntimeException('Выбранная категория не найдена.');

                $editorialStatus = (string)($_POST['editorial_status'] ?? 'draft');
                if (!in_array($editorialStatus, ['draft','in_review','approved','published','rejected'], true)) $editorialStatus='draft';
                $oldPost = $postId ? blog_get_post($pdo, $postId) : null;
                if ($postId && !$oldPost) throw new RuntimeException('Статья не найдена.');
                $oldEditorialSt=$pdo->prepare('SELECT * FROM blog_post_editorial WHERE post_id=?');
                $oldEditorialSt->execute([$postId]); $oldEditorial=$postId?($oldEditorialSt->fetch()?:null):null;
                $currentEditorialStatus=(string)($oldEditorial['editorial_status']??'');
                if (!stage_b_transition_allowed($currentEditorialStatus,$editorialStatus)) throw new RuntimeException('Недопустимый переход редакционного статуса. Используйте черновик → проверка → одобрение → публикация.');
                if (in_array($currentEditorialStatus,['approved','published'],true) && $editorialStatus===$currentEditorialStatus) throw new RuntimeException('Чтобы изменить одобренную или опубликованную статью, сначала верните её на повторную проверку.');

                $authorName=trim(strip_tags((string)($_POST['author_name']??'')));
                $reviewerId=max(0,(int)($_POST['reviewer_expert_id']??0));
                $factDateInput=trim((string)($_POST['fact_checked_at']??''));
                $factDate=null;
                if($factDateInput!==''){$factDt=DateTimeImmutable::createFromFormat('Y-m-d',$factDateInput);if(!$factDt||$factDt->format('Y-m-d')!==$factDateInput)throw new RuntimeException('Укажите корректную дату технической проверки.');$factDate=$factDt->format('Y-m-d');}
                if($reviewerId>0){$expertSt=$pdo->prepare('SELECT id FROM content_experts WHERE id=? AND is_active=1');$expertSt->execute([$reviewerId]);if(!$expertSt->fetchColumn())throw new RuntimeException('Выбранный эксперт не найден или неактивен.');}else{$reviewerId=null;}
                if(text_length($authorName)>160)throw new RuntimeException('Имя автора слишком длинное.');
                $coverAlt=trim(strip_tags((string)($_POST['cover_alt']??'')));
                $readingMinutes=max(0,min(240,(int)($_POST['reading_time_minutes']??0)));
                if(text_length($coverAlt)>250)throw new RuntimeException('ALT обложки не должен превышать 250 символов.');
                $sourceItems=[];
                foreach(stage_b_parse_pairs((string)($_POST['sources']??''),30,1000) as $pair){if(!stage_b_http_url($pair['value']))throw new RuntimeException('Каждый источник должен содержать корректную HTTP(S)-ссылку.');$sourceItems[]=['title'=>$pair['title'],'url'=>$pair['value']];}
                $faqItems=stage_b_parse_pairs((string)($_POST['faq']??''),30,2000);
                $relatedIds=stage_b_parse_lines((string)($_POST['related_product_ids']??''),50,100);
                foreach($relatedIds as $relatedId){$relatedSt=$pdo->prepare('SELECT id FROM price_items WHERE id=?');$relatedSt->execute([$relatedId]);if(!$relatedSt->fetchColumn())throw new RuntimeException('Связанный товар не найден в каталоге: '.$relatedId);}
                $serviceItems=[];
                foreach(stage_b_parse_pairs((string)($_POST['related_services']??''),20,255) as $pair){if(!stage_b_internal_url($pair['value']))throw new RuntimeException('Ссылки услуг должны быть внутренними путями сайта, начинающимися с /.');$serviceItems[]=['label'=>$pair['title'],'url'=>$pair['value']];}
                if($editorialStatus==='published'){
                    if($currentEditorialStatus!=='approved'||$reviewerId===null||$factDate===null||!$sourceItems)throw new RuntimeException('Для публикации требуется предварительное одобрение, эксперт-рецензент, дата проверки и минимум один источник.');
                    if($oldPost && !empty($oldPost['cover_image']) && $coverAlt==='')throw new RuntimeException('Заполните ALT обложки перед публикацией.');
                }
                $seoTitle = trim((string)($_POST['seo_title'] ?? ''));
                $seoDescription = trim((string)($_POST['seo_description'] ?? ''));
                $seoTitle = function_exists('mb_substr') ? mb_substr($seoTitle,0,250,'UTF-8') : substr($seoTitle,0,250);
                $seoDescription = function_exists('mb_substr') ? mb_substr($seoDescription,0,320,'UTF-8') : substr($seoDescription,0,320);
                $cover = $oldPost['cover_image'] ?? null;
                $newCover = blog_upload_cover($_FILES['cover'] ?? []);
                if ($newCover !== null) $cover = $newCover;
                try {
                    $pdo->beginTransaction();
                    $baseStatus=$editorialStatus==='published'?'published':'draft';
                    $publishAt=$baseStatus==='published'?blog_now():null;
                    if ($postId) {
                        $st = $pdo->prepare('UPDATE blog_posts SET title=?,slug=?,excerpt=?,content=?,cover_image=?,category_id=?,status=?,publish_at=?,seo_title=?,seo_description=? WHERE id=?');
                        $st->execute([$title,$slug,$excerpt,$content,$cover,$categoryId,$baseStatus,$publishAt,$seoTitle ?: null,$seoDescription ?: null,$postId]);
                    } else {
                        $st = $pdo->prepare('INSERT INTO blog_posts (title,slug,excerpt,content,cover_image,category_id,status,publish_at,seo_title,seo_description) VALUES (?,?,?,?,?,?,?,?,?,?)');
                        $st->execute([$title,$slug,$excerpt,$content,$cover,$categoryId,$baseStatus,$publishAt,$seoTitle ?: null,$seoDescription ?: null]);
                        $postId = (int)$pdo->lastInsertId();
                    }
                    blog_sync_tags($pdo, $postId, (string)($_POST['tags'] ?? ''));
                    $metaSt=$pdo->prepare('INSERT INTO blog_post_editorial (post_id,author_name,reviewer_expert_id,fact_checked_at,cover_alt,reading_time_minutes,editorial_status,sources_json,faq_json,related_product_ids_json,related_services_json,reviewed_at,published_at) VALUES (?,?,?,?,?,?,?,CAST(? AS JSON),CAST(? AS JSON),CAST(? AS JSON),CAST(? AS JSON),?,?) AS new ON DUPLICATE KEY UPDATE author_name=new.author_name,reviewer_expert_id=new.reviewer_expert_id,fact_checked_at=new.fact_checked_at,cover_alt=new.cover_alt,reading_time_minutes=new.reading_time_minutes,editorial_status=new.editorial_status,sources_json=new.sources_json,faq_json=new.faq_json,related_product_ids_json=new.related_product_ids_json,related_services_json=new.related_services_json,reviewed_at=new.reviewed_at,published_at=new.published_at');
                    $metaSt->execute([$postId,$authorName?:null,$reviewerId,$factDate,$coverAlt?:null,$readingMinutes?:null,$editorialStatus,json_encode($sourceItems,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($faqItems,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($relatedIds,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($serviceItems,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),in_array($editorialStatus,['approved','published'],true)?date('Y-m-d H:i:s'):null,$editorialStatus==='published'?date('Y-m-d H:i:s'):null]);
                    if($currentEditorialStatus!==$editorialStatus)stage_b_workflow_event($pdo,'blog_post',(string)$postId,$currentEditorialStatus!==''?$currentEditorialStatus:null,$editorialStatus,'Редакционный статус статьи');
                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    if ($newCover) blog_delete_cover($newCover);
                    throw $e;
                }
                if ($newCover && !empty($oldPost['cover_image'])) blog_delete_cover((string)$oldPost['cover_image']);
                blog_admin_redirect('/admin/blog/edit/' . $postId . '?saved=1');
            }
            if ($action === 'delete_post') {
                $postId=(int)($_POST['post_id']??0); $post=blog_get_post($pdo,$postId);
                if (!$post) throw new RuntimeException('Статья не найдена.');
                $currentSt=$pdo->prepare('SELECT editorial_status FROM blog_post_editorial WHERE post_id=?');$currentSt->execute([$postId]);$from=(string)($currentSt->fetchColumn()?:'draft');
                $pdo->prepare("UPDATE blog_posts SET status='draft',publish_at=NULL WHERE id=?")->execute([$postId]);
                $pdo->prepare("UPDATE blog_post_editorial SET editorial_status='draft',published_at=NULL WHERE post_id=?")->execute([$postId]);
                stage_b_workflow_event($pdo,'blog_post',(string)$postId,$from,'draft','Снято с публикации без удаления');
                blog_admin_redirect('/admin/blog?unpublished=1');
            }
            if ($action === 'save_category') {
                $categoryId=max(0,(int)($_POST['category_id']??0));
                $name=trim((string)($_POST['name']??''));
                if ($name==='' || text_length($name)>120) throw new RuntimeException('Введите название категории (до 120 символов).');
                $slug=blog_category_unique_slug($pdo, (string)($_POST['slug']??'') ?: $name, $categoryId ?: null);
                $nameCheck=$pdo->prepare('SELECT id FROM blog_categories WHERE name=? AND id<>? LIMIT 1'); $nameCheck->execute([$name,$categoryId]);
                if($nameCheck->fetchColumn()) throw new RuntimeException('Категория с таким названием уже существует.');
                $description=trim((string)($_POST['description']??''));
                $metaTitle=trim((string)($_POST['meta_title']??'')); $metaDescription=trim((string)($_POST['meta_description']??''));
                $st=$pdo->prepare('SELECT id FROM blog_categories WHERE id=?');
                if ($categoryId) { $st->execute([$categoryId]); if(!$st->fetchColumn()) throw new RuntimeException('Категория не найдена.'); $pdo->prepare('UPDATE blog_categories SET name=?,slug=? WHERE id=?')->execute([$name,$slug,$categoryId]); }
                else { $pdo->prepare('INSERT INTO blog_categories (name,slug) VALUES (?,?)')->execute([$name,$slug]); $categoryId=(int)$pdo->lastInsertId(); }
                $pdo->prepare('INSERT INTO blog_category_meta (category_id,description,meta_title,meta_description) VALUES (?,?,?,?) AS new ON DUPLICATE KEY UPDATE description=new.description,meta_title=new.meta_title,meta_description=new.meta_description')->execute([$categoryId,$description ?: null,$metaTitle ?: null,$metaDescription ?: null]);
                blog_admin_redirect('/admin/blog/categories?saved=1');
            }
            if ($action === 'delete_category') {
                throw new RuntimeException('Удаление категорий отключено для сохранения связей статей. Измените название или slug категории.');
            }
            if ($action === 'save_tag') {
                $tagId=max(0,(int)($_POST['tag_id']??0));
                $name=trim(strip_tags((string)($_POST['name']??'')));
                if ($name==='' || text_length($name)>80) throw new RuntimeException('Введите название тега (до 80 символов).');
                // blog_tags.slug — VARCHAR(100): длинные названия обрезаются.
                $slug=substr(blog_slugify($name),0,100); $check=$pdo->prepare('SELECT id FROM blog_tags WHERE slug=?' . ($tagId?' AND id<>?':'')); $args=[$slug]; if($tagId)$args[]=$tagId; $check->execute($args);
                if($check->fetchColumn()) throw new RuntimeException('Тег с таким названием уже существует.');
                if($tagId){$exists=$pdo->prepare('SELECT id FROM blog_tags WHERE id=?');$exists->execute([$tagId]);if(!$exists->fetchColumn())throw new RuntimeException('Тег не найден.');$pdo->prepare('UPDATE blog_tags SET name=?,slug=? WHERE id=?')->execute([$name,$slug,$tagId]);}
                else $pdo->prepare('INSERT INTO blog_tags (name,slug) VALUES (?,?)')->execute([$name,$slug]);
                blog_admin_redirect('/admin/blog/tags?saved=1');
            }
            if ($action === 'delete_tag') {
                $tagId=(int)($_POST['tag_id']??0); $pdo->prepare('DELETE FROM blog_tags WHERE id=?')->execute([$tagId]); blog_admin_redirect('/admin/blog/tags?deleted=1');
            }
            if ($action !== '') throw new RuntimeException('Неизвестное действие.');
        } catch (Throwable $e) {
            error_log('Blog admin action error: ' . $e->getMessage());
            $error = $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось сохранить изменения. Проверьте данные и попробуйте ещё раз.';
        }
    }
}

$pageTitle = 'Блог — панель управления | ОкнаВезде';
$pageDescription = 'Управление публикациями блога.';
$robots = 'noindex, nofollow';
require __DIR__ . '/../includes/header.php';
?>
<section class="section blog-admin-section"><div class="shell blog-admin-shell">
    <div class="blog-admin-heading"><div><span class="eyebrow">ПАНЕЛЬ УПРАВЛЕНИЯ / КОНТЕНТ</span><h1 class="inner-title">Блог</h1><p class="section-intro">Создавайте статьи, управляйте публикациями и SEO-метаданными.</p></div><a class="button button-gold" href="/admin/blog/new">Новая статья <span>↗</span></a></div>
    <nav class="blog-admin-nav"><a class="<?=in_array($section,['list','new','edit'],true)?'is-active':''?>" href="/admin/blog">Статьи</a><a class="<?=$section==='categories'?'is-active':''?>" href="/admin/blog/categories">Категории</a><a class="<?=$section==='tags'?'is-active':''?>" href="/admin/blog/tags">Теги</a><a href="/admin/experts">Авторы и эксперты</a><a href="/admin/leads">Заявки</a><a href="/admin/logout">Выйти</a></nav>
    <?php if ($setupError): ?><div class="blog-admin-alert" role="alert"><?=h($setupError)?></div><?php elseif ($error): ?><div class="blog-admin-alert" role="alert"><?=h($error)?></div><?php elseif (isset($_GET['saved'])): ?><div class="blog-admin-success" role="status">Изменения сохранены.</div><?php elseif (isset($_GET['deleted'])): ?><div class="blog-admin-success" role="status">Запись удалена.</div><?php endif; ?>
<?php if (!$setupError && $section==='preview'):
    $previewKey = (string)($_GET['key'] ?? '');
    $previewData = preg_match('/^[a-f0-9]{48}$/', $previewKey) ? ($_SESSION['blog_previews'][$previewKey] ?? null) : null;
    if (!is_array($previewData) || (int)($previewData['expires'] ?? 0) < time()):
        http_response_code(404);
?>
    <div class="blog-empty"><h2>Предпросмотр недоступен</h2><p>Ссылка действует 15 минут и доступна только в вашей авторизованной сессии. Вернитесь в редактор и сформируйте предпросмотр ещё раз.</p><p><a class="button button-gold" href="/admin/blog">К списку статей</a></p></div>
<?php else: ?>
    <div class="blog-admin-subhead"><div><h2>Предпросмотр статьи</h2><p>Это временная версия. Изменения не записаны в базу данных.</p></div><a class="text-link" href="/admin/blog">Вернуться в редактор</a></div>
    <article class="blog-preview-article">
        <div class="blog-breadcrumb"><a href="/">Главная</a><span>/</span><a href="/blog">Блог</a><?php if (!empty($previewData['category_name'])): ?><span>/</span><span><?=h($previewData['category_name'])?></span><?php endif; ?></div>
        <div class="blog-article-meta"><span class="blog-category-chip">ПРЕДПРОСМОТР</span><time><?=h(blog_format_date((string)$previewData['preview_created']))?></time></div>
        <h1 class="blog-article-title"><?=h($previewData['title'])?></h1>
        <?php if (!empty($previewData['excerpt'])): ?><p class="blog-article-excerpt"><?=h($previewData['excerpt'])?></p><?php endif; ?>
        <?php if (!empty($previewData['cover_image'])): ?><img class="blog-article-cover" src="<?=h($previewData['cover_image'])?>" alt="<?=h($previewData['title'])?>"><?php endif; ?>
        <div class="blog-reading"><div class="blog-content"><?=blog_sanitise_html((string)$previewData['content'])?></div></div>
    </article>
<?php endif; ?>
<?php elseif (!$setupError && in_array($section,['new','edit'],true)):
    $post = $section==='edit' ? blog_get_post($pdo,$id) : null;
    if ($section==='edit' && !$post): http_response_code(404); ?>
        <div class="blog-empty"><h2>Статья не найдена</h2><p><a href="/admin/blog">Вернуться к списку</a></p></div>
    <?php else:
        $selectedTags=$post ? blog_post_tags($pdo,(int)$post['id']) : [];
        $tagText=implode(', ',array_column($selectedTags,'name'));
        $contentValue=$post ? blog_sanitise_html((string)$post['content']) : '<p></p>';
        $editorialMeta=['author_name'=>'','reviewer_expert_id'=>null,'fact_checked_at'=>'','cover_alt'=>'','reading_time_minutes'=>'','editorial_status'=>'draft','sources_json'=>'[]','faq_json'=>'[]','related_product_ids_json'=>'[]','related_services_json'=>'[]'];
        if($post){$metaFind=$pdo->prepare('SELECT * FROM blog_post_editorial WHERE post_id=?');$metaFind->execute([(int)$post['id']]);$editorialMeta=array_merge($editorialMeta,$metaFind->fetch()?:[]);}
        $currentStatus=(string)($editorialMeta['editorial_status']??'draft');
        $experts=$pdo->query('SELECT id,display_name,role_title FROM content_experts WHERE is_active=1 ORDER BY display_name')->fetchAll();
    ?>
    <div class="blog-admin-subhead"><div><h2><?=$post?'Редактирование статьи':'Новая статья'?></h2><p>Заполните содержание, выберите категорию и статус публикации.</p></div><?php if($post && $currentStatus!=='draft' && !empty($post['publish_at']) && $post['publish_at']<=blog_now()): ?><a class="text-link" target="_blank" rel="noopener" href="<?=h(blog_url($post['slug']))?>">Открыть на сайте ↗</a><?php endif; ?></div>
    <form class="blog-admin-form" method="post" enctype="multipart/form-data" action="/admin/blog/<?=$post?'edit/'.(int)$post['id']:'new'?>">
        <input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save_post"><input type="hidden" name="post_id" value="<?=h($post['id']??0)?>">
        <div class="blog-admin-form-grid"><div class="blog-admin-main-fields">
            <label>Заголовок статьи<input type="text" name="title" maxlength="250" required value="<?=h($post['title']??'')?>" placeholder="Например, как выбрать стеклопакет"></label>
            <label>ЧПУ-адрес (slug)<input type="text" name="slug" maxlength="190" value="<?=h($post['slug']??'')?>" placeholder="kak-vybrat-steklopaket"><small>Можно оставить пустым: адрес будет сформирован из заголовка.</small></label>
            <label>Краткое описание<textarea name="excerpt" rows="3" maxlength="500" placeholder="Короткий анонс для карточки статьи"><?=h($post['excerpt']??'')?></textarea></label>
            <label>Текст статьи</label>
            <div class="blog-editor-toolbar"><button type="button" data-cmd="bold"><b>Ж</b></button><button type="button" data-cmd="italic"><i>К</i></button><button type="button" data-block="h2">H2</button><button type="button" data-block="h3">H3</button><button type="button" data-cmd="insertUnorderedList">Список</button><button type="button" data-cmd="insertOrderedList">Нумерация</button><button type="button" data-cmd="createLink">Ссылка</button></div>
            <div class="blog-editor" contenteditable="true" data-blog-editor><?= $contentValue ?></div><textarea class="blog-editor-source" id="blog-content-source" name="content" aria-label="HTML статьи"><?=h($contentValue)?></textarea><small class="blog-editor-help">Форматирование сохраняется при сохранении. Разрешены заголовки H2–H3, абзацы, списки, выделение и ссылки.</small>
        </div><aside class="blog-admin-side-fields">
            <label>Редакционный статус<select name="editorial_status"><?php foreach(['draft'=>'Черновик','in_review'=>'На проверке','approved'=>'Одобрено','published'=>'Опубликовано','rejected'=>'Отклонено'] as $k=>$label): ?><option value="<?=h($k)?>" <?=$currentStatus===$k?'selected':''?>><?=h($label)?></option><?php endforeach; ?></select><small>Сервер не позволит пропустить этапы. Публикация возможна только после одобрения.</small></label>
            <label>Категория<select name="category_id" required><option value="">Выберите категорию</option><?php foreach(blog_categories($pdo) as $cat): ?><option value="<?=h($cat['id'])?>" <?=((int)($post['category_id']??0)===(int)$cat['id'])?'selected':''?>><?=h($cat['name'])?></option><?php endforeach; ?></select></label>
            <label>Теги<input type="text" name="tags" value="<?=h($tagText)?>" placeholder="профиль, стеклопакет, советы"><small>Несколько тегов разделяйте запятыми. Новые теги создаются автоматически.</small></label>
            <label>Обложка статьи<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG или WebP, не более 5 МБ.</small></label>
            <?php if (!empty($post['cover_image'])): ?><img class="blog-admin-cover-preview" src="<?=h($post['cover_image'])?>" alt="Текущая обложка"><p class="blog-admin-muted">Текущая обложка. Новая заменит её.</p><?php endif; ?>
            <label>Автор (если подтверждён)<input type="text" name="author_name" maxlength="160" value="<?=h($editorialMeta['author_name']??'')?>"></label>
            <label>Эксперт-рецензент<select name="reviewer_expert_id"><option value="0">Не указан</option><?php foreach($experts as $expert): ?><option value="<?= (int)$expert['id'] ?>" <?=((int)($editorialMeta['reviewer_expert_id']??0)===(int)$expert['id'])?'selected':''?>><?=h($expert['display_name'].' — '.($expert['role_title']??''))?></option><?php endforeach; ?></select><small>Список управляется в разделе «Авторы и эксперты».</small></label>
            <label>Дата технической проверки<input type="date" name="fact_checked_at" value="<?=h($editorialMeta['fact_checked_at']??'')?>"></label>
            <label>ALT обложки<input type="text" name="cover_alt" maxlength="250" value="<?=h($editorialMeta['cover_alt']??'')?>"></label>
            <label>Время чтения, минут (0 — автоматически)<input type="number" name="reading_time_minutes" min="0" max="240" value="<?=h($editorialMeta['reading_time_minutes']??'')?>"></label>
            <?php $sourceText='';foreach(stage_b_json_array($editorialMeta['sources_json']??'[]') as $x)if(is_array($x))$sourceText.=trim((string)($x['title']??'')).' | '.trim((string)($x['url']??''))."\n"; ?>
            <label class="full-field">Источники (одна строка: название | HTTP(S)-ссылка)<textarea name="sources" rows="4"><?=h(trim($sourceText))?></textarea></label>
            <label class="full-field">FAQ (одна строка: вопрос | ответ)<textarea name="faq" rows="4"><?=h(stage_b_pairs_to_text(stage_b_json_array($editorialMeta['faq_json']??'[]')))?></textarea></label>
            <label class="full-field">Связанные товары — ID из каталога, по одному на строку<textarea name="related_product_ids" rows="2"><?=h(implode("\n",stage_b_json_array($editorialMeta['related_product_ids_json']??'[]')))?></textarea></label>
            <?php $serviceText='';foreach(stage_b_json_array($editorialMeta['related_services_json']??'[]') as $x)if(is_array($x))$serviceText.=trim((string)($x['label']??'')).' | '.trim((string)($x['url']??''))."\n"; ?>
            <label class="full-field">Связанные услуги (подпись | внутренний URL)<textarea name="related_services" rows="2"><?=h(trim($serviceText))?></textarea></label>
            <label>SEO Title<input type="text" name="seo_title" maxlength="250" value="<?=h($post['seo_title']??'')?>" placeholder="Пусто — использовать заголовок статьи"></label>
            <label>SEO Description<textarea name="seo_description" rows="4" maxlength="320" placeholder="Описание для поисковых систем"><?=h($post['seo_description']??'')?></textarea></label>
            <div class="blog-editor-actions"><button class="button button-gold blog-save-button" type="submit">Сохранить статью</button><button class="button button-quiet blog-preview-button" type="submit" name="preview" value="1" formaction="/admin/blog/preview" formtarget="_blank">Предпросмотр ↗</button></div><small class="blog-admin-muted">Предпросмотр не сохраняет изменения. Новая обложка появится после сохранения статьи.</small>
            <?php if ($post): ?><button class="button button-quiet blog-delete-button" type="submit" form="delete-post-form">Снять с публикации</button><?php endif; ?>
        </aside></div>
    </form>
    <?php if($post): ?><form id="delete-post-form" method="post" action="/admin/blog" onsubmit="return confirm('Снять статью с публикации? Данные останутся в CMS.')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete_post"><input type="hidden" name="post_id" value="<?=h($post['id'])?>"></form><?php endif; ?>
    <?php endif; ?>
<?php elseif (!$setupError && $section==='categories'):
    $editCategory = null; $editCatId=(int)($_GET['edit']??0); if($editCatId){$st=$pdo->prepare('SELECT c.*,m.description,m.meta_title,m.meta_description FROM blog_categories c LEFT JOIN blog_category_meta m ON m.category_id=c.id WHERE c.id=?');$st->execute([$editCatId]);$editCategory=$st->fetch()?:null;}
    $cats=blog_categories($pdo);
?>
    <div class="blog-admin-subhead"><div><h2>Категории</h2><p>Категории используются для группировки публикаций и SEO-страниц.</p></div></div>
    <div class="blog-admin-columns"><form class="blog-admin-form blog-admin-compact-form" method="post" action="/admin/blog/categories"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save_category"><input type="hidden" name="category_id" value="<?=h($editCategory['id']??0)?>"><h3><?=$editCategory?'Изменить категорию':'Добавить категорию'?></h3><label>Название<input name="name" required maxlength="120" value="<?=h($editCategory['name']??'')?>"></label><label>Slug<input name="slug" maxlength="160" value="<?=h($editCategory['slug']??'')?>" placeholder="создаётся из названия"></label><label>Описание<textarea name="description" rows="3"><?=h($editCategory['description']??'')?></textarea></label><label>SEO Title<input name="meta_title" maxlength="255" value="<?=h($editCategory['meta_title']??'')?>"></label><label>SEO Description<textarea name="meta_description" rows="3" maxlength="320"><?=h($editCategory['meta_description']??'')?></textarea></label><button class="button button-gold" type="submit">Сохранить категорию</button><?php if($editCategory): ?><a class="text-link" href="/admin/blog/categories">Отмена</a><?php endif; ?></form>
    <div class="blog-admin-table-wrap"><table class="blog-admin-table"><thead><tr><th>Категория</th><th>Slug</th><th>Статей</th><th>Действия</th></tr></thead><tbody><?php foreach($cats as $cat): $countSt=$pdo->prepare('SELECT COUNT(*) FROM blog_posts WHERE category_id=?');$countSt->execute([$cat['id']]); ?><tr><td><?=h($cat['name'])?></td><td><?=h($cat['slug'])?></td><td><?=h($countSt->fetchColumn())?></td><td><a href="/admin/blog/categories?edit=<?=h($cat['id'])?>">Изменить</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php elseif (!$setupError && $section==='tags'):
    $tags=$pdo->query('SELECT t.id,t.name,t.slug,COUNT(pt.post_id) AS posts_count FROM blog_tags t LEFT JOIN blog_post_tags pt ON pt.tag_id=t.id GROUP BY t.id ORDER BY t.name')->fetchAll();
    $editTag=null; $editTagId=(int)($_GET['edit']??0); if($editTagId){$tagSt=$pdo->prepare('SELECT * FROM blog_tags WHERE id=?');$tagSt->execute([$editTagId]);$editTag=$tagSt->fetch()?:null;}
?>
    <div class="blog-admin-subhead"><div><h2>Теги</h2><p>Теги можно добавлять здесь или автоматически при редактировании статьи.</p></div></div>
    <form class="blog-admin-form blog-admin-tag-form" method="post" action="/admin/blog/tags"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save_tag"><input type="hidden" name="tag_id" value="<?=h($editTag['id']??0)?>"><label><?=$editTag?'Название тега':'Новый тег'?><input name="name" maxlength="80" required value="<?=h($editTag['name']??'')?>" placeholder="Например, стеклопакет"></label><button class="button button-gold" type="submit"><?=$editTag?'Сохранить тег':'Добавить тег'?></button><?php if($editTag): ?><a class="text-link" href="/admin/blog/tags">Отмена</a><?php endif; ?></form>
    <div class="blog-admin-table-wrap"><table class="blog-admin-table"><thead><tr><th>Тег</th><th>Slug</th><th>Статей</th><th>Действия</th></tr></thead><tbody><?php foreach($tags as $tag): ?><tr><td><?=h($tag['name'])?></td><td><?=h($tag['slug'])?></td><td><?=h($tag['posts_count'])?></td><td><a href="/admin/blog/tags?edit=<?=h($tag['id'])?>">Изменить</a><form method="post" action="/admin/blog/tags" onsubmit="return confirm('Удалить тег?')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete_tag"><input type="hidden" name="tag_id" value="<?=h($tag['id'])?>"><button type="submit" class="blog-inline-delete">Удалить</button></form></td></tr><?php endforeach; ?></tbody></table></div>
<?php elseif (!$setupError && $section==='list'):
    $filter=(string)($_GET['status']??'all'); $allowedFilters=['all','draft','in_review','approved','published','rejected']; if(!in_array($filter,$allowedFilters,true))$filter='all';
    $sql="SELECT p.id,p.title,p.slug,p.status,p.publish_at,p.updated_at,c.name AS category_name,COALESCE(e.editorial_status,'draft') AS visible_status FROM blog_posts p LEFT JOIN blog_categories c ON c.id=p.category_id LEFT JOIN blog_post_editorial e ON e.post_id=p.id";
    if($filter!=='all')$sql.=' HAVING visible_status=?'; $sql.=' ORDER BY p.updated_at DESC,p.id DESC';
    $st=$pdo->prepare($sql); $filter==='all'?$st->execute():$st->execute([$filter]); $posts=$st->fetchAll();
?>
    <div class="blog-admin-subhead"><div><h2>Все статьи</h2><p>Черновики, опубликованные и запланированные материалы.</p></div><div class="blog-admin-filter"><a class="<?=$filter==='all'?'is-active':''?>" href="/admin/blog">Все</a><a class="<?=$filter==='published'?'is-active':''?>" href="?status=published">Опубликованные</a><a class="<?=$filter==='in_review'?'is-active':''?>" href="?status=in_review">На проверке</a><a class="<?=$filter==='approved'?'is-active':''?>" href="?status=approved">Одобрены</a><a class="<?=$filter==='draft'?'is-active':''?>" href="?status=draft">Черновики</a></div></div>
    <?php if(!$posts): ?><div class="blog-empty"><h2>Статей пока нет</h2><p>Создайте первую публикацию.</p><a class="button button-gold" href="/admin/blog/new">Новая статья</a></div><?php else: ?><div class="blog-admin-table-wrap"><table class="blog-admin-table"><thead><tr><th>Статья</th><th>Категория</th><th>Статус</th><th>Дата публикации</th><th>Изменена</th><th></th></tr></thead><tbody><?php foreach($posts as $item): $s=$item['visible_status']; $statusText=['draft'=>'Черновик','in_review'=>'На проверке','approved'=>'Одобрена','published'=>'Опубликована','rejected'=>'Отклонена'][$s]??$s; ?><tr><td><strong><?=h($item['title'])?></strong><small>/blog/<?=h($item['slug'])?></small></td><td><?=h($item['category_name']??'—')?></td><td><span class="blog-status blog-status-<?=h($s)?>"><?=h($statusText)?></span></td><td><?=h($item['publish_at']?blog_format_date($item['publish_at']):'—')?></td><td><?=h(blog_format_date($item['updated_at']))?></td><td><a class="blog-row-edit" href="/admin/blog/edit/<?=h($item['id'])?>">Открыть →</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php elseif (!$setupError): http_response_code(404); ?><div class="blog-empty"><h2>Раздел не найден</h2><p><a href="/admin/blog">Вернуться к статьям</a></p></div><?php endif; ?>
</div></section>
<script src="/assets/blog-admin.js" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
