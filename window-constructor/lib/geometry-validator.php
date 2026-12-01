<?php
declare(strict_types=1);

function wc_cad_loop_area(array $loop): float {
  $area=0.0; $n=count($loop);
  for($i=0;$i<$n;$i++){ $a=$loop[$i];$b=$loop[($i+1)%$n];$area+=(float)$a['x']*(float)$b['y']-(float)$b['x']*(float)$a['y']; }
  return $area/2;
}
function wc_cad_point_inside(array $p,array $loop): bool {
  $inside=false;$n=count($loop);
  for($i=0,$j=$n-1;$i<$n;$j=$i++){
    $a=$loop[$i];$b=$loop[$j];
    if(((float)$a['y']>(float)$p['y'])!==((float)$b['y']>(float)$p['y']) &&
      (float)$p['x']<((float)$b['x']-(float)$a['x'])*((float)$p['y']-(float)$a['y'])/((float)$b['y']-(float)$a['y'])+(float)$a['x']) $inside=!$inside;
  }
  return $inside;
}
function wc_cad_point_segment_distance(array $p,array $a,array $b): float {
  $dx=(float)$b['x']-(float)$a['x'];$dy=(float)$b['y']-(float)$a['y'];$den=$dx*$dx+$dy*$dy;
  $t=$den>0?max(0.0,min(1.0,(((float)$p['x']-(float)$a['x'])*$dx+((float)$p['y']-(float)$a['y'])*$dy)/$den)):0.0;
  return hypot((float)$p['x']-((float)$a['x']+$t*$dx),(float)$p['y']-((float)$a['y']+$t*$dy));
}
function wc_cad_min_boundary_distance(array $a,array $b): float {
  $best=INF;
  foreach($a as $p) for($i=0;$i<count($b);$i++) $best=min($best,wc_cad_point_segment_distance($p,$b[$i],$b[($i+1)%count($b)]));
  foreach($b as $p) for($i=0;$i<count($a);$i++) $best=min($best,wc_cad_point_segment_distance($p,$a[$i],$a[($i+1)%count($a)]));
  return $best;
}
function wc_cad_section_errors(mixed $section): array {
  $errors=[];
  if(!is_array($section)||($section['schema']??'')!=='oknavse.cad-profile-section'||($section['version']??null)!==1||($section['unit']??'')!=='mm') return ['Неверная схема CAD-сечения.'];
  if(!in_array($section['kind']??'', ['frame','sash'],true)||!is_string($section['profileId']??null)||($section['profileId']??'')===''||!is_int($section['revision']??null)||$section['revision']<1||!is_string($section['source']??null)||$section['source']==='')$errors[]='Метаданные CAD-профиля некорректны.';
  $cs=$section['coordinateSystem']??[];
  if(!is_array($cs)||!is_string($cs['origin']??null)||!is_string($cs['xAxis']??null)||!is_string($cs['yAxis']??null)||!is_numeric($cs['depth']??null)||!is_numeric($cs['faceWidth']??null)||!is_finite((float)($cs['depth']??NAN))||!is_finite((float)($cs['faceWidth']??NAN))||(float)($cs['depth']??0)<=0||(float)($cs['faceWidth']??0)<=0)$errors[]='Локальная система координат CAD-сечения некорректна.';
  $outer=$section['body']['outer']??null;$voids=$section['body']['voids']??[];
  $checkLoop=static function(mixed $loop,string $label) use (&$errors): bool {
    if(!is_array($loop)||count($loop)<3||count($loop)>256){$errors[]="{$label}: требуется 3–256 вершин.";return false;}
    foreach($loop as $p) if(!is_array($p)||!isset($p['x'],$p['y'])||!is_numeric($p['x'])||!is_numeric($p['y'])||!is_finite((float)$p['x'])||!is_finite((float)$p['y'])){$errors[]="{$label}: координаты должны быть конечными числами.";return false;}
    $n=count($loop);
    for($i=0;$i<$n;$i++){
      $a=$loop[$i];$b=$loop[($i+1)%$n];
      if(hypot((float)$a['x']-(float)$b['x'],(float)$a['y']-(float)$b['y'])<0.001)$errors[]="{$label}: обнаружено ребро нулевой длины.";
      for($j=$i+1;$j<$n;$j++){
        if($j===$i||$j===($i+1)%$n||$i===($j+1)%$n)continue;
        $c=$loop[$j];$d=$loop[($j+1)%$n];
        $o1=((float)$b['x']-(float)$a['x'])*((float)$c['y']-(float)$a['y'])-((float)$b['y']-(float)$a['y'])*((float)$c['x']-(float)$a['x']);
        $o2=((float)$b['x']-(float)$a['x'])*((float)$d['y']-(float)$a['y'])-((float)$b['y']-(float)$a['y'])*((float)$d['x']-(float)$a['x']);
        $o3=((float)$d['x']-(float)$c['x'])*((float)$a['y']-(float)$c['y'])-((float)$d['y']-(float)$c['y'])*((float)$a['x']-(float)$c['x']);
        $o4=((float)$d['x']-(float)$c['x'])*((float)$b['y']-(float)$c['y'])-((float)$d['y']-(float)$c['y'])*((float)$b['x']-(float)$c['x']);
        if((($o1>1e-7&&$o2< -1e-7)||($o1< -1e-7&&$o2>1e-7))&&(($o3>1e-7&&$o4< -1e-7)||($o3< -1e-7&&$o4>1e-7)))$errors[]="{$label}: контур самопересекается.";
      }
    }
    if(abs(wc_cad_loop_area($loop))<0.01)$errors[]="{$label}: площадь контура слишком мала.";
    return true;
  };
  if(!$checkLoop($outer,'Наружный контур профиля'))return array_values(array_unique($errors));
  if(is_array($cs)&&is_array($outer)){
    $xs=array_map(static fn($p)=>(float)$p['x'],$outer);$ys=array_map(static fn($p)=>(float)$p['y'],$outer);
    if(abs(min($xs))>0.001||abs(min($ys))>0.001||abs(max($xs)-(float)($cs['depth']??NAN))>0.001||abs(max($ys)-(float)($cs['faceWidth']??NAN))>0.001)$errors[]='Габариты наружного контура не совпадают с локальной системой координат.';
  }
  if(!is_array($voids)||count($voids)>32){$errors[]='Список камер профиля имеет неверный формат.';$voids=[];}
  $wall=(float)($section['constraints']['minimumWallThickness']??NAN);
  if(!is_finite($wall)||$wall<1.5||$wall>8)$errors[]='Недопустимая минимальная толщина стенки.';
  foreach($voids as $i=>$loop){
    if(!$checkLoop($loop,'Камера '.($i+1)))continue;
    foreach($loop as $point)if(!wc_cad_point_inside($point,$outer)){$errors[]='Камера '.($i+1).' выходит за тело профиля.';break;}
    if(wc_cad_min_boundary_distance($outer,$loop)+1e-6<$wall)$errors[]='Камера '.($i+1).': толщина стенки меньше '.$wall.' мм.';
    for($j=0;$j<$i;$j++)if(is_array($voids[$j])&&($loop[0]??null)&& (wc_cad_point_inside($loop[0],$voids[$j])||wc_cad_point_inside($voids[$j][0],$loop)||wc_cad_min_boundary_distance($loop,$voids[$j])<0.001))$errors[]='Камеры '.($i+1).' и '.($j+1).' пересекаются.';
  }
  $pocket=$section['glazingPocket']??null;
  if(!is_array($pocket)||!is_array($pocket['opening']??null)||count($pocket['opening'])!==4||!is_numeric($pocket['depth']??null)||!is_finite((float)$pocket['depth'])||(float)$pocket['depth']<=0||!is_numeric($pocket['glassThickness']??null)||!is_finite((float)$pocket['glassThickness'])||(float)$pocket['glassThickness']<=0||!is_numeric($pocket['width']??null)||(float)$pocket['width']<(float)($pocket['glassThickness']??0)+3||!is_numeric($pocket['glazingBite']??null)||(float)$pocket['glazingBite']<=0)$errors[]='Геометрия фальца или стеклопакета некорректна.';
  $pocketBounds=null;
  if(is_array($pocket)&&is_array($pocket['opening']??null)&&count($pocket['opening'])===4){
    $px=[];$py=[];foreach($pocket['opening'] as $point){if(!is_array($point)||!isset($point['x'],$point['y'])||!is_numeric($point['x'])||!is_numeric($point['y']))continue;$px[]=(float)$point['x'];$py[]=(float)$point['y'];}
    if(count($px)===4&&abs((max($px)-min($px))-(float)($pocket['width']??NAN))<0.001&&abs((max($py)-min($py))-(float)($pocket['depth']??NAN))<0.001)$pocketBounds=['minX'=>min($px),'maxX'=>max($px),'minY'=>min($py),'maxY'=>max($py)];
    else $errors[]='Размеры посадочного места не совпадают с контуром фальца.';
  }
  $components=$section['components']??[];
  if(!is_array($components)||count($components)<1)$errors[]='Компоненты сечения имеют неверный формат.';
  else { $componentIds=[]; foreach($components as $component){
    if(!is_array($component)||!is_string($component['id']??null)||($component['id']??'')===''||isset($componentIds[$component['id']??''])||!in_array($component['role']??'', ['reinforcement','glazing-bead','glazing-gasket','bead-gasket','glazing-unit'],true)||!is_array($component['contours']??null)||!is_string($component['material']??null)){$errors[]='Некорректная отдельная деталь CAD-сечения.';continue;} $componentIds[$component['id']]=true;
    foreach($component['contours'] as $contour){
      if(!$checkLoop($contour,'Деталь '.($component['id']??'')))continue;
      if(($component['role']??'')==='reinforcement'){
        $inside=false;foreach($voids as $chamber)if(is_array($chamber)&&count($chamber)>=3&&count(array_filter($contour,static fn($point)=>wc_cad_point_inside($point,$chamber)))===count($contour)){$inside=true;break;}
        if(!$inside)$errors[]='Армирование '.($component['id']??'').' не помещается в камере профиля.';
      } elseif($pocketBounds){
        foreach($contour as $point)if((float)$point['x']<$pocketBounds['minX']-2||(float)$point['x']>$pocketBounds['maxX']+6||(float)$point['y']<$pocketBounds['minY']-2||(float)$point['y']>$pocketBounds['maxY']+6){$errors[]='Деталь '.($component['id']??'').' не соответствует посадочному месту стеклопакета.';break;}
      }
    }
  }}
  return array_values(array_unique($errors));
}


/**
 * Structural validation for the v2 orthogonal divider graph and its derived
 * polygonal regions. This is a sketch/topology check, not a production approval.
 */
function wc_geometry_topology_errors(array $model): array {
  $errors = [];
  $frame = $model['frame'] ?? null;
  if (!is_array($frame)) return ['Отсутствует рама геометрической модели.'];
  $width = (float)($frame['width'] ?? 0);
  $height = (float)($frame['height'] ?? 0);
  if (!is_finite($width) || !is_finite($height) || $width <= 0 || $height <= 0 || $width > 20000 || $height > 20000) {
    return ['Некорректные габариты рамы.'];
  }
  $mullions = $model['mullions'] ?? [];
  if (!is_array($mullions)) return ['Список импостов имеет неверный формат.'];
  $tol = 0.001;
  $ids = [];
  $register = static function(mixed $id, string $kind) use (&$ids, &$errors): void {
    $id = is_scalar($id) ? (string)$id : '';
    if ($id === '' || isset($ids[$id])) $errors[] = "Идентификаторы объектов должны быть непустыми и уникальными ({$kind}).";
    $ids[$id] = true;
  };
  $register($frame['id'] ?? null, 'рама');
  if (isset($frame['cadSection'])) {
    $frameSectionErrors=wc_cad_section_errors($frame['cadSection']);
    $errors=array_merge($errors,array_map(static fn($message)=>'CAD-сечение рамы: '.$message,$frameSectionErrors));
    if (is_array($frame['cadSection']) && ($frame['cadSection']['kind'] ?? '')!=='frame') $errors[]='Для рамы требуется CAD-сечение типа frame.';
  }
  $validMullions = [];
  foreach ($mullions as $m) {
    if (!is_array($m)) { $errors[] = 'Импост имеет неверный формат.'; continue; }
    $register($m['id'] ?? null, 'импост');
    $orientation = $m['orientation'] ?? '';
    $position = (float)($m['position'] ?? NAN);
    $start = (float)($m['start'] ?? 0);
    $end = (float)($m['end'] ?? NAN);
    $axis = $orientation === 'vertical' ? $width : ($orientation === 'horizontal' ? $height : 0);
    $span = $orientation === 'vertical' ? $height : $width;
    if (!in_array($orientation, ['vertical','horizontal'], true) || !is_finite($position) || $position <= 0 || $position >= $axis ||
        !is_finite($start) || !is_finite($end) || $start < 0 || $end > $span || $end <= $start) {
      $errors[] = 'Импост содержит недопустимые координаты или длину.';
      continue;
    }
    $validMullions[] = ['id'=>(string)($m['id'] ?? ''),'orientation'=>$orientation,'position'=>$position,'start'=>$start,'end'=>$end];
  }
  $endpoint = static function(array $m, bool $last): array {
    $v = $last ? $m['end'] : $m['start'];
    return $m['orientation'] === 'vertical' ? [$m['position'],$v] : [$v,$m['position']];
  };
  foreach ($validMullions as $i=>$a) {
    foreach ($validMullions as $j=>$b) {
      if ($j <= $i || $a['orientation'] !== $b['orientation']) continue;
      if (abs($a['position']-$b['position']) < $tol && min($a['end'],$b['end'])-max($a['start'],$b['start']) > $tol) {
        $errors[] = 'Обнаружено наложение соосных импостов.';
      }
    }
    foreach ([false,true] as $last) {
      [$x,$y] = $endpoint($a,$last);
      $onFrame = abs($x) < $tol || abs($x-$width) < $tol || abs($y) < $tol || abs($y-$height) < $tol;
      $onOther = false;
      foreach ($validMullions as $b) {
        if ($b['id'] === $a['id']) continue;
        if ($b['orientation'] === 'vertical') $onOther = $onOther || (abs($x-$b['position']) < $tol && $y >= $b['start']-$tol && $y <= $b['end']+$tol);
        else $onOther = $onOther || (abs($y-$b['position']) < $tol && $x >= $b['start']-$tol && $x <= $b['end']+$tol);
      }
      if (!$onFrame && !$onOther) $errors[] = 'Свободный конец импоста не соединён с рамой или другим импостом.';
    }
  }
  foreach (['sections','openings','sashes','connections'] as $key) {
    if (!isset($model[$key]) || !is_array($model[$key])) { $errors[] = "Структура {$key} отсутствует или имеет неверный формат."; continue; }
    foreach ($model[$key] as $entry) if (!is_array($entry)) $errors[] = "Элемент {$key} имеет неверный формат.";
  }
  foreach (($model['sections'] ?? []) as $section) {
    if (!is_array($section)) continue;
    $register($section['id'] ?? null, 'секция');
    if ((float)($section['width'] ?? 0) <= 0 || (float)($section['height'] ?? 0) <= 0) $errors[] = 'Размеры секции должны быть положительными.';
    if (!in_array($section['fill'] ?? 'fixed', ['fixed','turn-left','turn-right','tilt-turn-left','tilt-turn-right'], true)) $errors[] = 'Неизвестный тип заполнения секции.';
  }
  $sectionIds = [];
  foreach (($model['sections'] ?? []) as $section) if (is_array($section) && isset($section['id'])) $sectionIds[(string)$section['id']] = true;
  $regionById = [];
  foreach (($model['regions'] ?? []) as $region) if (is_array($region) && isset($region['id'])) $regionById[(string)$region['id']] = $region;
  $openingIds = []; $openedSections = []; $openedRegions = [];
  foreach (($model['openings'] ?? []) as $opening) {
    if (!is_array($opening)) continue;
    $register($opening['id'] ?? null, 'проём');
    $openingId=(string)($opening['id'] ?? '');
    $sectionId=(string)($opening['sectionId'] ?? ''); $regionId=(string)($opening['regionId'] ?? '');
    $hasSection=$sectionId!==''; $hasRegion=$regionId!=='';
    if ($hasSection === $hasRegion) $errors[] = 'Проём должен иметь ровно одного владельца — секцию или полигональную область.';
    $openingIds[$openingId]=true;
    if ($hasSection) {
      if (!isset($sectionIds[$sectionId])) $errors[] = 'Проём ссылается на отсутствующую секцию.';
      if (isset($openedSections[$sectionId])) $errors[] = 'Для одной секции задано несколько проёмов.';
      $openedSections[$sectionId]=true;
      $owner=null; foreach (($model['sections'] ?? []) as $candidate) if (is_array($candidate) && (string)($candidate['id'] ?? '')===$sectionId) {$owner=$candidate;break;}
      if ($owner && ((float)($opening['x'] ?? NAN)!==(float)($owner['x'] ?? NAN) || (float)($opening['y'] ?? NAN)!==(float)($owner['y'] ?? NAN) ||
          (float)($opening['width'] ?? NAN)!==(float)($owner['width'] ?? NAN) || (float)($opening['height'] ?? NAN)!==(float)($owner['height'] ?? NAN))) $errors[] = 'Геометрия проёма не совпадает с границами секции.';
    }
    if ($hasRegion) {
      if (!isset($regionById[$regionId])) $errors[] = 'Проём ссылается на отсутствующую полигональную область.';
      if (isset($openedRegions[$regionId])) $errors[] = 'Для одной полигональной области задано несколько проёмов.';
      $openedRegions[$regionId]=true;
      if (isset($regionById[$regionId])) {
        $owner=$regionById[$regionId]; $bounds=$owner['bounds'] ?? [];
        $validBounds=is_array($bounds); $validOpeningGeometry=true;
        foreach (['x','y','width','height'] as $key) {
          $validBounds=$validBounds && isset($bounds[$key]) && is_numeric($bounds[$key]) && is_finite((float)$bounds[$key]);
          $validOpeningGeometry=$validOpeningGeometry && isset($opening[$key]) && is_numeric($opening[$key]) && is_finite((float)$opening[$key]);
        }
        if (!$validBounds || !$validOpeningGeometry || abs((float)($opening['x'] ?? NAN)-(float)($bounds['x'] ?? NAN))>$tol || abs((float)($opening['y'] ?? NAN)-(float)($bounds['y'] ?? NAN))>$tol ||
            abs((float)($opening['width'] ?? NAN)-(float)($bounds['width'] ?? NAN))>$tol || abs((float)($opening['height'] ?? NAN)-(float)($bounds['height'] ?? NAN))>$tol) $errors[] = 'Геометрия проёма не совпадает с габаритами полигональной области.';
        $opPoly=$opening['polygon'] ?? null; $regionPoly=$owner['polygon'] ?? null;
        if (!is_array($opPoly) || !is_array($regionPoly) || count($opPoly)!==count($regionPoly)) $errors[] = 'Полигон проёма не совпадает с полигональной областью.';
        else foreach ($regionPoly as $i=>$point) {
          $opPoint=$opPoly[$i] ?? null;
          if (!is_array($opPoint) || !isset($opPoint['x'],$opPoint['y']) || !is_numeric($opPoint['x']) || !is_numeric($opPoint['y']) ||
              !is_finite((float)$opPoint['x']) || !is_finite((float)$opPoint['y']) || abs((float)$opPoint['x']-(float)($point['x'] ?? NAN))>$tol || abs((float)$opPoint['y']-(float)($point['y'] ?? NAN))>$tol) { $errors[] = 'Полигон проёма не совпадает с полигональной областью.'; break; }
        }
      }
    }
    if ((float)($opening['width'] ?? 0)<=0 || (float)($opening['height'] ?? 0)<=0) $errors[] = 'Размеры проёма должны быть положительными.';
  }
  $sashIds=[]; $sashById=[];
  foreach (($model['sashes'] ?? []) as $sash) {
    if (!is_array($sash)) continue;
    $register($sash['id'] ?? null, 'створка');
    $sashId=(string)($sash['id'] ?? ''); $sashIds[$sashId]=true; $sashById[$sashId]=$sash;
    if (!isset($openingIds[(string)($sash['openingId'] ?? '')])) $errors[] = 'Створка ссылается на отсутствующий проём.';
    if (!in_array($sash['leafIndex'] ?? null,[0,1],true) || !in_array($sash['hingeSide'] ?? '',['left','right'],true) || !in_array($sash['type'] ?? '',['turn','tilt','tilt-turn'],true)) $errors[] = 'У створки некорректный индекс, тип открывания или сторона петель.';
    $openingForSash=null; foreach (($model['openings'] ?? []) as $candidate) if (is_array($candidate) && (string)($candidate['id'] ?? '')===(string)($sash['openingId'] ?? '')) {$openingForSash=$candidate;break;}
    if (($openingForSash['regionId'] ?? '') !== '') {
      $profile=$sash['profile'] ?? ['installationClearance'=>5,'faceWidth'=>60,'depth'=>70,'glassThickness'=>24,'glazingPocketDepth'=>30,'glazingBite'=>15];
      if (!is_array($profile)) { $errors[]='Профиль створки имеет неверный формат.'; }
      else {
        $defaults=['installationClearance'=>5,'faceWidth'=>60,'depth'=>70,'glassThickness'=>24,'glazingPocketDepth'=>30,'glazingBite'=>15];
        foreach (array_keys($profile) as $profileKey) if (!array_key_exists($profileKey,$defaults) && $profileKey!=='cadSection') $errors[]="Неизвестный параметр профиля {$profileKey}.";
        if (isset($profile['cadSection'])) $errors=array_merge($errors,wc_cad_section_errors($profile['cadSection']));
        if (isset($profile['cadSection']) && is_array($profile['cadSection']) && ($profile['cadSection']['kind'] ?? '')!=='sash') $errors[]='Для створки требуется CAD-сечение типа sash.';
        $ranges=['installationClearance'=>[0,30],'faceWidth'=>[20,150],'depth'=>[30,150],'glassThickness'=>[4,60],'glazingPocketDepth'=>[5,60],'glazingBite'=>[5,30]];
        $values=[];
        foreach ($defaults as $key=>$default) {
          $value=$profile[$key] ?? $default;
          if (!is_numeric($value) || !is_finite((float)$value) || (float)$value<$ranges[$key][0] || (float)$value>$ranges[$key][1]) $errors[]="Параметр профиля {$key} вне допустимого диапазона.";
          $values[$key]=(float)$value;
        }
        if ($values['glazingPocketDepth']>$values['depth']) $errors[]='Глубина фальца не может превышать глубину профиля.';
        if ($values['glassThickness']>$values['glazingPocketDepth']) $errors[]='Толщина стеклопакета не может превышать глубину фальца.';
        if ($values['glazingBite']>=$values['faceWidth']) $errors[]='Заход стеклопакета должен быть меньше лицевой ширины профиля.';
        if (isset($profile['cadSection']) && is_array($profile['cadSection'])) {
          $cs=$profile['cadSection']['coordinateSystem'] ?? []; $pocket=$profile['cadSection']['glazingPocket'] ?? [];
          if (abs((float)($cs['depth'] ?? NAN)-$values['depth'])>0.001 || abs((float)($cs['faceWidth'] ?? NAN)-$values['faceWidth'])>0.001) $errors[]='Габариты CAD-сечения не совпадают с параметрами профиля створки.';
          if (abs((float)($pocket['glassThickness'] ?? NAN)-$values['glassThickness'])>0.001 || abs((float)($pocket['glazingBite'] ?? NAN)-$values['glazingBite'])>0.001 ||
              abs((float)($pocket['width'] ?? NAN)-($values['glassThickness']+3))>0.001 ||
              abs((float)($pocket['depth'] ?? NAN)-min($values['faceWidth']*0.42,$values['glazingPocketDepth']))>0.001) $errors[]='Посадка стеклопакета CAD-сечения не совпадает с параметрами профиля.';
        }
      }
    }
  }
  foreach (($model['connections'] ?? []) as $connection) {
    if (!is_array($connection)) continue;
    $register($connection['id'] ?? null, 'соединение');
    $pairIds=$connection['sashIds'] ?? null; $openingId=(string)($connection['openingId'] ?? '');
    if (($connection['type'] ?? '')!=='stulp' || !is_array($pairIds) || count($pairIds)!==2 ||
        !isset($sashIds[(string)($pairIds[0] ?? '')],$sashIds[(string)($pairIds[1] ?? '')]) || empty($connection['sharedMeetingEdge']) || !isset($openingIds[$openingId])) {
      $errors[] = 'Штульповое соединение содержит недопустимые ссылки или не имеет общей линии встречи.';
    } else {
      $a=$sashById[(string)$pairIds[0]]; $b=$sashById[(string)$pairIds[1]];
      $opening=null; foreach (($model['openings'] ?? []) as $candidate) if (is_array($candidate) && (string)($candidate['id'] ?? '')===$openingId) {$opening=$candidate;break;}
      $edgeA=$a['meetingEdge'] ?? null; $edgeB=$b['meetingEdge'] ?? null;
      if (!$opening || (string)($a['openingId'] ?? '')!==$openingId || (string)($b['openingId'] ?? '')!==$openingId ||
          ($a['leafIndex'] ?? null)===($b['leafIndex'] ?? null) || !is_array($edgeA) || !is_array($edgeB)) {
        $errors[] = 'Штульповое соединение должно связывать две створки одного проёма с разными индексами.';
      } else {
        $expectedX=(float)($opening['x'] ?? NAN)+(float)($opening['width'] ?? NAN)/2;
        foreach (['x','y1','y2'] as $key) if (!isset($edgeA[$key],$edgeB[$key]) || !is_numeric($edgeA[$key]) || !is_numeric($edgeB[$key]) || abs((float)$edgeA[$key]-(float)$edgeB[$key])>$tol) $errors[] = 'Штульповое соединение имеет несовпадающие линии встречи.';
        if (isset($edgeA['x'],$edgeA['y1'],$edgeA['y2']) && (abs((float)$edgeA['x']-$expectedX)>$tol || abs((float)$edgeA['y1']-(float)($opening['y'] ?? NAN))>$tol || abs((float)$edgeA['y2']-((float)($opening['y'] ?? NAN)+(float)($opening['height'] ?? NAN)))>$tol)) $errors[] = 'Геометрия общей линии встречи штульпа некорректна.';
      }
    }
  }

  if (array_key_exists('regions', $model)) {
    if (!is_array($model['regions']) || count($model['regions']) < 1) $errors[] = 'Список топологических областей имеет неверный формат или пуст.';
    else {
      $sumArea = 0.0;
      foreach ($model['regions'] as $region) {
        if (!is_array($region)) { $errors[] = 'Топологическая область имеет неверный формат.'; continue; }
        $register($region['id'] ?? null, 'область');
        if (!in_array($region['fill'] ?? 'fixed', ['fixed','turn-left','turn-right','tilt-turn-left','tilt-turn-right'], true)) $errors[] = 'Неизвестный тип заполнения топологической области.';
        $polygon = $region['polygon'] ?? null;
        if (!is_array($polygon) || count($polygon) < 3 || count($polygon) > 5000) { $errors[] = 'Полигон области должен содержать от 3 до 5000 вершин.'; continue; }
        $area2=0.0; $xs=[]; $ys=[]; $valid=true;
        foreach ($polygon as $point) {
          if (!is_array($point) || !isset($point['x'],$point['y']) || !is_numeric($point['x']) || !is_numeric($point['y'])) { $valid=false; break; }
          $px=(float)$point['x']; $py=(float)$point['y'];
          if (!is_finite($px) || !is_finite($py) || $px < -$tol || $px > $width+$tol || $py < -$tol || $py > $height+$tol) { $valid=false; break; }
          $xs[]=$px; $ys[]=$py;
        }
        if (!$valid) { $errors[] = 'Координаты полигона области выходят за раму или имеют неверный формат.'; continue; }
        for ($i=0,$n=count($polygon);$i<$n;$i++) {
          $a=$polygon[$i]; $b=$polygon[($i+1)%$n];
          $ax=(float)$a['x']; $ay=(float)$a['y']; $bx=(float)$b['x']; $by=(float)$b['y'];
          $area2+=$ax*$by-$bx*$ay;
          if (abs($ay-$by)<$tol) {
            $line=$ay; $lo=min($ax,$bx); $hi=max($ax,$bx); $intervals=[];
            if (abs($line)<$tol || abs($line-$height)<$tol) $intervals[]=[0.0,$width];
            foreach ($validMullions as $segment) if ($segment['orientation']==='horizontal' && abs($segment['position']-$line)<$tol) $intervals[]=[$segment['start'],$segment['end']];
          } elseif (abs($ax-$bx)<$tol) {
            $line=$ax; $lo=min($ay,$by); $hi=max($ay,$by); $intervals=[];
            if (abs($line)<$tol || abs($line-$width)<$tol) $intervals[]=[0.0,$height];
            foreach ($validMullions as $segment) if ($segment['orientation']==='vertical' && abs($segment['position']-$line)<$tol) $intervals[]=[$segment['start'],$segment['end']];
          } else {
            $errors[] = 'Полигон области содержит неперпендикулярное ребро.';
            continue;
          }
          usort($intervals,static fn($u,$v)=>$u[0]<=>$v[0]);
          $covered=$lo;
          foreach ($intervals as $interval) if ($interval[0]<=$covered+$tol) $covered=max($covered,$interval[1]);
          if ($covered<$hi-$tol) $errors[] = 'Граница полигона не совпадает с рамой или импостом.';
        }
        $area=abs($area2/2);
        if ($area <= $tol || !is_numeric($region['area'] ?? null) || abs((float)$region['area']-$area) > max(1.0,$area*0.00001)) $errors[] = 'Площадь топологической области не совпадает с полигоном.';
        $bounds=$region['bounds'] ?? [];
        if (!is_array($bounds) || abs((float)($bounds['x'] ?? NAN)-min($xs))>$tol || abs((float)($bounds['y'] ?? NAN)-min($ys))>$tol ||
            abs((float)($bounds['width'] ?? NAN)-(max($xs)-min($xs)))>$tol || abs((float)($bounds['height'] ?? NAN)-(max($ys)-min($ys)))>$tol) $errors[] = 'Габариты области не совпадают с её полигоном.';
        $sumArea += $area;
      }
      if (count($model['regions']) > 0 && abs($sumArea-$width*$height) > max(1.0,$width*$height*0.00001)) $errors[] = 'Суммарная площадь областей не покрывает площадь рамы.';
    }
  }
  return array_values(array_unique($errors));
}


/**
 * Validate a derived CAD triangle-mesh part. Coordinates are welded by a
 * deterministic tolerance before checking manifold edge incidence.
 */
function wc_cad_mesh_errors(mixed $mesh, string $label='CAD mesh'): array {
  $errors=[];
  if(!is_array($mesh)||($mesh['schema']??'')!=='oknavse.mesh-solid'||($mesh['version']??null)!==1||($mesh['unit']??'')!=='mm'||!is_array($mesh['vertices']??null)||!is_array($mesh['faces']??null)||count($mesh['vertices'])<4||count($mesh['faces'])<4) return ["{$label}: неверная структура сетки."];
  $vertices=$mesh['vertices'];$faces=$mesh['faces'];$weld=[];$edgeCounts=[];
  foreach($vertices as $i=>$p) {
    if(!is_array($p)||!isset($p['x'],$p['y'],$p['z'])||!is_numeric($p['x'])||!is_numeric($p['y'])||!is_numeric($p['z'])||!is_finite((float)$p['x'])||!is_finite((float)$p['y'])||!is_finite((float)$p['z'])){$errors[]="{$label}: нечисловая вершина.";continue;}
    $key=implode(',',array_map(static fn($v)=>sprintf('%.6f',(float)$v),[$p['x'],$p['y'],$p['z']]));
    if(!isset($weld[$key]))$weld[$key]=count($weld);
  }
  $degenerate=0;
  foreach($faces as $face) {
    if(!is_array($face)||count($face)!==3||array_filter($face,static fn($i)=>!is_int($i)||$i<0||$i>=count($vertices))){$errors[]="{$label}: некорректный индекс грани.";continue;}
    $a=$vertices[$face[0]];$b=$vertices[$face[1]];$c=$vertices[$face[2]];
    $ux=(float)$b['x']-(float)$a['x'];$uy=(float)$b['y']-(float)$a['y'];$uz=(float)$b['z']-(float)$a['z'];
    $vx=(float)$c['x']-(float)$a['x'];$vy=(float)$c['y']-(float)$a['y'];$vz=(float)$c['z']-(float)$a['z'];
    $cx=$uy*$vz-$uz*$vy;$cy=$uz*$vx-$ux*$vz;$cz=$ux*$vy-$uy*$vx;
    if(hypot(hypot($cx,$cy),$cz)<1e-8)$degenerate++;
    for($i=0;$i<3;$i++) {
      $ka=implode(',',array_map(static fn($v)=>sprintf('%.6f',(float)$vertices[$face[$i]][$v]),['x','y','z']));
      $kb=implode(',',array_map(static fn($v)=>sprintf('%.6f',(float)$vertices[$face[($i+1)%3]][$v]),['x','y','z']));
      $ia=$weld[$ka]??-1;$ib=$weld[$kb]??-1;$key=$ia<$ib?"{$ia}:{$ib}":"{$ib}:{$ia}";
      $edgeCounts[$key]=($edgeCounts[$key]??0)+1;
    }
  }
  if($degenerate>0)$errors[]="{$label}: {$degenerate} вырожденных граней.";
  $badEdges=count(array_filter($edgeCounts,static fn($n)=>$n!==2));
  if($badEdges>0)$errors[]="{$label}: {$badEdges} рёбер не имеют ровно двух инцидентных граней.";
  if(!is_numeric($mesh['volume']??null)||!is_finite((float)$mesh['volume'])||(float)$mesh['volume']<=1e-6)$errors[]="{$label}: недопустимый объём.";
  return array_values(array_unique($errors));
}
