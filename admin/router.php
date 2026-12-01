<?php
require_once __DIR__ . '/../includes/content_stage_b.php';
if ($path==='/admin' && !admin_logged_in() && $_SERVER['REQUEST_METHOD']==='POST') {
 $now = time();
 $lockoutUntil = (int)($_SESSION['okna_login_lockout_until'] ?? 0);
 // Устойчивая защита от перебора: лимит по IP-адресу не зависит от сессии
 // (новые сессии его не обходят). Файловый счётчик см. includes/ratelimit.php.
 $ipBlocked = rl_blocked('admin_login_fail', 10, 900);
 if ($lockoutUntil > $now || $ipBlocked) {
   $error = 'Слишком много неудачных попыток. Попробуйте войти позже.';
   if ($lockoutUntil <= $now && $ipBlocked) {
     // Сессионная блокировка уже истекла, но IP ещё в окне блокировки.
     $_SESSION['okna_login_lockout_until'] = $now + 900;
   }
 } else {
   $hash=(string)cfg('admin_password_hash');
   $valid = verify_csrf() && $hash !== '' && $hash !== 'PASTE_PASSWORD_HASH_HERE' && password_verify((string)($_POST['password']??''),$hash);
   if (!$valid) {
     // Медленный случайный интервал выравнивает время ответа и замедляет перебор.
     usleep(random_int(150000, 350000));
     $attempts = (int)($_SESSION['okna_login_attempts'] ?? 0) + 1;
     $_SESSION['okna_login_attempts'] = $attempts;
     rl_hit('admin_login_fail', 10, 900);
     if ($attempts >= 5) {
       $_SESSION['okna_login_attempts'] = 0;
       $_SESSION['okna_login_lockout_until'] = $now + 900;
       $error = 'Слишком много неудачных попыток. Вход временно ограничен на 15 минут.';
     } else {
       $error = 'Неверный пароль или не настроен пароль администратора.';
     }
   } else {
     unset($_SESSION['okna_login_attempts'], $_SESSION['okna_login_lockout_until']);
     // Смена CSRF-токена вместе с сессией после входа.
     unset($_SESSION['csrf']);
     session_regenerate_id(true);
     $_SESSION['okna_admin']=true;
     header('Location: /admin/leads'); exit;
   }
 }
}
if ($path==='/admin/logout') {
 if (!admin_logged_in()) { header('Location: /admin'); exit; }
 if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!verify_csrf()) {
   http_response_code(403);
   $pageTitle='Ошибка проверки формы — ОкнаВезде';
   header('Cache-Control: no-store, private');
   header('Pragma: no-cache');
   require __DIR__.'/../includes/header.php';
   echo '<section class="section"><div class="shell admin-wrap"><h1 class="inner-title">Не удалось завершить выход</h1><p class="content-note">Форма устарела. Обновите страницу и повторите действие.</p><a href="/admin">Вернуться в панель</a></div></section>';
   require __DIR__.'/../includes/footer.php'; exit;
  }
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
   $params = session_get_cookie_params();
   $cookieOptions = ['expires'=>time()-42000,'path'=>$params['path'] ?? '/','secure'=>(bool)($params['secure'] ?? false),'httponly'=>true,'samesite'=>'Lax'];
   if (!empty($params['domain'])) $cookieOptions['domain']=$params['domain'];
   setcookie(session_name(), '', $cookieOptions);
  }
  session_destroy(); header('Location: /admin'); exit;
 }
 $pageTitle='Выход из панели управления — ОкнаВезде';
 header('Cache-Control: no-store, private');
 header('Pragma: no-cache');
 require __DIR__.'/../includes/header.php';
 echo '<section class="section"><div class="shell admin-wrap"><h1 class="inner-title">Завершить сеанс?</h1><p>Вы действительно хотите выйти из панели управления?</p><form method="post"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><button class="button button-gold" type="submit">Выйти</button> <a class="text-link" href="/admin">Отмена</a></form></div></section>';
 require __DIR__.'/../includes/footer.php'; exit;
}
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
$pageTitle='Панель управления — ОкнаВезде'; $robots='noindex, nofollow'; require __DIR__.'/../includes/header.php';
echo '<section class="section"><div class="shell admin-wrap">';
if (!admin_logged_in()) { echo '<h1>Вход в панель управления</h1>'; if(!empty($error))echo '<p>'.h($error).'</p>'; echo '<form method="post" class="admin-card"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><label>Пароль администратора<br><input type="password" name="password" required></label><p><button class="button button-gold">Войти</button></p></form>'; }
else {
 echo '<div class="admin-page-heading"><div><span class="admin-eyebrow">РАБОЧЕЕ ПРОСТРАНСТВО</span><h1>Панель управления</h1><p>Управляйте заявками, каталогом, контентом и настройками сайта в одном месте.</p></div><a class="admin-view-site" href="/" target="_blank" rel="noopener">Открыть сайт ↗</a></div>';
 try{$pdo=db();if($path==='/admin/prices'){
  if($_SERVER['REQUEST_METHOD']==='POST'&&verify_csrf()){foreach(['single','double','blind','balcony'] as $c){$v=max(0,min(200,(float)($_POST['markup'][$c]??30)));$st=$pdo->prepare('UPDATE pricing_settings SET markup=? WHERE category=?');$st->execute([$v,$c]);}if(($_POST['save']??'')==='options'){$gd=max(0,min(100000,(float)($_POST['glass_double_surcharge']??800)));$l1=max(0,min(100000,(float)($_POST['lamination_one_surcharge']??2100)));$l2=max(0,min(100000,(float)($_POST['lamination_two_surcharge']??3900)));$f1=max(0.2,min(5,(float)($_POST['sash_factor_one']??0.85)));$f2=max(0.2,min(5,(float)($_POST['sash_factor_two']??1.0)));$f3=max(0.2,min(5,(float)($_POST['sash_factor_three']??1.15)));$st=$pdo->prepare('INSERT INTO pricing_options (id,glass_double_surcharge,lamination_one_surcharge,lamination_two_surcharge,sash_factor_one,sash_factor_two,sash_factor_three) VALUES (1,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE glass_double_surcharge=VALUES(glass_double_surcharge),lamination_one_surcharge=VALUES(lamination_one_surcharge),lamination_two_surcharge=VALUES(lamination_two_surcharge),sash_factor_one=VALUES(sash_factor_one),sash_factor_two=VALUES(sash_factor_two),sash_factor_three=VALUES(sash_factor_three)');$st->execute([$gd,$l1,$l2,$f1,$f2,$f3]);}}
  $m=get_markup($pdo);$o=get_pricing_options($pdo);echo '<h2>Наценки по категориям</h2><form method="post" class="admin-card"><input type="hidden" name="csrf" value="'.h(csrf_token()).'">';foreach($m as $c=>$v)echo '<label>'.h($c).' <input type="number" step="0.01" min="0" max="200" name="markup['.h($c).']" value="'.h($v).'"></label><br>';echo '<button class="button button-gold">Сохранить</button></form><h2>Опции расчёта окна</h2><form method="post" class="admin-card"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="save" value="options"><label>Двухкамерный стеклопакет, наценка ₽/м²<input type="number" step="0.01" min="0" max="100000" name="glass_double_surcharge" value="'.h($o['glass_double_surcharge']).'"></label><br><label>Ламинация с одной стороны, ₽/м²<input type="number" step="0.01" min="0" max="100000" name="lamination_one_surcharge" value="'.h($o['lamination_one_surcharge']).'"></label><br><label>Ламинация с двух сторон, ₽/м²<input type="number" step="0.01" min="0" max="100000" name="lamination_two_surcharge" value="'.h($o['lamination_two_surcharge']).'"></label><br><label>Коэффициент 1 створка<input type="number" step="0.01" min="0.2" max="5" name="sash_factor_one" value="'.h($o['sash_factor_one']).'"></label><br><label>Коэффициент 2 створки<input type="number" step="0.01" min="0.2" max="5" name="sash_factor_two" value="'.h($o['sash_factor_two']).'"></label><br><label>Коэффициент 3 створки<input type="number" step="0.01" min="0.2" max="5" name="sash_factor_three" value="'.h($o['sash_factor_three']).'"></label><br><button class="button button-gold">Сохранить опции</button></form><p class="blog-admin-muted">Наценки за стеклопакет и ламинацию — в рублях за м² розничной цены; коэффициенты створок умножают базовую цену профиля. Значения по умолчанию — стартовые, откалибруйте под свой прайс.</p><p>Отдельные позиции каталога редактируются в разделе «Каталог». Исходные цены перенесены без изменений из текущего проекта.</p>';
 }elseif($path==='/admin/catalog'){
  $notice = !empty($_GET['saved']) ? 'Изменения каталога сохранены.' : '';
  if(!empty($_GET['details_saved']))$notice='Расширенное описание товара сохранено.';
  if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save_product_details' && verify_csrf()){
   try{
    $itemId=trim((string)($_POST['item_id']??''));
    $itemCheck=$pdo->prepare('SELECT id FROM price_items WHERE id=? LIMIT 1');$itemCheck->execute([$itemId]);if($itemId===''||!$itemCheck->fetchColumn())throw new InvalidArgumentException('Позиция каталога не найдена. Сначала сохраните основную позицию.');
    $full=trim(strip_tags((string)($_POST['full_description']??'')));$applications=trim(strip_tags((string)($_POST['applications']??'')));$limitations=trim(strip_tags((string)($_POST['limitations']??'')));$package=trim(strip_tags((string)($_POST['package_contents']??'')));$alt=trim(strip_tags((string)($_POST['image_alt']??'')));$seoTitle=trim(strip_tags((string)($_POST['detail_seo_title']??'')));$seoDescription=trim(strip_tags((string)($_POST['detail_seo_description']??'')));$author=trim(strip_tags((string)($_POST['detail_author']??'')));$reviewerId=max(0,(int)($_POST['reviewer_expert_id']??0));$factInput=trim((string)($_POST['fact_checked_at']??''));$status=(string)($_POST['detail_editorial_status']??'draft');
    if(text_length($full)>30000||text_length($applications)>10000||text_length($limitations)>10000||text_length($package)>10000||text_length($alt)>250||text_length($seoTitle)>250||text_length($seoDescription)>320||text_length($author)>160)throw new InvalidArgumentException('Одно из расширенных полей товара превышает допустимую длину.');
    if(!in_array($status,['draft','in_review','approved','published','rejected'],true))throw new InvalidArgumentException('Некорректный редакционный статус товара.');
    $currentSt=$pdo->prepare('SELECT editorial_status FROM product_content_details WHERE product_id=?');$currentSt->execute([$itemId]);$current=(string)($currentSt->fetchColumn()?:'');
    if(!stage_b_transition_allowed($current,$status))throw new InvalidArgumentException('Недопустимый переход редакционного статуса. Используйте черновик → проверка → одобрение → публикация.');
    if(in_array($current,['approved','published'],true)&&$status===$current)throw new InvalidArgumentException('Чтобы изменить уже одобренную карточку, сначала отправьте её на повторную проверку.');
    $factDate=null;if($factInput!==''){$d=DateTimeImmutable::createFromFormat('Y-m-d',$factInput);if(!$d||$d->format('Y-m-d')!==$factInput)throw new InvalidArgumentException('Укажите корректную дату технической проверки.');$factDate=$d->format('Y-m-d');}
    if($reviewerId>0){$ex=$pdo->prepare('SELECT id FROM content_experts WHERE id=? AND is_active=1');$ex->execute([$reviewerId]);if(!$ex->fetchColumn())throw new InvalidArgumentException('Выбранный эксперт не найден или неактивен.');}else{$reviewerId=null;}
    $sources=[];foreach(stage_b_parse_pairs((string)($_POST['detail_sources']??''),30,1000) as $pair){if(!stage_b_http_url($pair['value']))throw new InvalidArgumentException('Каждый источник должен иметь корректную HTTP(S)-ссылку.');$sources[]=['title'=>$pair['title'],'url'=>$pair['value']];}
    $faq=stage_b_parse_pairs((string)($_POST['detail_faq']??''),30,2000);
    $documents=[];foreach(stage_b_parse_pairs((string)($_POST['detail_documents']??''),30,1000) as $pair){if(!stage_b_http_url($pair['value']))throw new InvalidArgumentException('Ссылка документа должна быть HTTP(S).');$documents[]=['title'=>$pair['title'],'url'=>$pair['value']];}
    $relatedIds=stage_b_parse_lines((string)($_POST['related_product_ids']??''),50,100);foreach($relatedIds as $rid){$r=$pdo->prepare('SELECT id FROM price_items WHERE id=?');$r->execute([$rid]);if(!$r->fetchColumn())throw new InvalidArgumentException('Связанный товар не найден: '.$rid);}
    $services=[];foreach(stage_b_parse_pairs((string)($_POST['related_services']??''),20,255) as $pair){if(!stage_b_internal_url($pair['value']))throw new InvalidArgumentException('Связанные услуги должны использовать внутренний URL сайта.');$services[]=['label'=>$pair['title'],'url'=>$pair['value']];}
    if($status==='published'){
     if($current==='published')throw new InvalidArgumentException('Чтобы изменить опубликованную карточку, сначала переведите её на повторную проверку.');
     if($current!=='approved'||$full===''||$reviewerId===null||$factDate===null||!$sources)throw new InvalidArgumentException('Для публикации нужны полное описание, предварительное одобрение, эксперт-рецензент, дата проверки и минимум один источник.');
     $imgSt=$pdo->prepare('SELECT image_url FROM product_content WHERE product_id=?');$imgSt->execute([$itemId]);if(trim((string)$imgSt->fetchColumn())!==''&&$alt==='')throw new InvalidArgumentException('Заполните ALT изображения перед публикацией.');
    }
    $pdo->beginTransaction();try{
     $save=$pdo->prepare('INSERT INTO product_content_details (product_id,full_description,applications,limitations,package_contents,image_alt,seo_title,seo_description,author_name,reviewer_expert_id,fact_checked_at,editorial_status,sources_json,faq_json,documents_json,related_product_ids_json,related_services_json,reviewed_at,published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,CAST(? AS JSON),CAST(? AS JSON),CAST(? AS JSON),CAST(? AS JSON),CAST(? AS JSON),?,?) AS new ON DUPLICATE KEY UPDATE full_description=new.full_description,applications=new.applications,limitations=new.limitations,package_contents=new.package_contents,image_alt=new.image_alt,seo_title=new.seo_title,seo_description=new.seo_description,author_name=new.author_name,reviewer_expert_id=new.reviewer_expert_id,fact_checked_at=new.fact_checked_at,editorial_status=new.editorial_status,sources_json=new.sources_json,faq_json=new.faq_json,documents_json=new.documents_json,related_product_ids_json=new.related_product_ids_json,related_services_json=new.related_services_json,reviewed_at=new.reviewed_at,published_at=new.published_at');
     $save->execute([$itemId,$full?:null,$applications?:null,$limitations?:null,$package?:null,$alt?:null,$seoTitle?:null,$seoDescription?:null,$author?:null,$reviewerId,$factDate,$status,json_encode($sources,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($faq,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($documents,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($relatedIds,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($services,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),in_array($status,['approved','published'],true)?date('Y-m-d H:i:s'):null,$status==='published'?date('Y-m-d H:i:s'):null]);
     if($current!==$status)stage_b_workflow_event($pdo,'product',$itemId,$current!==''?$current:null,$status,'Редакционный статус карточки товара');
     $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    header('Location: /admin/catalog?edit='.rawurlencode($itemId).'&details_saved=1');exit;
   }catch(InvalidArgumentException $e){$notice=$e->getMessage();}catch(Throwable $e){error_log('Product editorial save failed: '.$e->getMessage());$notice='Не удалось сохранить расширенное описание. Проверьте миграцию Stage B.';}
  }
  if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='save_catalog' && verify_csrf()){
   try {
    $category=(string)($_POST['category']??'');
    $name=trim(strip_tags((string)($_POST['name']??'')));
    $grade=(string)($_POST['grade']??'');
    $itemId=trim((string)($_POST['item_id']??''));
    if(!in_array($category,['single','double','blind','balcony'],true)) throw new InvalidArgumentException('Выберите корректную категорию.');
    if($name==='' || text_length($name)>190) throw new InvalidArgumentException('Название обязательно и не должно превышать 190 символов.');
    if(!in_array($grade,['Эконом','Комфорт','Бизнес'],true)) throw new InvalidArgumentException('Выберите корректный класс.');
    $contentDescription=trim(strip_tags((string)($_POST['short_description']??'')));
    $contentImage=trim((string)($_POST['image_url']??''));
    $contentFeatures=trim(strip_tags((string)($_POST['features']??'')));
    $contentAdvantages=trim(strip_tags((string)($_POST['advantages']??'')));
    $imageScheme=strtolower((string)parse_url($contentImage,PHP_URL_SCHEME));
    if(text_length($contentDescription)>500||text_length($contentFeatures)>3000||text_length($contentAdvantages)>3000) throw new InvalidArgumentException('Описание и списки преимуществ превышают допустимую длину.');
    if($contentImage!==''&&(strlen($contentImage)>500||!filter_var($contentImage,FILTER_VALIDATE_URL)||!in_array($imageScheme,['https','http'],true))) throw new InvalidArgumentException('Укажите корректный HTTP(S)-адрес изображения или оставьте поле пустым.');
    $parsePrice=static function($value): ?float {
     $raw=str_replace(',', '.', trim((string)$value));
     if($raw==='') return null;
     if(!is_numeric($raw)) throw new InvalidArgumentException('Цена должна быть числом.');
     $number=(float)$raw;
     if(!is_finite($number) || $number<=0 || $number>100000000) throw new InvalidArgumentException('Цена должна быть больше нуля и не превышать 100 000 000.');
     return round($number,2);
    };
    $hardwarePrices=[]; $pricePerSqm=null; $hardwareName=null; $pricePerUnit=null;
    if(in_array($category,['single','double'],true)){
     foreach(['VORNE','UPT','ROTO'] as $brand){$value=$parsePrice($_POST['hardware_prices'][$brand]??'');if($value!==null)$hardwarePrices[$brand]=$value;}
     if(!$hardwarePrices) throw new InvalidArgumentException('Укажите хотя бы одну цену фурнитуры: VORNE, UPT или ROTO.');
    }elseif($category==='blind'){
     $pricePerSqm=$parsePrice($_POST['price_per_sqm']??'');
     if($pricePerSqm===null) throw new InvalidArgumentException('Укажите цену за квадратный метр.');
    }else{
     $hardwareName=trim(strip_tags((string)($_POST['hardware']??'')));
     $pricePerUnit=$parsePrice($_POST['price_per_unit']??'');
     if($hardwareName==='' || text_length($hardwareName)>120 || $pricePerUnit===null) throw new InvalidArgumentException('Для балконного блока укажите название фурнитуры и цену за комплект.');
    }
    if($itemId!==''){
     $check=$pdo->prepare('SELECT id FROM price_items WHERE id=? LIMIT 1');$check->execute([$itemId]);
     if(!$check->fetchColumn()) throw new InvalidArgumentException('Редактируемая позиция не найдена.');
     $st=$pdo->prepare('UPDATE price_items SET category=?,name=?,grade=?,hardware_prices=?,price_per_sqm=?,hardware=?,price_per_unit=? WHERE id=?');
     $st->execute([$category,$name,$grade,json_encode($hardwarePrices,JSON_THROW_ON_ERROR),$pricePerSqm,$hardwareName,$pricePerUnit,$itemId]);
    }else{
     $itemId=$category.'-item-'.bin2hex(random_bytes(5));
     $st=$pdo->prepare('INSERT INTO price_items (id,category,name,grade,hardware_prices,price_per_sqm,hardware,price_per_unit) VALUES (?,?,?,?,?,?,?,?)');
     $st->execute([$itemId,$category,$name,$grade,json_encode($hardwarePrices,JSON_THROW_ON_ERROR),$pricePerSqm,$hardwareName,$pricePerUnit]);
    }
    $contentSt=$pdo->prepare('INSERT INTO product_content (product_id,short_description,image_url,features,advantages) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE short_description=VALUES(short_description),image_url=VALUES(image_url),features=VALUES(features),advantages=VALUES(advantages)');
    $contentSt->execute([$itemId,$contentDescription,$contentImage,$contentFeatures,$contentAdvantages]);
    header('Location: /admin/catalog?saved=1'); exit;
   } catch(InvalidArgumentException $e) { $notice=$e->getMessage(); } catch(Throwable $e) { error_log('Catalog save failed: '.$e->getMessage()); $notice='Не удалось сохранить позицию. Проверьте данные и попробуйте снова.'; }
  }
  $edit=null;
  if(isset($_GET['edit'])){$find=$pdo->prepare('SELECT * FROM price_items WHERE id=? LIMIT 1');$find->execute([(string)$_GET['edit']]);$edit=$find->fetch()?:null;if(!$edit)$notice='Позиция каталога не найдена.';}
  $showForm=!empty($_GET['new']) || $edit!==null;
  $editContent=['short_description'=>'','image_url'=>'','features'=>'','advantages'=>''];
  if($edit){try{$contentFind=$pdo->prepare('SELECT short_description,image_url,features,advantages FROM product_content WHERE product_id=?');$contentFind->execute([(string)$edit['id']]);$editContent=array_merge($editContent,$contentFind->fetch()?:[]);}catch(Throwable $contentError){error_log('Product content lookup: '.$contentError->getMessage());}}
  $editDetails=['full_description'=>'','applications'=>'','limitations'=>'','package_contents'=>'','image_alt'=>'','seo_title'=>'','seo_description'=>'','author_name'=>'','reviewer_expert_id'=>null,'fact_checked_at'=>'','editorial_status'=>'draft','sources_json'=>'[]','faq_json'=>'[]','documents_json'=>'[]','related_product_ids_json'=>'[]','related_services_json'=>'[]'];
  if($edit){$detailFind=$pdo->prepare('SELECT * FROM product_content_details WHERE product_id=?');$detailFind->execute([(string)$edit['id']]);$editDetails=array_merge($editDetails,$detailFind->fetch()?:[]);}
  $experts=$pdo->query('SELECT id,display_name,role_title FROM content_experts WHERE is_active=1 ORDER BY display_name')->fetchAll();

  echo '<h2>Каталог цен</h2><p>Редактируйте существующие позиции или добавляйте новые. Удаление отключено, чтобы случайно не потерять историю каталога.</p>';
  if($notice!=='') echo '<p class="content-note">'.h($notice).'</p>';
  if(!$showForm) echo '<p><a class="button button-gold" href="/admin/catalog?new=1">Добавить позицию</a></p>';
  if($showForm){
   $current=$edit?:['id'=>'','category'=>'single','name'=>'','grade'=>'Эконом','hardware_prices'=>'{}','price_per_sqm'=>'','hardware'=>'','price_per_unit'=>''];
   $hp=json_decode((string)$current['hardware_prices'],true)?:[];
   echo '<form method="post" class="admin-card"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="action" value="save_catalog"><input type="hidden" name="item_id" value="'.h($current['id']).'"><div class="form-grid">';
   echo '<label>Категория<select name="category">';foreach(['single'=>'Одностворчатые','double'=>'Двухстворчатые','blind'=>'Глухие','balcony'=>'Балконные блоки'] as $key=>$label)echo '<option value="'.h($key).'"'.($current['category']===$key?' selected':'').'>'.h($label).'</option>';echo '</select></label>';
   echo '<label>Класс<select name="grade">';foreach(['Эконом','Комфорт','Бизнес'] as $g)echo '<option'.($current['grade']===$g?' selected':'').'>'.h($g).'</option>';echo '</select></label>';
   echo '<label class="full-field">Название профиля / комплектации<input name="name" maxlength="190" required value="'.h($current['name']).'"></label>';
   foreach(['VORNE','UPT','ROTO'] as $brand)echo '<label>Цена с фурнитурой '.$brand.'<input type="number" name="hardware_prices['.h($brand).']" min="0.01" max="100000000" step="0.01" value="'.h($hp[$brand]??'').'"></label>';
   echo '<label>Цена за м² (для глухих)<input type="number" name="price_per_sqm" min="0.01" max="100000000" step="0.01" value="'.h($current['price_per_sqm']).'"></label>';
   echo '<label>Фурнитура балконного блока<input name="hardware" maxlength="120" value="'.h($current['hardware']).'"></label>';
   echo '<label>Цена за балконный комплект<input type="number" name="price_per_unit" min="0.01" max="100000000" step="0.01" value="'.h($current['price_per_unit']).'"></label>';
   echo '<label class="full-field">Краткое описание для карточки<input name="short_description" maxlength="500" value="'.h($editContent['short_description']).'"></label>';
   echo '<label class="full-field">URL фотографии (HTTP или HTTPS)<input type="url" name="image_url" maxlength="500" value="'.h($editContent['image_url']).'"></label>';
   echo '<label class="full-field">Характеристики (каждая с новой строки)<textarea name="features" maxlength="3000" rows="4">'.h($editContent['features']).'</textarea></label>';
   echo '<label class="full-field">Преимущества (каждое с новой строки)<textarea name="advantages" maxlength="3000" rows="4">'.h($editContent['advantages']).'</textarea></label>';
   echo '</div><p class="blog-admin-muted">Заполняйте только цену, соответствующую выбранной категории. Для окон требуется хотя бы один вариант фурнитуры; для глухих окон — цена за м²; для балконных блоков — цена за комплект и название фурнитуры.</p><p><button class="button button-gold">Сохранить позицию</button> <a href="/admin/catalog">Отмена</a></p></form>';
   if($edit){
    $sourceText='';foreach(stage_b_json_array($editDetails['sources_json']??'[]') as $x)if(is_array($x))$sourceText.=trim((string)($x['title']??'')).' | '.trim((string)($x['url']??''))."\n";
    $faqText=stage_b_pairs_to_text(stage_b_json_array($editDetails['faq_json']??'[]'));
    $documentText='';foreach(stage_b_json_array($editDetails['documents_json']??'[]') as $x)if(is_array($x))$documentText.=trim((string)($x['title']??'')).' | '.trim((string)($x['url']??''))."\n";
    $relatedText=implode("\n",stage_b_json_array($editDetails['related_product_ids_json']??'[]'));
    $serviceText='';foreach(stage_b_json_array($editDetails['related_services_json']??'[]') as $x)if(is_array($x))$serviceText.=trim((string)($x['label']??'')).' | '.trim((string)($x['url']??''))."\n";
    echo '<form method="post" class="admin-card stage-b-editorial-form"><h3>Редакционные сведения и полное описание</h3><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="action" value="save_product_details"><input type="hidden" name="item_id" value="'.h($edit['id']).'"><div class="form-grid"><label class="full-field">Полное описание<textarea name="full_description" maxlength="30000" rows="6">'.h($editDetails['full_description']??'').'</textarea></label><label>Применение<textarea name="applications" maxlength="10000" rows="3">'.h($editDetails['applications']??'').'</textarea></label><label>Ограничения<textarea name="limitations" maxlength="10000" rows="3">'.h($editDetails['limitations']??'').'</textarea></label><label>Комплектация<textarea name="package_contents" maxlength="10000" rows="3">'.h($editDetails['package_contents']??'').'</textarea></label><label>ALT изображения<input name="image_alt" maxlength="250" value="'.h($editDetails['image_alt']??'').'"></label><label>SEO Title<input name="detail_seo_title" maxlength="250" value="'.h($editDetails['seo_title']??'').'"></label><label class="full-field">SEO Description<textarea name="detail_seo_description" maxlength="320" rows="2">'.h($editDetails['seo_description']??'').'</textarea></label><label>Автор (если подтверждён)<input name="detail_author" maxlength="160" value="'.h($editDetails['author_name']??'').'"></label><label>Эксперт-рецензент<select name="reviewer_expert_id"><option value="0">Не указан</option>';
    foreach($experts as $expert)echo '<option value="'.(int)$expert['id'].'"'.((int)($editDetails['reviewer_expert_id']??0)===(int)$expert['id']?' selected':'').'>'.h($expert['display_name'].' — '.($expert['role_title']??'')).'</option>';
    echo '</select></label><label>Дата технической проверки<input type="date" name="fact_checked_at" value="'.h($editDetails['fact_checked_at']??'').'"></label><label>Редакционный статус<select name="detail_editorial_status">';foreach(['draft'=>'Черновик','in_review'=>'На проверке','approved'=>'Одобрено','published'=>'Опубликовано','rejected'=>'Отклонено'] as $k=>$label)echo '<option value="'.h($k).'"'.(($editDetails['editorial_status']??'draft')===$k?' selected':'').'>'.h($label).'</option>';echo '</select></label><label class="full-field">Источники (название | HTTP(S)-ссылка)<textarea name="detail_sources" rows="4">'.h(trim($sourceText)).'</textarea></label><label class="full-field">FAQ (вопрос | ответ)<textarea name="detail_faq" rows="4">'.h(trim($faqText)).'</textarea></label><label class="full-field">Документы (название | HTTP(S)-ссылка)<textarea name="detail_documents" rows="3">'.h(trim($documentText)).'</textarea></label><label class="full-field">Связанные товары — ID из каталога, по одному на строку<textarea name="related_product_ids" rows="2">'.h(trim($relatedText)).'</textarea></label><label class="full-field">Связанные услуги (подпись | внутренний URL)<textarea name="related_services" rows="2">'.h(trim($serviceText)).'</textarea></label></div><p class="blog-admin-muted">Редакционные поля сохраняются отдельно от цен и основной позиции. Изменение опубликованной карточки требует повторной проверки.</p><p><button class="button button-gold">Сохранить редакционные сведения</button></p></form>';
   }
  }
  $catalogRows=$pdo->query("SELECT * FROM price_items ORDER BY FIELD(category,'single','double','blind','balcony'),name")->fetchAll();
  echo '<div class="admin-table-wrap"><table><tr><th>Категория</th><th>Наименование</th><th>Класс</th><th>Параметры цены</th><th></th></tr>';
  foreach($catalogRows as $row){$prices=json_decode((string)$row['hardware_prices'],true)?:[];$summary=[];foreach($prices as $brand=>$value)$summary[]=$brand.': '.money((float)$value);if($row['price_per_sqm'])$summary[]=money((float)$row['price_per_sqm']).'/м²';if($row['price_per_unit'])$summary[]=money((float)$row['price_per_unit']).'/комплект';$categoryNames=['single'=>'Одностворчатые','double'=>'Двухстворчатые','blind'=>'Глухие','balcony'=>'Балконные'];echo '<tr><td>'.h($categoryNames[$row['category']]??$row['category']).'</td><td>'.h($row['name']).'<small>'.h($row['id']).'</small></td><td>'.h($row['grade']).'</td><td>'.h(implode(' · ',$summary)).'</td><td><a href="/admin/catalog?edit='.rawurlencode((string)$row['id']).'">Изменить</a></td></tr>'; }
  echo '</table></div>';
  }elseif($path==='/admin/portfolio'){
   $notice = !empty($_GET['saved']) ? 'Изменения портфолио сохранены.' : '';
   if($_SERVER['REQUEST_METHOD']==='POST' && verify_csrf()){
    $action=(string)($_POST['action']??'');
    if($action==='save_portfolio'){
     try{
      $id=(int)($_POST['item_id']??0);
      $title=trim(strip_tags((string)($_POST['title']??'')));
      $location=trim(strip_tags((string)($_POST['location']??'')));
      $category=trim(strip_tags((string)($_POST['category']??'')));
      $description=trim(strip_tags((string)($_POST['description']??'')));
      $image=trim((string)($_POST['image_url']??''));
      $imageAlt=trim(strip_tags((string)($_POST['image_alt']??'')));
      $consentStatus=(string)($_POST['consent_status']??'not_provided');
      $consentReference=trim((string)($_POST['consent_reference']??''));
      $consentDateInput=trim((string)($_POST['consent_recorded_at']??''));
      $nextStatus=(string)($_POST['editorial_status']??'draft');
      $sort=max(-10000,min(10000,(int)($_POST['sort_order']??0)));
      $scheme=strtolower((string)parse_url($image,PHP_URL_SCHEME));
      if($title===''||text_length($title)>190)throw new InvalidArgumentException('Укажите название не длиннее 190 символов.');
      if(text_length($location)>120||text_length($category)>80||text_length($description)>5000||text_length($imageAlt)>250)throw new InvalidArgumentException('Проверьте длину текстовых полей.');
      if(strlen($image)>500||!filter_var($image,FILTER_VALIDATE_URL)||!in_array($scheme,['https','http'],true))throw new InvalidArgumentException('Укажите корректный HTTP(S)-адрес фотографии.');
      if(!in_array($consentStatus,['not_provided','granted','withdrawn'],true))throw new InvalidArgumentException('Некорректный статус согласия.');
      if(!in_array($nextStatus,['draft','in_review','approved','published','rejected'],true))throw new InvalidArgumentException('Некорректный редакционный статус.');
      $currentStatus='';
      if($id>0){$cur=$pdo->prepare('SELECT e.editorial_status FROM portfolio_items p LEFT JOIN portfolio_item_editorial e ON e.item_id=p.id WHERE p.id=?');$cur->execute([$id]);$currentStatus=(string)($cur->fetchColumn()?:'draft');}
      if(!stage_b_transition_allowed($currentStatus,$nextStatus))throw new InvalidArgumentException('Недопустимый переход статуса. Используйте последовательность: черновик → проверка → одобрение → публикация.');
      $consentDate=null;
      if($consentDateInput!==''){$dt=DateTimeImmutable::createFromFormat('Y-m-d\\TH:i',$consentDateInput,new DateTimeZone('Europe/Moscow'));if(!$dt||$dt->format('Y-m-d\\TH:i')!==$consentDateInput)throw new InvalidArgumentException('Укажите корректную дату фиксации согласия.');$consentDate=$dt->format('Y-m-d H:i:s');}
      if($consentStatus==='granted'&&($consentReference===''||$consentDate===null))throw new InvalidArgumentException('Для статуса «Согласие подтверждено» обязательны реквизиты подтверждения и дата.');
      if($consentStatus==='withdrawn'&&$nextStatus==='published')throw new InvalidArgumentException('Нельзя публиковать проект после отзыва согласия.');
      if(in_array($currentStatus,['approved','published'],true)&&$nextStatus===$currentStatus)throw new InvalidArgumentException('Чтобы изменить одобренный или опубликованный проект, сначала отправьте его на повторную проверку.');
      if($nextStatus==='published'&&($currentStatus!=='approved'||$consentStatus!=='granted'))throw new InvalidArgumentException('Публикация возможна только после одобрения и подтверждения согласия.');
      if($nextStatus==='published'&&$description==='')throw new InvalidArgumentException('Перед публикацией заполните описание проекта.');
      if($nextStatus==='published'&&$imageAlt==='')throw new InvalidArgumentException('Перед публикацией заполните ALT изображения.');
      $pdo->beginTransaction();
      if($id>0){$st=$pdo->prepare('UPDATE portfolio_items SET title=?,location=?,category=?,description=?,image_url=?,is_published=?,sort_order=? WHERE id=?');$st->execute([$title,$location,$category,$description,$image,$nextStatus==='published'?1:0,$sort,$id]);}
      else{$st=$pdo->prepare('INSERT INTO portfolio_items (title,location,category,description,image_url,is_published,sort_order) VALUES (?,?,?,?,?,?,?)');$st->execute([$title,$location,$category,$description,$image,0,$sort]);$id=(int)$pdo->lastInsertId();}
      $meta=$pdo->prepare('INSERT INTO portfolio_item_editorial (item_id,image_alt,consent_status,consent_reference,consent_recorded_at,editorial_status,reviewed_at,published_at) VALUES (?,?,?,?,?,?,?,?) AS new ON DUPLICATE KEY UPDATE image_alt=new.image_alt,consent_status=new.consent_status,consent_reference=new.consent_reference,consent_recorded_at=new.consent_recorded_at,editorial_status=new.editorial_status,reviewed_at=new.reviewed_at,published_at=new.published_at');
      $meta->execute([$id,$imageAlt?:null,$consentStatus,$consentReference?:null,$consentDate,$nextStatus,in_array($nextStatus,['approved','published'],true)?date('Y-m-d H:i:s'):null,$nextStatus==='published'?date('Y-m-d H:i:s'):null]);
      if($currentStatus!==$nextStatus)stage_b_workflow_event($pdo,'portfolio_item',(string)$id,$currentStatus!==''?$currentStatus:null,$nextStatus,'Изменение статуса портфолио');
      $pdo->commit();header('Location: /admin/portfolio?saved=1');exit;
     }catch(InvalidArgumentException $e){if($pdo->inTransaction())$pdo->rollBack();$notice=$e->getMessage();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Portfolio save failed: '.$e->getMessage());$notice='Не удалось сохранить проект. Проверьте установку миграции Stage B.';}
    }
   }
   $edit=null;if(isset($_GET['edit'])){$st=$pdo->prepare('SELECT p.*,e.image_alt,e.consent_status,e.consent_reference,e.consent_recorded_at,e.editorial_status FROM portfolio_items p LEFT JOIN portfolio_item_editorial e ON e.item_id=p.id WHERE p.id=?');$st->execute([(int)$_GET['edit']]);$edit=$st->fetch()?:null;}
   echo '<h2>Портфолио</h2><p>Публикуйте только реальные проекты и фотографии с документально подтверждённым согласием. Снятие публикации не удаляет запись.</p>';
   if($notice!=='')echo '<p class="content-note">'.h($notice).'</p>';
   $v=$edit?:['id'=>0,'title'=>'','location'=>'','category'=>'','description'=>'','image_url'=>'','sort_order'=>0,'image_alt'=>'','consent_status'=>'not_provided','consent_reference'=>'','consent_recorded_at'=>'','editorial_status'=>'draft'];
   $consentDateValue='';if(!empty($v['consent_recorded_at'])){try{$consentDateValue=(new DateTimeImmutable((string)$v['consent_recorded_at']))->format('Y-m-d\\TH:i');}catch(Throwable){}}
   echo '<form method="post" class="admin-card"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="action" value="save_portfolio"><input type="hidden" name="item_id" value="'.h($v['id']).'"><div class="form-grid">';
   echo '<label>Название проекта<input name="title" maxlength="190" required value="'.h($v['title']).'"></label><label>Город / район (только подтверждённый)<input name="location" maxlength="120" value="'.h($v['location']).'"></label><label>Категория (только подтверждённая)<input name="category" maxlength="80" value="'.h($v['category']).'"></label><label>Порядок сортировки<input type="number" name="sort_order" value="'.h($v['sort_order']).'"></label><label class="full-field">URL фотографии<input type="url" name="image_url" maxlength="500" required value="'.h($v['image_url']).'"></label><label class="full-field">ALT изображения<input name="image_alt" maxlength="250" value="'.h($v['image_alt']??'').'"></label><label class="full-field">Описание проекта<textarea name="description" maxlength="5000" rows="4">'.h($v['description']).'</textarea></label>';
   echo '<label>Статус согласия<select name="consent_status">';foreach(['not_provided'=>'Не предоставлено','granted'=>'Подтверждено','withdrawn'=>'Отозвано'] as $k=>$label)echo '<option value="'.h($k).'"'.(($v['consent_status']??'not_provided')===$k?' selected':'').'>'.h($label).'</option>';echo '</select></label><label>Дата фиксации согласия<input type="datetime-local" name="consent_recorded_at" value="'.h($consentDateValue).'"></label><label class="full-field">Реквизиты / ссылка на подтверждение согласия<input name="consent_reference" maxlength="500" value="'.h($v['consent_reference']??'').'"></label>';
   echo '<label>Редакционный статус<select name="editorial_status">';foreach(['draft'=>'Черновик','in_review'=>'На проверке','approved'=>'Одобрено','published'=>'Опубликовано','rejected'=>'Отклонено'] as $k=>$label)echo '<option value="'.h($k).'"'.(($v['editorial_status']??'draft')===$k?' selected':'').'>'.h($label).'</option>';echo '</select><small>Переходы проверяются сервером. Новую запись сначала сохраните как черновик.</small></label></div><p><button class="button button-gold">Сохранить проект</button> <a href="/admin/portfolio">Новый проект</a></p></form>';
   $rows=$pdo->query('SELECT p.id,p.title,p.location,p.is_published,e.editorial_status,e.consent_status FROM portfolio_items p LEFT JOIN portfolio_item_editorial e ON e.item_id=p.id ORDER BY p.sort_order,p.created_at DESC')->fetchAll();
   echo '<div class="admin-table-wrap"><table><tr><th>Проект</th><th>Редакционный статус</th><th>Согласие</th><th>Публично</th><th>Действия</th></tr>';
   foreach($rows as $r){echo '<tr><td>'.h($r['title']).'<small>'.h($r['location']).'</small></td><td>'.h($r['editorial_status']??'нет карточки проверки').'</td><td>'.h($r['consent_status']??'не предоставлено').'</td><td>'.((int)$r['is_published']===1?'Да':'Нет').'</td><td><a href="/admin/portfolio?edit='.(int)$r['id'].'">Изменить / снять публикацию</a></td></tr>';}
   echo '</table></div>';
  }elseif($path==='/admin/reviews'){
   $notice='';
   if($_SERVER['REQUEST_METHOD']==='POST'&&verify_csrf()){
    $id=(int)($_POST['review_id']??0);$action=(string)($_POST['action']??'');
    if($id>0&&in_array($action,['approve','reject','record_consent','withdraw_consent'],true)){
     try{
      $currentReviewSt=$pdo->prepare('SELECT status FROM customer_reviews WHERE id=?');$currentReviewSt->execute([$id]);$currentReviewStatus=(string)($currentReviewSt->fetchColumn()?:'');
      if($currentReviewStatus==='')throw new InvalidArgumentException('Отзыв не найден.');
      if($action==='record_consent'){
       $reference=trim((string)($_POST['consent_reference']??''));$dateInput=trim((string)($_POST['consent_at']??''));
       $dt=DateTimeImmutable::createFromFormat('Y-m-d\\TH:i',$dateInput,new DateTimeZone('Europe/Moscow'));
       if($reference===''||strlen($reference)>500||!$dt||$dt->format('Y-m-d\\TH:i')!==$dateInput)throw new InvalidArgumentException('Для фиксации согласия нужны реквизиты подтверждения и корректная дата.');
       $st=$pdo->prepare("INSERT INTO customer_review_publication_consents (review_id,consent_status,consent_version,consent_at,evidence_reference,consent_source) VALUES (?,'granted','review-publication-offline-v1',? ,?,'admin_recorded') AS new ON DUPLICATE KEY UPDATE consent_status=new.consent_status,consent_version=new.consent_version,consent_at=new.consent_at,evidence_reference=new.evidence_reference,consent_source=new.consent_source");$st->execute([$id,$dt->format('Y-m-d H:i:s'),$reference]);
      }elseif($action==='withdraw_consent'){
       $st=$pdo->prepare("UPDATE customer_review_publication_consents SET consent_status='withdrawn' WHERE review_id=?");$st->execute([$id]);
       stage_b_workflow_event($pdo,'customer_review',(string)$id,'consent_granted','consent_withdrawn','Отозвано согласие на публикацию');
      }elseif($action==='approve'){
       $check=$pdo->prepare("SELECT consent_status FROM customer_review_publication_consents WHERE review_id=?");$check->execute([$id]);
       if($check->fetchColumn()!=='granted')throw new InvalidArgumentException('Нельзя одобрить публикацию: подтверждённого согласия на публикацию текста нет.');
       $st=$pdo->prepare("UPDATE customer_reviews SET status='approved',moderated_at=NOW() WHERE id=?");$st->execute([$id]);
       stage_b_workflow_event($pdo,'customer_review',(string)$id,$currentReviewStatus,'approved','Модерация отзыва');
      }else{$st=$pdo->prepare("UPDATE customer_reviews SET status='rejected',moderated_at=NOW() WHERE id=?");$st->execute([$id]);stage_b_workflow_event($pdo,'customer_review',(string)$id,$currentReviewStatus,'rejected','Модерация отзыва');}
      $notice='Изменения сохранены.';
     }catch(InvalidArgumentException $e){$notice=$e->getMessage();}catch(Throwable $e){error_log('Review moderation failed: '.$e->getMessage());$notice='Не удалось сохранить изменение. Проверьте миграцию Stage B.';}
    }
   }
   echo '<h2>Отзывы клиентов</h2><p>Модерация и согласие на публикацию хранятся отдельно. Публичный вывод требует одновременно статуса «одобрен» и действующего согласия.</p>';
   if($notice!=='')echo '<p class="content-note">'.h($notice).'</p>';
   $rows=$pdo->query("SELECT r.*,c.consent_status,c.consent_version,c.consent_at,c.evidence_reference FROM customer_reviews r LEFT JOIN customer_review_publication_consents c ON c.review_id=r.id ORDER BY FIELD(r.status,'pending','approved','rejected'),r.created_at DESC LIMIT 300")->fetchAll();
   echo '<div class="admin-table-wrap"><table><tr><th>Дата</th><th>Клиент</th><th>Оценка</th><th>Отзыв</th><th>Модерация</th><th>Согласие на публикацию</th></tr>';
   foreach($rows as $r){$status=['pending'=>'На проверке','approved'=>'Одобрен','rejected'=>'Отклонён'][$r['status']]??$r['status'];$consent=['granted'=>'Подтверждено','withdrawn'=>'Отозвано'][($r['consent_status']??'')]??'Нет подтверждения';echo '<tr><td>'.h($r['created_at']).'</td><td>'.h($r['customer_name']).'<small>'.h($r['city']).'</small></td><td>'.(int)$r['rating'].'/5</td><td>'.h($r['review_text']).'</td><td>'.h($status).'<form method="post"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="review_id" value="'.(int)$r['id'].'"><button name="action" value="approve">Одобрить</button> <button name="action" value="reject">Отклонить</button></form></td><td>'.h($consent);if(($r['consent_status']??'')!=='granted'){echo '<form method="post"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="review_id" value="'.(int)$r['id'].'"><input type="hidden" name="action" value="record_consent"><input name="consent_reference" maxlength="500" placeholder="Реквизиты доказательства" required><input type="datetime-local" name="consent_at" required><button>Зафиксировать согласие</button></form>';}else{echo '<small>'.h($r['consent_at']??'').'</small><form method="post"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="review_id" value="'.(int)$r['id'].'"><button name="action" value="withdraw_consent">Отозвать согласие</button></form>';}echo '</td></tr>';}
   echo '</table></div>';
 }elseif($path==='/admin/experts'){
  $notice='';
  if($_SERVER['REQUEST_METHOD']==='POST'&&verify_csrf()&&($_POST['action']??'')==='save_expert'){
   try{
    $id=max(0,(int)($_POST['expert_id']??0));$name=trim(strip_tags((string)($_POST['display_name']??'')));$role=trim(strip_tags((string)($_POST['role_title']??'')));$bio=trim(strip_tags((string)($_POST['biography']??'')));$credentials=trim(strip_tags((string)($_POST['credentials']??'')));$evidence=trim((string)($_POST['evidence_url']??''));$active=($_POST['is_active']??'')==='1'?1:0;
    if($name===''||text_length($name)>160||text_length($role)>160||text_length($bio)>5000||text_length($credentials)>5000)throw new InvalidArgumentException('Проверьте обязательное имя и длину полей.');
    if($evidence!==''&&!stage_b_http_url($evidence))throw new InvalidArgumentException('Ссылка на подтверждение квалификации должна быть HTTP(S).');
    if($id>0){$st=$pdo->prepare('UPDATE content_experts SET display_name=?,role_title=?,biography=?,credentials=?,evidence_url=?,is_active=? WHERE id=?');$st->execute([$name,$role?:null,$bio?:null,$credentials?:null,$evidence?:null,$active,$id]);}
    else{$st=$pdo->prepare('INSERT INTO content_experts (display_name,role_title,biography,credentials,evidence_url,is_active) VALUES (?,?,?,?,?,?)');$st->execute([$name,$role?:null,$bio?:null,$credentials?:null,$evidence?:null,$active]);}
    header('Location: /admin/experts?saved=1');exit;
   }catch(InvalidArgumentException $e){$notice=$e->getMessage();}catch(Throwable $e){error_log('Expert save failed: '.$e->getMessage());$notice='Не удалось сохранить карточку. Проверьте миграцию Stage B.';}
  }
  $editExpert=null;if(isset($_GET['edit'])){$st=$pdo->prepare('SELECT * FROM content_experts WHERE id=?');$st->execute([(int)$_GET['edit']]);$editExpert=$st->fetch()?:null;}
  $v=$editExpert?:['id'=>0,'display_name'=>'','role_title'=>'','biography'=>'','credentials'=>'','evidence_url'=>'','is_active'=>1];
  echo '<h2>Авторы и эксперты</h2><p>Добавляйте только реальных авторов и специалистов. Не указывайте неподтверждённое образование, стаж, сертификаты или квалификацию. Деактивация скрывает карточку из новых списков, но сохраняет историю.</p>';
  if(!empty($_GET['saved']))$notice='Карточка сохранена.';if($notice!=='')echo '<p class="content-note">'.h($notice).'</p>';
  echo '<form method="post" class="admin-card"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="action" value="save_expert"><input type="hidden" name="expert_id" value="'.(int)$v['id'].'"><div class="form-grid"><label>ФИО / имя автора<input name="display_name" maxlength="160" required value="'.h($v['display_name']).'"></label><label>Должность / роль<input name="role_title" maxlength="160" value="'.h($v['role_title']??'').'"></label><label class="full-field">Краткая биография<textarea name="biography" maxlength="5000" rows="3">'.h($v['biography']??'').'</textarea></label><label class="full-field">Подтверждённые квалификации / документы<textarea name="credentials" maxlength="5000" rows="3">'.h($v['credentials']??'').'</textarea></label><label class="full-field">Ссылка на подтверждение (HTTP(S))<input type="url" name="evidence_url" maxlength="500" value="'.h($v['evidence_url']??'').'"></label><label><input type="checkbox" name="is_active" value="1"'.((int)$v['is_active']===1?' checked':'').'> Активен</label></div><p><button class="button button-gold">Сохранить карточку</button> <a href="/admin/experts">Новая карточка</a></p></form>';
  $experts=$pdo->query('SELECT id,display_name,role_title,is_active,evidence_url FROM content_experts ORDER BY display_name')->fetchAll();
  echo '<div class="admin-table-wrap"><table><tr><th>Имя</th><th>Роль</th><th>Статус</th><th>Подтверждение</th><th></th></tr>';foreach($experts as $x)echo '<tr><td>'.h($x['display_name']).'</td><td>'.h($x['role_title']??'').'</td><td>'.((int)$x['is_active']===1?'Активен':'Неактивен').'</td><td>'.(!empty($x['evidence_url'])?'<a href="'.h($x['evidence_url']).'" target="_blank" rel="noopener">Открыть</a>':'Не указано').'</td><td><a href="/admin/experts?edit='.(int)$x['id'].'">Изменить</a></td></tr>';echo '</table></div>';
 }elseif($path==='/admin/leads' || preg_match('~^/admin/leads/\d+$~',$path)){
  $leadStatusNames=['new'=>'Новая','in_progress'=>'В работе','waiting'=>'Ожидает клиента','completed'=>'Завершена','lost'=>'Потеряна','contacted'=>'Связались (старый статус)','closed'=>'Закрыта (старый статус)'];
  $leadDetailId=0;if(preg_match('~^/admin/leads/(\d+)$~',$path,$leadMatch))$leadDetailId=(int)$leadMatch[1];
  if(($_GET['export']??'')==='csv'){
   $all=$pdo->query('SELECT id,name,phone,city,status,created_at FROM leads ORDER BY created_at DESC')->fetchAll();
   $csv=[];foreach($all as $r)$csv[]=[(string)$r['id'],(string)$r['name'],(string)$r['phone'],(string)$r['city'],(string)$r['status'],(string)$r['created_at']];
   csv_response('leads-'.date('Ymd-His').'.csv',['ID','Имя','Телефон','Город','Статус','Дата'],$csv);
  }
  if($_SERVER['REQUEST_METHOD']==='POST'&&verify_csrf()&&isset($_POST['lead_id'])){
   $id=(int)$_POST['lead_id'];$action=(string)($_POST['action']??'save_lead');
   $find=$pdo->prepare('SELECT id,status FROM leads WHERE id=? LIMIT 1');$find->execute([$id]);$currentLead=$find->fetch();
   if($currentLead){
    if($action==='add_note'){
     $note=text_substr(trim(strip_tags((string)($_POST['note']??''))),0,3000);
     if($note!==''){$st=$pdo->prepare('INSERT INTO lead_notes (lead_id,note) VALUES (?,?)');$st->execute([$id,$note]);}
    }elseif($action==='save_lead'){
     $newStatus=(string)($_POST['status']??$currentLead['status']);
     if(isset($leadStatusNames[$newStatus])&&$newStatus!==$currentLead['status']){
      $st=$pdo->prepare('UPDATE leads SET status=? WHERE id=?');$st->execute([$newStatus,$id]);
      $hist=$pdo->prepare('INSERT INTO lead_status_history (lead_id,old_status,new_status) VALUES (?,?,?)');$hist->execute([$id,$currentLead['status'],$newStatus]);
     }
     $note=text_substr(trim(strip_tags((string)($_POST['note']??''))),0,3000);
     if($note!==''){$st=$pdo->prepare('INSERT INTO lead_notes (lead_id,note) VALUES (?,?)');$st->execute([$id,$note]);}
    }
   }
   header('Location: /admin/leads/'.$id);exit;
  }
  if($leadDetailId>0){
   $st=$pdo->prepare('SELECT * FROM leads WHERE id=? LIMIT 1');$st->execute([$leadDetailId]);$lead=$st->fetch();
   if(!$lead){http_response_code(404);echo '<h2>Заявка не найдена</h2><p><a href="/admin/leads">Вернуться к заявкам</a></p>';}
   else{
    $spec=json_decode((string)$lead['specification'],true)?:[];$estimate=json_decode((string)$lead['estimate'],true)?:[];
    $constructionLabels=['single'=>'Одностворчатое окно','double'=>'Двухстворчатое окно','blind'=>'Глухое окно','balcony'=>'Балконный блок'];
    $glassLabels=['single'=>'Однокамерный','double'=>'Двухкамерный'];
    $sashLabels=['one'=>'1 створка','two'=>'2 створки','three'=>'3 створки'];
    $openingLabels=['fixed'=>'Глухая','turn-left'=>'Поворотная влево','turn-right'=>'Поворотная вправо','tilt-left'=>'Откидная влево','tilt-right'=>'Поворотно-откидная вправо','tilt-turn-left'=>'Поворотно-откидная влево','tilt-turn-right'=>'Поворотно-откидная вправо'];
    $colorLabels=['white'=>'Белый','anthracite'=>'Антрацит','brown'=>'Коричневый','wood'=>'Под дерево'];
    $finishLabels=['none'=>'Без ламинации','one-side'=>'Ламинация с одной стороны','two-sides'=>'Ламинация с двух сторон'];
    $specRows=[
      'Тип конструкции'=>$constructionLabels[(string)($spec['construction']??'')]??'Не указан',
      'Профиль'=>$estimate['productName']??($spec['productId']??'Не указан'),
      'Класс'=>$estimate['grade']??($spec['grade']??'Не указан'),
      'Размер'=>((int)($spec['width']??0)).' × '.((int)($spec['height']??0)).' мм',
      'Количество'=>((int)($spec['quantity']??1)).' шт.',
      'Фурнитура'=>($spec['hardware']??'')!==''?(string)$spec['hardware']:'Не применяется',
      'Стеклопакет'=>$glassLabels[(string)($spec['glass']??'single')]??'Не указан',
      'Количество створок'=>$sashLabels[(string)($spec['sashCount']??'two')]??'Не указано',
      'Открывание'=>$openingLabels[(string)($spec['openingStyle']??'')]??'Не указано',
      'Цвет рамы'=>$colorLabels[(string)($spec['frameColor']??'white')]??'Не указан',
      'Отделка профиля'=>$finishLabels[(string)($spec['profileFinishCategory']??'none')]??'Не указана',
      'Код отделки'=>trim((string)($spec['profileFinishId']??''))?:'Не указан',
      'Цвет подоконника'=>$colorLabels[(string)($spec['sillColor']??'white')]??'Не указан',
    ];
    if (($spec['construction']??'')==='balcony') $specRows['Размер дверной части']=((int)($spec['doorWidth']??0)).' × '.((int)($spec['doorHeight']??0)).' мм';
    if (!empty($spec['addOns']) && is_array($spec['addOns'])) $specRows['Дополнительные опции']=implode(', ',array_map('strval',$spec['addOns']));
    echo '<p><a class="text-link" href="/admin/leads">← Все заявки</a></p><h2>Заявка №'.(int)$lead['id'].'</h2><div class="admin-card"><div class="form-grid"><p><strong>Клиент:</strong><br>'.h($lead['name']).'</p><p><strong>Телефон:</strong><br><a href="tel:'.h(preg_replace('/[^0-9+]/','',(string)$lead['phone'])).'">'.h($lead['phone']).'</a></p><p><strong>Город:</strong><br>'.h($lead['city']).'</p><p><strong>Создана:</strong><br>'.h($lead['created_at']).'</p><p><strong>Предварительная сумма:</strong><br>'.h(money((float)($estimate['retailTotal']??0))).'</p></div><p><strong>Комментарий клиента:</strong><br>'.nl2br(h($lead['comment']??'')).'</p><h3>Выбранная комплектация</h3><div class="form-grid">';
    foreach($specRows as $label=>$value) echo '<p><strong>'.h($label).':</strong><br>'.h((string)$value).'</p>';
    echo '</div><form method="post" class="form-grid"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><input type="hidden" name="lead_id" value="'.(int)$lead['id'].'"><input type="hidden" name="action" value="save_lead"><label>Статус<select name="status">';foreach($leadStatusNames as $key=>$label)echo '<option value="'.h($key).'"'.($lead['status']===$key?' selected':'').'>'.h($label).'</option>';echo '</select></label><label class="full-field">Внутренняя заметка (не видна клиенту)<textarea name="note" maxlength="3000" rows="3"></textarea></label><div><button class="button button-gold">Сохранить изменения</button></div></form></div>';
    $notes=$pdo->prepare('SELECT note,created_at FROM lead_notes WHERE lead_id=? ORDER BY created_at DESC');$notes->execute([$leadDetailId]);$noteRows=$notes->fetchAll();
    echo '<h3>Заметки менеджера</h3>';if(!$noteRows)echo '<p>Заметок пока нет.</p>';foreach($noteRows as $n)echo '<article class="admin-card"><small>'.h($n['created_at']).'</small><p>'.nl2br(h($n['note'])).'</p></article>';
    $history=$pdo->prepare('SELECT old_status,new_status,changed_at FROM lead_status_history WHERE lead_id=? ORDER BY changed_at DESC');$history->execute([$leadDetailId]);$historyRows=$history->fetchAll();
    echo '<h3>История статусов</h3>';if(!$historyRows)echo '<p>Изменений статуса пока нет.</p>';foreach($historyRows as $hrow)echo '<p>'.h($hrow['changed_at']).' · '.h($leadStatusNames[$hrow['old_status']]??$hrow['old_status']).' → '.h($leadStatusNames[$hrow['new_status']]??$hrow['new_status']).'</p>';
   }
  }else{
   $filter=(string)($_GET['status']??'');$allowedFilters=array_keys($leadStatusNames);$filterSql='';$params=[];
   if(in_array($filter,$allowedFilters,true)){$filterSql=' WHERE status=?';$params[]=$filter;}
   $st=$pdo->prepare('SELECT * FROM leads'.$filterSql.' ORDER BY created_at DESC LIMIT 300');$st->execute($params);$rows=$st->fetchAll();
   echo '<h2>Заявки клиентов</h2><p><a class="button button-outline-dark" href="/admin/leads?export=csv">Экспорт в CSV</a></p><p class="admin-lead-filters"><a href="/admin/leads">Все</a>';foreach($leadStatusNames as $key=>$label)echo ' · <a href="/admin/leads?status='.h($key).'">'.h($label).'</a>';echo '</p>';
   echo '<div class="admin-table-wrap"><table><tr><th>Дата</th><th>Клиент</th><th>Город</th><th>Телефон</th><th>Расчёт</th><th>Статус</th><th></th></tr>';
   foreach($rows as $r){$e=json_decode((string)$r['estimate'],true)?:[];echo '<tr><td>'.h($r['created_at']).'</td><td>'.h($r['name']).'</td><td>'.h($r['city']).'</td><td>'.h($r['phone']).'</td><td>'.h(money((float)($e['retailTotal']??0))).'</td><td>'.h($leadStatusNames[$r['status']]??$r['status']).'</td><td><a href="/admin/leads/'.(int)$r['id'].'">Открыть</a></td></tr>';}
   echo '</table></div>';
  }

 }else{
  $count=static function(string $sql) use ($pdo): int { try { return (int)$pdo->query($sql)->fetchColumn(); } catch (Throwable) { return 0; } };
  $stats=[
   'Заявок сегодня'=>$count('SELECT COUNT(*) FROM leads WHERE created_at>=CURDATE()'),
   'Заказов сегодня'=>$count('SELECT COUNT(*) FROM shop_orders WHERE created_at>=CURDATE()'),
   'Всего заявок'=>$count('SELECT COUNT(*) FROM leads'),
   'Всего заказов'=>$count('SELECT COUNT(*) FROM shop_orders'),
   'Позиций в каталоге'=>$count('SELECT COUNT(*) FROM price_items'),
  ];
  echo '<h2>Обзор</h2><div class="admin-stats">';foreach($stats as $label=>$value)echo '<div class="admin-stat"><strong>'.h((string)$value).'</strong><span>'.h($label).'</span></div>';echo '</div><p class="admin-nav"><a href="/admin/leads">Заявки</a> · <a href="/admin/orders">Заказы</a> · <a href="/admin/prices">Цены</a> · <a href="/admin/catalog">Каталог</a></p>';
 }
 }catch(Throwable $e){echo '<p class="content-note">База данных пока не подключена. Создайте базу, импортируйте schema.sql и seed-prices.sql, затем заполните config.php.</p>';error_log((string)$e);}
}
echo '</div></section>';require __DIR__.'/../includes/footer.php';
