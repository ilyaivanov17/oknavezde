<?php
declare(strict_types=1);

/**
 * Validate the presence of manufacturer/workshop rules before a production calculation.
 * This deliberately does not invent profile deductions, glass clearances or hardware kits.
 */
function wc_production_rule_gaps(array $profile, array $glazing, array $hardware, array $model, array $selection): array {
  $gaps = [];
  $add = static function(string $code, string $label, string $why) use (&$gaps): void {
    $gaps[] = ['code'=>$code, 'label'=>$label, 'reason'=>$why];
  };
  $hasSashes = !empty($model['sashes']);
  $hasMullions = !empty($model['mullions']);

  $checkObject = static function(array $source, string $key, array $required, string $prefix, callable $add): void {
    $obj = $source[$key] ?? null;
    if (!is_array($obj)) { $add($prefix . '_block', $key, 'Не задан блок технологических правил.'); return; }
    foreach ($required as $field => $label) {
      if (!array_key_exists($field, $obj) || $obj[$field] === '' || $obj[$field] === null) {
        $add($prefix . '_' . $key . '_' . $field, $label, 'Нет подтверждённого значения в технологической карте.');
      }
    }
  };

  $checkObject($profile, 'frame', ['profile_code'=>'Профиль рамы', 'cut_deductions_mm'=>'Вычеты реза рамы'], 'profile', $add);
  if ($hasSashes) $checkObject($profile, 'sash', ['profile_code'=>'Профиль створки', 'cut_deductions_mm'=>'Вычеты реза створки'], 'profile', $add);
  if ($hasMullions) $checkObject($profile, 'mullion', ['profile_code'=>'Профиль импоста', 'end_deductions_mm'=>'Вычеты торцов импоста'], 'profile', $add);
  foreach (['stock_length_mm'=>'Длина хлыста профиля', 'saw_kerf_mm'=>'Ширина пропила', 'reinforcement'=>'Правила армирования', 'bead'=>'Правила штапика', 'gasket'=>'Правила уплотнителя'] as $field=>$label) {
    if (!array_key_exists($field, $profile) || $profile[$field] === null || $profile[$field] === '' || $profile[$field] === []) $add('profile_' . $field, $label, 'Нет подтверждённых производственных данных.');
  }
  if (isset($profile['stock_length_mm']) && (!is_numeric($profile['stock_length_mm']) || (float)$profile['stock_length_mm'] <= 0)) $add('profile_stock_length_invalid', 'Длина хлыста профиля', 'Должно быть положительное число в миллиметрах.');
  if (isset($profile['saw_kerf_mm']) && (!is_numeric($profile['saw_kerf_mm']) || (float)$profile['saw_kerf_mm'] < 0)) $add('profile_saw_kerf_invalid', 'Ширина пропила', 'Должно быть неотрицательное число в миллиметрах.');

  foreach (['catalog_code'=>'Артикул стеклопакета', 'formula'=>'Формула стеклопакета', 'edge_clearance_mm'=>'Вычеты стеклопакета', 'min_width_mm'=>'Минимальная ширина', 'max_width_mm'=>'Максимальная ширина', 'min_height_mm'=>'Минимальная высота', 'max_height_mm'=>'Максимальная высота'] as $field=>$label) {
    if (!array_key_exists($field, $glazing) || $glazing[$field] === '' || $glazing[$field] === null || $glazing[$field] === []) $add('glazing_' . $field, $label, 'В исходном каталоге сайта нет этих технических параметров. Нужна спецификация стеклопакета/производителя.');
  }
  if (!isset($glazing['edge_clearance_mm']) || !is_array($glazing['edge_clearance_mm'])) {
    if (isset($glazing['edge_clearance_mm'])) $add('glazing_edge_clearance_invalid', 'Вычеты стеклопакета', 'Ожидаются подтверждённые вычеты по четырём сторонам в миллиметрах.');
  } else {
    foreach (['top','right','bottom','left'] as $side) if (!isset($glazing['edge_clearance_mm'][$side]) || !is_numeric($glazing['edge_clearance_mm'][$side]) || (float)$glazing['edge_clearance_mm'][$side] < 0) $add('glazing_edge_' . $side, 'Вычет стеклопакета: ' . $side, 'Не задано корректное неотрицательное значение в миллиметрах.');
  }

  $availableHardware = array_keys(is_array($selection['hardware_prices'] ?? null) ? $selection['hardware_prices'] : []);
  if ($hasSashes) {
    $brand = (string)($hardware['brand'] ?? '');
    if ($brand === '') $add('hardware_brand', 'Марка фурнитуры', 'Не выбрана марка фурнитуры из доступных для этой профильной позиции.');
    elseif (!in_array($brand, $availableHardware, true)) $add('hardware_brand_incompatible', 'Совместимость фурнитуры', 'Выбранная марка отсутствует среди доступных вариантов для этой позиции каталога.');
    $kits = $hardware['kits'] ?? null;
    if (!is_array($kits)) $add('hardware_kits', 'Комплекты фурнитуры', 'Нет подтверждённых комплектов фурнитуры по типам открывания.');
    else {
      $types = [];
      foreach (($model['sashes'] ?? []) as $sash) if (is_array($sash) && isset($sash['type'])) $types[(string)$sash['type']] = true;
      foreach (array_keys($types) as $type) {
        $kit = $kits[$type] ?? null;
        if (!is_array($kit) || empty($kit['kit_code']) || !isset($kit['components']) || !is_array($kit['components']) || count($kit['components']) === 0) {
          $add('hardware_kit_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $type), 'Комплект фурнитуры: ' . $type, 'Не задан подтверждённый состав комплекта для этого типа открывания.');
        }
      }
    }
  }
  return $gaps;
}

function wc_decode_rule_json(mixed $value): array {
  if (!is_string($value) || $value === '') return [];
  $decoded = json_decode($value, true);
  return is_array($decoded) ? $decoded : [];
}
