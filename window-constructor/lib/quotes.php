<?php
declare(strict_types=1);

/** Calculate client-facing quote totals. Inputs are already calculated selling totals, never internal costs. */
function wc_quote_totals(array $lineTotals, float $discountPercent): array {
  if ($discountPercent < 0 || $discountPercent > 50) throw new InvalidArgumentException('Скидка должна быть от 0 до 50%.');
  if (!$lineTotals) throw new InvalidArgumentException('В коммерческом предложении должно быть хотя бы одно изделие.');
  $subtotal = 0.0;
  foreach ($lineTotals as $amount) {
    if (!is_numeric($amount) || (float)$amount < 0 || !is_finite((float)$amount)) throw new InvalidArgumentException('Некорректная стоимость строки.');
    $subtotal += (float)$amount;
  }
  $subtotal = round($subtotal, 2);
  $discount = round($subtotal * $discountPercent / 100, 2);
  return ['subtotal'=>$subtotal, 'discount_percent'=>round($discountPercent, 2), 'discount_amount'=>$discount, 'total'=>round(max(0, $subtotal - $discount), 2)];
}

/** Whitelist only customer-safe fields. Never pass calculation inputs or internal costs into a public quote. */
function wc_quote_public_line(array $item, array $input, array $result): array {
  $spec = is_array($input['spec'] ?? null) ? $input['spec'] : [];
  $geometry = is_array($input['geometry'] ?? null) ? $input['geometry'] : [];
  return [
    'item_no'=>(int)($item['item_no'] ?? 0),
    'title'=>(string)($item['title'] ?? 'Изделие'),
    'product_type'=>(string)($item['product_type'] ?? ''),
    'product_name'=>(string)($result['product_name'] ?? ''),
    'grade'=>(string)($result['grade'] ?? ''),
    'hardware_name'=>(string)($result['hardware_name'] ?? ''),
    'unit_name'=>(string)($result['unit_name'] ?? 'шт.'),
    'width_mm'=>(int)($geometry['width_mm'] ?? 0),
    'height_mm'=>(int)($geometry['height_mm'] ?? 0),
    'area_sqm'=>isset($result['area_sqm']) ? (float)$result['area_sqm'] : null,
    'quantity'=>max(1, (int)($spec['quantity'] ?? 1)),
    'calculation_notice'=>(string)($result['notice'] ?? ''),
  ];
}

/** Render a print-safe front elevation from the frozen, customer-safe geometry snapshot. */
function wc_quote_drawing_svg(array $model): string {
  $frame = is_array($model['frame'] ?? null) ? $model['frame'] : [];
  $fw = max(1.0, min(20000.0, (float)($frame['width'] ?? 0)));
  $fh = max(1.0, min(20000.0, (float)($frame['height'] ?? 0)));
  $sections = is_array($model['sections'] ?? null) ? $model['sections'] : [];
  $mullions = is_array($model['mullions'] ?? null) ? $model['mullions'] : [];
  $vw = 760.0; $vh = 440.0; $padL = 76.0; $padR = 48.0; $padT = 48.0; $padB = 64.0;
  $scale = min(($vw-$padL-$padR)/$fw, ($vh-$padT-$padB)/$fh);
  $w=$fw*$scale; $h=$fh*$scale; $x=($vw-$padR+$padL-$w)/2; $y=$padT+($vh-$padT-$padB-$h)/2;
  $n=static fn(float $v): string => number_format($v,2,'.','');
  $out='<svg class="quote-drawing-svg" viewBox="0 0 760 440" role="img" aria-label="Чертёж изделия '.(int)$fw.' на '.(int)$fh.' миллиметров" xmlns="http://www.w3.org/2000/svg">';
  $out.='<rect x="'. $n($x) .'" y="'. $n($y) .'" width="'. $n($w) .'" height="'. $n($h) .'" fill="#e9edef" stroke="#344b57" stroke-width="9"/>';
  $out.='<rect x="'. $n($x+5) .'" y="'. $n($y+5) .'" width="'. $n(max(1,$w-10)) .'" height="'. $n(max(1,$h-10)) .'" fill="none" stroke="#aebbc0" stroke-width="1.5"/>';
  $inner= max(7.0,min(13.0,$scale*55));
  $allOpenings = is_array($model['openings'] ?? null) ? $model['openings'] : [];
  $allSashes = is_array($model['sashes'] ?? null) ? $model['sashes'] : [];
  $sashSectionIds = [];
  foreach ($allOpenings as $op) {
    if (!is_array($op)) continue;
    foreach ($allSashes as $sa) if (is_array($sa) && (string)($sa['openingId'] ?? '') === (string)($op['id'] ?? '')) $sashSectionIds[(string)($op['sectionId'] ?? '')] = true;
  }
  foreach($sections as $idx=>$sec){
    if(!is_array($sec))continue;
    $sx=$x+(float)($sec['x']??0)*$scale; $sy=$y+(float)($sec['y']??0)*$scale;
    $sw=max(1.0,(float)($sec['width']??0)*$scale); $sh=max(1.0,(float)($sec['height']??0)*$scale);
    $ix=$sx+$inner; $iy=$sy+$inner; $iw=max(1.0,$sw-2*$inner); $ih=max(1.0,$sh-2*$inner);
    $out.='<rect x="'.$n($ix).'" y="'.$n($iy).'" width="'.$n($iw).'" height="'.$n($ih).'" fill="#cfe2e8" stroke="#91aab3" stroke-width="1.4"/>';
    $out.='<path d="M '.$n($ix+$iw*.08).' '.$n($iy+$ih*.08).' L '.$n($ix+$iw*.23).' '.$n($iy+$ih*.08).' L '.$n($ix+$iw*.47).' '.$n($iy+$ih*.92).' L '.$n($ix+$iw*.32).' '.$n($iy+$ih*.92).' Z" fill="#fff" opacity=".38"/>';
    $fill=(string)($sec['fill']??'fixed');
    if($fill!=='fixed' && !isset($sashSectionIds[(string)($sec['id'] ?? '')])){
      $left=str_ends_with($fill,'left'); $hinge=$left?$ix:$ix+$iw; $handle=$left?$ix+$iw:$ix; $mid=$iy+$ih/2;
      $out.='<rect x="'.$n($ix+3).'" y="'.$n($iy+3).'" width="'.$n(max(1,$iw-6)).'" height="'.$n(max(1,$ih-6)).'" fill="none" stroke="#547987" stroke-width="2.4"/>';
      $out.='<line x1="'.$n($hinge).'" y1="'.$n($iy+5).'" x2="'.$n($hinge).'" y2="'.$n($iy+$ih-5).'" stroke="#344b57" stroke-width="3"/>';
      $out.='<rect x="'.$n($handle-2).'" y="'.$n($mid-9).'" width="4" height="18" rx="2" fill="#344b57"/>';
      $out.='<path d="M '.$n($handle).' '.$n($mid).' L '.$n($hinge).' '.$n($iy+7).' M '.$n($handle).' '.$n($mid).' L '.$n($hinge).' '.$n($iy+$ih-7).'" stroke="#557e8d" stroke-width="1.8" stroke-dasharray="5 4" fill="none"/>';
      if(str_starts_with($fill,'tilt-turn')){
        $cx=$ix+$iw/2;
        $out.='<path d="M '.$n($cx).' '.$n($iy+5).' L '.$n($ix+5).' '.$n($iy+$ih-5).' M '.$n($cx).' '.$n($iy+5).' L '.$n($ix+$iw-5).' '.$n($iy+$ih-5).'" stroke="#799aa5" stroke-width="1.7" stroke-dasharray="4 4" fill="none"/>';
        $out.='<text x="'.$n($cx).'" y="'.$n($iy+$ih*.28).'" text-anchor="middle" font-family="Arial,sans-serif" font-size="'.max(8,min(12,$iw*.07)).'" fill="#456571">ПОТ</text>';
      }else{
        $out.='<text x="'.$n($ix+$iw/2).'" y="'.$n($iy+$ih*.28).'" text-anchor="middle" font-family="Arial,sans-serif" font-size="'.max(8,min(12,$iw*.07)).'" fill="#456571">ПР</text>';
      }
    }else{
      $out.='<text x="'.$n($ix+$iw/2).'" y="'.$n($iy+$ih/2).'" text-anchor="middle" font-family="Arial,sans-serif" font-size="'.max(8,min(11,$iw*.06)).'" fill="#78919a">ГЛУХОЕ</text>';
    }
  }
  // Render explicit sash entities (including the two leaves of a stulp opening).
  $openings = $allOpenings;
  $sashes = $allSashes;
  foreach ($openings as $opening) {
    if (!is_array($opening)) continue;
    $leaves = array_values(array_filter($sashes, static fn($s) => is_array($s) && (string)($s['openingId'] ?? '') === (string)($opening['id'] ?? '')));
    if (!$leaves) continue;
    usort($leaves, static fn($a,$b) => (int)($a['leafIndex'] ?? 0) <=> (int)($b['leafIndex'] ?? 0));
    $ox=$x+(float)($opening['x']??0)*$scale; $oy=$y+(float)($opening['y']??0)*$scale;
    $ow=(float)($opening['width']??0)*$scale; $oh=(float)($opening['height']??0)*$scale;
    $count=count($leaves);
    foreach ($leaves as $li=>$leaf) {
      $lx=$ox+$ow*$li/$count; $lw=$ow/$count; $insetLeaf=max(3.0,min(8.0,$inner*.48));
      $out.='<rect x="'.$n($lx+$insetLeaf).'" y="'.$n($oy+$insetLeaf).'" width="'.$n(max(1,$lw-2*$insetLeaf)).'" height="'.$n(max(1,$oh-2*$insetLeaf)).'" fill="none" stroke="#547987" stroke-width="2.2"/>';
      $hingeLeft=(string)($leaf['hingeSide']??'left')==='left';
      $hingeX=$hingeLeft?$lx+$insetLeaf:$lx+$lw-$insetLeaf; $handleX=$hingeLeft?$lx+$lw-$insetLeaf:$lx+$insetLeaf;
      $out.='<line x1="'.$n($hingeX).'" y1="'.$n($oy+$insetLeaf+3).'" x2="'.$n($hingeX).'" y2="'.$n($oy+$oh-$insetLeaf-3).'" stroke="#344b57" stroke-width="2.5"/>';
      $out.='<rect x="'.$n($handleX-1.8).'" y="'.$n($oy+$oh/2-8).'" width="3.6" height="16" rx="1.8" fill="#344b57"/>';
    }
  }
  foreach($mullions as $m){
    if(!is_array($m))continue;$pos=(float)($m['position']??0)*$scale;
    if(($m['orientation']??'vertical')==='horizontal')$out.='<rect x="'.$n($x).'" y="'.$n($y+$pos-3.5).'" width="'.$n($w).'" height="7" fill="#718791" stroke="#344b57" stroke-width="1"/>';
    else $out.='<rect x="'.$n($x+$pos-3.5).'" y="'.$n($y).'" width="7" height="'.$n($h).'" fill="#718791" stroke="#344b57" stroke-width="1"/>';
  }
  // Dimension extension lines and dimension arrows, suitable for A4 printing.
  $dimY=$y+$h+22; $dimX=$x-24;
  $out.='<path d="M '.$n($x).' '.$n($y-7).' V '.$n($padT-5).' M '.$n($x+$w).' '.$n($y-7).' V '.$n($padT-5).' M '.$n($x).' '.$n($padT).' H '.$n($x+$w).'" stroke="#71838b" stroke-width="1" fill="none"/>';
  $out.='<path d="M '.$n($x).' '.$n($padT).' l 7 -3 v 6 Z M '.$n($x+$w).' '.$n($padT).' l -7 -3 v 6 Z" fill="#71838b"/>';
  $out.='<text x="'.$n($x+$w/2).'" y="'.($padT-8).'" text-anchor="middle" font-family="Arial,sans-serif" font-size="12" fill="#344b57" font-weight="700">'.(int)$fw.' мм</text>';
  $out.='<path d="M '.$n($x-7).' '.$n($y).' H '.$n($dimX+5).' M '.$n($x-7).' '.$n($y+$h).' H '.$n($dimX+5).' M '.$n($dimX).' '.$n($y).' V '.$n($y+$h).'" stroke="#71838b" stroke-width="1" fill="none"/>';
  $out.='<path d="M '.$n($dimX).' '.$n($y).' l -3 7 h 6 Z M '.$n($dimX).' '.$n($y+$h).' l -3 -7 h 6 Z" fill="#71838b"/>';
  $out.='<text x="'.($dimX-8).'" y="'.$n($y+$h/2).'" transform="rotate(-90 '.($dimX-8).' '.$n($y+$h/2).')" text-anchor="middle" font-family="Arial,sans-serif" font-size="12" fill="#344b57" font-weight="700">'.(int)$fh.' мм</text>';
  $out.='<text x="380" y="426" text-anchor="middle" font-family="Arial,sans-serif" font-size="10" fill="#71838b">Эскиз конфигурации · не является производственным чертежом</text></svg>';
  return $out;
}
