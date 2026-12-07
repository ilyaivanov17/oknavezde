<?php
declare(strict_types=1);

/**
 * ОкнаВезде — регрессионные тесты чистой логики (без БД и без сети).
 *
 * Запуск:  php tests/php/run_tests.php
 *
 * Тесты не пишут в production-каталоги, не отправляют уведомления и не
 * требуют MySQL. Для интеграционных проверок с БД см. run_db_tests.php.
 *
 * Выходной код: 0 — все тесты прошли; 1 — есть ошибки.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Тестовый конфиг с изолированным временным хранилищем rate limiter.
$config = [
    'db' => ['host' => 'localhost', 'name' => 'test', 'user' => 'test', 'password' => 'test', 'charset' => 'utf8mb4'],
    'site_url' => 'https://edarabota.ru',
    'storage_dir' => sys_get_temp_dir() . '/okna-tests-' . bin2hex(random_bytes(4)),
    'telegram_bot_token' => '',
    'telegram_chat_id' => '',
    'consent_version' => '2026-11-24-v1',
];
@mkdir($config['storage_dir'], 0700, true);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require_once dirname(__DIR__, 2) . '/includes/store.php';
require_once dirname(__DIR__, 2) . '/includes/blog.php';
require_once dirname(__DIR__, 2) . '/includes/content_stage_b.php';

$GLOBALS['__tests_run'] = 0;
$GLOBALS['__tests_fail'] = 0;
$GLOBALS['__tests_failures'] = [];

function t_assert(string $name, bool $cond, string $detail = ''): void {
    $GLOBALS['__tests_run']++;
    if (!$cond) {
        $GLOBALS['__tests_fail']++;
        $GLOBALS['__tests_failures'][] = "FAIL: {$name}" . ($detail !== '' ? " — {$detail}" : '');
    }
}
function t_eq(string $name, mixed $expected, mixed $actual): void {
    t_assert($name, $expected === $actual, 'ожидалось ' . var_export($expected, true) . ', получено ' . var_export($actual, true));
}
function t_float(string $name, float $expected, mixed $actual): void {
    t_assert($name, is_numeric($actual) && abs($expected - (float)$actual) < 0.0001, 'ожидалось ' . var_export($expected, true) . ', получено ' . var_export($actual, true));
}

// ---------- 1. validate_phone ----------
$p = validate_phone('+7 999 123-45-67');
t_assert('phone +7 valid', $p !== null && $p['digits'] === '79991234567');
$p = validate_phone('8 (999) 123-45-67');
t_assert('phone 8(...) valid', $p !== null && $p['digits'] === '89991234567');
$p = validate_phone('999 123-45-67');
t_assert('phone 10 digits valid', $p !== null && $p['digits'] === '9991234567');
$p = validate_phone("999 123-45-67\u{0000}");
t_assert('phone control chars stripped', $p !== null && $p['digits'] === '9991234567');
t_assert('phone letters rejected', validate_phone('abc') === null);
t_assert('phone too short rejected', validate_phone('12345') === null);
t_assert('phone too long digits rejected', validate_phone('+1 999 12345678901234') === null);
t_assert('phone empty rejected', validate_phone('') === null);

// ---------- 2. h() escaping ----------
t_eq('h escapes <script>', '&lt;script&gt;', h('<script>'));
t_eq('h escapes quotes', '&quot;&amp;&#039;', h('"&\''));

// ---------- 3. multibyte ----------
t_eq('text_length utf8', 4, text_length('окна'));
t_eq('text_substr utf8', 'окна', text_substr('окнавезде', 0, 4));

// ---------- 4. money ----------
t_eq('money format', '1 235 ₽', money(1234.5));

// ---------- 5. LIKE escape ----------
t_eq('like escape', 'a!!b!%c!_d', escape_like_pattern('a!b%c_d'));

// ---------- 6. calculate_estimate ----------
$catalog = [
    'single' => [['id' => 'single-1', 'name' => 'Тест профиль', 'grade' => 'Эконом', 'hardwarePrices' => ['VORNE' => 1000, 'ROTO' => 1200]]],
    'double' => [],
    'blind' => [['id' => 'blind-1', 'name' => 'Глухое', 'grade' => 'Комфорт', 'pricePerSqm' => 800]],
    'balcony' => [['id' => 'balcony-1', 'name' => 'Балконный блок', 'grade' => 'Эконом', 'hardware' => 'Комплект', 'pricePerUnit' => 15000]],
];
$markup = ['single' => 30, 'double' => 30, 'blind' => 25, 'balcony' => 30];

$e = calculate_estimate([
    'construction' => 'single', 'productId' => 'single-1', 'grade' => 'Эконом', 'hardware' => 'VORNE',
    'width' => 1400, 'height' => 1400, 'quantity' => 2,
], $catalog, $markup);
t_assert('estimate single exists', $e !== null);
t_float('estimate single retailTotal', 5096.0, $e['retailTotal'] ?? null); // round(1400*1400/1e6*1000*1.3)=2548 *2
t_float('estimate single retailPerUnit', 2548.0, $e['retailPerUnit'] ?? null);
t_eq('estimate single markup', 30.0, $e['markupPercent'] ?? null);

t_assert('estimate wrong hardware null', calculate_estimate(['construction'=>'single','productId'=>'single-1','grade'=>'Эконом','hardware'=>'XYZ','width'=>1400,'height'=>1400,'quantity'=>1], $catalog, $markup) === null);
t_assert('estimate wrong grade null', calculate_estimate(['construction'=>'single','productId'=>'single-1','grade'=>'Бизнес','hardware'=>'VORNE','width'=>1400,'height'=>1400,'quantity'=>1], $catalog, $markup) === null);
t_assert('estimate unknown product null', calculate_estimate(['construction'=>'single','productId'=>'nope','grade'=>'Эконом','hardware'=>'VORNE','width'=>1400,'height'=>1400,'quantity'=>1], $catalog, $markup) === null);
t_assert('estimate zero width null', calculate_estimate(['construction'=>'single','productId'=>'single-1','grade'=>'Эконом','hardware'=>'VORNE','width'=>0,'height'=>1400,'quantity'=>1], $catalog, $markup) === null);
t_assert('estimate quantity zero null', calculate_estimate(['construction'=>'single','productId'=>'single-1','grade'=>'Эконом','hardware'=>'VORNE','width'=>1400,'height'=>1400,'quantity'=>0], $catalog, $markup) === null);

$b = calculate_estimate(['construction'=>'blind','productId'=>'blind-1','grade'=>'Комфорт','hardware'=>'','width'=>2000,'height'=>1500,'quantity'=>1], $catalog, $markup);
t_assert('estimate blind exists', $b !== null);
t_float('estimate blind retailPerUnit', 3000.0, $b['retailPerUnit'] ?? null); // 3 м² * 800 * 1.25 = 3000

$bc = calculate_estimate(['construction'=>'balcony','productId'=>'balcony-1','balconyOptionId'=>'balcony-1','grade'=>'Эконом','hardware'=>'','quantity'=>3], $catalog, $markup);
t_assert('estimate balcony exists', $bc !== null);
t_float('estimate balcony retailPerUnit', 19500.0, $bc['retailPerUnit'] ?? null);
t_float('estimate balcony retailTotal', 58500.0, $bc['retailTotal'] ?? null);
t_eq('estimate balcony unit name', 'за комплект', $bc['unitName'] ?? null);

// ---------- 6b. факторы расчёта (створки/стеклопакет/ламинация) ----------
$e3 = calculate_estimate(['construction'=>'single','productId'=>'single-1','grade'=>'Эконом','hardware'=>'VORNE','width'=>1400,'height'=>1400,'quantity'=>1,'sashCount'=>'three'], $catalog, $markup);
t_float('estimate 3 sashes factor', 2930.0, $e3['retailPerUnit'] ?? null); // 1000*1.3*1.15=1495 *1.96=2930.2
$g2 = calculate_estimate(['construction'=>'single','productId'=>'single-1','grade'=>'Эконом','hardware'=>'VORNE','width'=>1400,'height'=>1400,'quantity'=>1,'glass'=>'double'], $catalog, $markup);
t_float('estimate double glass surcharge', 4116.0, $g2['retailPerUnit'] ?? null); // (1300+800)*1.96=4116
$lam = calculate_estimate(['construction'=>'single','productId'=>'single-1','grade'=>'Эконом','hardware'=>'VORNE','width'=>1400,'height'=>1400,'quantity'=>1,'profileFinishCategory'=>'two-sides'], $catalog, $markup);
t_float('estimate lamination two-sides', 10192.0, $lam['retailPerUnit'] ?? null); // (1300+3900)*1.96=10192
$opts = ['sash_factor_one'=>0.8,'sash_factor_two'=>1.0,'sash_factor_three'=>1.2,'glass_double_surcharge'=>500.0,'lamination_one_surcharge'=>1000.0,'lamination_two_surcharge'=>2000.0];
$e1 = calculate_estimate(['construction'=>'single','productId'=>'single-1','grade'=>'Эконом','hardware'=>'VORNE','width'=>1400,'height'=>1400,'quantity'=>1,'sashCount'=>'one'], $catalog, $markup, $opts);
t_float('estimate custom options sash one', 2038.0, $e1['retailPerUnit'] ?? null); // 1000*1.3*0.8=1040 *1.96=2038.4

// ---------- 7. store_spec_summary (legacy JSON) ----------
$summary = store_spec_summary(['width' => 1400, 'height' => 1400]);
t_assert('spec summary legacy no warning', str_contains($summary, '1400 × 1400 мм'));

// ---------- 8. rate limiter ----------
$k = 'test-key-' . bin2hex(random_bytes(4));
t_assert('rl hit 1', rl_hit('t1', 3, 60, $k) === true);
t_assert('rl hit 2', rl_hit('t1', 3, 60, $k) === true);
t_assert('rl hit 3', rl_hit('t1', 3, 60, $k) === true);
t_eq('rl count after 3', 3, rl_count('t1', $k));
t_assert('rl hit 4 blocked', rl_hit('t1', 3, 60, $k) === false);
t_assert('rl blocked flag', rl_blocked('t1', 3, 60, $k) === true);
t_assert('rl other key unaffected', rl_hit('t1', 3, 60, $k . '-other') === true);

// Скользящее окно: короткое окно истекает, счётчик обнуляется.
$k2 = 'test-key2-' . bin2hex(random_bytes(4));
rl_hit('t2', 2, 1, $k2); rl_hit('t2', 2, 1, $k2);
t_assert('rl window limit reached', rl_hit('t2', 2, 1, $k2) === false);
sleep(2);
t_assert('rl window expired resets', rl_hit('t2', 2, 1, $k2) === true);

// ---------- 9. blog_slugify ----------
t_eq('slugify translit', 'pvkh-okna', blog_slugify('ПВХ окна'));
$long = blog_slugify(str_repeat('д', 60));
t_assert('slugify length <= 180', strlen($long) <= 180);
t_assert('slugify not empty', $long !== '' && $long !== 'article');

// ---------- 10. blog_sanitise_html ----------
$clean = blog_sanitise_html('<script>alert(1)</script><p>Текст</p>');
t_assert('sanitise removes script', !str_contains($clean, 'script') && str_contains($clean, 'Текст'));
$clean2 = blog_sanitise_html('<a href="javascript:alert(1)">x</a>');
t_assert('sanitise strips javascript href', !str_contains($clean2, 'javascript'));
$clean3 = blog_sanitise_html('<a href="https://ya.ru" target="_blank">x</a>');
if (class_exists(DOMDocument::class)) {
    t_assert('sanitise adds nofollow', str_contains($clean3, 'rel="nofollow noopener noreferrer"'));
} else {
    // Без ext-dom fallback намеренно удаляет ссылки и все атрибуты,
    // сохраняя только безопасный текст. Это более строгий режим.
    t_assert('sanitise fallback strips link attributes', !str_contains($clean3, '<a') && str_contains($clean3, 'x') && !str_contains($clean3, 'href'));
}
$clean4 = blog_sanitise_html('<script>alert(1)');
t_assert('sanitise removes unclosed script', !str_contains($clean4, 'script') && !str_contains($clean4, 'alert'));

// ---------- 11. consent_version ----------
t_eq('consent version', '2026-11-24-v1', consent_version());

// ---------- 12. CSRF ----------
$_POST = ['csrf' => csrf_token()];
t_assert('csrf verify ok', verify_csrf() === true);
$_POST = ['csrf' => 'wrong'];
t_assert('csrf verify fail', verify_csrf() === false);
$_POST = [];

// ---------- 13. breadcrumb_jsonld ----------
$bc2 = breadcrumb_jsonld([['name'=>'Главная','url'=>'https://edarabota.ru/'],['name'=>'Каталог','url'=>'https://edarabota.ru/shop']]);
$decoded = json_decode($bc2, true);
t_assert('breadcrumb valid json', is_array($decoded) && ($decoded['@type'] ?? '') === 'BreadcrumbList' && count($decoded['itemListElement'] ?? []) === 2);

// ---------- 14. blog_reading_time ----------
t_eq('reading time empty', 1, blog_reading_time(''));
t_eq('reading time short', 1, blog_reading_time('<p>Небольшая статья</p>'));
t_assert('reading time scales with length', blog_reading_time(str_repeat('слово ', 500)) === 3); // 500 слов / 200 = 2.5 -> 3
t_eq('reading time ignores tags', blog_reading_time('<p>'.str_repeat('слово ', 400).'</p>'), blog_reading_time(str_repeat('слово ', 400)));

// ---------- 15. blog_share_url ----------
$su = blog_share_url('telegram', 'https://edarabota.ru/blog/post', 'Заголовок статьи');
t_assert('share telegram encodes url', str_contains($su, 'https://t.me/share/url?url=') && str_contains($su, rawurlencode('https://edarabota.ru/blog/post')));
$sv = blog_share_url('vk', 'https://edarabota.ru/blog/post', 'Заголовок');
t_assert('share vk encodes title', str_contains($sv, 'https://vk.com/share.php?url=') && str_contains($sv, rawurlencode('Заголовок')));
$sw = blog_share_url('whatsapp', 'https://edarabota.ru/blog/post', 'Заголовок');
t_assert('share whatsapp', str_contains($sw, 'https://wa.me/?text='));
t_eq('share unknown network falls back to url', 'https://x.test', blog_share_url('nope', 'https://x.test', 't'));

// ---------- 16. Stage B editorial helpers ----------
t_eq('Stage B JSON array valid', ['x'], stage_b_json_array('["x"]'));
t_eq('Stage B JSON array invalid', [], stage_b_json_array('{bad'));
t_eq('Stage B parse lines trims', ['one','two'], stage_b_parse_lines(" one \n\ntwo "));
t_eq('Stage B parse pairs', [['title'=>'Вопрос','value'=>'Ответ']], stage_b_parse_pairs("Вопрос | Ответ"));
t_assert('Stage B HTTP URL accepts HTTPS', stage_b_http_url('https://example.com/doc'));
t_assert('Stage B HTTP URL rejects javascript', !stage_b_http_url('javascript:alert(1)'));
t_assert('Stage B internal URL accepts local path', stage_b_internal_url('/services/measurement'));
t_assert('Stage B internal URL rejects protocol-relative', !stage_b_internal_url('//evil.example/path'));
t_assert('Stage B internal URL rejects admin paths', !stage_b_internal_url('/admin/orders'));
t_assert('Stage B internal URL rejects checkout paths', !stage_b_internal_url('/checkout'));
t_assert('Stage B workflow draft to review', stage_b_transition_allowed('draft','in_review'));
t_assert('Stage B workflow review to approved', stage_b_transition_allowed('in_review','approved'));
t_assert('Stage B workflow approved to published', stage_b_transition_allowed('approved','published'));
t_assert('Stage B workflow rejects draft to published', !stage_b_transition_allowed('draft','published'));
t_assert('Stage B workflow rejects rejected to published', !stage_b_transition_allowed('rejected','published'));
t_assert('Stage B workflow allows published to draft', stage_b_transition_allowed('published','draft'));
t_assert('Stage B workflow allows published to re-review', stage_b_transition_allowed('published','in_review'));
t_assert('Stage B workflow rejects draft to approved', !stage_b_transition_allowed('draft','approved'));
t_assert('Stage B workflow rejects in-review to published bypass', !stage_b_transition_allowed('in_review','published'));

// ---------- 17. Blog editorial workflow gates ----------
t_eq('publication requires explicit confirmation', ['confirm_publish'], stage_b_transition_confirmation_errors('approved','published', []));
t_eq('publication accepts explicit confirmation', [], stage_b_transition_confirmation_errors('approved','published', ['confirm_publish'=>'1']));
t_eq('unpublish requires explicit confirmation', ['confirm_unpublish'], stage_b_transition_confirmation_errors('published','draft', []));
t_eq('unpublish accepts explicit confirmation', [], stage_b_transition_confirmation_errors('published','draft', ['confirm_unpublish'=>'1']));
t_eq('ordinary draft transition needs no extra confirmation', [], stage_b_transition_confirmation_errors('draft','in_review', []));
$readyBlogPost = [
    'title' => 'Проверочная статья',
    'slug' => 'proverochnaya-statya',
    'content' => '<h2>Раздел</h2><p>Текст статьи.</p>',
    'category_id' => 2,
    'seo_title' => 'Проверочная статья — ОкнаВезде',
    'seo_description' => 'Описание проверочной статьи для поисковых систем.',
    'cover_image' => '/uploads/blog/test.webp',
];
$readyBlogEditorial = [
    'reviewer_expert_id' => 1,
    'fact_checked_at' => '2026-12-07',
    'cover_alt' => 'Пластиковое окно в интерьере',
    'sources_json' => '[{"title":"Техническая документация","url":"https://example.com/spec"}]',
    'faq_json' => '[{"title":"Что проверить?","value":"Проверить характеристики и комплектацию."}]',
];
t_eq('blog publication gate accepts complete article', [], stage_b_blog_publication_errors($readyBlogPost, $readyBlogEditorial));
$withoutReviewer = $readyBlogEditorial; $withoutReviewer['reviewer_expert_id'] = null;
t_assert('blog publication gate requires reviewer', in_array('эксперт-рецензент', stage_b_blog_publication_errors($readyBlogPost, $withoutReviewer), true));
$withoutFactDate = $readyBlogEditorial; $withoutFactDate['fact_checked_at'] = '';
t_assert('blog publication gate requires fact-check date', in_array('дата технической проверки', stage_b_blog_publication_errors($readyBlogPost, $withoutFactDate), true));
$futureFactDate = $readyBlogEditorial; $futureFactDate['fact_checked_at'] = '2099-12-31';
t_assert('blog publication gate rejects future fact-check date', in_array('дата технической проверки не может быть в будущем', stage_b_blog_publication_errors($readyBlogPost, $futureFactDate), true));
$withoutSources = $readyBlogEditorial; $withoutSources['sources_json'] = '[]';
t_assert('blog publication gate requires source', in_array('хотя бы один источник с названием и HTTP(S)-ссылкой', stage_b_blog_publication_errors($readyBlogPost, $withoutSources), true));
$withoutFaq = $readyBlogEditorial; $withoutFaq['faq_json'] = '[{"title":"Вопрос","value":""}]';
t_assert('blog publication gate requires complete FAQ', in_array('хотя бы один полный вопрос и ответ FAQ', stage_b_blog_publication_errors($readyBlogPost, $withoutFaq), true));
$withoutSeo = $readyBlogPost; $withoutSeo['seo_description'] = '';
t_assert('blog publication gate requires SEO description', in_array('SEO Description', stage_b_blog_publication_errors($withoutSeo, $readyBlogEditorial), true));
$withoutAlt = $readyBlogEditorial; $withoutAlt['cover_alt'] = '';
t_assert('blog publication gate requires cover alt when image exists', in_array('ALT изображения обложки', stage_b_blog_publication_errors($readyBlogPost, $withoutAlt), true));
$invalidSlug = $readyBlogPost; $invalidSlug['slug'] = 'javascript:alert(1)';
t_assert('blog publication gate rejects invalid slug', in_array('корректный адрес (slug)', stage_b_blog_publication_errors($invalidSlug, $readyBlogEditorial), true));
t_eq('blog review gate allows a complete draft without editorial approval data', [], stage_b_blog_review_errors($readyBlogPost));

// ---------- Итог ----------
echo "\n====================================\n";
echo "Тестов выполнено: {$GLOBALS['__tests_run']}\n";
echo "Ошибок: {$GLOBALS['__tests_fail']}\n";
if ($GLOBALS['__tests_fail'] > 0) {
    echo implode("\n", $GLOBALS['__tests_failures']) . "\n";
    exit(1);
}
echo "ВСЕ ТЕСТЫ ПРОЙДЕНЫ\n";
exit(0);
