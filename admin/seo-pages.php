<?php
require_once __DIR__ . '/../includes/content_stage_b.php';
require_once __DIR__ . '/../includes/seo_pages.php';
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
if (!admin_logged_in()) { header('Location: /admin'); exit; }
$pdo = db();
$error = '';
$notice = '';
$id = max(0, (int)($_GET['id'] ?? $_POST['page_id'] ?? 0));
$action = (string)($_POST['action'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { http_response_code(403); $error = 'Форма устарела. Обновите страницу и повторите сохранение.'; }
    elseif ($action === 'save_page') {
        try {
            $name = trim(strip_tags((string)($_POST['page_name'] ?? '')));
            $slug = seo_page_normalize_slug((string)($_POST['slug'] ?? ''));
            $h1 = trim(strip_tags((string)($_POST['h1'] ?? '')));
            $title = trim(strip_tags((string)($_POST['seo_title'] ?? '')));
            $description = trim(strip_tags((string)($_POST['seo_description'] ?? '')));
            $content = seo_page_sanitize_content((string)($_POST['content'] ?? ''));
            $status = (string)($_POST['status'] ?? 'draft');
            $robots = (string)($_POST['robots'] ?? 'index, follow');
            if ($name === '' || $h1 === '' || $title === '' || $description === '') throw new InvalidArgumentException('Заполните название, H1, SEO Title и Description.');
            if (text_length($name)>200 || text_length($h1)>250 || text_length($title)>250 || text_length($description)>320) throw new InvalidArgumentException('Превышена допустимая длина одного из SEO-полей.');
            if (!in_array($status, ['draft','published'], true)) throw new InvalidArgumentException('Недопустимый статус публикации.');
            if (!in_array($robots, ['index, follow','noindex, follow'], true)) throw new InvalidArgumentException('Недопустимое значение индексации.');
            $collision = $pdo->prepare('SELECT id FROM seo_pages WHERE slug=? AND id<>? LIMIT 1');
            $collision->execute([$slug, $id]);
            if ($collision->fetchColumn()) throw new InvalidArgumentException('Страница с таким URL уже существует.');
            if ($id > 0) {
                $check = $pdo->prepare('SELECT id FROM seo_pages WHERE id=?'); $check->execute([$id]);
                if (!$check->fetchColumn()) throw new RuntimeException('Страница не найдена.');
                $st = $pdo->prepare("UPDATE seo_pages SET slug=?,page_name=?,h1=?,seo_title=?,seo_description=?,content=?,status=?,robots=?,published_at=CASE WHEN ?='published' THEN COALESCE(published_at,NOW()) ELSE NULL END WHERE id=?");
                $st->execute([$slug,$name,$h1,$title,$description,$content,$status,$robots,$status,$id]);
            } else {
                $st = $pdo->prepare("INSERT INTO seo_pages (slug,page_name,h1,seo_title,seo_description,content,status,robots,published_at) VALUES (?,?,?,?,?,?,?,?,IF(?='published',NOW(),NULL))");
                $st->execute([$slug,$name,$h1,$title,$description,$content,$status,$robots,$status]);
                $id = (int)$pdo->lastInsertId();
            }
            header('Location: /admin/pages?id='.$id.'&saved=1'); exit;
        } catch (Throwable $e) { $error = $e instanceof InvalidArgumentException || $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось сохранить страницу. Проверьте подключение и структуру базы данных.'; error_log('SEO page save failed: '.$e->getMessage()); }
    } elseif ($action === 'delete_page') {
        $st=$pdo->prepare("UPDATE seo_pages SET status='draft',published_at=NULL WHERE id=?"); $st->execute([$id]);
        header('Location: /admin/pages?unpublished=1'); exit;
    }
}
$page = null;
if ($id > 0) { $st=$pdo->prepare('SELECT * FROM seo_pages WHERE id=?'); $st->execute([$id]); $page=$st->fetch() ?: null; }
$rows = $pdo->query('SELECT id,slug,page_name,status,seo_title,updated_at FROM seo_pages ORDER BY updated_at DESC,id DESC')->fetchAll();
$pageTitle='SEO и страницы — панель управления | ОкнаВезде'; $pageDescription='Управление SEO-страницами'; $robots='noindex, nofollow';
require __DIR__.'/../includes/header.php';
?>
<section class="section"><div class="shell admin-wrap seo-admin-wrap">
  <div class="admin-card-head"><div><span class="eyebrow">ПАНЕЛЬ УПРАВЛЕНИЯ / SEO</span><h1 class="inner-title">SEO и страницы</h1><p class="section-intro">Создавайте посадочные страницы, редактируйте контент и управляйте индексацией.</p></div><a class="button button-gold" href="/admin/pages">Новая страница +</a></div>
  <nav class="blog-admin-nav"><a href="/admin">Обзор</a><a href="/admin/pages" class="is-active">SEO и страницы</a><a href="/admin/blog">Блог</a><a href="/admin/catalog">Каталог</a><a href="/admin/logout">Выйти</a></nav>
  <?php if ($error): ?><div class="blog-admin-alert" role="alert"><?=h($error)?></div><?php elseif (!empty($_GET['saved'])): ?><div class="blog-admin-success" role="status">Страница сохранена.</div><?php elseif (!empty($_GET['unpublished'])): ?><div class="blog-admin-success" role="status">Страница снята с публикации и переведена в черновик.</div><?php endif; ?>
  <div class="seo-admin-grid"><div class="admin-card"><h2><?=$page?'Редактировать страницу':'Новая SEO-страница'?></h2>
    <form method="post" class="seo-page-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="save_page"><input type="hidden" name="page_id" value="<?=h($page['id']??0)?>">
      <label>Внутреннее название<input name="page_name" maxlength="200" required value="<?=h($page['page_name']??'')?>" placeholder="Например, Окна для дачи"></label>
      <label>URL (slug)<input name="slug" maxlength="180" required value="<?=h($page['slug']??'')?>" placeholder="okna-dlya-dachi"><small>Публичный адрес: https://edarabota.ru/okna-dlya-dachi. Существующие системные разделы зарезервированы.</small></label>
      <label>H1<input name="h1" maxlength="250" required value="<?=h($page['h1']??'')?>"></label>
      <label>SEO Title<input name="seo_title" maxlength="250" required value="<?=h($page['seo_title']??'')?>"></label>
      <label>Meta Description<textarea name="seo_description" rows="3" maxlength="320" required><?=h($page['seo_description']??'')?></textarea><small>Рекомендуем писать уникальное описание по существу страницы.</small></label>
      <label>Содержание страницы</label>
      <div class="blog-editor-toolbar"><button type="button" data-cmd="bold"><b>Ж</b></button><button type="button" data-cmd="italic"><i>К</i></button><button type="button" data-block="h2">H2</button><button type="button" data-block="h3">H3</button><button type="button" data-cmd="insertUnorderedList">Список</button><button type="button" data-cmd="insertOrderedList">Нумерация</button><button type="button" data-cmd="createLink">Ссылка</button></div>
      <div class="blog-editor" contenteditable="true" data-blog-editor><?=seo_page_sanitize_content((string)($page['content']??''))?></div><textarea class="blog-editor-source" id="blog-content-source" name="content" aria-label="HTML страницы"><?=h($page['content']??'')?></textarea><small>Форматирование: H2–H3, абзацы, списки, выделение и ссылки. Опасные теги и атрибуты удаляются при сохранении.</small>
      <div class="seo-page-options"><label>Статус<select name="status"><option value="draft" <?=($page['status']??'draft')==='draft'?'selected':''?>>Черновик</option><option value="published" <?=($page['status']??'')==='published'?'selected':''?>>Опубликовано</option></select></label><label>Индексация<select name="robots"><option value="index, follow" <?=($page['robots']??'index, follow')==='index, follow'?'selected':''?>>index, follow</option><option value="noindex, follow" <?=($page['robots']??'')==='noindex, follow'?'selected':''?>>noindex, follow</option></select></label></div>
      <button class="button button-gold" type="submit">Сохранить страницу</button>
    </form>
    <?php if ($page): ?><div class="seo-admin-actions"><a class="text-link" href="/<?=h($page['slug'])?>" target="_blank" rel="noopener">Открыть страницу ↗</a><form method="post" onsubmit="return confirm('Снять страницу с публикации?')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete_page"><input type="hidden" name="page_id" value="<?=h($page['id'])?>"><button class="text-link" type="submit">Снять с публикации</button></form></div><?php endif; ?>
  </div><aside class="admin-card"><h2>Созданные страницы</h2><?php if (!$rows): ?><p>Пока нет SEO-страниц. Создайте первую.</p><?php else: ?><div class="seo-page-list"><?php foreach($rows as $row): ?><a href="/admin/pages?id=<?=h($row['id'])?>" class="seo-page-list-item"><strong><?=h($row['page_name'])?></strong><span>/<?=h($row['slug'])?></span><small><?=h($row['status']==='published'?'Опубликовано':'Черновик')?> · <?=h($row['updated_at'])?></small></a><?php endforeach; ?></div><?php endif; ?></aside></div>
</div></section>
<style>
.seo-admin-wrap{max-width:1180px}.seo-admin-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(260px,.8fr);gap:22px;margin-top:24px}.seo-admin-grid .admin-card{min-width:0}.seo-page-form{display:grid;gap:15px}.seo-page-form label{display:grid;gap:7px;font-size:13px;font-weight:600}.seo-page-form input,.seo-page-form textarea,.seo-page-form select{width:100%;min-width:0;padding:12px;border:1px solid #d8d8d1;background:#fff;color:#252a28;font:inherit}.seo-page-form textarea{resize:vertical;line-height:1.6}.seo-page-form small{font-size:11px;color:#777;font-weight:400}.seo-page-options{display:grid;grid-template-columns:1fr 1fr;gap:14px}.seo-admin-actions{display:flex;justify-content:space-between;gap:16px;margin-top:18px}.seo-admin-actions form{margin:0}.seo-page-list{display:grid;gap:0}.seo-page-list-item{display:grid;gap:5px;padding:13px 0;border-bottom:1px solid #e8e6df;color:inherit;text-decoration:none}.seo-page-list-item span,.seo-page-list-item small{font-size:11px;color:#777;overflow-wrap:anywhere}.seo-page-list-item:hover strong{color:#8b754c}@media(max-width:850px){.seo-admin-grid{grid-template-columns:1fr}.seo-page-options{grid-template-columns:1fr}.seo-admin-actions{flex-wrap:wrap}}
</style>
<script src="/assets/blog-admin.js" defer></script>
<?php require __DIR__.'/../includes/footer.php'; ?>
