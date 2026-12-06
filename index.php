<?php
require __DIR__.'/includes/bootstrap.php';
require_once __DIR__.'/includes/store.php';
$path=parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path=rtrim($path,'/') ?: '/';
if ($path === '/admin/blog' || str_starts_with($path, '/admin/blog/')) { require __DIR__.'/admin/blog.php'; exit; }
if ($path === '/admin/pages') { require __DIR__.'/admin/seo-pages.php'; exit; }
if ($path === '/admin/orders' || preg_match('~^/admin/orders/\d+$~', $path)) { require __DIR__.'/admin/orders.php'; exit; }
if (in_array($path, ['/shop','/shop/configure','/cart','/checkout','/order/complete'], true)) { require __DIR__.'/modules/store/public.php'; exit; }
if (preg_match('~^/product/[a-z0-9-]{1,100}$~', $path)) { require __DIR__.'/modules/store/product.php'; exit; }
if ($path === '/blog' || str_starts_with($path, '/blog/')) { require __DIR__.'/modules/blog/public.php'; exit; }
if ($path === '/feed.xml' || $path === '/rss') { require __DIR__.'/modules/blog/feed.php'; exit; }
if ($path === '/search') { require __DIR__.'/modules/search/public.php'; exit; }
if (in_array($path, ['/portfolio','/reviews'], true)) { require __DIR__.'/modules/portfolio/public.php'; exit; }
$catalogPages=[
 '/catalog/apartment'=>['Окна для квартиры в Ярославле','Подбор пластиковых окон для квартиры: профильные системы, варианты створок и комплектация.','Окна для квартиры','Подберите оконную конструкцию для квартиры в Ярославле. Выберите профиль, размеры и пожелания к комплектации.'],
 '/catalog/house'=>['Окна для загородного дома в Ярославле и области','Продажа пластиковых окон для частных и загородных домов в Ярославле и Ярославской области.','Окна для дома','Подберите окна для загородного дома с учётом размеров, профильной системы и требований к остеклению.'],
 '/catalog/balcony'=>['Балконные блоки в Ярославле','Балконные оконно-дверные блоки: варианты профильных систем и комплектации.','Балконные блоки','Выберите балконный блок и укажите размеры оконной и дверной частей для индивидуального расчёта.']
];
$profiles=['rehau'=>'REHAU','kbe'=>'KBE','brusbox'=>'BRUSBOX','proplex'=>'PROPLEX','novotex'=>'NOVOTEX','knipping'=>'KNIPPING','kommerling'=>'KÖMMERLING','diamand'=>'DIAMAND'];
$profileSearchTerms=['rehau'=>'REHAU','kbe'=>'KBE','brusbox'=>'BRUSBOX','proplex'=>'PROPLEX','novotex'=>'NOVOTEX','knipping'=>'KNIPPING','kommerling'=>'KOMMERLING','diamand'=>'DIAMAND'];
$knownStaticPaths=array_merge(['/'],array_keys($catalogPages),['/portfolio','/reviews','/geography','/plastic-windows-yaroslavl','/guide/choose-plastic-windows-yaroslavl','/profiles','/profiles/compare','/privacy','/about','/delivery','/installation','/contacts']);
$isKnownProfilePath=(bool)(preg_match('#^/profiles/([a-z0-9-]+)$#',$path,$knownProfileMatch) && isset($profiles[$knownProfileMatch[1]]));
$isKnownRoute=in_array($path,$knownStaticPaths,true)||$isKnownProfilePath;
if (isset($catalogPages[$path])) { [$pageTitle,$pageDescription,$heading,$intro]=$catalogPages[$path]; }
elseif ($path==='/geography') { $pageTitle='Продажа пластиковых окон в Ярославле и Ярославской области — ОкнаВезде'; $pageDescription='Подбор и продажа оконных конструкций в Ярославле и области. Доставка бесплатная и уже включена в стоимость изделий.'; $heading='География продаж'; $intro='Компания «ОкнаВезде» продаёт оконные конструкции в Ярославле и Ярославской области. Доставка бесплатная: её стоимость уже включена в стоимость изделий. Возможность и условия монтажа обсуждаются индивидуально.'; }
elseif ($path==='/plastic-windows-yaroslavl') { $pageTitle='Купить пластиковые окна в Ярославле — подбор и расчёт | ОкнаВезде'; $pageDescription='Купить пластиковые окна в Ярославле: подбор конструкции по размерам и профильной системе, предварительный расчёт по каталогу и заявка менеджеру.'; $heading='Пластиковые окна в Ярославле'; $intro='Подберите оконную конструкцию по типу, размерам и профильной системе. Мы продаём окна и помогаем определиться с комплектацией. Возможность и условия монтажа обсуждаются индивидуально.'; }
elseif ($path==='/guide/choose-plastic-windows-yaroslavl') { $pageTitle='Как выбрать пластиковые окна — руководство покупателя | ОкнаВезде'; $pageDescription='Практическое руководство: профиль, стеклопакет, створки, фурнитура и параметры перед покупкой окон в Ярославле.'; $heading='Как выбрать пластиковые окна'; $intro='Перед покупкой определите размеры конструкции, количество створок, способ открывания, требования к остеклению и профильную систему. Визуальные параметры в конфигураторе помогают сформировать запрос, а точная комплектация подтверждается отдельно.'; }
elseif ($path==='/profiles' || (preg_match('#^/profiles/([a-z0-9-]+)$#',$path,$pm) && isset($profiles[$pm[1]]) && ($pm[1] ?? '')!=='compare')) { $slug=$pm[1]??''; $brand=$profiles[$slug]??''; $pageTitle=$brand?($brand.' — профильные системы | ОкнаВезде'):'Профильные системы пластиковых окон — ОкнаВезде'; $pageDescription=$brand?('Профильные системы '.$brand.' в Ярославле: подбор окна с профилем '.$brand.' и предварительный расчёт. Наличие и точная комплектация подтверждаются менеджером.'):'Сравнение профильных систем и подбор пластиковых окон для покупки в Ярославле.'; $heading=$brand?('Профильные системы '.$brand):'Профильные системы'; $intro=$brand?'Посмотрите доступные варианты профильной системы и отправьте запрос на расчёт конструкции. Наличие и точная комплектация подтверждаются менеджером.':'Сравните профильные системы и выберите вариант для вашего окна. Итоговая комплектация зависит от выбранной конструкции и уточняется при оформлении заказа.'; }
elseif ($path==='/profiles/compare') { $pageTitle='Сравнение профильных систем пластиковых окон | ОкнаВезде'; $pageDescription='Сравните профильные системы по характеристикам и выберите подходящий вариант.'; $heading='Сравнение профильных систем'; $intro='При сравнении учитывайте монтажную глубину, число камер, стеклопакет и доступность нужной конфигурации. Не выбирайте профиль только по названию бренда.'; }
elseif ($path==='/privacy') { $pageTitle='Политика конфиденциальности — ОкнаВезде'; $pageDescription='Информация об обработке персональных данных.'; $heading='Политика конфиденциальности'; $intro='Страница требует заполнения сведениями об операторе персональных данных и фактических условиях обработки. До проверки и заполнения документ не следует считать окончательной политикой.'; $robots='noindex, nofollow'; }
elseif ($path==='/about') { $pageTitle='О компании «ОкнаВезде» — продажа окон в Ярославле'; $pageDescription='«ОкнаВезде» — подбор и продажа пластиковых окон в Ярославле и Ярославской области. Условия доставки и монтажа.'; $heading='О компании «ОкнаВезде»'; $intro='«ОкнаВезде» занимается подбором и продажей оконных конструкций для квартир, домов и балконных проёмов в Ярославле и Ярославской области. Мы помогаем выбрать профильную систему и комплектацию, а окончательные параметры и стоимость подтверждаются перед оформлением заказа.'; }
elseif ($path==='/delivery') { $pageTitle='Доставка пластиковых окон в Ярославле и области — ОкнаВезде'; $pageDescription='Доставка окон бесплатная: стоимость доставки уже включена в стоимость изделий. Уточните детали получения при оформлении заказа.'; $heading='Доставка окон'; $intro='Доставка бесплатная: её стоимость уже включена в стоимость изделий. При оформлении заказа менеджер согласует с вами детали и место получения.'; }
elseif ($path==='/installation') { $pageTitle='Монтаж пластиковых окон — условия согласования | ОкнаВезде'; $pageDescription='Монтаж окон обсуждается индивидуально при оформлении заказа. Уточняются возможность, состав и стоимость работ.'; $heading='Монтаж окон'; $intro='«ОкнаВезде» занимается продажей оконных конструкций. Возможность монтажа, состав работ, сроки и стоимость обсуждаются индивидуально с менеджером до подтверждения заказа. Не включайте монтаж в расчёт как гарантированную услугу без отдельного согласования.'; }
elseif ($path==='/contacts') {
    $pageTitle='Контакты «ОкнаВезде» — Ярославль';
    $pageDescription='Контактная информация и сведения о компании «ОкнаВезде» в Ярославле.';
    $heading='Контакты';
    $intro='Компания работает с заказами на пластиковые окна в Ярославле и Ярославской области. Уточните параметры конструкции в каталоге и отправьте запрос на расчёт.';
    $contactPhone=trim((string)cfg('company_phone'));
    if ($contactPhone==='') $contactPhone='8 901 056-56-67';
    $contactEmail=trim((string)cfg('company_email'));
    if ($contactEmail==='') $contactEmail='ilya-ivanov2026@bk.ru';
    $contactAddress=trim((string)cfg('company_address'));
    $legalName=trim((string)cfg('company_legal_name'));
    $companyInn=trim((string)cfg('company_inn'));
    $companyOgrn=trim((string)cfg('company_ogrn'));
    if ($contactPhone==='' && $contactEmail==='' && $contactAddress==='') $robots='noindex, follow';
}
else { $pageTitle='Пластиковые окна в Ярославле — ОкнаВезде'; $pageDescription='Подбор и продажа пластиковых окон в Ярославле и Ярославской области. Каталог, профильные системы и конфигуратор.'; }

// Страницы брендов наполняются только позициями действующего каталога.
// Источник — существующая price_items; прайс и формулы расчёта не изменяются.
$profileDetailSlug = null;
$profileDetailName = '';
$profileProducts = [];
$availableProfiles = [];
$profileLookupFailed = false;
if (preg_match('#^/profiles/([a-z0-9-]+)$#', $path, $profileMatch) && isset($profiles[$profileMatch[1]]) && $path !== '/profiles/compare') {
    $profileDetailSlug = $profileMatch[1];
    $profileDetailName = $profiles[$profileDetailSlug];
    try {
        $profileSql = 'SELECT id,category,name,grade FROM price_items WHERE name LIKE ?';
        $profileParams = ['%' . $profileSearchTerms[$profileDetailSlug] . '%'];
        // "Termo" is not accepted as a REHAU match without supplier proof:
        // MONTBLANC separately documents its own TERMO 60 profile system.
        if ($profileDetailSlug === 'rehau') {
            $profileSql .= ' AND name NOT LIKE ?';
            $profileParams[] = '%TERMO%';
        }
        $profileSt = db()->prepare($profileSql . ' ORDER BY name');
        $profileSt->execute($profileParams);
        $profileProducts = $profileSt->fetchAll();
    } catch (Throwable $profileError) {
        $profileLookupFailed = true;
        error_log('Profile landing lookup failed: ' . $profileError->getMessage());
    }
    if (!$profileProducts) $robots = 'noindex, follow';
}
$profileCompareRows = [];
if ($path === '/profiles' || $path === '/profiles/compare') {
    try {
        $profileCatalogRows = db()->query('SELECT id,category,name,grade FROM price_items ORDER BY name')->fetchAll();
        foreach ($profileCatalogRows as $profileCatalogRow) {
            $profileNameRow = (string)($profileCatalogRow['name'] ?? '');
            foreach ($profileSearchTerms as $slug => $searchTerm) {
                if ($slug === 'rehau' && stripos($profileNameRow, 'TERMO') !== false) continue;
                if (stripos($profileNameRow, $searchTerm) !== false) { $availableProfiles[$slug] = $profiles[$slug]; break; }
            }
        }
        if ($path === '/profiles/compare') $profileCompareRows = $profileCatalogRows;
        if (!$profileCatalogRows) $robots = 'noindex, follow';
    } catch (Throwable $profileListError) {
        $profileLookupFailed = true;
        error_log('Profile list lookup failed: ' . $profileListError->getMessage());
    }
}
if ($profileLookupFailed) { http_response_code(503); $robots = 'noindex, nofollow'; $noCanonical = true; $canonical = ''; }
$breadcrumbItems=[['name'=>'Главная','url'=>site_url().'/']];
if(isset($catalogPages[$path])){$breadcrumbItems[]=['name'=>'Каталог окон','url'=>site_url().'/shop'];$breadcrumbItems[]=['name'=>$catalogPages[$path][2]];}
elseif($path==='/profiles/compare'){$breadcrumbItems[]=['name'=>'Профильные системы','url'=>site_url().'/profiles'];$breadcrumbItems[]=['name'=>'Сравнение'];}
elseif(str_starts_with($path,'/profiles/')){$breadcrumbItems[]=['name'=>'Профильные системы','url'=>site_url().'/profiles'];$breadcrumbItems[]=['name'=>$profiles[$pm[1]??'']??'Профиль'];}
elseif($path!=='/'&&isset($heading)){$breadcrumbItems[]=['name'=>$heading];}
if(count($breadcrumbItems)>1)$breadcrumb=breadcrumb_jsonld($breadcrumbItems);
if ($path==='/admin' || $path==='/admin/leads' || preg_match('~^/admin/leads/\\d+$~',$path) || $path==='/admin/prices' || $path==='/admin/catalog' || $path==='/admin/portfolio' || $path==='/admin/reviews' || $path==='/admin/experts' || $path==='/admin/logout') { require __DIR__.'/admin/router.php'; exit; }
$managedSeoPage = null;
if (!$isKnownRoute && !str_starts_with($path, '/admin')) {
    try { require_once __DIR__.'/includes/seo_pages.php'; $managedSeoPage = seo_page_find_public(db(), $path); }
    catch (Throwable $seoPageError) { error_log('Managed SEO page lookup failed: '.$seoPageError->getMessage()); }
    if ($managedSeoPage) {
        $isKnownRoute = true;
        $pageTitle = (string)$managedSeoPage['seo_title'];
        $pageDescription = (string)$managedSeoPage['seo_description'];
        $heading = (string)$managedSeoPage['h1'];
        $intro = '';
        $robots = (string)$managedSeoPage['robots'];
        $canonical = site_url().'/'.(string)$managedSeoPage['slug'];
    }
}
if (!$isKnownRoute) { http_response_code(404); $pageTitle='Страница не найдена — ОкнаВезде'; $pageDescription='Запрошенная страница не найдена.'; $robots='noindex, follow'; $noCanonical=true; }
if ($path==='/') { $ogImage='https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=80'; }
ob_start();
require __DIR__.'/includes/header.php';
if (!$isKnownRoute): ?>
<section class="section"><div class="shell"><span class="eyebrow">ОКНАВЕЗДЕ / 404</span><h1 class="inner-title">Страница не найдена</h1><p class="section-intro wide">Проверьте адрес или вернитесь на главную страницу.</p><p><a class="button button-gold" href="/">На главную ↗</a></p></div></section>
<?php elseif ($path==='/'):
?>
<section class="hero"><div class="hero-image" role="img" aria-label="Светлый современный интерьер с большими окнами" style="background-image:linear-gradient(90deg,rgba(22,29,27,.84),rgba(22,29,27,.28)),url('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1800&q=80')"></div><div class="shell hero-content"><div class="hero-copy"><span class="eyebrow eyebrow-light">ОКНА ДЛЯ ВАШЕГО ПРОСТРАНСТВА · ЯРОСЛАВЛЬ</span><h1>Окна, которые<br><em>подходят вам.</em></h1><p>Подбор и продажа пластиковых окон для квартир, домов и балконов. Укажите размеры и пожелания — подготовим предварительный расчёт и согласуем детали заказа.</p><div class="hero-actions"><a class="button button-gold" href="#selection">Рассчитать стоимость <span>↗</span></a><a class="button button-outline-light" href="/shop">Смотреть каталог</a></div><div class="hero-reassurance"><span><i>01</i> Подбор по параметрам</span><span><i>02</i> Комплектация под задачу</span><span><i>03</i> Подтверждение цены менеджером</span></div></div><aside class="hero-side-note" aria-label="Информация о заказе"><span class="note-index">ВАЖНО ПЕРЕД ЗАКАЗОМ</span><span class="note-line"></span><p>Сначала —<br><em>понятный расчёт.</em></p><span class="note-caption">Итоговая стоимость и комплектация подтверждаются менеджером.</span></aside><div class="hero-bottom"><span>ОКНА ДЛЯ КВАРТИРЫ <i>·</i> ДОМА <i>·</i> БАЛКОНА</span><a href="#catalog">ВЫБРАТЬ КОНСТРУКЦИЮ <span>↓</span></a></div></div></section>
<section class="promise-strip" aria-label="Основные условия"><div class="shell promise-grid"><div class="promise-item"><span class="promise-symbol">◇</span><span><strong>Подбор под задачу</strong><small>Размеры, профиль и комплектация</small></span></div><div class="promise-item"><span class="promise-symbol">⌂</span><span><strong>Ярославль и область</strong><small>Работаем с заказами по региону</small></span></div><div class="promise-item"><span class="promise-symbol">↗</span><span><strong>Понятные условия</strong><small>Детали заказа согласуются заранее</small></span></div><div class="promise-signature">Без лишних обещаний.<br><em>Понятный выбор.</em></div></div></section>
<section class="home-conditions" aria-label="Условия покупки">
  <div class="shell home-conditions-grid">
    <article class="home-condition"><span class="home-condition-index">01 / ДОСТАВКА</span><h3>Бесплатная доставка</h3><p>Стоимость доставки уже включена в стоимость изделий. Место и детали получения согласуются с менеджером при оформлении заказа.</p><a href="/delivery">Условия доставки <b>↗</b></a></article>
    <article class="home-condition"><span class="home-condition-index">02 / МОНТАЖ</span><h3>По предварительному согласованию</h3><p>Возможность, состав работ, сроки и стоимость монтажа подтверждаются менеджером отдельно.</p><a href="/installation">Подробнее о монтаже <b>↗</b></a></article>
    <article class="home-condition"><span class="home-condition-index">03 / ОПЛАТА</span><h3>После согласования заказа</h3><p>Оплата на сайте не производится. Способ и условия оплаты обсуждаются с менеджером.</p><a href="/contacts">Связаться с компанией <b>↗</b></a></article>
  </div>
</section>
<section class="section catalog-section" id="catalog"><div class="shell"><div class="section-heading section-heading-row"><div><span class="eyebrow">01 / КАТАЛОГ</span><h2>Подберите окно<br><em>под свою задачу.</em></h2></div><p class="section-intro">Выберите оконную конструкцию, настройте размеры и комплектацию, добавьте её в корзину и оформите заказ онлайн.</p></div><div class="product-grid"><a class="product-card" href="/catalog/apartment"><span>01 / КВАРТИРА</span><h3>Окна для квартиры</h3><p>Подбор оконных конструкций для жилых комнат и кухни.</p><b>Выбрать →</b></a><a class="product-card" href="/catalog/house"><span>02 / ЗАГОРОДНЫЙ ДОМ</span><h3>Окна для дома</h3><p>Варианты профильных систем и конфигураций для частного дома.</p><b>Выбрать →</b></a><a class="product-card" href="/catalog/balcony"><span>03 / БАЛКОН</span><h3>Балконные блоки</h3><p>Оконно-дверные конструкции с индивидуальными параметрами.</p><b>Выбрать →</b></a></div><div class="store-home-link"><div><strong>Уже готовы выбрать окно?</strong><span>Откройте полный каталог, настройте параметры и соберите корзину.</span></div><a class="button button-gold" href="/shop">Перейти в каталог окон ↗</a></div></div></section>
<?php else: ?>
<section class="section"><div class="shell"><nav class="seo-breadcrumb" aria-label="Хлебные крошки"><a href="/">Главная</a><span>/</span><span><?=h($heading)?></span></nav><span class="eyebrow">ОКНАВЕЗДЕ / ЯРОСЛАВЛЬ</span><h1 class="inner-title"><?=h($heading)?></h1><?php if ($managedSeoPage): ?><div class="seo-managed-content"><?=seo_page_sanitize_content((string)$managedSeoPage['content'])?></div><?php else: ?><p class="section-intro wide"><?=h($intro)?></p><?php endif; ?><?php if ($managedSeoPage): ?><?php /* Content rendered above. */ ?><?php elseif ($path==='/privacy'): ?><div class="content-note"><strong>Документ не завершён.</strong> Перед включением индексации необходимо указать полное наименование и контакты оператора, цели и правовые основания обработки, сроки хранения, порядок отзыва согласия, сведения об используемых сервисах и фактическом порядке защиты данных. Не заменяйте эти сведения выдуманными реквизитами.</div><?php elseif ($path==='/contacts'): ?>
<div class="product-grid compact-grid">
  <?php if ($contactPhone!==''): ?><article class="product-card"><span>ТЕЛЕФОН</span><h3><a href="tel:<?=h(preg_replace('/[^0-9+]/','',$contactPhone))?>"><?=h($contactPhone)?></a></h3><p>Свяжитесь с компанией по вопросам подбора окон и оформления заказа.</p></article><?php endif; ?>
  <?php if ($contactEmail!==''): ?><article class="product-card"><span>ЭЛЕКТРОННАЯ ПОЧТА</span><h3><a href="mailto:<?=h($contactEmail)?>"><?=h($contactEmail)?></a></h3><p>Для обращений по заказам и сотрудничеству.</p></article><?php endif; ?>
  <?php if ($contactAddress!==''): ?><article class="product-card"><span>АДРЕС</span><h3><?=h($contactAddress)?></h3><p>Перед визитом заранее уточните возможность личного приёма.</p></article><?php endif; ?>
</div>
<?php if ($legalName!=='' || $companyInn!=='' || $companyOgrn!==''): ?><div class="content-note"><strong>Реквизиты</strong><p><?= $legalName!=='' ? h($legalName).'<br>' : '' ?><?= $companyInn!=='' ? 'ИНН: '.h($companyInn).'<br>' : '' ?><?= $companyOgrn!=='' ? 'ОГРН: '.h($companyOgrn) : '' ?></p></div><?php endif; ?>
<?php if ($contactPhone==='' && $contactEmail==='' && $contactAddress===''): ?><div class="content-note"><strong>Требуется заполнение контактных данных.</strong> В настройках сайта не заданы проверенные телефон, электронная почта и адрес компании. Эти сведения должен добавить владелец перед публикацией контактной страницы и её индексацией.</div><?php endif; ?>
<p><a class="button button-gold" href="/shop">Перейти в каталог окон ↗</a></p>
<?php elseif ($path==='/delivery' || $path==='/installation' || $path==='/about'): ?>
<?php if ($path==='/delivery'): ?>
<div class="seo-copy">
  <h2>Как согласовать получение заказа</h2>
  <p>Доставка бесплатная: её стоимость уже включена в стоимость изделий. При оформлении заказа сообщите менеджеру населённый пункт и детали получения — они будут согласованы до подтверждения заказа.</p>
  <h3>Что уточнить при оформлении</h3>
  <ul><li>Населённый пункт и адрес получения.</li><li>Контактный номер для согласования деталей.</li><li>Состав заказа и количество конструкций.</li><li>Особенности подъезда или доступа, которые важно заранее учесть.</li></ul>
  <h2>Оплата и гарантия</h2>
  <p>Онлайн-оплата на сайте не подключена. Способ и условия оплаты согласуются с менеджером после получения запроса.</p>
  <p>Гарантийные условия зависят от конкретного изделия. Срок и условия гарантии подтверждаются при оформлении заказа — до подтверждения попросите зафиксировать их для выбранной комплектации.</p>
</div>
<?php elseif ($path==='/installation'): ?>
<div class="seo-copy">
  <h2>Монтаж обсуждается отдельно</h2>
  <p>Продажа оконных конструкций и монтаж — разные части заказа. Возможность выполнения работ для конкретного объекта, их состав, сроки и стоимость согласуются индивидуально с менеджером. Не считайте монтаж включённым в стоимость изделия, пока это отдельно не подтверждено.</p>
  <h3>Какие сведения помогут обсудить монтаж</h3>
  <ul><li>Населённый пункт и тип объекта — квартира или частный дом.</li><li>Тип конструкции и количество оконных проёмов.</li><li>Ориентировочные размеры и фотографии проёмов, если они есть.</li><li>Особенности доступа к месту работ и ваши пожелания.</li></ul>
  <h3>Что подтвердить до заказа</h3>
  <p>Попросите менеджера отдельно указать, доступен ли монтаж, какие работы входят в согласованный объём, каковы сроки и стоимость. Если монтаж не согласован, в заказе следует считать только стоимость изделий и подтверждённые условия доставки.</p>
</div>
<?php else: ?>
<div class="seo-copy">
  <h2>Подбор и продажа оконных конструкций</h2>
  <p>«ОкнаВезде» предлагает оконные конструкции для квартир, загородных домов и балконных проёмов. На сайте можно посмотреть позиции каталога, сравнить представленные профильные системы и подготовить параметры для предварительного расчёта.</p>
  <h3>Как проходит обращение</h3>
  <ol><li>Выберите тип конструкции: окно для квартиры, дома или балконный блок.</li><li>Посмотрите позиции каталога и укажите известные размеры и пожелания.</li><li>Отправьте запрос с контактами. Менеджер уточнит детали, доступность выбранной комплектации и итоговую стоимость.</li><li>До подтверждения заказа согласуйте состав изделия, условия гарантии и получения. Монтаж, если он требуется, обсуждается отдельно.</li></ol>
  <h3>На чём основан выбор</h3>
  <p>Не выбирайте окно только по названию бренда или одному параметру профиля. Сопоставляйте конкретные серии, тип конструкции, доступную фурнитуру и документально подтверждённые характеристики. Если точных данных по модели нет, запросите их до оформления заказа.</p>
</div>
<?php endif; ?>
<div class="product-grid compact-grid"><a class="product-card" href="/shop"><span>КАТАЛОГ</span><h3>Выбрать конструкцию</h3><p>Посмотрите позиции и настройте размеры.</p><b>Открыть каталог →</b></a><a class="product-card" href="/#selection"><span>РАСЧЁТ</span><h3>Отправить запрос</h3><p>Укажите параметры конструкции и контактный телефон.</p><b>Перейти к форме →</b></a></div>
<?php elseif (isset($catalogPages[$path]) || in_array($path,['/plastic-windows-yaroslavl','/geography'])): ?>
<div class="product-grid compact-grid">
  <a class="product-card" href="/#selection"><span>ПОДБОР</span><h3>Сконфигурировать окно</h3><p>Укажите известные размеры, тип конструкции и пожелания к комплектации.</p><b>Перейти к подбору →</b></a>
  <a class="product-card" href="/profiles"><span>ПРОФИЛИ</span><h3>Профильные системы</h3><p>Посмотрите системы и модели, которые представлены в действующем каталоге.</p><b>Открыть профили →</b></a>
  <a class="product-card" href="/guide/choose-plastic-windows-yaroslavl"><span>РУКОВОДСТВО</span><h3>Как выбрать окно</h3><p>Разберитесь в основных параметрах перед отправкой запроса.</p><b>Читать руководство →</b></a>
</div>
<?php if($path==='/catalog/apartment'): ?>
<div class="seo-copy">
  <figure class="seo-illustration"><img src="/assets/illustrations/window-apartment.svg" alt="Схематическая иллюстрация окна в комнате; не фотография реального объекта" width="1200" height="720" loading="lazy" decoding="async"><figcaption>Схематическая иллюстрация; не фотография выполненного объекта и не технический чертёж конкретной системы.</figcaption></figure>
  <h2>С чего начать выбор окна для квартиры</h2>
  <p>Начните не с названия профильной системы, а с комнаты и условий эксплуатации. Для спальни могут быть важны удобство проветривания и акустический комфорт; для кухни — привычный сценарий открывания. Это не готовая спецификация: состав окна подбирают по размерам проёма и документации выбранной системы.</p>
  <h2>Какие параметры стоит сравнить</h2>
  <h3>Конструкция и створки</h3>
  <p>Определите, какие части окна должны открываться, а какие могут оставаться глухими. Учитывайте доступ к наружной стороне для ухода, расположение мебели и радиатора, а также удобство повседневного использования.</p>
  <h3>Стеклопакет и профиль</h3>
  <p>Уточните формулу стеклопакета и характеристики конкретной профильной системы. Для шумной улицы важно рассматривать не только число камер, но и конструкцию стеклопакета, герметичность узлов и условия установки. Не сравнивайте модели по одному рекламному числу.</p>
  <h3>Фурнитура и дополнительные пожелания</h3>
  <p>Выберите нужный способ открывания и проверьте, доступен ли он для выбранной позиции каталога. Цвет, ламинацию и дополнительные элементы указывайте как пожелания, пока менеджер не подтвердит совместимость.</p>
  <h2>Что подготовить для предварительного расчёта</h2>
  <ul><li>Ширину и высоту проёма, если они известны; точные размеры следует подтвердить замером.</li><li>Пожелания по количеству и открыванию створок.</li><li>Предпочтения по стеклопакету, цвету и фурнитуре.</li><li>Населённый пункт и удобный номер телефона для обратной связи.</li></ul>
  <div class="faq"><h2>Частые вопросы</h2>
    <details class="faq-item"><summary>Можно ли выбрать окно только по числу камер профиля?</summary><p>Нет. Сравнивайте конкретную серию, монтажную глубину, допустимое заполнение, стеклопакет, фурнитуру и документы. Одного параметра недостаточно.</p></details>
    <details class="faq-item"><summary>Нужно ли заранее знать точные размеры?</summary><p>Для предварительного запроса можно указать ориентировочные размеры. Перед подтверждением заказа размер проёма нужно проверить.</p></details>
    <details class="faq-item"><summary>Можно ли выбрать открывание каждой створки?</summary><p>Укажите пожелания в запросе. Возможность выбранной схемы зависит от конкретной конструкции и доступной комплектации.</p></details>
  </div>
</div>
<?php elseif($path==='/catalog/house'): ?>
<div class="seo-copy">
  <figure class="seo-illustration"><img src="/assets/illustrations/window-house.svg" alt="Схематическая иллюстрация окон в загородном доме; не фотография объекта" width="1200" height="720" loading="lazy" decoding="async"><figcaption>Схематическая иллюстрация; не фотография выполненного объекта и не технический чертёж конкретной системы.</figcaption></figure>
  <h2>Подбор окон для загородного дома начинается с плана проёмов</h2>
  <p>В частном доме окна могут отличаться по размеру, расположению и назначению помещений. Удобнее составить перечень проёмов и рассматривать их отдельно: где нужно регулярное проветривание, где важен обзор, где конструкция может оставаться глухой. Требования к каждому окну нужно подтвердить отдельно.</p>
  <h2>На что обратить внимание</h2>
  <h3>Размеры, расположение и открывание</h3>
  <p>Запишите ширину и высоту каждого проёма, этаж, ориентацию помещения и предполагаемую схему створок. Для широких или нестандартных конструкций запросите проверку допустимых размеров и конфигурации у специалиста до выбора модели.</p>
  <h3>Стеклопакет и профильная система</h3>
  <p>Сопоставляйте системы по паспортам конкретных серий и по составу стеклопакета. Не переносите характеристики одной серии на другой профиль того же бренда. Для помещений с особыми требованиями сформулируйте задачу и запросите документально подтверждённые показатели.</p>
  <h3>Логистика и получение</h3>
  <p>Заранее укажите населённый пункт, количество конструкций и особенности подъезда/доступа. Доставка бесплатная: её стоимость включена в стоимость изделий; детали получения согласуются при оформлении. Монтаж, если он нужен, подтверждается отдельно.</p>
  <h2>Чек-лист перед запросом</h2>
  <ul><li>Список проёмов с ориентировочными размерами и фотографиями, если они есть.</li><li>Назначение каждого помещения и желаемый способ открывания.</li><li>Пожелания по профилю, стеклопакету, цвету и фурнитуре.</li><li>Населённый пункт и контакт для согласования деталей заказа.</li></ul>
  <div class="faq"><h2>Частые вопросы</h2>
    <details class="faq-item"><summary>Можно ли заказать разные модели для одного дома?</summary><p>Можно отправить один запрос с перечнем конструкций. Доступность и комплектацию каждой позиции менеджер подтверждает отдельно.</p></details>
    <details class="faq-item"><summary>Подойдут ли большие створки для любого проёма?</summary><p>Допустимые размеры и вес створки зависят от системы, стеклопакета и фурнитуры. Это нужно проверять по документации и проектным ограничениям.</p></details>
    <details class="faq-item"><summary>Входит ли монтаж в стоимость окон?</summary><p>Нет автоматического включения монтажа в цену изделия. Возможность, состав, сроки и стоимость работ согласуются индивидуально.</p></details>
  </div>
</div>
<?php elseif($path==='/catalog/balcony'): ?>
<div class="seo-copy">
  <figure class="seo-illustration"><img src="/assets/illustrations/balcony-block.svg" alt="Схематическая иллюстрация оконно-дверного балконного блока; не фотография объекта" width="1200" height="720" loading="lazy" decoding="async"><figcaption>Схематическая иллюстрация; не фотография выполненного объекта и не технический чертёж конкретной системы.</figcaption></figure>
  <h2>Из каких частей состоит балконный блок</h2>
  <p>Балконный блок объединяет оконную и дверную части. Они могут отличаться размерами, способом открывания и составом заполнения. Сначала определите, как будет использоваться выход на балкон и какие створки должны открываться, а затем подберите доступную конструкцию из каталога.</p>
  <h2>Что важно согласовать</h2>
  <h3>Размеры и конфигурация</h3>
  <p>Укажите ширину и высоту оконной части и двери отдельно, если такие размеры известны. Отметьте расположение глухих и открывающихся элементов. Не выбирайте схему только по условному рисунку: конечную конфигурацию необходимо сверить с проёмом и доступными моделями.</p>
  <h3>Направление открывания и фурнитура</h3>
  <p>Подумайте, куда удобнее открывать дверь и оконные створки, не будут ли им мешать мебель и проход. Совместимость и доступность фурнитуры проверяются для конкретного варианта.</p>
  <h3>Стеклопакет и внешний вид</h3>
  <p>Уточните, какие характеристики стеклопакета нужны для помещения, и запросите подтверждение его совместимости. Цвет профиля, подоконник и дополнительные элементы можно передать как пожелания; наличие и итоговый состав подтверждаются менеджером.</p>
  <h2>Параметры для предварительного расчёта</h2>
  <ul><li>Размеры оконной и дверной частей, если они известны.</li><li>Желаемая схема открывания и расположение ручек.</li><li>Пожелания к стеклопакету, цвету и комплектации.</li><li>Количество блоков и населённый пункт.</li></ul>
  <div class="faq"><h2>Частые вопросы</h2>
    <details class="faq-item"><summary>Можно ли указать свои размеры?</summary><p>Да, ориентировочные размеры помогут подготовить запрос. Перед подтверждением заказа их необходимо проверить по фактическому проёму.</p></details>
    <details class="faq-item"><summary>Доступны ли любые схемы открывания?</summary><p>Нет. Доступность зависит от выбранной системы и конструкции. Укажите пожелания — менеджер подтвердит возможный вариант.</p></details>
    <details class="faq-item"><summary>Монтаж балконного блока включён в цену?</summary><p>Монтаж не считается включённым автоматически. Возможность и условия работ обсуждаются отдельно.</p></details>
  </div>
</div>
<?php elseif($path==='/plastic-windows-yaroslavl'): ?>
<div class="seo-copy">
  <h2>Пластиковые окна в Ярославле: выбор по задаче и параметрам</h2>
  <p>В каталоге «ОкнаВезде» представлены одностворчатые, двухстворчатые и глухие окна, а также балконные блоки. Позиции различаются профильной системой, коммерческим классом и доступными вариантами фурнитуры. Полная комплектация и технические характеристики уточняются по документации конкретной модели.</p>
  <h2>Как оформить запрос</h2>
  <ol><li>Выберите тип конструкции — для квартиры, загородного дома или балкона.</li><li>Сравните позиции каталога и укажите известные размеры.</li><li>Добавьте пожелания по открыванию, стеклопакету и внешнему виду.</li><li>Оставьте контакт. Менеджер уточнит параметры, доступность и окончательную стоимость.</li></ol>
  <h2>Условия заказа</h2>
  <p>Доставка бесплатная: её стоимость уже включена в стоимость изделий. Гарантийные условия зависят от выбранного изделия и подтверждаются при оформлении. Возможность, состав и стоимость монтажа обсуждаются отдельно.</p>
  <p>Для начала откройте <a href="/shop">каталог окон</a>, изучите <a href="/profiles">профильные системы</a> или перейдите к <a href="/guide/choose-plastic-windows-yaroslavl">руководству покупателя</a>.</p>
  <div class="faq"><h2>Частые вопросы</h2>
    <details class="faq-item"><summary>Можно ли получить предварительную стоимость без точного замера?</summary><p>Можно отправить ориентировочные параметры для предварительной оценки. Окончательная конфигурация и цена подтверждаются после уточнения размеров и комплектации.</p></details>
    <details class="faq-item"><summary>Вся ли доставка бесплатная?</summary><p>Доставка бесплатная: её стоимость уже включена в стоимость изделий. Детали места получения согласуются при оформлении.</p></details>
    <details class="faq-item"><summary>Где посмотреть доступные модели?</summary><p>В каталоге можно посмотреть текущие позиции и перейти к настройке выбранного изделия.</p></details>
  </div>
</div>
<?php elseif($path==='/geography'): ?>
<div class="seo-copy">
  <h2>Продажа окон в Ярославле и Ярославской области</h2>
  <p>Компания принимает запросы на оконные конструкции для квартир, загородных домов и балконных проёмов в Ярославле и Ярославской области. Доставка бесплатная: её стоимость включена в стоимость изделий. При оформлении менеджер согласует населённый пункт и детали получения заказа.</p>
  <h3>Что сообщить при обращении</h3>
  <ul><li>Населённый пункт и количество конструкций.</li><li>Тип объекта и назначение окон.</li><li>Ориентировочные размеры и фотографии проёмов, если они есть.</li><li>Пожелания по комплектации и удобный контакт.</li></ul>
  <p>Возможность монтажа, его состав, сроки и стоимость обсуждаются индивидуально. Перечень обслуживаемых населённых пунктов следует уточнить у менеджера до подтверждения заказа.</p>
  <p><a href="/delivery">Подробнее об условиях доставки</a> · <a href="/contacts">Связаться с компанией</a> · <a href="/shop">Открыть каталог</a></p>
</div>
<?php endif; ?>
<div class="seo-related"><a href="/shop">Открыть каталог окон →</a><a href="/delivery">Условия доставки →</a><a href="/contacts">Связаться с компанией →</a></div>
<?php elseif ($path==='/profiles/compare'): ?>
<div class="seo-copy">
  <h2>Сравнивайте конкретные серии и комплектации</h2>
  <p>Название бренда само по себе не описывает свойства окна. У одного производителя могут быть разные профильные серии, а итоговая конструкция дополнительно зависит от стеклопакета, размеров створок, армирования, уплотнений и совместимой фурнитуры.</p>
  <h2>Модели, которые есть в каталоге</h2>
  <p>Ниже приведены точные наименования из действующего прайса. Это каталожные обозначения, а не самостоятельное подтверждение производителя или модификации. «Класс» означает коммерческую категорию товара в каталоге, а не класс толщины наружных стенок профиля.</p>
  <?php if (!$profileCompareRows): ?>
    <p class="content-note">Сейчас в каталоге нет позиций для сравнения.</p>
  <?php else: ?>
  <div class="catalog-compare-table-wrap">
    <table class="catalog-compare-table" style="width:100%;min-width:720px">
      <thead><tr><th scope="col">Позиция в прайсе</th><th scope="col">Тип конструкции</th><th scope="col">Класс в каталоге</th><th scope="col">Действие</th></tr></thead>
      <tbody>
      <?php foreach ($profileCompareRows as $compareRow): ?>
        <tr>
          <td><?=h((string)$compareRow['name'])?></td>
          <td><?=h(store_construction_label((string)$compareRow['category']))?></td>
          <td><?=h((string)$compareRow['grade'])?></td>
          <td><a href="/shop/configure?id=<?=rawurlencode((string)$compareRow['id'])?>">Настроить →</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <h2>Какие технические параметры нужно запросить</h2>
  <p>Текущая таблица прайса позволяет сравнить названия, типы конструкций и коммерческие классы. Она не подтверждает монтажную глубину, число камер, класс стенки, допустимую толщину заполнения или расчётные теплотехнические и акустические показатели. Для этого нужны паспорта именно тех серий, которые указаны в названии модели.</p>
  <ul>
    <li>Монтажная глубина и конструкция камер профиля.</li>
    <li>Класс и толщина наружных/внутренних стенок по применимому стандарту.</li>
    <li>Допустимые формулы и диапазоны толщин стеклопакета.</li>
    <li>Подтверждённые характеристики окна в конкретной комплектации, а не только профиля.</li>
    <li>Совместимые варианты фурнитуры и ограничения по размерам створок.</li>
  </ul>
  <p>Пока параметр не подтверждён документом для конкретной серии, корректное значение — «нет проверенных данных». Поэтому эта страница не ранжирует производителей и не объявляет одну систему лучшей.</p>
  <p><a class="button button-gold" href="/shop">Открыть каталог и сравнить позиции ↗</a> <a class="text-link" href="/guide/choose-plastic-windows-yaroslavl">Руководство по выбору окон →</a></p>
</div>
<?php elseif ($path==='/profiles'): ?><div class="profile-list"><?php if (!$availableProfiles): ?><p class="content-note">В текущем каталоге пока нет подтверждённых позиций профильных систем.</p><?php endif; ?><?php foreach($availableProfiles as $slug=>$name): ?><a href="/profiles/<?=h($slug)?>"><?=h($name)?><span>Модели в каталоге ↗</span></a><?php endforeach; ?></div><p><a class="text-link" href="/profiles/compare">Как сравнивать профильные системы →</a></p>
<?php elseif ($profileDetailSlug !== null): ?>
<div class="seo-copy">
  <h2>Что важно знать о системе <?=h($profileDetailName)?></h2>
  <?php if ($profileDetailSlug==='rehau'): ?>
    <p>В каталоге встречаются обозначения BLITZ, GRAZIO, INTELIO и DELIGHT. Это разные линейки и варианты, поэтому характеристики одной серии нельзя переносить на другую. Для DELIGHT необходимо сверить точное обозначение серии (в том числе возможное DELIGHT-DESIGN), артикул и сторону створки с документами поставщика.</p>
    <p>Отдельно требует подтверждения каталожная строка «60 REHAU Termo». Официальная страница REHAU перечисляет отдельную систему THERMO-Design, но сходство слова Termo не доказывает, что прайсовая позиция относится именно к ней. До получения паспорта и артикула от фактического поставщика эта позиция не включается в подтверждённый список REHAU и исключена из выборки ниже. MONTBLANC также публикует собственную систему TERMO 60 — это отдельный бренд и не является основанием переименовать товар из прайса.</p>
    <h3>Опубликованные показатели профильных систем REHAU</h3>
    <p>В обзорной таблице производителя для отдельных систем указаны следующие значения:</p>
    <div class="catalog-compare-table-wrap"><table class="catalog-compare-table"><thead><tr><th>Система</th><th>Глубина профиля</th><th>Камер</th><th>Rопр, м²·°C/Вт</th></tr></thead><tbody>
      <tr><td>BLITZ</td><td>60 мм</td><td>3</td><td>0,70</td></tr>
      <tr><td>GRAZIO</td><td>70 мм</td><td>5</td><td>0,85</td></tr>
      <tr><td>DELIGHT-Design</td><td>70 мм</td><td>5</td><td>0,94</td></tr>
      <tr><td>INTELIO 80</td><td>80 мм</td><td>6</td><td>0,99</td></tr>
      <tr><td>THERMO-Design</td><td>60 мм</td><td>4</td><td>0,75</td></tr>
    </tbody></table></div>
    <p class="content-note">Это опубликованные показатели профильных систем из обзорной таблицы REHAU, а не значения готового оконного блока в конкретной комплектации. Для карточки товара требуются точный артикул, системный паспорт и спецификация поставщика. Значение THERMO-Design не переносится на прайсовое «60 REHAU Termo» без документального соответствия.</p>
    <p><a href="https://www.rehau.com/kz-kk/pro/architects" target="_blank" rel="noopener noreferrer">Обзор оконных систем REHAU с показателями ↗</a> · <a href="https://www.rehau.com/kz-kk/rehau-tech" target="_blank" rel="noopener noreferrer">Техническая документация по сериям REHAU ↗</a> · <a href="https://www.monblanc.ru/profil-pvkh/termo-60" target="_blank" rel="noopener noreferrer">Официальная информация MONTBLANC TERMO 60 ↗</a></p>
  <?php elseif ($profileDetailSlug==='kbe'): ?>
    <p>В каталоге представлены ENGINE 58, MASTER 70 и EXPERT 70. Официальный портал KBE / profine показывает для этих оконных систем отдельные разделы с системными паспортами, рекомендациями по монтажу, брошюрами допустимых размеров створок и таблицами сопротивления теплопередаче оконного блока по регионам. Сверяйте документы отдельно для каждой серии; не переносите паспорт ENGINE на MASTER или EXPERT.</p>
    <p><a href="https://archi.kbe.ru/docs/" target="_blank" rel="noopener noreferrer">Техническая документация KBE / profine ↗</a></p>
  <?php elseif ($profileDetailSlug==='brusbox'): ?>
    <p>Официальная техническая документация BRUSBOX перечисляет системы AERO (60 мм, 3 камеры, класс B) и SUPER AERO (70 мм, 5 камер, класс B). Эти сведения относятся к профильным системам. Они не подтверждают характеристики готового окна: для него отдельно проверяются армирование, стеклопакет, размеры, фурнитура и спецификация изделия. Не переносите параметры SUPER AERO на AERO.</p>
    <p><a href="https://brusbox.ru/professionalam/tehniceskaya-dokumentacia/" target="_blank" rel="noopener noreferrer">Официальная техническая документация BRUSBOX ↗</a> · <a href="https://brusbox.ru/professionalam/products/profili-brusbox/profil-brusbox-super-aero/" target="_blank" rel="noopener noreferrer">Информация о SUPER AERO ↗</a></p>
  <?php elseif ($profileDetailSlug==='proplex'): ?>
    <p>В каталоге указаны BASIS 58 и HIT 70. Производитель публикует отдельные материалы по обеим системам и протоколы испытаний. Уточняйте точную модификацию и редакцию документа: результаты испытаний профиля не следует выдавать за показатели любого готового окна.</p>
    <p><a href="https://www.proplex.ru/b2b/content/profil_proplex_basis/" target="_blank" rel="noopener noreferrer">PROPLEX BASIS ↗</a> · <a href="https://www.proplex.ru/b2b/content/profil_proplex_hit/" target="_blank" rel="noopener noreferrer">PROPLEX HIT ↗</a> · <a href="https://www.proplex.ru/b2b/certificate/protokoly-ispytaniya-produktsii/" target="_blank" rel="noopener noreferrer">Протоколы испытаний PROPLEX ↗</a></p>
  <?php elseif ($profileDetailSlug==='novotex'): ?>
    <p>В прайсе «ОкнаВезде» встречаются позиции NOVOTEX TECHNO 58 и TECHNO 70. Официальный сайт производителя ООО «Народный Пластик» в текущем публичном каталоге показывает Classic 58/70, Doors 58/70, Light, Light Decor и Termo 70, но не TECHNO. Поэтому нельзя автоматически переименовывать TECHNO в Classic или Termo, а также переносить на него характеристики этих систем. Для этих каталожных записей требуется точный паспорт (возможно, архивный) и спецификация от фактического поставщика.</p>
    <p>В копии декларационной записи РОСС RU Д-RU.РА01.В.12578/25 упоминаются оконные блоки систем NOVOTEX TECHNO 58/70; это вторичная выписка по декларации готовых блоков, а не технический паспорт профиля. <a href="https://n-plastic.ru/" target="_blank" rel="noopener noreferrer">Официальный каталог производителя NOVOTEX ↗</a> · <a href="https://www.xn----7sbajahheyaepn1ca0aveqcb0fxl.xn--p1acf/document/ross-ru-d-rura01v1257825/" target="_blank" rel="noopener noreferrer">Копия реестровой записи декларации ↗</a></p>
  <?php elseif ($profileDetailSlug==='knipping'): ?>
    <p>На официальном сайте бренда KNIPPING, связанного с profine Group, отдельно представлена система KNIPPING_Standart 58. Это даёт первичный источник для обозначения семейства. Однако каталожная запись «58 Knipping» не содержит полного названия серии и артикула, поэтому поставщик должен письменно подтвердить, что в цене используется именно KNIPPING_Standart 58, а не другое исполнение.</p>
    <p><a href="https://knipping-okna.ru/" target="_blank" rel="noopener noreferrer">Официальная информация бренда KNIPPING / profine ↗</a></p>
  <?php elseif ($profileDetailSlug==='kommerling'): ?>
    <p>Официальные материалы KÖMMERLING отдельно описывают семейство 70 мм (в том числе вариант 70 AD Standard) и семейство 76 мм, в котором доступны отдельные исполнения с уплотнением AD и MD. Короткие записи «70 Kommerling» и «76 Kommerling» в прайсе не указывают точный вариант уплотнения, артикул или модификацию; эти сведения нужно подтвердить у поставщика до переноса характеристик в карточку.</p>
    <p><a href="https://www.koemmerling.com/de/produkte/kunststoff/fenster-und-haustuersysteme/70-mm-systeme/" target="_blank" rel="noopener noreferrer">Официальная система KÖMMERLING 70 мм ↗</a> · <a href="https://www.koemmerling.com/de/produkte/kunststoff/fenster-und-haustuersysteme/76-mm-systeme/" target="_blank" rel="noopener noreferrer">Официальные системы KÖMMERLING 76 мм ↗</a> · <a href="https://www.koemmerling.com/de/service/prospektdownload/" target="_blank" rel="noopener noreferrer">Паспорта и фирменные проспекты ↗</a>
  <?php elseif ($profileDetailSlug==='diamand'): ?>
    <p>В прайсе используется точное написание «80 Diamand». Его производитель и соответствие похожим обозначениям других линеек по одному названию не подтверждены. Не следует автоматически считать эту позицию REHAU DIAMANT 80. До получения паспорта от фактического поставщика технические параметры системы остаются неподтверждёнными.</p>
  <?php endif; ?>

  <h2>Позиции <?=h($profileDetailName)?> в каталоге</h2>
  <?php if ($profileLookupFailed): ?>
    <p class="content-note">Не удалось загрузить позиции действующего каталога. Проверьте подключение к базе данных.</p>
  <?php elseif (!$profileProducts): ?>
    <p class="content-note">В действующем прайсе пока не найдены позиции с названием <?=h($profileDetailName)?>. Страница останется закрытой от индексации, пока каталог не будет подтверждён.</p>
  <?php else: ?>
    <p>Ниже приведены только позиции, найденные в действующем прайсе. Название, тип конструкции и коммерческий класс перенесены из каталога. Дополнительные технические параметры не выводятся без подтверждающей документации конкретной серии.</p>
    <div class="product-grid compact-grid">
      <?php foreach($profileProducts as $profileProduct): ?>
        <article class="product-card">
          <span><?=h(store_construction_label((string)$profileProduct['category']))?> · <?=h($profileProduct['grade'])?></span>
          <h3><?=h($profileProduct['name'])?></h3>
          <p>Позиция действующего каталога. Точную техническую комплектацию и совместимые опции уточните перед заказом.</p>
          <a href="/shop/configure?id=<?=rawurlencode((string)$profileProduct['id'])?>">Настроить эту позицию →</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <h2>Как сравнивать профильные системы</h2>
  <p>Сопоставляйте точное название серии, монтажную глубину, конструкцию камер, параметры стенок, допустимую толщину стеклопакета и совместимые варианты фурнитуры. Смотрите дату и область применения каждого документа. Если поставщик не подтверждает характеристику первичным источником, корректно считать её неизвестной.</p>
  <?php
  $profileFaqs = match ($profileDetailSlug) {
    'rehau' => [
      ['q'=>'Означает ли «60 REHAU Termo» систему REHAU THERMO-Design?','a'=>'Пока нет подтверждения. Производитель отдельно называет систему THERMO-Design, но сходство слова Termo не доказывает, что прайсовая позиция относится именно к ней. Нужны паспорт и артикул фактического поставщика.'],
      ['q'=>'Можно ли переносить параметры BLITZ на GRAZIO, DELIGHT и INTELIO?','a'=>'Нет. Это разные обозначения систем REHAU. Для каждой серии используйте её собственную редакцию технической документации и проверяйте комплектацию готового блока.'],
      ['q'=>'Что уточнить для позиций DELIGHT?','a'=>'Попросите точное название серии, артикул и обозначение варианта створки. Каталожные пометки левой/правой створки сами по себе не подтверждают системную модификацию.']
    ],
    'kbe' => [
      ['q'=>'ENGINE 58, MASTER 70 и EXPERT 70 — одна система?','a'=>'Нет. В документации KBE / profine это отдельные оконные системы. Не переносите паспорт, ограничения или совместимость одной серии на другую.'],
      ['q'=>'Достаточно ли числа в названии, чтобы подтвердить характеристики?','a'=>'Нет. Сверьте точное обозначение и модификацию с системным паспортом. Характеристики готового оконного блока дополнительно зависят от заполнения, размеров и фурнитуры.'],
      ['q'=>'Какие документы запросить у поставщика?','a'=>'Системный паспорт выбранной серии, спецификацию готового блока и подтверждение совместимости фурнитуры и стеклопакета с выбранными размерами.']
    ],
    'brusbox' => [
      ['q'=>'AERO и SUPER AERO можно описывать одинаково?','a'=>'Нет. Производитель перечисляет их как отдельные системы и публикует техническую документацию. Для каталожной позиции нужен документ именно её серии.'],
      ['q'=>'Подтверждает ли паспорт профиля свойства готового окна?','a'=>'Не полностью. Для готового блока также важны стеклопакет, размеры, армирование, фурнитура, уплотнения и конструктивная схема.'],
      ['q'=>'Что проверить до заказа?','a'=>'Точное имя AERO или SUPER AERO, артикул профиля, допустимые размеры, стеклопакет, совместимую фурнитуру и спецификацию поставляемого блока.']
    ],
    'proplex' => [
      ['q'=>'BASIS 58 и HIT 70 — одна серия?','a'=>'Нет. Фирменный буклет PROPLEX различает BASIS 58 и HIT / PREMIUM 70. Не объединяйте их технические данные в одной карточке.'],
      ['q'=>'Можно ли брать параметры из буклета как характеристики всего окна?','a'=>'Нет. Буклет описывает профильные системы и отдельные элементы. Параметры готового окна и его комплектация должны подтверждаться отдельной спецификацией.'],
      ['q'=>'Что запросить для конкретного SKU?','a'=>'Паспорт точной системы, артикул профиля, допустимое заполнение, совместимое армирование и фурнитуру, а также спецификацию готовой конструкции.']
    ],
    'novotex' => [
      ['q'=>'Можно ли переносить характеристики TECHNO 58 на TECHNO 70?','a'=>'Нет. Это разные каталожные обозначения. Для каждой позиции нужны отдельные документы именно той серии, которая указана поставщиком.'],
      ['q'=>'Подтверждает ли реестровая выписка характеристики профиля?','a'=>'Нет. Найденная копия декларации перечисляет некоторые системы в составе оконных блоков, но не заменяет системный паспорт и не подтверждает характеристики конкретной позиции прайса.'],
      ['q'=>'Что нужно получить от поставщика?','a'=>'Первичный паспорт TECHNO 58 или TECHNO 70, точный артикул, спецификацию готового блока и документы на используемые компоненты.']
    ],
    'knipping' => [
      ['q'=>'Что подтверждает название KNIPPING_Standart 58?','a'=>'Официальный сайт бренда KNIPPING, связанного с profine Group, отдельно представляет систему KNIPPING_Standart 58. Это подтверждает существование такого семейства. Поставщик должен подтвердить, что короткая запись «58 Knipping» в прайсе относится именно к нему и что готовое изделие соответствует заявленной комплектации.'],
      ['q'=>'Можно ли считать число 58 полной технической характеристикой?','a'=>'Нет. Без первичного паспорта нельзя утверждать монтажную глубину, камеры, класс стенки, армирование или допустимый стеклопакет.'],
      ['q'=>'Какие сведения запросить?','a'=>'Подтверждение производителя и точного артикула, системный паспорт KNIPPING 58 и спецификацию готового изделия от фактического поставщика.']
    ],
    'kommerling' => [
      ['q'=>'KÖMMERLING 70 и 76 — взаимозаменяемые системы?','a'=>'Нет. Это отдельные семейства. Для 76 мм производитель описывает варианты с разными схемами уплотнения, поэтому точная модификация имеет значение.'],
      ['q'=>'Что означает необходимость уточнить AD или MD?','a'=>'Для систем 76 мм производитель указывает разные варианты исполнения. В заказе следует зафиксировать точную версию по паспорту поставщика, а не угадывать её по короткому названию в прайсе.'],
      ['q'=>'Можно ли автоматически считать фурнитуру совместимой?','a'=>'Нет. Совместимость зависит от конкретных профилей, геометрии створки и комплектации. Попросите спецификацию для выбранной конструкции.']
    ],
    'diamand' => [
      ['q'=>'Является ли «80 Diamand» системой REHAU DIAMANT?','a'=>'Такое соответствие не подтверждено. Похожее написание в каталоге или дилерских материалах не заменяет документ фактического поставщика.'],
      ['q'=>'Какие сведения о позиции уже подтверждены?','a'=>'Пока подтверждено только точное каталожное имя, ID, категория и коммерческая метка из прайса. Производитель и технические свойства остаются неизвестными.'],
      ['q'=>'Что необходимо запросить?','a'=>'Юридическое наименование производителя, точное торговое обозначение, артикул профильной системы, системный паспорт и спецификацию готового окна.']
    ],
    default => [
      ['q'=>'Можно ли сравнить системы только по брендам?','a'=>'Нет. Сравнивайте точную серию, паспорт, состав стеклопакета и комплектацию готового оконного блока.'],
      ['q'=>'Коммерческий класс в каталоге — это класс стенки профиля?','a'=>'Нет. Это категория товара в прайсе. Технический класс профиля указывается отдельно в документации производителя.'],
      ['q'=>'Что делать, если паспорт точной серии не найден?','a'=>'Не переносить характеристики похожей модели. Запросите документ у поставщика и оставьте неподтверждённые поля незаполненными.']
    ]
  };
  ?>
  <div class="faq">
    <h2>Частые вопросы</h2>
    <?php foreach ($profileFaqs as $profileFaq): ?>
      <details class="faq-item"><summary><?=h($profileFaq['q'])?></summary><p><?=h($profileFaq['a'])?></p></details>
    <?php endforeach; ?>
  </div>
  <?php
  $profileFaqEntities = [];
  foreach ($profileFaqs as $profileFaq) {
    $profileFaqEntities[] = [
      '@type' => 'Question',
      'name' => (string)$profileFaq['q'],
      'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string)$profileFaq['a']],
    ];
  }
  $profileFaqSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => $profileFaqEntities,
  ];
  ?>
  <script type="application/ld+json"><?=json_encode($profileFaqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?></script>
  <p><a class="text-link" href="/profiles/compare">Сравнить позиции из каталога →</a> · <a class="text-link" href="/shop">Посмотреть весь каталог →</a></p>
</div>
<?php elseif ($path==='/guide/choose-plastic-windows-yaroslavl'): ?>
<div class="guide-body">
  <h2>Как выбрать пластиковое окно: последовательность решений</h2>
  <p>Сначала определите задачу помещения и конструкцию проёма, затем сопоставляйте конкретные модели и комплектацию. Название бренда или отдельный параметр профиля не заменяют проверки всего оконного блока.</p>
  <h3>1. Опишите проём и назначение помещения</h3>
  <p>Запишите ширину и высоту, количество окон, этаж и особенности доступа. Уточните, где требуется регулярное проветривание, где достаточно глухого заполнения и какие ограничения есть у мебели или прохода. Ориентировочные размеры подходят для предварительного обращения; перед подтверждением заказа нужен проверенный размер проёма.</p>
  <h3>2. Сравните конкретные профильные системы</h3>
  <p>Уточняйте точное название серии, монтажную глубину, число камер, класс стенки и допустимые варианты заполнения по паспорту производителя. Не переносите показатели с одной серии на другую и не считайте коммерческие метки прайса технической классификацией профиля.</p>
  <h3>3. Разберитесь со стеклопакетом</h3>
  <p>Попросите указать формулу стеклопакета и документы на заявленные характеристики. Количество стёкол и камер — не единственный фактор: важны тип стекла, дистанционная рамка, герметичность конструкции и условия эксплуатации. Для шумной стороны дома обсуждайте решение в комплексе, не полагаясь только на число камер.</p>
  <h3>4. Продумайте створки и фурнитуру</h3>
  <p>Отметьте, какие части должны открываться, в какую сторону и каким способом. Проверьте доступность выбранной схемы для конкретного размера и профиля. Удобство обслуживания и проветривания часто важнее максимального количества открывающихся створок.</p>
  <h3>5. Сверьте комплектацию и условия заказа</h3>
  <p>В запросе зафиксируйте профильную систему, стеклопакет, фурнитуру, способ открывания, цвет и дополнительные элементы. Попросите менеджера подтвердить, какие пожелания доступны, что включено в стоимость изделия и какие параметры ещё требуют уточнения. Отдельно согласуйте гарантийные условия; монтаж не считайте включённым автоматически.</p>
  <h2>Чек-лист перед отправкой запроса</h2>
  <ul><li>Тип конструкции: одностворчатая, двухстворчатая, глухая или балконный блок.</li><li>Количество изделий и ориентировочные размеры каждого проёма.</li><li>Желаемые схемы открывания и пожелания к проветриванию.</li><li>Пожелания к профилю, стеклопакету, фурнитуре и внешнему виду.</li><li>Населённый пункт, контактный номер и особенности объекта.</li></ul>
  <div class="faq"><h2>Частые вопросы</h2>
    <details class="faq-item"><summary>Можно ли выбирать окно только по бренду?</summary><p>Нет. У производителей есть разные серии. Сравнивайте конкретные модели по подтверждённым параметрам, назначению, стеклопакету и комплектации.</p></details>
    <details class="faq-item"><summary>Достаточно ли знать количество камер?</summary><p>Нет. Попросите паспорт серии и сведения о всей конструкции. Отдельный параметр не даёт полной оценки окна.</p></details>
    <details class="faq-item"><summary>Можно ли отправить предварительные размеры?</summary><p>Да, ориентировочные размеры подойдут для предварительного запроса. Перед подтверждением заказа размеры нужно проверить.</p></details>
    <details class="faq-item"><summary>Доставка платная?</summary><p>Доставка бесплатная: её стоимость уже включена в стоимость изделий. Детали получения согласуются при оформлении заказа.</p></details>
    <details class="faq-item"><summary>Входит ли монтаж в цену?</summary><p>Нет автоматического включения монтажа. Возможность, состав, сроки и стоимость работ согласуются индивидуально.</p></details>
    <details class="faq-item"><summary>Когда известна окончательная стоимость?</summary><p>После уточнения размеров, выбранной модели и комплектации менеджер подтверждает итоговую стоимость до оформления заказа.</p></details>
  </div>
  <p><a class="text-link" href="/shop">Перейти к каталогу окон →</a> · <a class="text-link" href="/profiles/compare">Сравнить профильные системы →</a></p>
</div>
<?php endif; ?>
<div class="content-note"><strong>Важно:</strong> «ОкнаВезде» продаёт оконные конструкции. Доставка бесплатная — её стоимость уже включена в стоимость изделий. Монтаж обсуждается индивидуально.</div></div></section>
<?php endif; if ($isKnownRoute && $path !== '/privacy'): ?>
<section class="selection-section" id="selection"><div class="shell"><div class="selection-heading"><span class="eyebrow eyebrow-light">02 / ПРЕДВАРИТЕЛЬНЫЙ ПОДБОР</span><h2>Соберите<br><em>свою комплектацию.</em></h2><p>Укажите основные параметры. Предварительная стоимость рассчитывается по текущему каталогу; окончательная цена и комплектация подтверждаются менеджером.</p></div><div class="php-configurator"><form id="lead-form">
<div class="quiz-progress"><div class="quiz-progress-track"><div class="quiz-progress-fill" id="quiz-progress-fill"></div></div><span class="quiz-progress-label" id="quiz-progress-label">Шаг 1 из 4</span></div>
<div class="quiz-steps">
<fieldset class="quiz-step is-active" data-step="1"><legend>1. Конструкция</legend>
<div class="form-grid">
<label>Тип конструкции<select name="construction" id="construction"><option value="single">Одностворчатое окно</option><option value="double" selected>Двухстворчатое окно</option><option value="blind">Глухое окно</option><option value="balcony">Балконный блок</option></select></label>
<label>Профильная система<select name="productId" id="product"></select></label>
<label id="hardware-wrap">Фурнитура<select name="hardware" id="hardware"><option>VORNE</option><option>UPT</option><option>ROTO</option></select></label>
<label>Класс<select name="grade" id="grade"><option>Эконом</option><option>Комфорт</option><option>Бизнес</option></select></label>
<label>Стеклопакет<select name="glass" id="glass"><option value="single" selected>Однокамерный</option><option value="double">Двухкамерный</option></select></label>
</div>
</fieldset>
<fieldset class="quiz-step" data-step="2"><legend>2. Размеры</legend>
<div class="form-grid">
<label>Ширина окна, мм<input name="width" type="number" min="300" max="6000" value="1400" required></label>
<label>Высота окна, мм<input name="height" type="number" min="300" max="3500" value="1400" required></label>
<label>Количество<input name="quantity" type="number" min="1" max="20" value="1" required></label>
</div>
<div class="estimate-box" aria-live="polite"><span>Предварительная стоимость</span><strong id="estimate">Выберите комплектацию</strong><div id="estimate-breakdown" class="estimate-breakdown" aria-live="polite">Расчёт появится после загрузки актуального прайса.</div><small>Ориентир по текущему каталогу. Итоговая цена, доступность опций и комплектация подтверждаются менеджером.</small></div>
</fieldset>
<fieldset class="quiz-step" data-step="3"><legend>3. Внешний вид</legend>
<div class="window-visual-config">
<div class="window-visual-preview">
<svg id="window-visual" viewBox="0 0 360 230" role="img" aria-label="Предварительная схема окна" xmlns="http://www.w3.org/2000/svg"><rect x="25" y="16" width="310" height="190" fill="#e8e7e0" stroke="#9c9b92" stroke-width="8"/><rect x="39" y="30" width="282" height="162" fill="#dce8e7" stroke="#ffffff" stroke-width="4"/><path d="M180 30V192" stroke="#ffffff" stroke-width="8"/></svg>
<span>Условная схема выбранной конструкции</span>
<div class="window-visual-meta"><strong id="window-brand">Профильная система</strong><span id="window-spec">Стеклопакет: однокамерный</span></div>
<div class="window-rotate"><button type="button" class="window-rotate-btn" data-rot="-24" aria-label="Повернуть влево">⟲</button><button type="button" class="window-rotate-btn" data-rot="24" aria-label="Повернуть вправо">⟳</button><span>3D-поворот</span></div>
</div>
<div class="window-visual-fields">
<div class="window-config-heading"><strong>Визуальная комплектация</strong><span>Пожелания к внешнему виду</span></div>
<label>Количество створок<select name="sashCount" id="sash-count"><option value="one">Одна створка</option><option value="two" selected>Две створки</option><option value="three">Три створки</option></select></label>
<label>Способ открывания<select name="openingStyle" id="opening-style"><option value="fixed">Глухая створка</option><option value="turn-left">Поворотное влево</option><option value="turn-right">Поворотное вправо</option><option value="tilt-left">Откидное влево</option><option value="tilt-right" selected>Поворотно-откидное вправо</option><option value="tilt-turn-left">Поворотно-откидное влево</option><option value="tilt-turn-right">Поворотно-откидное вправо (вариант 2)</option></select></label>
<label>Предпочтительный цвет рамы<select name="frameColor" id="frame-color"><option value="white" selected>Белый</option><option value="anthracite">Антрацит</option><option value="brown">Коричневый</option><option value="wood">Под дерево</option></select></label>
<label>Отделка профиля<select name="profileFinishCategory" id="profile-finish-category"><option value="none" selected>Без ламинации</option><option value="one-side">Ламинация с одной стороны</option><option value="two-sides">Ламинация с двух сторон</option></select></label>
<label>Цвет / код отделки<input type="text" name="profileFinishId" id="profile-finish-id" maxlength="100" placeholder="Например, цвет по каталогу"></label>
<label>Предпочтительный цвет подоконника<select name="sillColor" id="sill-color"><option value="white" selected>Белый</option><option value="anthracite">Антрацит</option><option value="brown">Коричневый</option></select></label>
</div>
<p class="window-config-note">Схема носит предварительный характер. Количество створок, стеклопакет и ламинация учитываются в расчёте; цвета и способ открывания — пожелания к запросу. Наличие и точную комплектацию подтвердит менеджер.</p>
</div>
</fieldset>
<fieldset class="quiz-step" data-step="4"><legend>4. Контакты</legend>
<div class="form-grid">
<label>Населённый пункт<input name="city" value="Ярославль" maxlength="100" required></label>
<label>Имя<input name="name" minlength="2" maxlength="80" required></label>
<label>Телефон<input name="phone" type="tel" placeholder="+7 ___ ___-__-__" required></label>
<label class="full-field">Комментарий<textarea name="comment" maxlength="1000" rows="3" placeholder="Дополнительные пожелания"></textarea></label>
</div>
<div class="estimate-box estimate-box-final" aria-live="polite"><span>Ваша предварительная стоимость</span><strong id="estimate-final">Рассчитываем стоимость…</strong><div id="estimate-breakdown-final" class="estimate-breakdown">Проверьте выбранную комплектацию перед отправкой заявки.</div><small>Предварительная оценка по текущему каталогу. Окончательная цена и комплектация подтверждаются менеджером.</small></div>
<label class="consent-row"><input type="checkbox" name="consent" value="1" required> Согласен(на) на обработку персональных данных в целях обработки обращения. Ознакомился(лась) с <a href="/privacy" target="_blank" rel="noopener">политикой конфиденциальности</a>.</label>
<input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off">
<button class="button button-gold" type="submit">Отправить запрос <span>↗</span></button>
</fieldset>
</div>
<div class="quiz-nav"><button type="button" class="button button-outline-dark quiz-prev" id="quiz-prev" hidden>← Назад</button><button type="button" class="button button-gold quiz-next" id="quiz-next">Далее →</button></div>
<p id="form-result" role="status"></p></form></div></div></section>
<?php endif;
$pageOutput = ob_get_clean();
if (is_string($pageOutput) && $pageOutput !== '' && !preg_match('/"@type"\\s*:\\s*"FAQPage"/', $pageOutput)) {
    $faqPattern = '~<details\\b[^>]*class="[^"]*\\bfaq-item\\b[^"]*"[^>]*>\\s*<summary>(.*?)</summary>\\s*<p>(.*?)</p>\\s*</details>~si';
    if (preg_match_all($faqPattern, $pageOutput, $faqMatches, PREG_SET_ORDER)) {
        $faqEntities = [];
        foreach ($faqMatches as $faqMatch) {
            $question = trim(preg_replace('/\\s+/u', ' ', html_entity_decode(strip_tags($faqMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
            $answer = trim(preg_replace('/\\s+/u', ' ', html_entity_decode(strip_tags($faqMatch[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
            if ($question !== '' && $answer !== '') {
                $faqEntities[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
                ];
            }
        }
        if ($faqEntities) {
            $faqSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqEntities,
            ];
            $pageOutput .= "\n<script type=\"application/ld+json\">" . json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . "</script>\n";
        }
    }
}
echo $pageOutput;
require __DIR__.'/includes/footer.php';
