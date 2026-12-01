<?php
require dirname(__DIR__).'/includes/bootstrap.php';
try { $pdo=db(); $catalog=get_catalog($pdo); $markup=get_markup($pdo); $options=get_pricing_options($pdo); $public=$catalog;
 foreach(['single','double'] as $cat) foreach($public[$cat] as &$r) foreach($r['hardwarePrices'] as $hw=>$v) $r['hardwarePrices'][$hw]=$v*(1+$markup[$cat]/100);
 foreach($public['blind'] as &$r) $r['pricePerSqm']*=(1+$markup['blind']/100);
 foreach($public['balcony'] as &$r) $r['pricePerUnit']*=(1+$markup['balcony']/100);
 json_response(['catalog'=>$public,'markup'=>$markup,'options'=>$options]);
} catch(Throwable $e) { error_log((string)$e); json_response(['error'=>'database_unavailable','message'=>'Каталог временно недоступен'],503); }
