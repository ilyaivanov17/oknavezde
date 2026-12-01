<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/content_stage_b.php';

$pageTitle = $path === '/reviews' ? 'Отзывы клиентов — ОкнаВезде' : 'Наши работы — портфолио окон «ОкнаВезде»';
$pageDescription = $path === '/reviews'
    ? 'Отзывы клиентов о подборе и покупке окон в компании «ОкнаВезде».'
    : 'Примеры выполненных проектов по остеклению квартир, домов и балконов. Галерея работ «ОкнаВезде».';
$robots = '';
$breadcrumb = breadcrumb_jsonld([['name'=>'Главная','url'=>site_url().'/'],['name'=>$path==='/reviews'?'Отзывы клиентов':'Наши работы']]);
$pdo = null;
$dbReady = true;
$notice = '';
$error = '';
try { $pdo = db(); } catch (Throwable $e) { $dbReady = false; error_log('Portfolio DB unavailable: '.$e->getMessage()); }

if ($path === '/reviews' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        $error = 'Форма устарела. Обновите страницу и попробуйте ещё раз.';
    } elseif (!empty($_POST['website'])) {
        header('Location: /reviews?sent=1'); exit;
    } elseif (!$pdo) {
        $error = 'Форма временно недоступна. Попробуйте позже.';
    } elseif (!rl_hit('review_submit', 3, 3600)) {
        http_response_code(429);
        $error = 'Вы отправили несколько отзывов за короткое время. Попробуйте позже.';
    } else {
        $name = text_substr(trim(strip_tags((string)($_POST['customer_name'] ?? ''))), 0, 80);
        $city = text_substr(trim(strip_tags((string)($_POST['city'] ?? ''))), 0, 100);
        $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
        $body = text_substr(trim(strip_tags((string)($_POST['review_text'] ?? ''))), 0, 2000);
        $publishConsent = (string)($_POST['publish_consent'] ?? '') === '1';
        if (text_length($name) < 2 || $rating === false || $rating < 1 || $rating > 5 || text_length($body) < 10) {
            $error = 'Укажите имя, оценку от 1 до 5 и текст отзыва не короче 10 символов.';
        } elseif (!$publishConsent) {
            $error = 'Для отправки отзыва необходимо отдельно подтвердить согласие на публикацию его текста.';
        } else {
            try {
                $pdo->beginTransaction();
                $st = $pdo->prepare("INSERT INTO customer_reviews (customer_name, city, rating, review_text, status) VALUES (?,?,?,?, 'pending')");
                $st->execute([$name, $city, $rating, $body]);
                $reviewId = (int)$pdo->lastInsertId();
                $consent = $pdo->prepare("INSERT INTO customer_review_publication_consents (review_id, consent_status, consent_version, consent_at, consent_source) VALUES (?, 'granted', 'review-publication-v1', NOW(), 'web_form')");
                $consent->execute([$reviewId]);
                $pdo->commit();
                header('Location: /reviews?sent=1'); exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Review submission failed: '.$e->getMessage());
                $error = 'Не удалось сохранить отзыв. Проверьте установку миграции Stage B.';
            }
        }
    }
}
if (($_GET['sent'] ?? '') === '1') $notice = 'Спасибо! Отзыв отправлен на проверку и появится после модерации.';

$portfolioRows = [];
$reviewRows = [];
$portfolioError = false;
if ($pdo) {
    try {
        $portfolioRows = $pdo->query("SELECT p.title,p.location,p.category,p.description,p.image_url,e.image_alt FROM portfolio_items p INNER JOIN portfolio_item_editorial e ON e.item_id=p.id WHERE p.is_published=1 AND e.editorial_status='published' AND e.consent_status='granted' ORDER BY p.sort_order,p.created_at DESC LIMIT 60")->fetchAll();
        $portfolioRows = array_values(array_filter($portfolioRows, static function (array $item): bool {
            $scheme = strtolower((string)parse_url((string)($item['image_url'] ?? ''), PHP_URL_SCHEME));
            return in_array($scheme, ['http', 'https'], true);
        }));
        $reviewRows = $pdo->query("SELECT r.customer_name,r.city,r.rating,r.review_text,r.created_at FROM customer_reviews r INNER JOIN customer_review_publication_consents c ON c.review_id=r.id AND c.consent_status='granted' WHERE r.status='approved' ORDER BY r.created_at DESC LIMIT 30")->fetchAll();
    } catch (Throwable $e) {
        $portfolioError = true;
        error_log('Portfolio public query failed: '.$e->getMessage());
    }
}

// Ошибка БД/неустановленная миграция — техническая недоступность, а не пустой раздел.
if (!$dbReady || $portfolioError) {
    http_response_code(503);
    $robots = 'noindex, nofollow';
    $noCanonical = true;
    $canonical = '';
} elseif (($path === '/portfolio' && !$portfolioRows) || ($path === '/reviews' && !$reviewRows)) {
    // Пустые разделы доступны посетителю, но не должны попадать в индекс до появления доказательств.
    $robots = 'noindex, follow';
}
require __DIR__.'/../../includes/header.php';
?>
<section class="section portfolio-page">
  <div class="shell">
    <span class="eyebrow"><?= $path === '/reviews' ? 'ОКНАВЕЗДЕ / МНЕНИЯ КЛИЕНТОВ' : 'ОКНАВЕЗДЕ / ПРИМЕРЫ РАБОТ' ?></span>
    <h1 class="inner-title"><?= $path === '/reviews' ? 'Отзывы клиентов' : 'Наши работы' ?></h1>
    <p class="section-intro wide"><?= $path === '/reviews' ? 'Публикуем отзывы после проверки. Пожалуйста, делитесь реальным опытом общения и заказа.' : 'Здесь будут размещаться фотографии и описания реальных проектов. Публикуйте только материалы, на использование которых у компании есть разрешение.' ?></p>
    <?php if (!$dbReady || $portfolioError): ?><p class="content-note">Раздел временно недоступен. Проверьте подключение базы данных и установку миграции Stage B.</p><?php endif; ?>
    <?php if ($path !== '/reviews'): ?>
      <div class="portfolio-grid">
      <?php if (!$portfolioRows && $dbReady && !$portfolioError): ?><div class="content-note">Пока нет опубликованных проектов. Добавьте фотографии и описания в панели управления.</div><?php endif; ?>
      <?php foreach ($portfolioRows as $item):
        $image = (string)$item['image_url'];
        $scheme = strtolower((string)parse_url($image, PHP_URL_SCHEME));
        if (!in_array($scheme, ['https','http'], true)) continue;
      ?>
        <article class="portfolio-card">
          <img src="<?=h($image)?>" alt="<?=h($item['image_alt'] ?: $item['title'])?>" loading="lazy" decoding="async">
          <div class="portfolio-card-body">
            <span class="eyebrow"><?=h($item['category'])?><?= $item['location'] !== '' ? ' · '.h($item['location']) : '' ?></span>
            <h2><?=h($item['title'])?></h2>
            <?php if ($item['description'] !== ''): ?><p><?=nl2br(h($item['description']))?></p><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
      <p class="portfolio-actions"><a class="button button-outline-dark" href="/reviews">Читать отзывы клиентов ↗</a></p>
    <?php else: ?>
      <div class="reviews-list">
      <?php if (!$reviewRows && $dbReady && !$portfolioError): ?><div class="content-note">Пока нет опубликованных отзывов. Вы можете оставить первый отзыв — он появится после модерации.</div><?php endif; ?>
      <?php foreach ($reviewRows as $review): ?>
        <article class="review-card">
          <div class="review-card-top"><strong><?=h($review['customer_name'])?></strong><span><?=h($review['city'])?></span><span class="review-stars" aria-label="Оценка: <?= (int)$review['rating'] ?> из 5"><?=str_repeat('★', (int)$review['rating'])?><?=str_repeat('☆', 5-(int)$review['rating'])?></span></div>
          <p><?=nl2br(h($review['review_text']))?></p>
          <small><?=h(date('d.m.Y', strtotime((string)$review['created_at'])))?></small>
        </article>
      <?php endforeach; ?>
      </div>
      <div class="review-form-wrap">
        <h2>Оставить отзыв</h2>
        <p>Отзыв сначала проверяется администратором. Не указывайте в тексте личные и платёжные данные. Согласие на публикацию текста запрашивается отдельно от обработки заявки.</p>
        <?php if ($notice !== ''): ?><p class="content-note" role="status"><?=h($notice)?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="content-note" role="alert"><?=h($error)?></p><?php endif; ?>
        <form method="post" class="admin-card review-form">
          <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
          <div class="form-grid">
            <label>Ваше имя<input name="customer_name" maxlength="80" minlength="2" required></label>
            <label>Город (необязательно)<input name="city" maxlength="100"></label>
            <label>Оценка<select name="rating" required><option value="5">5 — отлично</option><option value="4">4 — хорошо</option><option value="3">3 — нормально</option><option value="2">2 — плохо</option><option value="1">1 — очень плохо</option></select></label>
            <label class="full-field">Ваш отзыв<textarea name="review_text" minlength="10" maxlength="2000" rows="5" required></textarea></label>
          </div>
          <label class="consent-row"><input type="checkbox" name="publish_consent" value="1" required> Я отдельно согласен(на) на публикацию текста моего отзыва на сайте. Понимаю, что имя и город могут отображаться вместе с отзывом.</label>
          <input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off">
          <button class="button button-gold" type="submit">Отправить на проверку</button>
        </form>
      </div>
      <p class="portfolio-actions"><a class="text-link" href="/portfolio">Посмотреть примеры работ →</a></p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__.'/../../includes/footer.php'; ?>
