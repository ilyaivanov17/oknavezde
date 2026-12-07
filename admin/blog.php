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
                    'cover_alt' => trim(strip_tags((string)($_POST['cover_alt'] ?? ''))),
                    'sources' => stage_b_parse_pairs((string)($_POST['sources'] ?? ''), 30, 1000),
                    'faq' => stage_b_parse_pairs((string)($_POST['faq'] ?? ''), 30, 2000),
                    'preview_created' => blog_now(),
                ];
                if (count($_SESSION['blog_previews']) > 5) $_SESSION['blog_previews'] = array_slice($_SESSION['blog_previews'], -5, null, true);
                blog_admin_redirect('/admin/blog/preview?key=' . rawurlencode($previewKey));
            }
            if ($action === 'transition_post') {
                $postId = max(0, (int)($_POST['post_id'] ?? 0));
                $targetStatus = (string)($_POST['target_status'] ?? '');
                $workflowNote = text_substr(trim(strip_tags((string)($_POST['workflow_note'] ?? ''))), 0, 500);
                if ($postId <= 0) throw new RuntimeException('Статья не найдена.');
                if (!in_array($targetStatus, ['draft','in_review','approved','published','rejected'], true)) {
                    throw new RuntimeException('Неизвестный редакционный переход.');
                }

                $pdo->beginTransaction();
                try {
                    $postSt = $pdo->prepare('SELECT * FROM blog_posts WHERE id=? FOR UPDATE');
                    $postSt->execute([$postId]);
                    $workflowPost = $postSt->fetch();
                    if (!$workflowPost) throw new RuntimeException('Статья не найдена.');

                    $categorySt = $pdo->prepare('SELECT id FROM blog_categories WHERE id=? LIMIT 1');
                    $categorySt->execute([(int)($workflowPost['category_id'] ?? 0)]);
                    if (!$categorySt->fetchColumn()) throw new RuntimeException('Перед сменой редакционного статуса выберите существующую категорию статьи.');

                    $metaSt = $pdo->prepare('SELECT * FROM blog_post_editorial WHERE post_id=? FOR UPDATE');
                    $metaSt->execute([$postId]);
                    $workflowMeta = $metaSt->fetch() ?: null;
                    $fromStatus = (string)($workflowMeta['editorial_status'] ?? '');
                    if (!stage_b_transition_allowed($fromStatus, $targetStatus)) {
                        throw new RuntimeException('Этот переход сейчас недоступен. Обновите страницу и проверьте текущий статус статьи.');
                    }

                    if ($targetStatus === 'in_review') {
                        $reviewErrors = stage_b_blog_review_errors($workflowPost);
                        if ($reviewErrors) throw new RuntimeException('Нельзя отправить статью на проверку. Заполните: ' . implode(', ', $reviewErrors) . '.');
                    }

                    if (in_array($targetStatus, ['approved','published'], true)) {
                        $publicationErrors = stage_b_blog_publication_errors($workflowPost, $workflowMeta ?? []);
                        if ($publicationErrors) throw new RuntimeException('Статья пока не готова к одобрению или публикации. Заполните: ' . implode(', ', $publicationErrors) . '.');

                        $reviewerId = (int)($workflowMeta['reviewer_expert_id'] ?? 0);
                        $expertSt = $pdo->prepare('SELECT id FROM content_experts WHERE id=? AND is_active=1');
                        $expertSt->execute([$reviewerId]);
                        if (!$expertSt->fetchColumn()) throw new RuntimeException('Выберите действующего эксперта-рецензента в редакторе статьи или разделе «Авторы и эксперты».');
                    }

                    if ($targetStatus === 'rejected' && $workflowNote === '') {
                        throw new RuntimeException('Укажите причину отклонения статьи.');
                    }

                    $confirmationErrors = stage_b_transition_confirmation_errors($fromStatus, $targetStatus, $_POST);
                    if ($confirmationErrors) {
                        $message = in_array('confirm_publish', $confirmationErrors, true)
                            ? 'Подтвердите публикацию статьи отдельным флажком в форме.'
                            : 'Подтвердите снятие статьи с публикации отдельным флажком в форме.';
                        throw new RuntimeException($message);
                    }

                    $now = blog_now();
                    $isPublished = $targetStatus === 'published';
                    $reviewedAt = $targetStatus === 'approved'
                        ? $now
                        : ($isPublished ? (($workflowMeta['reviewed_at'] ?? null) ?: $now) : null);
                    $publishedAt = $isPublished ? $now : null;

                    $postUpdate = $pdo->prepare('UPDATE blog_posts SET status=?,publish_at=? WHERE id=?');
                    $postUpdate->execute([$isPublished ? 'published' : 'draft', $isPublished ? $now : null, $postId]);

                    if ($workflowMeta) {
                        $metaUpdate = $pdo->prepare('UPDATE blog_post_editorial SET editorial_status=?,reviewed_at=?,published_at=? WHERE post_id=?');
                        $metaUpdate->execute([$targetStatus, $reviewedAt, $publishedAt, $postId]);
                    } else {
                        $metaInsert = $pdo->prepare("INSERT INTO blog_post_editorial (post_id,editorial_status,reviewed_at,published_at) VALUES (?,?,?,?)");
                        $metaInsert->execute([$postId, $targetStatus, $reviewedAt, $publishedAt]);
                    }

                    $defaultNotes = [
                        'draft' => 'Возвращено в черновик',
                        'in_review' => 'Отправлено на редакционную проверку',
                        'approved' => 'Одобрено редактором',
                        'published' => 'Опубликовано администратором',
                        'rejected' => 'Отклонено редактором',
                    ];
                    stage_b_workflow_event(
                        $pdo,
                        'blog_post',
                        (string)$postId,
                        $fromStatus !== '' ? $fromStatus : null,
                        $targetStatus,
                        $workflowNote !== '' ? $workflowNote : $defaultNotes[$targetStatus]
                    );
                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    throw $e;
                }

                blog_admin_redirect('/admin/blog/edit/' . $postId . '?transition=' . rawurlencode($targetStatus));
            }

            if ($action === 'save_post') {
                $postId = max(0, (int)($_POST['post_id'] ?? 0));
                $oldPost = $postId ? blog_get_post($pdo, $postId) : null;
                if ($postId && !$oldPost) throw new RuntimeException('Статья не найдена.');

                $oldEditorial = null;
                if ($postId) {
                    $oldEditorialSt = $pdo->prepare('SELECT * FROM blog_post_editorial WHERE post_id=?');
                    $oldEditorialSt->execute([$postId]);
                    $oldEditorial = $oldEditorialSt->fetch() ?: null;
                }
                $currentEditorialStatus = (string)($oldEditorial['editorial_status'] ?? 'draft');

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
                if ($categoryId <= 0) throw new RuntimeException('Выберите категорию статьи.');
                $categorySt = $pdo->prepare('SELECT id FROM blog_categories WHERE id=?');
                $categorySt->execute([$categoryId]);
                if (!$categorySt->fetchColumn()) throw new RuntimeException('Выбранная категория не найдена.');

                $authorName = trim(strip_tags((string)($_POST['author_name'] ?? '')));
                $reviewerId = max(0, (int)($_POST['reviewer_expert_id'] ?? 0));
                $factDateInput = trim((string)($_POST['fact_checked_at'] ?? ''));
                $factDate = null;
                if ($factDateInput !== '') {
                    $factDt = DateTimeImmutable::createFromFormat('!Y-m-d', $factDateInput, new DateTimeZone('Europe/Moscow'));
                    if (!$factDt || $factDt->format('Y-m-d') !== $factDateInput || $factDt > new DateTimeImmutable('today', new DateTimeZone('Europe/Moscow'))) throw new RuntimeException('Укажите корректную дату технической проверки не позднее сегодняшнего дня.');
                    $factDate = $factDt->format('Y-m-d');
                }
                if ($reviewerId > 0) {
                    $expertSt = $pdo->prepare('SELECT id FROM content_experts WHERE id=? AND is_active=1');
                    $expertSt->execute([$reviewerId]);
                    if (!$expertSt->fetchColumn()) throw new RuntimeException('Выбранный эксперт не найден или неактивен.');
                } else {
                    $reviewerId = null;
                }
                if (text_length($authorName) > 160) throw new RuntimeException('Имя автора слишком длинное.');

                $coverAlt = trim(strip_tags((string)($_POST['cover_alt'] ?? '')));
                $readingMinutes = max(0, min(240, (int)($_POST['reading_time_minutes'] ?? 0)));
                if (text_length($coverAlt) > 250) throw new RuntimeException('ALT обложки не должен превышать 250 символов.');

                $sourceItems = [];
                foreach (stage_b_parse_pairs((string)($_POST['sources'] ?? ''), 30, 1000) as $pair) {
                    if (!stage_b_http_url($pair['value'])) throw new RuntimeException('Каждый источник должен содержать корректную HTTP(S)-ссылку.');
                    $sourceItems[] = ['title'=>$pair['title'], 'url'=>$pair['value']];
                }
                $faqItems = stage_b_parse_pairs((string)($_POST['faq'] ?? ''), 30, 2000);
                $relatedIds = stage_b_parse_lines((string)($_POST['related_product_ids'] ?? ''), 50, 100);
                foreach ($relatedIds as $relatedId) {
                    $relatedSt = $pdo->prepare('SELECT id FROM price_items WHERE id=?');
                    $relatedSt->execute([$relatedId]);
                    if (!$relatedSt->fetchColumn()) throw new RuntimeException('Связанный товар не найден в каталоге: ' . $relatedId);
                }
                $serviceItems = [];
                foreach (stage_b_parse_pairs((string)($_POST['related_services'] ?? ''), 20, 255) as $pair) {
                    if (!stage_b_internal_url($pair['value'])) throw new RuntimeException('Ссылки услуг должны быть внутренними путями сайта, начинающимися с /.');
                    $serviceItems[] = ['label'=>$pair['title'], 'url'=>$pair['value']];
                }

                $seoTitle = trim((string)($_POST['seo_title'] ?? ''));
                $seoDescription = trim((string)($_POST['seo_description'] ?? ''));
                $seoTitle = function_exists('mb_substr') ? mb_substr($seoTitle, 0, 250, 'UTF-8') : substr($seoTitle, 0, 250);
                $seoDescription = function_exists('mb_substr') ? mb_substr($seoDescription, 0, 320, 'UTF-8') : substr($seoDescription, 0, 320);

                $cover = $oldPost['cover_image'] ?? null;
                $newCover = blog_upload_cover($_FILES['cover'] ?? []);
                if ($newCover !== null) $cover = $newCover;

                $oldSources = [];
                foreach (stage_b_json_array($oldEditorial['sources_json'] ?? '[]') as $oldSource) {
                    if (!is_array($oldSource)) continue;
                    $sourceTitle = trim((string)($oldSource['title'] ?? ''));
                    $sourceUrl = trim((string)($oldSource['url'] ?? $oldSource['value'] ?? ''));
                    if ($sourceTitle !== '' && $sourceUrl !== '') $oldSources[] = ['title'=>$sourceTitle, 'url'=>$sourceUrl];
                }
                $oldFaq = stage_b_parse_pairs(stage_b_pairs_to_text(stage_b_json_array($oldEditorial['faq_json'] ?? '[]')), 30, 2000);
                $oldRelatedIds = array_values(array_map('strval', stage_b_json_array($oldEditorial['related_product_ids_json'] ?? '[]')));
                $oldServices = [];
                foreach (stage_b_json_array($oldEditorial['related_services_json'] ?? '[]') as $oldService) {
                    if (!is_array($oldService)) continue;
                    $serviceLabel = trim((string)($oldService['label'] ?? $oldService['title'] ?? ''));
                    $serviceUrl = trim((string)($oldService['url'] ?? $oldService['value'] ?? ''));
                    if ($serviceLabel !== '' && $serviceUrl !== '') $oldServices[] = ['label'=>$serviceLabel, 'url'=>$serviceUrl];
                }
                $contentChanged = !$oldPost
                    || $title !== (string)$oldPost['title']
                    || $slug !== (string)$oldPost['slug']
                    || $excerpt !== (string)($oldPost['excerpt'] ?? '')
                    || $content !== blog_sanitise_html((string)$oldPost['content'])
                    || $categoryId !== (int)$oldPost['category_id']
                    || $seoTitle !== (string)($oldPost['seo_title'] ?? '')
                    || $seoDescription !== (string)($oldPost['seo_description'] ?? '')
                    || $cover !== ($oldPost['cover_image'] ?? null)
                    || $authorName !== (string)($oldEditorial['author_name'] ?? '')
                    || $reviewerId !== (($oldEditorial['reviewer_expert_id'] ?? null) !== null ? (int)$oldEditorial['reviewer_expert_id'] : null)
                    || $factDate !== (($oldEditorial['fact_checked_at'] ?? null) ?: null)
                    || $coverAlt !== (string)($oldEditorial['cover_alt'] ?? '')
                    || $readingMinutes !== (int)($oldEditorial['reading_time_minutes'] ?? 0)
                    || $sourceItems !== $oldSources
                    || $faqItems !== $oldFaq
                    || $relatedIds !== $oldRelatedIds
                    || $serviceItems !== $oldServices;

                $editorialStatus = $currentEditorialStatus !== '' ? $currentEditorialStatus : 'draft';
                $reviewedAt = $oldEditorial['reviewed_at'] ?? null;
                $publishedAt = $oldEditorial['published_at'] ?? null;
                $publishAt = $oldPost['publish_at'] ?? null;
                $returnedToReview = false;
                $returnedToDraft = false;

                // A material edit invalidates the stage that was reached before the edit.
                // Approved/published content returns to review; an in-review/rejected item
                // returns to draft so reviewers never approve a moving target.
                if ($contentChanged && in_array($currentEditorialStatus, ['approved','published'], true)) {
                    if (!stage_b_transition_allowed($currentEditorialStatus, 'in_review')) {
                        throw new RuntimeException('Изменения требуют повторной редакционной проверки, но текущий переход статуса запрещён.');
                    }
                    $editorialStatus = 'in_review';
                    $reviewedAt = null;
                    $publishedAt = null;
                    $publishAt = null;
                    $returnedToReview = true;
                } elseif ($contentChanged && in_array($currentEditorialStatus, ['in_review','rejected'], true)) {
                    if (!stage_b_transition_allowed($currentEditorialStatus, 'draft')) {
                        throw new RuntimeException('Изменения требуют возврата в черновик, но текущий переход статуса запрещён.');
                    }
                    $editorialStatus = 'draft';
                    $reviewedAt = null;
                    $publishedAt = null;
                    $publishAt = null;
                    $returnedToDraft = true;
                }

                $baseStatus = $editorialStatus === 'published' ? 'published' : 'draft';
                if ($editorialStatus === 'published' && !$publishAt) $publishAt = blog_now();
                if ($editorialStatus !== 'published') $publishAt = null;
                if (!in_array($editorialStatus, ['approved','published'], true)) $reviewedAt = null;
                if ($editorialStatus !== 'published') $publishedAt = null;

                try {
                    $pdo->beginTransaction();
                    if ($postId) {
                        $st = $pdo->prepare('UPDATE blog_posts SET title=?,slug=?,excerpt=?,content=?,cover_image=?,category_id=?,status=?,publish_at=?,seo_title=?,seo_description=? WHERE id=?');
                        $st->execute([$title,$slug,$excerpt,$content,$cover,$categoryId,$baseStatus,$publishAt,$seoTitle ?: null,$seoDescription ?: null,$postId]);
                    } else {
                        $st = $pdo->prepare('INSERT INTO blog_posts (title,slug,excerpt,content,cover_image,category_id,status,publish_at,seo_title,seo_description) VALUES (?,?,?,?,?,?,?,?,?,?)');
                        $st->execute([$title,$slug,$excerpt,$content,$cover,$categoryId,$baseStatus,$publishAt,$seoTitle ?: null,$seoDescription ?: null]);
                        $postId = (int)$pdo->lastInsertId();
                    }

                    blog_sync_tags($pdo, $postId, (string)($_POST['tags'] ?? ''));

                    $metaSt = $pdo->prepare('INSERT INTO blog_post_editorial (post_id,author_name,reviewer_expert_id,fact_checked_at,cover_alt,reading_time_minutes,editorial_status,sources_json,faq_json,related_product_ids_json,related_services_json,reviewed_at,published_at) VALUES (?,?,?,?,?,?,?,CAST(? AS JSON),CAST(? AS JSON),CAST(? AS JSON),CAST(? AS JSON),?,?) AS new ON DUPLICATE KEY UPDATE author_name=new.author_name,reviewer_expert_id=new.reviewer_expert_id,fact_checked_at=new.fact_checked_at,cover_alt=new.cover_alt,reading_time_minutes=new.reading_time_minutes,editorial_status=new.editorial_status,sources_json=new.sources_json,faq_json=new.faq_json,related_product_ids_json=new.related_product_ids_json,related_services_json=new.related_services_json,reviewed_at=new.reviewed_at,published_at=new.published_at');
                    $metaSt->execute([
                        $postId,$authorName ?: null,$reviewerId,$factDate,$coverAlt ?: null,$readingMinutes ?: null,$editorialStatus,
                        json_encode($sourceItems, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        json_encode($faqItems, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        json_encode($relatedIds, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        json_encode($serviceItems, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        $reviewedAt,$publishedAt,
                    ]);

                    if ($currentEditorialStatus !== $editorialStatus || !$oldEditorial) {
                        stage_b_workflow_event(
                            $pdo,
                            'blog_post',
                            (string)$postId,
                            $oldEditorial ? $currentEditorialStatus : null,
                            $editorialStatus,
                            $returnedToReview ? 'Изменение одобренной статьи: требуется повторная проверка' : ($returnedToDraft ? 'Изменение материала во время проверки: возврат в черновик' : ($oldEditorial ? 'Сохранение редакционных данных' : 'Создан черновик статьи'))
                        );
                    }
                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    if ($newCover) blog_delete_cover($newCover);
                    throw $e;
                }

                if ($newCover && !empty($oldPost['cover_image'])) blog_delete_cover((string)$oldPost['cover_image']);
                $redirect = '/admin/blog/edit/' . $postId . '?saved=1';
                if ($returnedToReview) $redirect .= '&returned_to_review=1';
                if ($returnedToDraft) $redirect .= '&returned_to_draft=1';
                blog_admin_redirect($redirect);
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
    <?php if ($setupError): ?><div class="blog-admin-alert" role="alert"><?=h($setupError)?></div><?php elseif ($error): ?><div class="blog-admin-alert" role="alert"><?=h($error)?></div><?php elseif (isset($_GET['returned_to_review'])): ?><div class="blog-admin-success" role="status">Изменения сохранены. Статья автоматически возвращена на повторную проверку и скрыта с публичного сайта до нового одобрения.</div><?php elseif (isset($_GET['returned_to_draft'])): ?><div class="blog-admin-success" role="status">Изменения сохранены. Проверка отозвана; статья возвращена в черновик. После правок её нужно отправить на проверку заново.</div><?php elseif (isset($_GET['saved'])): ?><div class="blog-admin-success" role="status">Изменения сохранены. Статус публикации не изменён.</div><?php elseif (isset($_GET['transition'])): ?><div class="blog-admin-success" role="status">Редакционный статус изменён: <?=h(['draft'=>'черновик','in_review'=>'на проверке','approved'=>'одобрено','published'=>'опубликовано','rejected'=>'отклонено'][(string)$_GET['transition']]??'сохранено')?>.</div><?php elseif (isset($_GET['unpublished'])): ?><div class="blog-admin-success" role="status">Статья снята с публикации и сохранена в черновиках.</div><?php elseif (isset($_GET['deleted'])): ?><div class="blog-admin-success" role="status">Запись удалена.</div><?php endif; ?>
<?php if (!$setupError && $section==='preview'):
    $previewKey = (string)($_GET['key'] ?? '');
    $previewData = preg_match('/^[a-f0-9]{48}$/', $previewKey) ? ($_SESSION['blog_previews'][$previewKey] ?? null) : null;
    if (!is_array($previewData) && isset($_GET['id']) && ctype_digit((string)$_GET['id'])) {
        $previewPostId = (int)$_GET['id'];
        $previewSt = $pdo->prepare('SELECT p.*,c.name AS category_name,c.slug AS category_slug,e.cover_alt,e.sources_json,e.faq_json FROM blog_posts p LEFT JOIN blog_categories c ON c.id=p.category_id LEFT JOIN blog_post_editorial e ON e.post_id=p.id WHERE p.id=? LIMIT 1');
        $previewSt->execute([$previewPostId]);
        $savedPreview = $previewSt->fetch();
        if ($savedPreview) {
            $previewData = [
                'title'=>$savedPreview['title'],
                'excerpt'=>$savedPreview['excerpt'] ?? '',
                'content'=>$savedPreview['content'],
                'category_name'=>$savedPreview['category_name'] ?? '',
                'cover_image'=>$savedPreview['cover_image'] ?? null,
                'cover_alt'=>$savedPreview['cover_alt'] ?? $savedPreview['title'],
                'sources'=>stage_b_json_array($savedPreview['sources_json'] ?? '[]'),
                'faq'=>stage_b_json_array($savedPreview['faq_json'] ?? '[]'),
                'preview_created'=>$savedPreview['updated_at'] ?? blog_now(),
                'post_id'=>$previewPostId,
            ];
        }
    }
    if (!is_array($previewData) || (isset($previewData['expires']) && (int)$previewData['expires'] < time())):
        http_response_code(404);
?>
    <div class="blog-empty"><h2>Предпросмотр недоступен</h2><p>Откройте предпросмотр из редактора или списка статей после входа в админку.</p><p><a class="button button-gold" href="/admin/blog">К списку статей</a></p></div>
<?php else: ?>
    <div class="blog-admin-subhead"><div><h2>Предпросмотр статьи</h2><p>Закрытая версия для администратора. Публичный сайт и поисковые системы её не видят.</p></div><a class="text-link" href="<?=!empty($previewData['post_id'])?'/admin/blog/edit/'.(int)$previewData['post_id']:'/admin/blog'?>">Вернуться в редактор</a></div>
    <article class="blog-preview-article">
        <div class="blog-breadcrumb"><a href="/">Главная</a><span>/</span><a href="/blog">Блог</a><?php if (!empty($previewData['category_name'])): ?><span>/</span><span><?=h($previewData['category_name'])?></span><?php endif; ?></div>
        <div class="blog-article-meta"><span class="blog-category-chip">ПРЕДПРОСМОТР</span><time><?=h(blog_format_date((string)($previewData['preview_created'] ?? blog_now())))?></time></div>
        <h1 class="blog-article-title"><?=h($previewData['title'])?></h1>
        <?php if (!empty($previewData['excerpt'])): ?><p class="blog-article-excerpt"><?=h($previewData['excerpt'])?></p><?php endif; ?>
        <?php if (!empty($previewData['cover_image'])): ?><img class="blog-article-cover" src="<?=h($previewData['cover_image'])?>" alt="<?=h($previewData['cover_alt'] ?? $previewData['title'])?>"><?php endif; ?>
        <div class="blog-reading"><div class="blog-content"><?=blog_sanitise_html((string)$previewData['content'])?></div></div>
        <?php $previewSources=is_array($previewData['sources']??null)?$previewData['sources']:[]; if($previewSources): ?><section class="blog-sources"><h2>Источники и материалы</h2><ul><?php foreach($previewSources as $source): if(!is_array($source))continue; $sourceUrl=(string)($source['url']??$source['value']??''); if(!stage_b_http_url($sourceUrl))continue; ?><li><a href="<?=h($sourceUrl)?>" target="_blank" rel="noopener nofollow"><?=h($source['title']??$sourceUrl)?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
        <?php $previewFaq=is_array($previewData['faq']??null)?$previewData['faq']:[]; if($previewFaq): ?><section class="blog-faq"><h2>Вопросы и ответы</h2><?php foreach($previewFaq as $item): if(!is_array($item))continue; $question=trim((string)($item['title']??$item['question']??'')); $answer=trim((string)($item['value']??$item['answer']??'')); if($question===''||$answer==='')continue; ?><details><summary><?=h($question)?></summary><p><?=nl2br(h($answer))?></p></details><?php endforeach; ?></section><?php endif; ?>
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

        // Keep submitted text and editorial metadata visible when server-side validation
        // rejects a save. File inputs cannot be restored by browsers and must be reselected.
        $sourceText='';
        foreach(stage_b_json_array($editorialMeta['sources_json']??'[]') as $source) {
            if(is_array($source)) $sourceText.=trim((string)($source['title']??'')).' | '.trim((string)($source['url']??$source['value']??''))."\n";
        }
        $serviceText='';
        foreach(stage_b_json_array($editorialMeta['related_services_json']??'[]') as $service) {
            if(is_array($service)) $serviceText.=trim((string)($service['label']??$service['title']??'')).' | '.trim((string)($service['url']??$service['value']??''))."\n";
        }
        $formValues=[
            'title'=>$post['title']??'',
            'slug'=>$post['slug']??'',
            'excerpt'=>$post['excerpt']??'',
            'content'=>$contentValue,
            'category_id'=>$post['category_id']??0,
            'tags'=>$tagText,
            'author_name'=>$editorialMeta['author_name']??'',
            'reviewer_expert_id'=>$editorialMeta['reviewer_expert_id']??0,
            'fact_checked_at'=>$editorialMeta['fact_checked_at']??'',
            'cover_alt'=>$editorialMeta['cover_alt']??'',
            'reading_time_minutes'=>$editorialMeta['reading_time_minutes']??'',
            'sources'=>trim($sourceText),
            'faq'=>stage_b_pairs_to_text(stage_b_json_array($editorialMeta['faq_json']??'[]')),
            'related_product_ids'=>implode("\n",stage_b_json_array($editorialMeta['related_product_ids_json']??'[]')),
            'related_services'=>trim($serviceText),
            'seo_title'=>$post['seo_title']??'',
            'seo_description'=>$post['seo_description']??'',
        ];
        $restoreSubmittedForm = $_SERVER['REQUEST_METHOD']==='POST'
            && (string)($_POST['action']??'')==='save_post'
            && (int)($_POST['post_id']??0)===(int)($post['id']??0);
        if($restoreSubmittedForm) {
            foreach(array_keys($formValues) as $field) {
                if(array_key_exists($field,$_POST)) $formValues[$field]=(string)$_POST[$field];
            }
            $formValues['content']=blog_sanitise_html((string)$formValues['content']);
            $contentValue=$formValues['content']!==''?$formValues['content']:'<p></p>';
            $tagText=$formValues['tags'];
        }
        $currentStatus=(string)($editorialMeta['editorial_status']??'draft');
        $experts=$pdo->query('SELECT id,display_name,role_title FROM content_experts WHERE is_active=1 ORDER BY display_name')->fetchAll();
    ?>
    <div class="blog-admin-subhead"><div><h2><?=$post?'Редактирование статьи':'Новая статья'?></h2><p>Сначала сохраните текст и метаданные. Отправка на проверку, одобрение и публикация выполняются отдельными действиями.</p></div><?php if($post && $currentStatus==='published' && !empty($post['publish_at']) && $post['publish_at']<=blog_now()): ?><a class="text-link" target="_blank" rel="noopener" href="<?=h(blog_url($post['slug']))?>">Открыть на сайте ↗</a><?php endif; ?></div>
    <form class="blog-admin-form" method="post" enctype="multipart/form-data" action="/admin/blog/<?=$post?'edit/'.(int)$post['id']:'new'?>">
        <input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save_post"><input type="hidden" name="post_id" value="<?=h($post['id']??0)?>">
        <div class="blog-admin-form-grid"><div class="blog-admin-main-fields">
            <label>Заголовок статьи<input type="text" name="title" maxlength="250" required value="<?=h($formValues['title'])?>" placeholder="Например, как выбрать стеклопакет"></label>
            <label>ЧПУ-адрес (slug)<input type="text" name="slug" maxlength="190" value="<?=h($formValues['slug'])?>" placeholder="kak-vybrat-steklopaket"><small>Можно оставить пустым: адрес будет сформирован из заголовка.</small></label>
            <label>Краткое описание<textarea name="excerpt" rows="3" maxlength="500" placeholder="Короткий анонс для карточки статьи"><?=h($formValues['excerpt'])?></textarea></label>
            <label>Текст статьи</label>
            <div class="blog-editor-toolbar"><button type="button" data-cmd="bold"><b>Ж</b></button><button type="button" data-cmd="italic"><i>К</i></button><button type="button" data-block="h2">H2</button><button type="button" data-block="h3">H3</button><button type="button" data-cmd="insertUnorderedList">Список</button><button type="button" data-cmd="insertOrderedList">Нумерация</button><button type="button" data-cmd="createLink">Ссылка</button></div>
            <div class="blog-editor" contenteditable="true" data-blog-editor><?= $contentValue ?></div><textarea class="blog-editor-source" id="blog-content-source" name="content" aria-label="HTML статьи"><?=h($contentValue)?></textarea><small class="blog-editor-help">Форматирование сохраняется при сохранении. Разрешены заголовки H2–H3, абзацы, списки, выделение и ссылки.</small>
        </div><aside class="blog-admin-side-fields">
            <div class="blog-admin-current-status"><span>Редакционный статус</span><strong class="blog-status blog-status-<?=h($currentStatus)?>"><?=h(['draft'=>'Черновик','in_review'=>'На проверке','approved'=>'Одобрено','published'=>'Опубликовано','rejected'=>'Отклонено'][$currentStatus]??$currentStatus)?></strong><small>Обычное сохранение меняет содержание, но не публикует статью и не переключает этапы проверки.</small></div>
            <label>Категория<select name="category_id" required><option value="">Выберите категорию</option><?php foreach(blog_categories($pdo) as $cat): ?><option value="<?=h($cat['id'])?>" <?=((int)$formValues['category_id']===(int)$cat['id'])?'selected':''?>><?=h($cat['name'])?></option><?php endforeach; ?></select></label>
            <label>Теги<input type="text" name="tags" value="<?=h($formValues['tags'])?>" placeholder="профиль, стеклопакет, советы"><small>Несколько тегов разделяйте запятыми. Новые теги создаются автоматически.</small></label>
            <label>Обложка статьи<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG или WebP, не более 5 МБ.</small></label>
            <?php if (!empty($post['cover_image'])): ?><img class="blog-admin-cover-preview" src="<?=h($post['cover_image'])?>" alt="Текущая обложка"><p class="blog-admin-muted">Текущая обложка. Новая заменит её.</p><?php endif; ?>
            <label>Автор (если подтверждён)<input type="text" name="author_name" maxlength="160" value="<?=h($formValues['author_name'])?>"></label>
            <label>Эксперт-рецензент<select name="reviewer_expert_id"><option value="0">Не указан</option><?php foreach($experts as $expert): ?><option value="<?= (int)$expert['id'] ?>" <?=((int)$formValues['reviewer_expert_id']===(int)$expert['id'])?'selected':''?>><?=h($expert['display_name'].' — '.($expert['role_title']??''))?></option><?php endforeach; ?></select><small>Список управляется в разделе «Авторы и эксперты».</small></label>
            <label>Дата технической проверки<input type="date" name="fact_checked_at" value="<?=h($formValues['fact_checked_at'])?>"></label>
            <label>ALT обложки<input type="text" name="cover_alt" maxlength="250" value="<?=h($formValues['cover_alt'])?>"></label>
            <label>Время чтения, минут (0 — автоматически)<input type="number" name="reading_time_minutes" min="0" max="240" value="<?=h($formValues['reading_time_minutes'])?>"></label>
            <?php $sourceText='';foreach(stage_b_json_array($editorialMeta['sources_json']??'[]') as $x)if(is_array($x))$sourceText.=trim((string)($x['title']??'')).' | '.trim((string)($x['url']??''))."\n"; ?>
            <label class="full-field">Источники (одна строка: название | HTTP(S)-ссылка)<textarea name="sources" rows="4"><?=h($formValues['sources'])?></textarea></label>
            <label class="full-field">FAQ (одна строка: вопрос | ответ)<textarea name="faq" rows="4"><?=h($formValues['faq'])?></textarea></label>
            <label class="full-field">Связанные товары — ID из каталога, по одному на строку<textarea name="related_product_ids" rows="2"><?=h($formValues['related_product_ids'])?></textarea></label>
            <?php $serviceText='';foreach(stage_b_json_array($editorialMeta['related_services_json']??'[]') as $x)if(is_array($x))$serviceText.=trim((string)($x['label']??'')).' | '.trim((string)($x['url']??''))."\n"; ?>
            <label class="full-field">Связанные услуги (подпись | внутренний URL)<textarea name="related_services" rows="2"><?=h($formValues['related_services'])?></textarea></label>
            <label>SEO Title<input type="text" name="seo_title" maxlength="250" value="<?=h($formValues['seo_title'])?>" placeholder="Пусто — использовать заголовок статьи"></label>
            <label>SEO Description<textarea name="seo_description" rows="4" maxlength="320" placeholder="Описание для поисковых систем"><?=h($formValues['seo_description'])?></textarea></label>
            <div class="blog-editor-actions"><button class="button button-gold blog-save-button" type="submit">Сохранить изменения</button><button class="button button-quiet blog-preview-button" type="submit" name="preview" value="1" formaction="/admin/blog/preview" formtarget="_blank">Предпросмотр ↗</button></div><small class="blog-admin-muted">Сохранение не публикует статью. Состояние редакционного процесса меняется отдельно ниже.</small>
        </aside></div>
    </form>
    <?php if($post):
        $reviewErrors = stage_b_blog_review_errors($post);
        $publicationErrors = stage_b_blog_publication_errors($post, $editorialMeta);
        $workflowActions = [
            'draft' => [['in_review','Отправить на проверку','primary']],
            'in_review' => [['approved','Одобрить','primary'],['rejected','Отклонить','quiet'],['draft','Вернуть в черновик','quiet']],
            'approved' => [['published','Опубликовать на сайте','primary'],['in_review','Вернуть на повторную проверку','quiet']],
            'published' => [['draft','Снять с публикации','quiet'],['in_review','На повторную проверку','quiet']],
            'rejected' => [['draft','Вернуть в черновик','quiet'],['in_review','Отправить на повторную проверку','primary']],
        ][$currentStatus] ?? [];
        $historySt=$pdo->prepare('SELECT from_status,to_status,note,changed_by,changed_at FROM content_workflow_history WHERE entity_type=? AND entity_key=? ORDER BY changed_at DESC,id DESC LIMIT 8');
        $historySt->execute(['blog_post',(string)$post['id']]);
        $workflowHistory=$historySt->fetchAll();
        $workflowLabels=['draft'=>'Черновик','in_review'=>'На проверке','approved'=>'Одобрено','published'=>'Опубликовано','rejected'=>'Отклонено'];
    ?>
    <section class="blog-admin-workflow" aria-labelledby="blog-workflow-title">
        <div class="blog-admin-workflow-heading"><div><span class="eyebrow">РЕДАКЦИОННЫЙ ПРОЦЕСС</span><h3 id="blog-workflow-title">Статус и публикация</h3><p>Сохранение статьи не меняет статус. Публичная версия появляется только после ручной публикации.</p></div><span class="blog-status blog-status-<?=h($currentStatus)?>"><?=h($workflowLabels[$currentStatus]??$currentStatus)?></span></div>
        <div class="blog-admin-workflow-checks">
            <div><strong>Можно отправить на проверку</strong><?php if(!$reviewErrors): ?><span class="blog-workflow-ok">Основные поля заполнены</span><?php else: ?><span class="blog-workflow-missing">Нужно заполнить: <?=h(implode(', ',$reviewErrors))?></span><?php endif; ?></div>
            <div><strong>Можно одобрить и опубликовать</strong><?php if(!$publicationErrors): ?><span class="blog-workflow-ok">Редакционные требования выполнены</span><?php else: ?><span class="blog-workflow-missing">Нужно заполнить: <?=h(implode(', ',$publicationErrors))?></span><?php endif; ?></div>
        </div>
        <?php if($currentStatus!=='published' && in_array($currentStatus,['draft','in_review','approved','rejected'],true)): ?><p class="blog-admin-muted">Для добавления или выбора реального рецензента откройте <a href="/admin/experts">«Авторы и эксперты»</a>. Не указывайте неподтверждённые квалификации.</p><?php endif; ?>
        <?php if($workflowActions): ?><div class="blog-admin-workflow-actions">
            <?php foreach($workflowActions as [$targetStatus,$actionLabel,$style]): $confirmText=$targetStatus==='published'?'Опубликовать эту статью на публичном сайте?':($targetStatus==='draft'&&$currentStatus==='published'?'Снять статью с публикации и вернуть в черновики?':'Подтвердить изменение редакционного статуса?'); ?>
                <form method="post" action="/admin/blog/edit/<?= (int)$post['id'] ?>" class="blog-admin-workflow-action" data-confirm="<?=h($confirmText)?>">
                    <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
                    <input type="hidden" name="action" value="transition_post">
                    <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
                    <input type="hidden" name="target_status" value="<?=h($targetStatus)?>">
                    <?php if($targetStatus==='published'): ?><label class="blog-workflow-explicit-confirm"><input type="checkbox" name="confirm_publish" value="1" required> Подтверждаю немедленную публикацию статьи на сайте</label><?php elseif($targetStatus==='draft' && $currentStatus==='published'): ?><label class="blog-workflow-explicit-confirm"><input type="checkbox" name="confirm_unpublish" value="1" required> Подтверждаю снятие статьи с публичного сайта и возврат в черновик</label><?php endif; ?>
                    <?php if($targetStatus==='rejected'): ?><label>Причина отклонения<textarea name="workflow_note" rows="2" maxlength="500" required></textarea></label><?php else: ?><label>Комментарий к действию (необязательно)<textarea name="workflow_note" rows="2" maxlength="500" placeholder="Например, что именно проверено"></textarea></label><?php endif; ?>
                    <button class="button <?=$style==='primary'?'button-gold':'button-quiet'?>" type="submit"><?=h($actionLabel)?></button>
                </form>
            <?php endforeach; ?>
        </div><?php endif; ?>
        <div class="blog-admin-history"><h4>История редакционных действий</h4>
            <?php if(!$workflowHistory): ?><p class="blog-admin-muted">История пока пуста.</p><?php else: ?><ol><?php foreach($workflowHistory as $event): ?><li><strong><?=h($workflowLabels[$event['to_status']]??$event['to_status'])?></strong><span><?=h(blog_format_date($event['changed_at']))?> · <?=h($event['changed_by'])?></span><?php if(!empty($event['note'])): ?><p><?=h($event['note'])?></p><?php endif; ?></li><?php endforeach; ?></ol><?php endif; ?>
        </div>
    </section>
    <?php endif; ?>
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
    $filter=(string)($_GET['status']??'all');
    $allowedFilters=['all','draft','in_review','approved','published','rejected'];
    if(!in_array($filter,$allowedFilters,true))$filter='all';
    $categoryFilter=max(0,(int)($_GET['category']??0));
    $search=trim((string)($_GET['q']??''));
    $where=[]; $params=[];
    if($filter!=='all'){$where[]='COALESCE(e.editorial_status,\'draft\')=?';$params[]=$filter;}
    if($categoryFilter>0){$where[]='p.category_id=?';$params[]=$categoryFilter;}
    if($search!==''){$where[]='(p.title LIKE ? OR p.slug LIKE ?)';$params[]='%'.$search.'%';$params[]='%'.$search.'%';}
    $sql="SELECT p.id,p.title,p.slug,p.status AS publication_status,p.publish_at,p.created_at,p.updated_at,c.name AS category_name,c.slug AS category_slug,COALESCE(e.editorial_status,'draft') AS editorial_status FROM blog_posts p LEFT JOIN blog_categories c ON c.id=p.category_id LEFT JOIN blog_post_editorial e ON e.post_id=p.id";
    if($where)$sql.=' WHERE '.implode(' AND ',$where);
    $sql.=' ORDER BY p.updated_at DESC,p.id DESC LIMIT 500';
    $st=$pdo->prepare($sql);$st->execute($params);$posts=$st->fetchAll();
    $listCategories=blog_categories($pdo);
    $statusNames=['draft'=>'Черновик','in_review'=>'На проверке','approved'=>'Одобрено','published'=>'Опубликовано','rejected'=>'Отклонено'];
?>
    <div class="blog-admin-subhead"><div><h2>Все статьи</h2><p>Поиск по названию или адресу, фильтры по категории и этапу редакции.</p></div><a class="button button-gold" href="/admin/blog/new">Новая статья ↗</a></div>
    <form class="blog-admin-list-filters" method="get" action="/admin/blog">
        <label>Поиск<input type="search" name="q" value="<?=h($search)?>" placeholder="Название статьи или slug"></label>
        <label>Категория<select name="category"><option value="0">Все категории</option><?php foreach($listCategories as $cat): ?><option value="<?= (int)$cat['id'] ?>" <?= $categoryFilter===(int)$cat['id']?'selected':'' ?>><?=h($cat['name'])?></option><?php endforeach; ?></select></label>
        <label>Этап редакции<select name="status"><?php foreach(['all'=>'Все этапы']+$statusNames as $key=>$label): ?><option value="<?=h($key)?>" <?=$filter===$key?'selected':''?>><?=h($label)?></option><?php endforeach; ?></select></label>
        <div class="blog-admin-list-filter-actions"><button class="button button-gold" type="submit">Показать</button><a class="text-link" href="/admin/blog">Сбросить</a></div>
    </form>
    <?php if(!$posts): ?><div class="blog-empty"><h2>Статьи не найдены</h2><p>Измените поисковый запрос или фильтры.</p><a class="button button-quiet" href="/admin/blog">Сбросить фильтры</a></div><?php else: ?>
        <p class="blog-admin-muted">Найдено статей: <?=count($posts)?>. Показаны последние 500 записей.</p>
        <div class="blog-admin-table-wrap"><table class="blog-admin-table"><thead><tr><th>Статья</th><th>Категория</th><th>Редакция / публикация</th><th>Дата публикации</th><th>Создана</th><th>Обновлена</th><th>Действия</th></tr></thead><tbody>
        <?php foreach($posts as $item): $state=(string)$item['editorial_status'];$publication=(string)$item['publication_status']; ?>
            <tr>
                <td><strong><?=h($item['title'])?></strong><small>/blog/<?=h($item['slug'])?></small></td>
                <td><?=h($item['category_name']??'—')?></td>
                <td><span class="blog-status blog-status-<?=h($state)?>"><?=h($statusNames[$state]??$state)?></span><small>Публичный статус: <?=h($publication)?></small></td>
                <td><?=h($item['publish_at']?blog_format_date($item['publish_at']):'—')?></td>
                <td><?=h(blog_format_date($item['created_at']))?></td>
                <td><?=h(blog_format_date($item['updated_at']))?></td>
                <td class="blog-admin-row-actions"><a class="blog-row-edit" href="/admin/blog/edit/<?= (int)$item['id'] ?>">Редактировать</a><a href="/admin/blog/preview?id=<?= (int)$item['id'] ?>" target="_blank" rel="noopener">Предпросмотр</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
<?php elseif (!$setupError): http_response_code(404); ?><div class="blog-empty"><h2>Раздел не найден</h2><p><a href="/admin/blog">Вернуться к статьям</a></p></div><?php endif; ?>
</div></section>
<script src="/assets/blog-admin.js" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
