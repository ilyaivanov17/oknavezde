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
        $profileSt = db()->prepare('SELECT id,category,name,grade FROM price_items WHERE name LIKE ? ORDER BY name');
        $profileSt->execute(['%' . $profileSearchTerms[$profileDetailSlug] . '%']);
        $profileProducts = $profileSt->fetchAll();
    } catch (Throwable $profileError) {
        $profileLookupFailed = true;
        error_log('Profile landing lookup failed: ' . $profileError->getMessage());
    }
    if (!$profileProducts) $robots = 'noindex, follow';
}
if ($path === '/profiles' || $path === '/profiles/compare') {
    try {
        $profileNameRows = db()->query('SELECT name FROM price_items')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($profileSearchTerms as $slug => $searchTerm) {
            foreach ($profileNameRows as $profileNameRow) {
                if (stripos((string)$profileNameRow, $searchTerm) !== false) { $availableProfiles[$slug] = $profiles[$slug]; break; }
            }
        }
        if (!$profileNameRows) $robots = 'noindex, follow';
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
require __DIR__.'/includes/header.php';
if (!$isKnownRoute): ?>
<section class="section"><div class="shell"><span class="eyebrow">ОКНАВЕЗДЕ / 404</span><h1 class="inner-title">Страница не найдена</h1><p class="section-intro wide">Проверьте адрес или вернитесь на главную страницу.</p><p><a class="button button-gold" href="/">На главную ↗</a></p></div></section>
<?php elseif ($path==='/'):
?>
<section class="hero"><div class="hero-image" role="img" aria-label="Светлый современный интерьер с большими окнами" style="background-image:linear-gradient(90deg,rgba(22,29,27,.84),rgba(22,29,27,.28)),url('https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1800&q=80')"></div><div class="shell hero-content"><div class="hero-copy"><span class="eyebrow eyebrow-light">ОКНА ДЛЯ ВАШЕГО ПРОСТРАНСТВА · ЯРОСЛАВЛЬ</span><h1>Окна, которые<br><em>подходят вам.</em></h1><p>Подбор и продажа пластиковых окон для квартир, домов и балконов. Укажите размеры и пожелания — подготовим предварительный расчёт и согласуем детали заказа.</p><div class="hero-actions"><a class="button button-gold" href="#selection">Рассчитать стоимость <span>↗</span></a><a class="button button-outline-light" href="/shop">Смотреть каталог</a></div><div class="hero-reassurance"><span><i>01</i> Подбор по параметрам</span><span><i>02</i> Комплектация под задачу</span><span><i>03</i> Подтверждение цены менеджером</span></div></div><aside class="hero-side-note" aria-label="Информация о заказе"><span class="note-index">ВАЖНО ПЕРЕД ЗАКАЗОМ</span><span class="note-line"></span><p>Сначала —<br><em>понятный расчёт.</em></p><span class="note-caption">Итоговая стоимость и комплектация подтверждаются менеджером.</span></aside><div class="hero-bottom"><span>ОКНА ДЛЯ КВАРТИРЫ <i>·</i> ДОМА <i>·</i> БАЛКОНА</span><a href="#catalog">ВЫБРАТЬ КОНСТРУКЦИЮ <span>↓</span></a></div></div></section>
<section class="promise-strip" aria-label="Основные условия"><div class="shell promise-grid"><div class="promise-item"><span class="promise-symbol">◇</span><span><strong>Подбор под задачу</strong><small>Размеры, профиль и комплектация</small></span></div><div class="promise-item"><span class="promise-symbol">⌂</span><span><strong>Ярославль и область</strong><small>Работаем с заказами по региону</small></span></div><div class="promise-item"><span class="promise-symbol">↗</span><span><strong>Понятные условия</strong><small>Детали заказа согласуются заранее</small></span></div><div class="promise-signature">Без лишних обещаний.<br><em>Понятный выбор.</em></div></div></section>
<section class="home-conditions" aria-label="Условия покупки">
  <div class="shell home-conditions-grid">
    <article class="home-condition"><span class="home-condition-index">01 / ДОСТАВКА</span><h3>До Ярославля — бесплатно</h3><p>Для других населённых пунктов Ярославской области стоимость и возможность доставки согласуются индивидуально.</p><a href="/delivery">Условия доставки <b>↗</b></a></article>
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
<div class="content-note"><strong><?= $path==='/delivery' ? 'Доставка' : ($path==='/installation' ? 'Важно о монтаже' : 'Что делает компания') ?></strong><p><?=h($intro)?></p></div>
<?php if ($path==='/delivery'): ?><p>Доставка бесплатная: её стоимость уже включена в стоимость изделий. При оформлении заказа менеджер согласует с вами детали и место получения.</p><p>Оплата на сайте не производится: способ и условия оплаты согласуются с менеджером после получения заявки.</p><p>Гарантийные условия зависят от конкретного изделия и рассчитываются индивидуально. Срок и условия гарантии фиксируются при оформлении заказа.</p><?php elseif ($path==='/installation'): ?><p>До оформления заказа попросите менеджера отдельно подтвердить, доступен ли монтаж для вашего объекта и что именно входит в согласованный объём работ.</p><?php else: ?><p>В каталоге доступны оконные конструкции для квартиры, частного дома и балконных проёмов. Подбор выполняется по параметрам и действующему прайсу.</p><?php endif; ?>
<div class="product-grid compact-grid"><a class="product-card" href="/shop"><span>КАТАЛОГ</span><h3>Выбрать конструкцию</h3><p>Посмотрите позиции и настройте размеры.</p><b>Открыть каталог →</b></a><a class="product-card" href="/#selection"><span>РАСЧЁТ</span><h3>Отправить запрос</h3><p>Укажите параметры конструкции и контактный телефон.</p><b>Перейти к форме →</b></a></div>
<?php elseif (isset($catalogPages[$path]) || in_array($path,['/plastic-windows-yaroslavl','/geography'])): ?><div class="product-grid compact-grid"><a class="product-card" href="/#selection"><span>ПОДБОР</span><h3>Сконфигурировать окно</h3><p>Укажите размеры, профиль и желаемую комплектацию.</p><b>Перейти к подбору →</b></a><a class="product-card" href="/profiles"><span>ПРОФИЛИ</span><h3>Профильные системы</h3><p>Посмотрите доступные бренды и варианты.</p><b>Сравнить →</b></a><a class="product-card" href="/guide/choose-plastic-windows-yaroslavl"><span>РУКОВОДСТВО</span><h3>Как выбрать окно</h3><p>Разберитесь в основных параметрах перед покупкой.</p><b>Читать →</b></a></div>
<?php if($path==='/catalog/apartment'): ?><div class="seo-copy"><h2>Как подобрать окна для квартиры</h2><p>Начните с типа комнаты, размеров проёма и пожеланий к открыванию створок. Для окон, выходящих на шумную улицу, отдельно обсудите со специалистом варианты стеклопакета. Перед заказом согласуйте точный замер, состав конструкции и комплектацию.</p><h3>Что подготовить перед расчётом</h3><ul><li>Ширину и высоту проёма, если они уже известны</li><li>Пожелания по количеству и открыванию створок</li><li>Предпочтения по цвету рамы и дополнительным элементам</li></ul></div>
<?php elseif($path==='/catalog/house'): ?><div class="seo-copy"><h2>Окна для частного дома</h2><p>При подборе окон для дома учитывайте назначение помещений, размеры проёмов, расположение окон и удобство проветривания. Для нестандартных или крупных конструкций важно согласовать допустимые размеры, схему открывания и технические ограничения с замерщиком.</p><h3>Перед оформлением заказа</h3><ul><li>Составьте список проёмов и их размеров</li><li>Отметьте, где нужны открывающиеся створки</li><li>Уточните цвет, комплектацию и условия доставки</li></ul></div>
<?php elseif($path==='/catalog/balcony'): ?><div class="seo-copy"><h2>Подбор балконного блока</h2><p>Балконный блок объединяет оконную и дверную части. При подборе важно уточнить ширину и высоту каждой части, направление открывания двери, расположение ручек и пожелания к стеклопакету. Возможность монтажа и состав работ согласуются отдельно.</p><h3>Что указать в запросе</h3><ul><li>Размеры оконной и дверной частей</li><li>Желаемое направление открывания</li><li>Пожелания к цвету и комплектации</li></ul></div><?php endif;?>
<div class="seo-related"><a href="/portfolio">Посмотреть примеры работ →</a><a href="/reviews">Отзывы клиентов →</a><a href="/delivery">Условия доставки →</a></div><?php elseif ($path==='/profiles/compare'): ?>
<div class="seo-copy"><h2>Сравнивайте конкретные модели, а не только названия брендов</h2><p>В прайсе сайта для каждой позиции доступны наименование, класс, тип конструкции и параметры комплектации. Этих полей недостаточно, чтобы достоверно сравнить монтажную глубину, число камер, толщину стенки или теплотехнические показатели: такие характеристики нужно сверять с техническим паспортом конкретной системы.</p><p>Для корректного выбора сопоставьте модели одного назначения, уточните совместимые варианты стеклопакета и фурнитуры, а затем проверьте характеристики в документации производителя. В каталоге можно выбрать несколько позиций для сравнения по данным, которые действительно есть в карточках.</p><p><a class="button button-gold" href="/shop">Открыть каталог и сравнить позиции ↗</a> <a class="text-link" href="/guide/choose-plastic-windows-yaroslavl">Руководство по выбору окон →</a></p></div>
<?php elseif ($path==='/profiles'): ?><div class="profile-list"><?php if (!$availableProfiles): ?><p class="content-note">В текущем каталоге пока нет подтверждённых позиций профильных систем.</p><?php endif; ?><?php foreach($availableProfiles as $slug=>$name): ?><a href="/profiles/<?=h($slug)?>"><?=h($name)?><span>Модели в каталоге ↗</span></a><?php endforeach; ?></div><p><a class="text-link" href="/profiles/compare">Как сравнивать профильные системы →</a></p>
<?php elseif ($profileDetailSlug !== null): ?>
<div class="seo-copy"><h2>Позиции <?=h($profileDetailName)?> в каталоге</h2><?php if ($profileLookupFailed): ?><p class="content-note">Не удалось загрузить позиции действующего каталога. Проверьте подключение к базе данных.</p><?php elseif (!$profileProducts): ?><p class="content-note">В действующем прайсе пока не найдены позиции с названием <?=h($profileDetailName)?>. Страница останется закрытой от индексации, пока каталог не будет подтверждён.</p><?php else: ?><p>Ниже приведены только позиции, которые найдены в текущем прайсе. Название и класс перенесены из каталога; дополнительные технические параметры не выводятся без подтверждающей документации производителя.</p><div class="product-grid compact-grid"><?php foreach($profileProducts as $profileProduct): ?><article class="product-card"><span><?=h(store_construction_label((string)$profileProduct['category']))?> · <?=h($profileProduct['grade'])?></span><h3><?=h($profileProduct['name'])?></h3><p>Позиция действующего каталога. Техническую комплектацию уточните перед заказом.</p><a href="/shop/configure?id=<?=rawurlencode((string)$profileProduct['id'])?>">Настроить эту позицию →</a></article><?php endforeach; ?></div><?php endif; ?><p><a class="text-link" href="/shop">Посмотреть все позиции каталога →</a></p></div>
<?php elseif ($path==='/guide/choose-plastic-windows-yaroslavl'): ?><div class="guide-body"><h2>Пять шагов к правильному выбору</h2><p>Чтобы не переплатить и получить тёплое, удобное окно, пройдите пять шагов.</p><h3>1. Определите тип конструкции</h3><p>Одностворчатое, двухстворчатое, глухое окно или балконный блок. От типа зависят размеры створок и способ открывания.</p><h3>2. Выберите профиль</h3><p>Смотрите на монтажную глубину, число камер и класс стенки профиля, а не только на бренд.</p><h3>3. Подберите стеклопакет</h3><p>Для жилых помещений обычно выбирают двухкамерный стеклопакет; для шумных улиц — стёкла разной толщины.</p><h3>4. Укажите размеры</h3><p>Ширина и высота в миллиметрах. Точный замер по проёму лучше доверить специалисту.</p><h3>5. Отправьте запрос</h3><p>Менеджер подтвердит комплектацию, наличие и окончательную стоимость.</p><p><a class="text-link" href="/blog/kak-vybrat-plastikovye-okna">Подробное руководство в блоге →</a></p></div><div class="faq"><h2>Частые вопросы</h2><details class="faq-item"><summary>Сколько стоят пластиковые окна?</summary><p>Точную стоимость рассчитывает менеджер по параметрам конструкции из действующего каталога. Предварительную оценку можно получить в конфигураторе на сайте.</p></details><details class="faq-item"><summary>Бесплатная ли доставка?</summary><p>Доставка бесплатная: её стоимость уже включена в стоимость изделий.</p></details><details class="faq-item"><summary>Делаете ли вы монтаж?</summary><p>Монтаж возможен по индивидуальному согласованию. Состав, сроки и стоимость работ обсуждаются с менеджером до подтверждения заказа.</p></details><details class="faq-item"><summary>Как оплатить заказ?</summary><p>Оплата на сайте не производится. Способ и условия оплаты согласуются с менеджером после получения заявки.</p></details><details class="faq-item"><summary>Как узнать точную цену?</summary><p>Отправьте запрос через форму подбора или свяжитесь с менеджером — цену рассчитают по вашим размерам и комплектации.</p></details><details class="faq-item"><summary>Сколько ждать изготовления?</summary><p>Срок изготовления зависит от конструкции и загрузки производства; его назовёт менеджер при подтверждении заказа.</p></details></div><?php endif; ?><div class="content-note"><strong>Важно:</strong> «ОкнаВезде» продаёт оконные конструкции. Доставка бесплатная — её стоимость уже включена в стоимость изделий. Монтаж обсуждается индивидуально.</div></div></section>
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
require __DIR__.'/includes/footer.php';
