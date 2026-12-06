<?php
$pageTitle=$pageTitle ?? 'Пластиковые окна в Ярославле — ОкнаВезде';
$pageDescription=$pageDescription ?? 'Продажа пластиковых окон в Ярославле и Ярославской области. Подбор профильной системы и комплектации.';
$canonical=$canonical ?? (empty($noCanonical) ? site_url() . (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/') : '');
$ogType=$ogType ?? 'website';
$ogImage=$ogImage ?? '';
$robots=$robots ?? '';
$assetVersion = static function (string $relativePath): string {
    $assetPath = dirname(__DIR__) . '/' . ltrim($relativePath, '/');
    if (!is_file($assetPath)) return '1';
    $modified = @filemtime($assetPath);
    $size = @filesize($assetPath);
    return ($modified === false ? '1' : (string)$modified) . '-' . ($size === false ? '0' : (string)$size);
};
$schemaData = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'ОкнаВезде',
    'url' => site_url(),
    'areaServed' => ['Ярославль', 'Ярославская область'],
    'description' => 'Подбор и продажа оконных конструкций. Монтаж обсуждается индивидуально.',
];
$schemaPhone = trim((string)cfg('company_phone'));
if ($schemaPhone === '') $schemaPhone = '8 901 056-56-67'; // R19: владелец подтвердил контакт 01.12.2026
$schemaEmail = trim((string)cfg('company_email'));
if ($schemaEmail === '') $schemaEmail = 'ilya-ivanov2026@bk.ru'; // R19: владелец подтвердил контакт 01.12.2026
$schemaAddress = trim((string)cfg('company_address'));
if ($schemaPhone !== '' || $schemaEmail !== '') {
    $contactPoint = ['@type' => 'ContactPoint', 'contactType' => 'customer service', 'availableLanguage' => 'Russian'];
    if ($schemaPhone !== '') $contactPoint['telephone'] = $schemaPhone;
    if ($schemaEmail !== '') $contactPoint['email'] = $schemaEmail;
    $schemaData['contactPoint'] = $contactPoint;
}
if ($schemaAddress !== '') {
    $schemaData['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $schemaAddress, 'addressLocality' => 'Ярославль', 'addressRegion' => 'Ярославская область', 'addressCountry' => 'RU'];
}
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title><?=h($pageTitle)?></title><meta name="description" content="<?=h($pageDescription)?>"><?php if ($canonical !== ''): ?><link rel="canonical" href="<?=h($canonical)?>"><?php endif; ?><?php if (str_starts_with((string)($path ?? ''), '/blog')): ?><link rel="alternate" type="application/rss+xml" title="Блог «ОкнаВезде»" href="<?=h(site_url().'/feed.xml')?>"><?php endif; ?><meta property="og:locale" content="ru_RU"><meta property="og:site_name" content="ОкнаВезде"><meta property="og:type" content="<?=h($ogType)?>"><meta property="og:title" content="<?=h($pageTitle)?>"><meta property="og:description" content="<?=h($pageDescription)?>"><?php if ($canonical !== ''): ?><meta property="og:url" content="<?=h($canonical)?>"><?php endif; ?><?php if ($ogImage): ?><meta property="og:image" content="<?=h($ogImage)?>"><?php endif; ?><?php if ($robots): ?><meta name="robots" content="<?=h($robots)?>"><?php endif; ?><meta name="theme-color" content="#F4F0E8"><link rel="icon" href="/assets/favicon.svg?v=<?=h($assetVersion('assets/favicon.svg'))?>" type="image/svg+xml"><link rel="stylesheet" href="/assets/site.css?v=<?=h($assetVersion('assets/site.css'))?>"><?php if (!(isset($path) && str_starts_with((string)$path, '/admin'))): ?><link rel="stylesheet" href="/assets/site-redesign-r21.css?v=1"><?php endif; ?><?php if (!(isset($path) && str_starts_with((string)$path, '/admin'))): ?><link rel="stylesheet" href="/assets/site-redesign-r22.css?v=22"><?php else: ?><link rel="stylesheet" href="/assets/site-redesign-r22.css?v=22"><?php endif; ?><link rel="stylesheet" href="/assets/site-premium-beige-r25.css?v=25"><link rel="stylesheet" href="/assets/site-premium-beige-r26.css?v=26"><?php if (in_array(($path ?? ''), ['/catalog/apartment','/catalog/house','/catalog/balcony'], true)): ?><link rel="stylesheet" href="/assets/seo-illustrations.css?v=<?=h($assetVersion('assets/seo-illustrations.css'))?>"><?php endif; ?><?php if (($path ?? '') === '/shop'): ?><link rel="preconnect" href="https://images.unsplash.com" crossorigin><link rel="preconnect" href="https://images.pexels.com" crossorigin><link rel="stylesheet" href="/assets/shop-premium-photos-r28.css?v=28"><?php endif; ?><?php if (($path ?? '') === '/'): ?><link rel="preconnect" href="https://images.unsplash.com" crossorigin><link rel="preload" as="image" href="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&amp;fit=crop&amp;w=1800&amp;q=80"><?php endif; ?><script type="application/ld+json"><?=json_encode($schemaData,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script><?php if (!empty($breadcrumb)): ?><script type="application/ld+json"><?=$breadcrumb?></script><?php endif; ?><?php if (cfg('yandex_verification')): ?><meta name="yandex-verification" content="<?=h(cfg('yandex_verification'))?>"><?php endif; ?><?php if (cfg('yandex_metrika_id')): ?><script>(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();for(var j=0;j<document.scripts.length;j++){if(document.scripts[j].src===r)return}k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})(window,document,'script','https://mc.yandex.ru/metrika/tag.js?id=<?=rawurlencode((string)cfg('yandex_metrika_id'))?>','ym');ym(<?=json_encode((string)cfg('yandex_metrika_id'))?>,'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true});</script><?php endif; ?><?php if (isset($path) && str_starts_with((string)$path, '/admin') && function_exists('admin_logged_in') && admin_logged_in()): ?><link rel="stylesheet" href="/assets/admin-shell-r14.css?v=14"><link rel="stylesheet" href="/assets/admin-shell-r16.css?v=16"><?php endif; ?></head><body<?= (isset($path) && str_starts_with((string)$path, '/admin') && function_exists('admin_logged_in') && admin_logged_in()) ? ' class="admin-app"' : '' ?>><a class="skip-link" href="#main-content">Перейти к содержимому</a><div class="topline"><div class="shell topline-inner"><span><i class="status-dot"></i> ПРОДАЖА ОКОН В ЯРОСЛАВЛЕ И ОБЛАСТИ</span><span>Бесплатная доставка — включена в стоимость изделий</span></div></div><header class="site-header"><div class="shell header-inner"><a class="brand" href="/"><span class="brand-symbol">▣</span><span class="brand-type"><span class="brand-name">ОКНАВЕЗДЕ</span><span class="brand-caption">ПОДБОР И ПРОДАЖА ОКОН</span></span></a><nav class="desktop-nav" aria-label="Основная навигация"><a href="/shop">Каталог окон</a><a class="nav-calc-link" href="/#selection">Рассчитать стоимость</a><a href="/profiles">Профильные системы</a><a href="/delivery">Доставка</a><a href="/about">О компании</a><a href="/contacts">Контакты</a></nav><a class="header-cta" href="/cart">Корзина <span class="cart-count"><?=store_cart_count()?></span></a><form class="header-search" action="/search" method="get" role="search"><label class="visually-hidden" for="site-search">Поиск по сайту</label><input id="site-search" type="search" name="q" minlength="2" maxlength="80" placeholder="Поиск"><button type="submit" aria-label="Найти">⌕</button></form><button class="mobile-menu-button" type="button" aria-label="Открыть меню" aria-controls="mobile-navigation" aria-expanded="false">☰</button></div><nav class="mobile-nav" id="mobile-navigation" aria-label="Мобильная навигация"><form class="mobile-search" action="/search" method="get" role="search"><label class="visually-hidden" for="mobile-site-search">Поиск по сайту</label><input id="mobile-site-search" type="search" name="q" minlength="2" maxlength="80" placeholder="Поиск по каталогу и статьям"><button type="submit">Найти</button></form><a href="/shop">Каталог окон</a><a href="/#selection">Рассчитать стоимость</a><a href="/profiles">Профильные системы</a><a href="/delivery">Доставка</a><a href="/about">О компании</a><a href="/contacts">Контакты</a><a href="/cart">Корзина (<?=store_cart_count()?>)</a></nav></header><main id="main-content">
<?php if (isset($path) && str_starts_with((string)$path, '/admin') && function_exists('admin_logged_in') && admin_logged_in()): ?>
<aside class="admin-sidebar" aria-label="Административная навигация">
  <a class="admin-brand" href="/admin"><span class="admin-brand-mark">О</span><span><b>ОКНАВЕЗДЕ</b><small>ПАНЕЛЬ УПРАВЛЕНИЯ</small></span></a>
  <div class="admin-nav-caption">РАБОЧАЯ ПАНЕЛЬ</div>
  <div class="admin-nav-caption">РАЗДЕЛЫ</div>
  <nav class="admin-side-nav">
    <a href="/admin" class="<?=in_array($path ?? '', ['/admin','/admin/'], true) ? 'is-active' : ''?>"><span>⌂</span> Главная панель</a>
    <a href="/admin/leads" class="<?=($path ?? '') === '/admin/leads' ? 'is-active' : ''?>"><span>▦</span> Заявки клиентов</a>
    <a href="/admin/orders" class="<?=($path ?? '') === '/admin/orders' ? 'is-active' : ''?>"><span>▤</span> Заказы</a>
    <a href="/admin/catalog" class="<?=($path ?? '') === '/admin/catalog' ? 'is-active' : ''?>"><span>▣</span> Каталог</a>
    <a href="/admin/prices" class="<?=($path ?? '') === '/admin/prices' ? 'is-active' : ''?>"><span>₽</span> Цены и расчёты</a>
    <a href="/admin/pages" class="<?=($path ?? '') === '/admin/pages' ? 'is-active' : ''?>"><span>⌕</span> SEO и страницы</a>
    <a href="/admin/blog" class="<?=str_starts_with((string)($path ?? ''), '/admin/blog') ? 'is-active' : ''?>"><span>✎</span> Блог и статьи</a>
    <a href="/admin/portfolio" class="<?=($path ?? '') === '/admin/portfolio' ? 'is-active' : ''?>"><span>▧</span> Портфолио</a>
    <a href="/admin/reviews" class="<?=($path ?? '') === '/admin/reviews' ? 'is-active' : ''?>"><span>☆</span> Отзывы</a>
    <a href="/admin/experts" class="<?=($path ?? '') === '/admin/experts' ? 'is-active' : ''?>"><span>♙</span> Авторы и эксперты</a>
    <a href="/window-constructor/projects.php"><span>▱</span> Конструктор</a>
    <a href="/window-constructor/status.php"><span>◷</span> Состояние системы</a>
  </nav>
  <div class="admin-sidebar-bottom"><a href="/" target="_blank" rel="noopener">↗ Открыть сайт</a><a href="/admin/logout">Выйти из панели</a></div>
</aside>
<div class="admin-main">
<header class="admin-topbar"><div><span class="admin-topbar-kicker">УПРАВЛЕНИЕ САЙТОМ</span><strong><?=h($pageTitle ?? 'Административная панель')?></strong></div><a href="/" target="_blank" rel="noopener">Посмотреть сайт ↗</a></header>
<?php endif; ?>
