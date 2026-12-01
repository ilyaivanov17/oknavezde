<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/store.php';
require_once dirname(__DIR__, 2) . '/includes/content_stage_b.php';
$pdo = null; $dbError = false; $storeDataError = false; $storeError = ''; $storeNotice = '';
try { $pdo = db(); } catch (Throwable $e) { $dbError = true; error_log('Store DB unavailable: '.$e->getMessage()); }
$categories = store_categories();

if (in_array($path, ['/cart', '/checkout', '/order/complete'], true)) {
    header('Cache-Control: no-store, private');
    header('Pragma: no-cache');
}

// One-time checkout nonce prevents accidental duplicate orders from double-clicks or browser resubmits.
if ($path === '/checkout' && empty($_SESSION['okna_checkout_nonce'])) {
    $_SESSION['okna_checkout_nonce'] = bin2hex(random_bytes(24));
}

// Cart actions are POST-only, CSRF protected and all submitted prices are ignored.
if ($path === '/cart' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) { http_response_code(403); $storeError='Форма устарела. Обновите страницу и повторите действие.'; }
    elseif (!$pdo) $storeError='Каталог временно недоступен.';
    else {
        $action=(string)($_POST['store_action']??'');
        if ($action==='add') {
            try {
                $spec=store_normalize_spec(is_array($_POST['spec']??null)?$_POST['spec']:[], $pdo);
                $cart=is_array($_SESSION['okna_cart']??null)?$_SESSION['okna_cart']:[];
                if(count($cart)>=30) throw new InvalidArgumentException('В корзине может быть не более 30 разных позиций.');
                $_SESSION['okna_cart']=$cart; $key=bin2hex(random_bytes(12)); $_SESSION['okna_cart'][$key]=['spec'=>$spec,'added_at'=>time()];
                header('Location: /cart?added=1'); exit;
            } catch(InvalidArgumentException $e) { $storeError=$e->getMessage(); }
            catch(Throwable $e) { error_log('Cart add failed: '.$e->getMessage()); $storeError='Не удалось добавить товар. Повторите попытку.'; }
        } elseif ($action==='remove') {
            $key=(string)($_POST['key']??''); if(preg_match('/^[a-f0-9]{20,40}$/',$key)) unset($_SESSION['okna_cart'][$key]);
            header('Location: /cart'); exit;
        } elseif ($action==='update') {
            $key=(string)($_POST['key']??''); $qty=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT);
            if(preg_match('/^[a-f0-9]{20,40}$/',$key)&&isset($_SESSION['okna_cart'][$key])&&$qty&&$qty>=1&&$qty<=20) $_SESSION['okna_cart'][$key]['spec']['quantity']=$qty;
            else $storeError='Укажите количество от 1 до 20.';
        }
    }
}

// Order placement. The server recalculates every line against the live catalogue.
if ($path === '/checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if(!verify_csrf()) { http_response_code(403); $storeError='Форма устарела. Обновите страницу и повторите действие.'; }
    elseif (empty($_SESSION['okna_checkout_nonce']) || !is_string($_POST['checkout_nonce'] ?? null) || !hash_equals((string)$_SESSION['okna_checkout_nonce'], (string)$_POST['checkout_nonce'])) {
        $storeError='Эта форма уже была отправлена или устарела. Проверьте корзину и повторите попытку.';
    }
    elseif(!$pdo) $storeError='Каталог временно недоступен.';
    elseif(!empty($_POST['website'])) { header('Location: /'); exit; }
    else {
        $name=text_substr(trim(strip_tags((string)($_POST['name']??''))),0,80);
        $phoneValidated=validate_phone((string)($_POST['phone']??''));
        $phone=$phoneValidated['phone']??'';
        $city=text_substr(trim(strip_tags((string)($_POST['city']??''))),0,100);
        $email=trim((string)($_POST['email']??''));
        $address=text_substr(trim(strip_tags((string)($_POST['address']??''))),0,250);
        $comment=text_substr(trim(strip_tags((string)($_POST['comment']??''))),0,1200);
        $installation=(string)($_POST['installation']??'discuss');
        if(!in_array($installation,['discuss','no'],true)) $installation='discuss';
        $installationLabel=$installation==='no'?'Монтаж не требуется':'Монтаж: обсудить индивидуально';
        $deliveryLabel='Доставка: бесплатно, включена в стоимость изделий';
        $orderComment=trim($deliveryLabel."\n".$installationLabel.($comment!==''?"\nКомментарий: ".$comment:''));
        $orderComment=text_substr($orderComment,0,1500);
        if(text_length($name)<2||$phoneValidated===null||text_length($city)<2||($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190))||(($_POST['consent']??'')!=='1')) {
            $storeError='Проверьте имя, телефон, город, email и согласие на обработку данных.';
        } elseif (!rl_hit('order_submit', 10, 3600)) {
            // Защита от массовой рассылки заказов с одного IP; не блокирует
            // повторную отправку той же формы (её гасит одноразовый nonce).
            http_response_code(429);
            $storeError='Слишком много заказов с вашего адреса за короткое время. Попробуйте позже или свяжитесь с менеджером по телефону.';
        } else {
            try {
                $lines=store_cart_lines($pdo); if(!$lines) throw new InvalidArgumentException('Корзина пуста. Сначала добавьте товары.');
                $total=0.0; $itemsCount=0; foreach($lines as $line){$total+=(float)$line['estimate']['retailTotal'];$itemsCount+=(int)$line['spec']['quantity'];}
                $orderNumber='OV-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
                $pdo->beginTransaction();
                // Фиксация согласия на обработку персональных данных: версия текста
                // и момент согласия сохраняются вместе с заказом (152-ФЗ).
                if (table_has_columns($pdo, 'shop_orders', ['consent_version','consent_at'])) {
                    $st=$pdo->prepare("INSERT INTO shop_orders (order_number,customer_name,phone,email,city,address,customer_comment,status,total_amount,items_count,consent_version,consent_at) VALUES (?,?,?,?,?,?,?,'new',?,?,?,NOW())");
                    $st->execute([$orderNumber,$name,$phone,$email!==''?$email:null,$city,$address!==''?$address:null,$orderComment,$total,$itemsCount,consent_version()]);
                } else {
                    $st=$pdo->prepare("INSERT INTO shop_orders (order_number,customer_name,phone,email,city,address,customer_comment,status,total_amount,items_count) VALUES (?,?,?,?,?,?,?,'new',?,?)");
                    $st->execute([$orderNumber,$name,$phone,$email!==''?$email:null,$city,$address!==''?$address:null,$orderComment,$total,$itemsCount]);
                }
                $orderId=(int)$pdo->lastInsertId();
                $itemSt=$pdo->prepare('INSERT INTO shop_order_items (order_id,product_name,construction,specification,estimate,quantity,unit_price,line_total) VALUES (?,?,?,?,?,?,?,?)');
                foreach($lines as $line){$itemSt->execute([$orderId,(string)$line['estimate']['productName'],(string)$line['spec']['construction'],json_encode($line['spec'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($line['estimate'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),(int)$line['spec']['quantity'],(float)$line['estimate']['retailPerUnit'],(float)$line['estimate']['retailTotal']]);}
                $pdo->commit();
                $_SESSION['okna_last_order']=$orderNumber;
                unset($_SESSION['okna_cart'], $_SESSION['okna_checkout_nonce']);
                $msg="<b>Новый заказ · ОкнаВезде</b>\nЗаказ: {$orderNumber}\nИмя: ".htmlspecialchars($name,ENT_QUOTES,'UTF-8')."\nТелефон: ".htmlspecialchars($phone,ENT_QUOTES,'UTF-8')."\nГород: ".htmlspecialchars($city,ENT_QUOTES,'UTF-8')."\nПозиций: {$itemsCount}\nДоставка: {$deliveryLabel}\nМонтаж: {$installationLabel}\nПредварительная сумма: ".money($total);
                // Notification delivery is secondary: a Telegram outage must not make a saved order look failed.
                try { send_telegram($msg); }
                catch (Throwable $notifyError) { error_log('Order '.$orderNumber.' saved, Telegram notification failed: '.$notifyError->getMessage()); }
                header('Location: /order/complete'); exit;
            } catch(InvalidArgumentException $e){if($pdo->inTransaction())$pdo->rollBack();$storeError=$e->getMessage();}
            catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Checkout failed: '.$e->getMessage());$storeError='Не удалось сохранить заказ. Возможно, ещё не установлена SQL-миграция магазина.';}
        }
    }
}

if ($path === '/shop') {
    $products=[];
    if($pdo){try{$products=$pdo->query("SELECT p.id,p.category,p.name,p.grade,p.hardware_prices,p.hardware,pc.short_description,pc.image_url,pc.features,pc.advantages,d.full_description,d.applications,d.limitations,d.package_contents,d.image_alt,d.seo_title,d.seo_description,d.faq_json,d.documents_json,d.sources_json,d.related_product_ids_json,d.related_services_json FROM price_items p LEFT JOIN product_content pc ON pc.product_id=p.id LEFT JOIN product_content_details d ON d.product_id=p.id AND d.editorial_status='published' ORDER BY FIELD(p.category,'single','double','blind','balcony'),p.name")->fetchAll();}catch(Throwable $contentQueryError){try{$products=$pdo->query("SELECT p.id,p.category,p.name,p.grade,p.hardware_prices,p.hardware,pc.short_description,pc.image_url,pc.features,pc.advantages FROM price_items p LEFT JOIN product_content pc ON pc.product_id=p.id ORDER BY FIELD(p.category,'single','double','blind','balcony'),p.name")->fetchAll();}catch(Throwable $e){$storeDataError=true;error_log('Shop catalog: '.$e->getMessage());$storeError='Не удалось загрузить каталог.';}}}
    else {$storeDataError=true;$storeError='Каталог временно недоступен. Проверьте подключение базы данных.';}
    if ($storeDataError || !$pdo) { http_response_code(503); $robots='noindex, nofollow'; $noCanonical=true; }
    elseif (!$products) { $robots='noindex, follow'; }
    $pageTitle='Каталог пластиковых окон — купить окна в Ярославле | ОкнаВезде';
    $pageDescription='Выберите оконную конструкцию из действующего каталога, настройте размеры и комплектацию и оформите заказ онлайн.';
    $canonical=($storeDataError || !$pdo) ? '' : site_url().'/shop'; $breadcrumb=breadcrumb_jsonld([['name'=>'Главная','url'=>site_url().'/'],['name'=>'Каталог окон','url'=>site_url().'/shop']]); require dirname(__DIR__,2).'/includes/header.php';
    $itemList=['@context'=>'https://schema.org','@type'=>'ItemList','name'=>'Каталог окон ОкнаВезде','itemListElement'=>[]];
    foreach($products as $position=>$productRow){$itemList['itemListElement'][]=['@type'=>'ListItem','position'=>$position+1,'name'=>(string)$productRow['name'],'url'=>site_url().'/shop/configure?id='.rawurlencode((string)$productRow['id'])];}
    if($itemList['itemListElement'])echo '<script type="application/ld+json">'.json_encode($itemList,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>';
?>
    <section class="store-hero store-hero-r28"><div class="shell"><div class="store-breadcrumb"><a href="/">Главная</a><span>/</span><span>Каталог</span></div><span class="eyebrow">ОКНАВЕЗДЕ / КАТАЛОГ</span><h1 class="inner-title">Выберите оконную конструкцию</h1><p class="section-intro wide">Выберите позицию из действующего прайса, укажите размеры и комплектацию — предварительная стоимость рассчитается по текущим ценам сайта.</p><div class="store-hero-actions"><a class="button button-gold" href="#store-products">Перейти к товарам ↘</a><a class="button button-outline-dark" href="/cart">Корзина (<?=store_cart_count()?>)</a></div><p class="store-note">Доставка бесплатная — её стоимость уже включена в стоимость изделий. Монтаж можно обсудить индивидуально.</p></div></section>
    <section class="shop-photo-intro" aria-labelledby="shop-photo-title">
      <div class="shell">
        <div class="shop-photo-heading">
          <span class="eyebrow">КАТАЛОГ / ВАРИАНТЫ ОСТЕКЛЕНИЯ</span>
          <h2 id="shop-photo-title">Подберите окно под свой дом</h2>
          <p>Посмотрите, как разные оконные конструкции выглядят в интерьере. Фотографии ниже — иллюстративные примеры из фотобанков, а не портфолио выполненных заказов компании.</p>
        </div>
        <div class="shop-photo-grid">
          <button class="shop-photo-tile" type="button" data-category-filter="single" aria-label="Показать одностворчатые окна">
            <img src="https://images.unsplash.com/photo-1632504102499-7dc472b50653?auto=format&fit=crop&w=1400&q=85" alt="Светлая гостиная с белым окном — пример одностворчатого остекления" loading="lazy" decoding="async">
            <span class="shop-photo-overlay"><small>01 / КОМПАКТНОЕ РЕШЕНИЕ</small><strong>Одностворчатые окна</strong><em>Смотреть варианты ↗</em></span>
          </button>
          <button class="shop-photo-tile" type="button" data-category-filter="double" aria-label="Показать двухстворчатые окна">
            <img src="https://images.unsplash.com/photo-1769063238167-d00e112147c0?auto=format&fit=crop&w=1400&q=85" alt="Современная гостиная с большим окном — пример двухстворчатой конструкции" loading="lazy" decoding="async">
            <span class="shop-photo-overlay"><small>02 / ДЛЯ ЖИЛЫХ КОМНАТ</small><strong>Двухстворчатые окна</strong><em>Смотреть варианты ↗</em></span>
          </button>
          <button class="shop-photo-tile" type="button" data-category-filter="blind" aria-label="Показать глухие окна">
            <img src="https://images.pexels.com/photos/4180974/pexels-photo-4180974.jpeg?auto=compress&cs=tinysrgb&w=1400" alt="Интерьер с широким оконным проёмом — пример глухого остекления" loading="lazy" decoding="async">
            <span class="shop-photo-overlay"><small>03 / БОЛЬШЕ СВЕТА</small><strong>Глухие окна</strong><em>Смотреть варианты ↗</em></span>
          </button>
          <button class="shop-photo-tile" type="button" data-category-filter="balcony" aria-label="Показать балконные блоки">
            <img src="https://images.pexels.com/photos/19857226/pexels-photo-19857226/free-photo-of-opened-doors-for-balcony-in-living-room.jpeg?auto=compress&cs=tinysrgb&w=1400" alt="Светлая гостиная с открытой балконной дверью — пример балконного блока" loading="lazy" decoding="async">
            <span class="shop-photo-overlay"><small>04 / ВЫХОД НА БАЛКОН</small><strong>Балконные блоки</strong><em>Смотреть варианты ↗</em></span>
          </button>
        </div>
        <p class="shop-photo-disclaimer">Иллюстрации для выбора типа конструкции. Фактический внешний вид изделия зависит от размеров, профиля, стеклопакета и комплектации.</p>
      </div>
    </section>
    <section class="section store-catalog" id="store-products"><div class="shell"><?php if($storeError):?><div class="content-note"><?=h($storeError)?></div><?php endif;?>
    <div class="catalog-tools">
      <label class="catalog-search" for="store-catalog-search"><span>НАЙТИ В КАТАЛОГЕ</span><input id="store-catalog-search" type="search" maxlength="100" placeholder="Название профиля или класс…" autocomplete="off"></label>
      <div class="catalog-filter-wrap"><span>ТИП КОНСТРУКЦИИ</span><div class="catalog-filters" role="group" aria-label="Фильтр по типу конструкции">
        <button type="button" class="catalog-filter is-active" data-category-filter="all" aria-pressed="true">Все <span><?=count($products)?></span></button>
        <?php foreach($categories as $filterCat=>$filterLabel):$filterCount=count(array_filter($products,static fn($p)=>$p['category']===$filterCat));?>
        <button type="button" class="catalog-filter" data-category-filter="<?=h($filterCat)?>" aria-pressed="false"><?=h($filterLabel)?> <span><?=$filterCount?></span></button>
        <?php endforeach;?>
      </div></div>
      <p class="catalog-results" id="catalog-results" aria-live="polite">Показано <?=count($products)?> из <?=count($products)?> позиций</p>
    </div>
    <details class="catalog-compare" id="catalog-compare">
      <summary>Сравнить выбранные позиции <span class="catalog-compare-count" id="catalog-compare-count">0 / 3</span></summary>
      <div class="catalog-compare-content">
        <p id="catalog-compare-message" aria-live="polite">Отметьте до трёх позиций. Сравнение показывает сведения, которые есть в текущем прайсе.</p>
        <div class="catalog-compare-table-wrap" id="catalog-compare-table-wrap" hidden></div>
        <button type="button" class="catalog-compare-clear" id="catalog-compare-clear">Очистить выбор</button>
      </div>
    </details>
    <p class="catalog-no-results" id="catalog-no-results" hidden>По вашему запросу ничего не найдено. Измените название или выберите другой тип конструкции.</p>
    <?php $shopCategoryPhotos = [
      'single' => 'https://images.unsplash.com/photo-1632504102499-7dc472b50653?auto=format&fit=crop&w=1400&q=85',
      'double' => 'https://images.unsplash.com/photo-1769063238167-d00e112147c0?auto=format&fit=crop&w=1400&q=85',
      'blind' => 'https://images.pexels.com/photos/4180974/pexels-photo-4180974.jpeg?auto=compress&cs=tinysrgb&w=1400',
      'balcony' => 'https://images.pexels.com/photos/19857226/pexels-photo-19857226/free-photo-of-opened-doors-for-balcony-in-living-room.jpeg?auto=compress&cs=tinysrgb&w=1400'
    ]; ?>
    <?php foreach($categories as $cat=>$label):$group=array_values(array_filter($products,static fn($p)=>$p['category']===$cat));?>
    <section class="store-category" data-category-section="<?=h($cat)?>"><div class="store-category-head"><div><span class="eyebrow"><?=h(strtoupper($cat))?> / <span data-category-count><?=count($group)?></span> ПОЗИЦИЙ</span><h2><?=h($label)?></h2></div><?php if($group):?><a href="/shop/configure?id=<?=rawurlencode((string)$group[0]['id'])?>" class="text-link">Подобрать ↗</a><?php endif;?></div>
    <?php if(!$group):?><p class="blog-empty">В этой категории пока нет доступных позиций.</p><?php else:?><div class="store-product-grid"><?php foreach($group as $product):
      $hardwareList=[];
      if(in_array($cat,['single','double'],true)){$decodedHardware=json_decode((string)($product['hardware_prices']??''),true);if(is_array($decodedHardware))$hardwareList=array_values(array_map('strval',array_keys($decodedHardware)));}
      elseif($cat==='balcony' && trim((string)($product['hardware']??''))!==''){$hardwareList[]=(string)$product['hardware'];}
      $hardwareText=$hardwareList?implode(' · ',$hardwareList):'Без отдельного выбора';
      $priceBasis=$cat==='balcony'?'За комплект':'За м² по площади';
      $productLabel=$cat==='single'?'Одностворчатое окно':($cat==='double'?'Двухстворчатое окно':($cat==='blind'?'Глухое окно':'Балконный блок'));
    ?>
    <article class="store-product-card" data-catalog-card data-category="<?=h($cat)?>">
      <?php $cardImage=store_profile_image((string)$product['name']);if($cardImage==='' )$cardImage=(string)($product['image_url']??'');if($cardImage!==''&&!in_array(strtolower((string)parse_url($cardImage,PHP_URL_SCHEME)),['http','https'],true))$cardImage='';$cardScheme=strtolower((string)parse_url($cardImage,PHP_URL_SCHEME));if($cardImage!==''&&in_array($cardScheme,['http','https'],true)):?>
      <div class="store-product-photo store-profile-photo"><img src="<?=h($cardImage)?>" alt="<?=h($product['name'])?> — изображение профильной системы" loading="lazy" decoding="async"></div>
      <?php else:?>
      <div class="store-product-art store-product-art-<?=h($cat)?>" aria-hidden="true"><svg viewBox="0 0 180 120" focusable="false">
        <rect x="30" y="10" width="120" height="94" rx="2" fill="#e8e7e0" stroke="#656d67" stroke-width="5"/>
        <rect x="39" y="19" width="102" height="76" fill="#cfe0df" stroke="#fff" stroke-width="3"/>
        <?php if($cat==='double'):?><path d="M90 19V95" stroke="#fff" stroke-width="5"/><?php elseif($cat==='single'):?><path d="M128 20L110 94" stroke="#fff" stroke-width="3" opacity=".75"/><?php elseif($cat==='blind'):?><path d="M48 82L130 30" stroke="#fff" stroke-width="3" opacity=".65"/><?php else:?><path d="M82 19V95M82 66H141" stroke="#fff" stroke-width="5"/><rect x="86" y="23" width="50" height="39" fill="#dce9e5" opacity=".65"/><?php endif;?>
      </svg></div>
      <?php endif;?>
      <div class="store-product-body">
        <span class="store-product-meta"><?=h($product['grade'])?> · <?=h($label)?></span>
        <h3><?=h($product['name'])?></h3>
        <p><?=h(trim((string)($product['short_description']??''))!==''?(string)$product['short_description']:($cat==='balcony'?'Стоимость за комплект по действующему прайсу.':($cat==='blind'?'Стоимость зависит от площади конструкции.':'Стоимость зависит от размеров и выбранной фурнитуры.')))?></p>
        <?php $cardFeatures=preg_split('/\R/u',trim((string)($product['features']??'')))?:[];$cardAdvantages=preg_split('/\R/u',trim((string)($product['advantages']??'')))?:[];?>
        <?php if($cardFeatures):?><ul class="store-product-detail-list"><?php foreach(array_slice(array_filter(array_map('trim',$cardFeatures)),0,5) as $feature):?><li><?=h($feature)?></li><?php endforeach;?></ul><?php endif;?>
        <?php if($cardAdvantages):?><div class="store-product-advantages"><strong>Преимущества</strong><ul><?php foreach(array_slice(array_filter(array_map('trim',$cardAdvantages)),0,4) as $advantage):?><li><?=h($advantage)?></li><?php endforeach;?></ul></div><?php endif;?>
        <dl class="store-product-facts"><div><dt>Тип</dt><dd><?=h($productLabel)?></dd></div><div><dt>Расчёт</dt><dd><?=h($priceBasis)?></dd></div><div><dt>Фурнитура</dt><dd><?=h($hardwareText)?></dd></div></dl>
        <div class="store-product-bottom"><span>Расчёт онлайн</span><?php if(!empty($product['full_description'])): ?><a href="/product/<?=rawurlencode((string)$product['id'])?>">Подробнее →</a><?php endif; ?><a href="/shop/configure?id=<?=rawurlencode((string)$product['id'])?>">Настроить →</a></div>
        <label class="catalog-compare-option"><input class="catalog-compare-check" type="checkbox"
          data-compare-id="<?=h((string)$product['id'])?>"
          data-compare-name="<?=h((string)$product['name'])?>"
          data-compare-category="<?=h($label)?>"
          data-compare-grade="<?=h((string)$product['grade'])?>"
          data-compare-hardware="<?=h($hardwareText)?>"
          data-compare-basis="<?=h($priceBasis)?>">
          <span>Добавить к сравнению</span></label>
      </div>
    </article><?php endforeach;?></div><?php endif;?></section><?php endforeach;?>
    </div></section><script src="/assets/catalog.js?v=<?=h($assetVersion('assets/catalog.js'))?>" defer></script>
    <?php require dirname(__DIR__,2).'/includes/footer.php';exit;
}

if ($path === '/shop/configure') {
    $id=trim((string)($_GET['id']??''));$selected=null;$options=[];$configureLookupFailed=false;
    if($pdo&&$id!==''){try{$st=$pdo->prepare("SELECT p.id,p.category,p.name,p.grade,p.hardware_prices,pc.short_description,pc.image_url,pc.features,pc.advantages,d.full_description,d.applications,d.limitations,d.package_contents,d.image_alt,d.seo_title,d.seo_description,d.author_name,d.fact_checked_at,d.editorial_status,d.sources_json,d.faq_json,d.documents_json,d.related_product_ids_json,d.related_services_json,x.display_name AS reviewer_name,x.role_title AS reviewer_role,x.biography AS reviewer_biography,x.credentials AS reviewer_credentials,x.evidence_url AS reviewer_evidence_url FROM price_items p LEFT JOIN product_content pc ON pc.product_id=p.id LEFT JOIN product_content_details d ON d.product_id=p.id AND d.editorial_status='published' LEFT JOIN content_experts x ON x.id=d.reviewer_expert_id WHERE p.id=? LIMIT 1");$st->execute([$id]);$selected=$st->fetch()?:null;if($selected){$q=$pdo->prepare('SELECT id,name,grade,hardware_prices FROM price_items WHERE category=? ORDER BY name');$q->execute([$selected['category']]);$options=$q->fetchAll();}}catch(Throwable $contentLookupError){try{$st=$pdo->prepare("SELECT id,category,name,grade,hardware_prices,'' AS short_description,'' AS image_url,'' AS features,'' AS advantages FROM price_items WHERE id=? LIMIT 1");$st->execute([$id]);$selected=$st->fetch()?:null;if($selected){$q=$pdo->prepare('SELECT id,name,grade,hardware_prices FROM price_items WHERE category=? ORDER BY name');$q->execute([$selected['category']]);$options=$q->fetchAll();}}catch(Throwable $e){$configureLookupFailed=true;error_log('Store product lookup: '.$e->getMessage());}}}
    if (!$pdo || $configureLookupFailed) { http_response_code(503); $pageTitle='Каталог временно недоступен — ОкнаВезде'; $pageDescription='Не удалось проверить данные каталога.'; $robots='noindex, nofollow'; $noCanonical=true; require dirname(__DIR__,2).'/includes/header.php'; echo '<section class="section"><div class="shell"><h1 class="inner-title">Каталог временно недоступен</h1><p>Не удалось проверить данные каталога. Попробуйте открыть страницу позже.</p><a class="button button-gold" href="/shop">Вернуться в каталог</a></div></section>'; require dirname(__DIR__,2).'/includes/footer.php'; exit; }
    if(!$selected){http_response_code(404);$pageTitle='Товар не найден — ОкнаВезде';$robots='noindex, follow';$noCanonical=true;require dirname(__DIR__,2).'/includes/header.php';echo '<section class="section"><div class="shell"><h1 class="inner-title">Позиция не найдена</h1><p>Вернитесь в каталог и выберите доступную позицию.</p><a class="button button-gold" href="/shop">Открыть каталог</a></div></section>';require dirname(__DIR__,2).'/includes/footer.php';exit;}
    $cat=(string)$selected['category'];$pageTitle=trim((string)($selected['seo_title']??''))?:((string)$selected['name'].' — настроить окно | ОкнаВезде');$pageDescription=trim((string)($selected['seo_description']??''))?:('Укажите размеры и комплектацию оконной конструкции '.$selected['name'].'.');$canonical=site_url().'/shop';$robots='noindex, follow';require dirname(__DIR__,2).'/includes/header.php';?>
    <section class="section store-config"><div class="shell"><div class="store-breadcrumb"><a href="/">Главная</a><span>/</span><a href="/shop">Каталог</a><span>/</span><span>Настройка</span></div><span class="eyebrow">ПАРАМЕТРЫ ЗАКАЗА</span><h1 class="inner-title"><?=h($selected['name'])?></h1><p class="section-intro wide">Укажите размеры и параметры. Итоговый состав конструкции и стоимость менеджер подтвердит перед изготовлением. Доставка бесплатная и включена в стоимость изделий; монтаж обсуждается индивидуально.</p>
    <div class="store-config-layout"><div class="store-config-visual"><?php $detailImage=(string)($selected['image_url']??'');if($detailImage===''||!in_array(strtolower((string)parse_url($detailImage,PHP_URL_SCHEME)),['http','https'],true))$detailImage=store_profile_image((string)$selected['name']);$detailScheme=strtolower((string)parse_url($detailImage,PHP_URL_SCHEME));if($detailImage!==''&&in_array($detailScheme,['http','https'],true)):?><img class="store-config-photo" src="<?=h($detailImage)?>" alt="<?=h($selected['image_alt'] ?: $selected['name'])?>" loading="lazy"><?php else:?><svg viewBox="0 0 360 250" role="img" aria-label="Схематичное изображение окна"><rect x="28" y="15" width="304" height="210" fill="#e7e5dc" stroke="#555f59" stroke-width="8"/><rect x="43" y="30" width="274" height="180" fill="#cfe0df" stroke="#fff" stroke-width="5"/><path d="M180 30V210" stroke="#fff" stroke-width="6"/></svg><?php endif;?><p>Иллюстрация товара. Фактическая конструкция зависит от заказа.</p></div>
    <?php if(trim((string)($selected['short_description']??''))!==''):?><p class="store-config-description"><?=h($selected['short_description'])?></p><?php endif;?>
    <?php $detailFeatures=preg_split('/\R/u',trim((string)($selected['features']??'')))?:[];$detailAdvantages=preg_split('/\R/u',trim((string)($selected['advantages']??'')))?:[];?>
    <?php if($detailFeatures||$detailAdvantages):?><div class="store-config-details"><?php if($detailFeatures):?><div><h2>Характеристики</h2><ul><?php foreach(array_filter(array_map('trim',$detailFeatures)) as $feature):?><li><?=h($feature)?></li><?php endforeach;?></ul></div><?php endif;?><?php if($detailAdvantages):?><div><h2>Преимущества</h2><ul><?php foreach(array_filter(array_map('trim',$detailAdvantages)) as $advantage):?><li><?=h($advantage)?></li><?php endforeach;?></ul></div><?php endif;?></div><?php endif;?>
    <?php if(trim((string)($selected['full_description']??''))!==''):?><section class="store-product-long-description"><h2>Описание</h2><p><?=nl2br(h($selected['full_description']))?></p></section><?php endif;?>
    <?php foreach(['applications'=>'Применение','limitations'=>'Ограничения','package_contents'=>'Комплектация'] as $detailField=>$detailHeading):if(trim((string)($selected[$detailField]??''))!==''):?><section class="store-product-extra"><h2><?=h($detailHeading)?></h2><p><?=nl2br(h($selected[$detailField]))?></p></section><?php endif;endforeach;?>
    <?php $productFaq=stage_b_json_array($selected['faq_json']??'[]');if($productFaq):?><section class="store-product-faq"><h2>Вопросы и ответы</h2><?php foreach($productFaq as $faq):if(!is_array($faq))continue;$question=trim((string)($faq['title']??$faq['question']??''));$answer=trim((string)($faq['value']??$faq['answer']??''));if($question===''||$answer==='')continue;?><details><summary><?=h($question)?></summary><p><?=nl2br(h($answer))?></p></details><?php endforeach;?></section><?php endif;?>
    <?php $productSources=stage_b_json_array($selected['sources_json']??'[]');if($productSources):?><section class="store-product-sources"><h2>Источники</h2><ul><?php foreach($productSources as $source):if(!is_array($source)||!stage_b_http_url((string)($source['url']??'')))continue;?><li><a href="<?=h($source['url'])?>" target="_blank" rel="noopener nofollow"><?=h($source['title']??$source['url'])?></a></li><?php endforeach;?></ul></section><?php endif;?>
    <?php $productDocs=stage_b_json_array($selected['documents_json']??'[]');if($productDocs):?><section class="store-product-documents"><h2>Документы</h2><ul><?php foreach($productDocs as $doc):if(!is_array($doc)||!stage_b_http_url((string)($doc['url']??'')))continue;?><li><a href="<?=h($doc['url'])?>" target="_blank" rel="noopener"><?=h($doc['title']??'Документ')?></a></li><?php endforeach;?></ul></section><?php endif;?>
    <?php if(!empty($selected['reviewer_name'])||!empty($selected['fact_checked_at'])):?><p class="store-product-review-meta"><?php if(!empty($selected['reviewer_name'])):?>Проверил: <?=h($selected['reviewer_name'])?><?=!empty($selected['reviewer_role'])?' — '.h($selected['reviewer_role']):''?> · <?php endif;?><?php if(!empty($selected['fact_checked_at'])):?>Проверено: <?=h(date('d.m.Y',strtotime((string)$selected['fact_checked_at'])))?><?php endif;?></p><?php endif;?><?php if(!empty($selected['reviewer_biography'])||!empty($selected['reviewer_credentials'])||!empty($selected['reviewer_evidence_url'])):?><div class="store-product-reviewer"><strong>О рецензенте</strong><?php if(!empty($selected['reviewer_biography'])):?><p><?=h($selected['reviewer_biography'])?></p><?php endif;?><?php if(!empty($selected['reviewer_credentials'])):?><p><?=nl2br(h($selected['reviewer_credentials']))?></p><?php endif;?><?php if(!empty($selected['reviewer_evidence_url'])&&stage_b_http_url((string)$selected['reviewer_evidence_url'])):?><a href="<?=h($selected['reviewer_evidence_url'])?>" target="_blank" rel="noopener nofollow">Подтверждающие материалы рецензента</a><?php endif;?></div><?php endif;?>
    <?php $relatedIds=stage_b_json_array($selected['related_product_ids_json']??'[]');$relatedRows=[];$safeRelated=array_values(array_filter($relatedIds,static fn($v)=>is_string($v)&&$v!==''&&strlen($v)<=100&&$v!==(string)$selected['id']));if($safeRelated){$ph=implode(',',array_fill(0,count($safeRelated),'?'));$rr=$pdo->prepare("SELECT p.id,p.name,p.grade FROM price_items p INNER JOIN product_content_details d ON d.product_id=p.id AND d.editorial_status='published' WHERE p.id IN ($ph) ORDER BY p.name");$rr->execute($safeRelated);$relatedRows=$rr->fetchAll();}if($relatedRows):?><section class="store-product-related"><h2>Связанные товары</h2><ul><?php foreach($relatedRows as $relatedRow):?><li><a href="/product/<?=rawurlencode((string)$relatedRow['id'])?>"><?=h($relatedRow['name'].' · '.$relatedRow['grade'])?></a></li><?php endforeach;?></ul></section><?php endif;?>
    <?php $relatedServices=stage_b_json_array($selected['related_services_json']??'[]');if($relatedServices):?><section class="store-product-related"><h2>Связанные услуги</h2><ul><?php foreach($relatedServices as $service):if(!is_array($service)||!stage_b_internal_url((string)($service['url']??'')))continue;?><li><a href="<?=h($service['url'])?>"><?=h($service['label']??$service['url'])?></a></li><?php endforeach;?></ul></section><?php endif;?>
    <form id="store-config-form" class="store-config-form" method="post" action="/cart" data-category="<?=h($cat)?>"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="store_action" value="add"><input type="hidden" name="spec[construction]" value="<?=h($cat)?>">
    <label>Профиль / комплектация<select name="spec[productId]" id="store-product" required><?php foreach($options as $op):?><option value="<?=h($op['id'])?>" <?=((string)$op['id']===(string)$selected['id'])?'selected':''?>><?=h($op['name'].' · '.$op['grade'])?></option><?php endforeach;?></select></label>
    <div class="store-form-grid"><label>Ширина, мм<input type="number" name="spec[width]" min="300" max="6000" value="1400" required></label><label>Высота, мм<input type="number" name="spec[height]" min="300" max="3500" value="1400" required></label><label>Количество<input type="number" name="spec[quantity]" min="1" max="20" value="1" required></label>
    <?php if(in_array($cat,['single','double'],true)):$hps=json_decode((string)$selected['hardware_prices'],true)?:[];?><label>Фурнитура<select name="spec[hardware]" id="store-hardware"><?php foreach($hps as $brand=>$price):?><option value="<?=h($brand)?>"><?=h($brand)?></option><?php endforeach;?></select></label><?php else:?><input type="hidden" name="spec[hardware]" value=""><?php endif;?><?php if($cat!=='balcony'):?><label>Стеклопакет<select name="spec[glass]"><option value="single" selected>Однокамерный</option><option value="double">Двухкамерный</option></select></label><?php endif;?></div>
    <details class="store-extra"><summary>Дополнительные пожелания</summary><div class="store-form-grid"><label>Количество створок<select name="spec[sashCount]"><option value="one">Одна</option><option value="two" selected>Две</option><option value="three">Три</option></select></label><label>Открывание<select name="spec[openingStyle]"><option value="fixed">Глухая створка</option><option value="turn-left">Поворотное влево</option><option value="turn-right">Поворотное вправо</option><option value="tilt-left">Откидное влево</option><option value="tilt-right" selected>Поворотно-откидное вправо</option><option value="tilt-turn-left">Поворотно-откидное влево</option><option value="tilt-turn-right">Поворотно-откидное вправо (вариант 2)</option></select></label><label>Цвет рамы<select name="spec[frameColor]"><option value="white">Белый</option><option value="anthracite">Антрацит</option><option value="brown">Коричневый</option><option value="wood">Под дерево</option></select></label><label>Ламинация<select name="spec[profileFinishCategory]"><option value="none">Без ламинации</option><option value="one-side">С одной стороны</option><option value="two-sides">С двух сторон</option></select></label><label>Код отделки<input name="spec[profileFinishId]" maxlength="100" placeholder="При наличии"></label><label>Цвет подоконника<select name="spec[sillColor]"><option value="white">Белый</option><option value="anthracite">Антрацит</option><option value="brown">Коричневый</option></select></label></div><p class="store-muted">Количество створок, стеклопакет и ламинация влияют на расчёт стоимости; способ открывания и цвета фиксируются как пожелания.</p></details>
    <div class="store-estimate"><span>Предварительная стоимость</span><strong id="store-estimate">Рассчитываем…</strong><small>Точная сумма подтверждается менеджером.</small></div><button class="button button-gold" type="submit">Добавить в корзину <span>↗</span></button><a class="text-link" href="/shop">← Вернуться в каталог</a></form></div></div></section><script src="/assets/store.js?v=<?=h($assetVersion('assets/store.js'))?>" defer></script>
    <?php require dirname(__DIR__,2).'/includes/footer.php';exit;
}

if ($path === '/cart') {
    $lines=[];$cartLookupFailed=false; if($pdo){try{$lines=store_cart_lines($pdo);}catch(Throwable $e){$cartLookupFailed=true;error_log('Cart lookup failed: '.$e->getMessage());}}
    if(!$pdo||$cartLookupFailed){http_response_code(503);$pageTitle='Корзина временно недоступна — ОкнаВезде';$pageDescription='Не удалось проверить состав корзины.';$robots='noindex, nofollow';$noCanonical=true;require dirname(__DIR__,2).'/includes/header.php';echo '<section class="section"><div class="shell"><h1 class="inner-title">Корзина временно недоступна</h1><p>Не удалось проверить выбранные позиции. Содержимое корзины не изменено. Попробуйте позже.</p><a class="button button-gold" href="/shop">Вернуться в каталог</a></div></section>';require dirname(__DIR__,2).'/includes/footer.php';exit;}
    if(isset($_GET['added']))$storeNotice='Позиция добавлена в корзину.';$pageTitle='Корзина — ОкнаВезде';$pageDescription='Проверьте выбранные оконные конструкции перед оформлением заказа.';$canonical=site_url().'/cart';$robots='noindex, follow';require dirname(__DIR__,2).'/includes/header.php';?>
    <section class="section store-cart"><div class="shell"><div class="store-breadcrumb"><a href="/">Главная</a><span>/</span><a href="/shop">Каталог</a><span>/</span><span>Корзина</span></div><span class="eyebrow">ВАШ ЗАКАЗ</span><h1 class="inner-title">Корзина</h1><?php if($storeNotice):?><p class="store-success"><?=h($storeNotice)?></p><?php endif;?><?php if($storeError):?><div class="content-note"><?=h($storeError)?></div><?php endif;?>
    <?php if(!$lines):?><div class="store-empty"><h2>Корзина пока пуста</h2><p>Добавьте оконную конструкцию из каталога и настройте размеры.</p><a class="button button-gold" href="/shop">Перейти в каталог ↗</a></div><?php else:$total=0.0;?><div class="store-cart-layout"><div class="store-cart-lines"><?php foreach($lines as $line):$e=$line['estimate'];$s=$line['spec'];$total+=(float)$e['retailTotal'];?><article class="store-cart-line"><div class="store-cart-icon" aria-hidden="true">▣</div><div class="store-cart-info"><h2><?=h($e['productName'])?></h2><p><?=h(store_construction_label($s['construction']))?> · <?=h($e['grade'])?></p><p><?=h(store_spec_summary($s))?></p><strong><?=h(money((float)$e['retailPerUnit']))?> / шт.</strong></div><div class="store-cart-actions"><form method="post" action="/cart" class="store-quantity-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="store_action" value="update"><input type="hidden" name="key" value="<?=h($line['key'])?>"><label>Кол-во<input type="number" name="quantity" min="1" max="20" value="<?=h($s['quantity'])?>"></label><button class="button button-outline-dark" type="submit">Обновить</button></form><div class="store-line-total"><?=h(money((float)$e['retailTotal']))?></div><form method="post" action="/cart"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="store_action" value="remove"><input type="hidden" name="key" value="<?=h($line['key'])?>"><button class="store-remove" type="submit">Удалить</button></form></div></article><?php endforeach;?></div><aside class="store-summary"><h2>Итого</h2><div><span>Количество товаров</span><strong><?=store_cart_count()?></strong></div><div class="store-summary-total"><span>Предварительная сумма</span><strong><?=h(money($total))?></strong></div><p>Доставка бесплатная и включена в стоимость изделий. Монтаж — по индивидуальному согласованию.</p><a class="button button-gold" href="/checkout">Перейти к оформлению ↗</a><a class="text-link" href="/shop">Продолжить выбор</a></aside></div><?php endif;?></div></section>
    <?php require dirname(__DIR__,2).'/includes/footer.php';exit;
}

if ($path === '/checkout') {
    $lines=[];$checkoutLookupFailed=false;if($pdo){try{$lines=store_cart_lines($pdo);}catch(Throwable $e){$checkoutLookupFailed=true;error_log('Checkout cart lookup failed: '.$e->getMessage());}}
    if(!$pdo||$checkoutLookupFailed){http_response_code(503);$pageTitle='Оформление временно недоступно — ОкнаВезде';$pageDescription='Не удалось проверить состав заказа.';$robots='noindex, nofollow';$noCanonical=true;require dirname(__DIR__,2).'/includes/header.php';echo '<section class="section"><div class="shell"><h1 class="inner-title">Оформление временно недоступно</h1><p>Не удалось проверить состав заказа. Заказ не отправлен и не изменён. Попробуйте позже.</p><a class="button button-gold" href="/cart">Вернуться в корзину</a></div></section>';require dirname(__DIR__,2).'/includes/footer.php';exit;}
    $total=0.0;foreach($lines as $line)$total+=(float)$line['estimate']['retailTotal'];$pageTitle='Оформление заказа — ОкнаВезде';$pageDescription='Оформите заказ на оконные конструкции в Ярославле и области.';$canonical=site_url().'/checkout';$robots='noindex, follow';require dirname(__DIR__,2).'/includes/header.php';?>
    <section class="section store-checkout"><div class="shell"><div class="store-breadcrumb"><a href="/">Главная</a><span>/</span><a href="/cart">Корзина</a><span>/</span><span>Оформление</span></div><span class="eyebrow">ПОСЛЕДНИЙ ШАГ</span><h1 class="inner-title">Оформление заказа</h1><?php if($storeError):?><div class="content-note"><?=h($storeError)?></div><?php endif;?>
    <?php if(!$lines):?><div class="store-empty"><h2>Нет товаров для оформления</h2><p>Сначала добавьте оконные конструкции в корзину.</p><a class="button button-gold" href="/shop">В каталог</a></div><?php else:?><div class="content-note store-delivery-note"><strong>Доставка бесплатная.</strong> Её стоимость уже включена в стоимость изделий. Монтаж возможен — его стоимость и условия обсуждаются индивидуально. Оплата на сайте не нужна: способ оплаты согласует менеджер.</div><div class="store-checkout-layout"><form method="post" class="store-checkout-form"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="checkout_nonce" value="<?=h((string)($_SESSION['okna_checkout_nonce']??''))?>"><input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off"><div class="store-form-grid"><label>Ваше имя<input name="name" required minlength="2" maxlength="80" value="<?=h($_POST['name']??'')?>" autocomplete="name"></label><label>Телефон<input name="phone" type="tel" required maxlength="24" placeholder="+7 ___ ___-__-__" value="<?=h($_POST['phone']??'')?>" autocomplete="tel"></label><label>Город / населённый пункт<input name="city" required maxlength="100" value="<?=h($_POST['city']??'Ярославль')?>" autocomplete="address-level2"></label><label>Email (необязательно)<input name="email" type="email" maxlength="190" value="<?=h($_POST['email']??'')?>" autocomplete="email"></label><label class="store-full-field">Адрес или место получения (необязательно)<input name="address" maxlength="250" value="<?=h($_POST['address']??'')?>" placeholder="Уточним условия с менеджером"></label><label class="store-full-field">Нужен ли монтаж?<select name="installation"><option value="discuss" <?=($_POST['installation']??'discuss')==='discuss'?'selected':''?>>Хочу обсудить монтаж индивидуально</option><option value="no" <?=($_POST['installation']??'')==='no'?'selected':''?>>Монтаж не требуется</option></select></label><label class="store-full-field">Комментарий<textarea name="comment" rows="4" maxlength="1500" placeholder="Дополнительные пожелания"><?=h($_POST['comment']??'')?></textarea></label></div><label class="consent-row"><input type="checkbox" name="consent" value="1" required <?=!empty($_POST['consent'])?'checked':''?>> Согласен(на) на обработку персональных данных для оформления заказа и ознакомился(лась) с <a href="/privacy" target="_blank" rel="noopener">политикой конфиденциальности</a>.</label><button class="button button-gold" type="submit">Отправить заказ <span>↗</span></button><p class="store-muted">Оплата на сайте не требуется. Менеджер свяжется с вами, подтвердит заказ, согласует способ и условия оплаты. Гарантийные условия зависят от конкретного изделия и фиксируются индивидуально при оформлении заказа. Доставка бесплатная и включена в стоимость изделий; монтаж обсуждается индивидуально.</p></form><aside class="store-summary"><h2>Ваш заказ</h2><?php foreach($lines as $line):?><div class="store-checkout-item"><span><?=h($line['estimate']['productName'])?> × <?=h($line['spec']['quantity'])?></span><strong><?=h(money((float)$line['estimate']['retailTotal']))?></strong><small><?=h(((int)$line['spec']['width']).' × '.((int)$line['spec']['height']).' мм')?></small></div><?php endforeach;?><div class="store-summary-total"><span>Предварительная сумма</span><strong><?=h(money($total))?></strong></div><a class="text-link" href="/cart">← Вернуться в корзину</a></aside></div><?php endif;?></div></section>
    <?php require dirname(__DIR__,2).'/includes/footer.php';exit;
}

if ($path === '/order/complete') {
    $number=(string)($_SESSION['okna_last_order']??'');if($number==='')http_response_code(404);$pageTitle='Заказ оформлен — ОкнаВезде';$pageDescription='Информация о принятом заказе.';$canonical=site_url().'/order/complete';$robots='noindex, nofollow';require dirname(__DIR__,2).'/includes/header.php';?>
    <section class="section store-complete"><div class="shell"><div class="store-complete-mark">✓</div><span class="eyebrow">ЗАКАЗ ПРИНЯТ</span><h1 class="inner-title">Спасибо за заказ!</h1><?php if($number!==''):?><p class="section-intro wide">Номер вашего заказа: <strong><?=h($number)?></strong></p><?php else:?><p class="section-intro wide">Заказ не найден в текущей сессии.</p><?php endif;?><p>Менеджер свяжется с вами, чтобы подтвердить параметры окон и окончательную стоимость, согласовать способ оплаты и получение. Доставка бесплатная и включена в стоимость изделий; монтаж обсуждается индивидуально. Заказ принят без онлайн-оплаты.</p><a class="button button-gold" href="/shop">Вернуться в каталог ↗</a></div></section>
    <?php require dirname(__DIR__,2).'/includes/footer.php';exit;
}

http_response_code(404);$pageTitle='Страница магазина не найдена — ОкнаВезде';$robots='noindex, follow';$noCanonical=true;require dirname(__DIR__,2).'/includes/header.php';echo '<section class="section"><div class="shell"><h1 class="inner-title">Страница не найдена</h1><a class="button button-gold" href="/shop">Перейти в каталог</a></div></section>';require dirname(__DIR__,2).'/includes/footer.php';
