<?php
declare(strict_types=1);

/** Preliminary geometric material takeoff. Axis dimensions only; no fabrication deductions. */
function wc_build_material_takeoff(array $model, int $quantity): array {
  $frame = $model['frame'] ?? null;
  if (!is_array($frame)) throw new InvalidArgumentException('В модели отсутствует рама.');
  $width = filter_var($frame['width'] ?? null, FILTER_VALIDATE_FLOAT);
  $height = filter_var($frame['height'] ?? null, FILTER_VALIDATE_FLOAT);
  if ($width === false || $height === false || $width < 300 || $height < 300 || $width > 20000 || $height > 20000) {
    throw new InvalidArgumentException('Габариты эскиза должны быть от 300 до 20 000 мм.');
  }
  $sections = $model['sections'] ?? null;
  $mullions = $model['mullions'] ?? null;
  $openings = $model['openings'] ?? null;
  $sashes = $model['sashes'] ?? null;
  $connections = $model['connections'] ?? null;
  if (!is_array($sections) || !is_array($mullions) || !is_array($openings) || !is_array($sashes) || !is_array($connections)) {
    throw new InvalidArgumentException('Структуры геометрии неполные.');
  }
  if (count($sections) < 1 || count($sections) > 1000 || count($mullions) > 500 || count($openings) > 1000 || count($sashes) > 1000 || count($connections) > 500) {
    throw new InvalidArgumentException('Количество геометрических элементов вне допустимого диапазона.');
  }
  $framePerimeter = 2 * ($width + $height);
  $mullionLength = 0.0;
  foreach ($mullions as $m) {
    if (!is_array($m) || !in_array(($m['orientation'] ?? ''), ['vertical','horizontal'], true)) throw new InvalidArgumentException('Некорректный импост.');
    $start = filter_var($m['start'] ?? 0, FILTER_VALIDATE_FLOAT);
    $end = filter_var($m['end'] ?? null, FILTER_VALIDATE_FLOAT);
    $limit = ($m['orientation'] === 'vertical') ? $height : $width;
    if ($start === false || $end === false || $start < 0 || $end <= $start || $end > $limit) throw new InvalidArgumentException('Некорректная длина импоста.');
    $mullionLength += ($end - $start);
  }
  $sectionArea = 0.0;
  $sectionById = [];
  foreach ($sections as $section) {
    if (!is_array($section)) throw new InvalidArgumentException('Некорректная секция.');
    $sx = filter_var($section['x'] ?? null, FILTER_VALIDATE_FLOAT);
    $sy = filter_var($section['y'] ?? null, FILTER_VALIDATE_FLOAT);
    $sw = filter_var($section['width'] ?? null, FILTER_VALIDATE_FLOAT);
    $sh = filter_var($section['height'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($sx === false || $sy === false || $sw === false || $sh === false || $sx < 0 || $sy < 0 || $sw <= 0 || $sh <= 0 || $sx + $sw > $width + 0.01 || $sy + $sh > $height + 0.01) throw new InvalidArgumentException('Размеры секции выходят за пределы рамы.');
    $sectionArea += $sw * $sh;
    $sectionById[(string)($section['id'] ?? '')] = $section;
  }
  $openingById = [];
  $openedSectionIds = [];
  foreach ($openings as $opening) {
    if (!is_array($opening) || empty($opening['id'])) throw new InvalidArgumentException('Некорректный проём.');
    $openingId = (string)$opening['id'];
    $sectionId = (string)($opening['sectionId'] ?? '');
    $owner = $sectionById[$sectionId] ?? null;
    if (!is_array($owner) || isset($openedSectionIds[$sectionId])) throw new InvalidArgumentException('Проём не связан с уникальной существующей секцией.');
    foreach (['x','y','width','height'] as $dimension) {
      if (!isset($opening[$dimension]) || abs((float)$opening[$dimension] - (float)$owner[$dimension]) > 0.01) throw new InvalidArgumentException('Геометрия проёма должна совпадать с границами секции.');
    }
    $openedSectionIds[$sectionId] = true;
    $openingById[$openingId] = $opening;
  }
  $stulpOpenings = [];
  foreach ($connections as $connection) {
    if (!is_array($connection) || ($connection['type'] ?? '') !== 'stulp') continue;
    $openingId = (string)($connection['openingId'] ?? '');
    if ($openingId !== '') $stulpOpenings[$openingId] = true;
  }
  $sashProfileLength = 0.0;
  $sashCountsByOpening = [];
  $operableArea = 0.0;
  $usedOpeningSections = [];
  foreach ($sashes as $sash) {
    if (!is_array($sash)) throw new InvalidArgumentException('Некорректная створка.');
    $openingId = (string)($sash['openingId'] ?? '');
    $opening = $openingById[$openingId] ?? null;
    if (!is_array($opening)) throw new InvalidArgumentException('Створка ссылается на отсутствующий проём.');
    $ow = filter_var($opening['width'] ?? null, FILTER_VALIDATE_FLOAT);
    $oh = filter_var($opening['height'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($ow === false || $oh === false || $ow <= 0 || $oh <= 0) throw new InvalidArgumentException('Некорректные размеры проёма.');
    $leafWidth = isset($stulpOpenings[$openingId]) ? $ow / 2 : $ow;
    $sashProfileLength += 2 * ($leafWidth + $oh);
    $sashCountsByOpening[$openingId] = ($sashCountsByOpening[$openingId] ?? 0) + 1;
    $usedOpeningSections[(string)($opening['sectionId'] ?? '')] = true;
  }
  foreach ($stulpOpenings as $openingId => $_) {
    if (($sashCountsByOpening[$openingId] ?? 0) !== 2) throw new InvalidArgumentException('Для штульпового проёма требуется ровно две створки.');
  }
  foreach ($openings as $opening) {
    $sid = (string)($opening['sectionId'] ?? '');
    if (isset($usedOpeningSections[$sid])) {
      $ow = (float)($opening['width'] ?? 0);
      $oh = (float)($opening['height'] ?? 0);
      $operableArea += max(0, $ow) * max(0, $oh);
    }
  }
  $grossArea = $sectionArea;
  $fixedArea = max(0, $grossArea - $operableArea);
  $unit = [
    'frame_profile_axis_m' => $framePerimeter / 1000,
    'mullion_profile_axis_m' => $mullionLength / 1000,
    'sash_profile_axis_m' => $sashProfileLength / 1000,
    'profile_axis_total_m' => ($framePerimeter + $mullionLength + $sashProfileLength) / 1000,
    'gross_fill_area_m2' => $grossArea / 1000000,
    'operable_fill_area_m2' => $operableArea / 1000000,
    'fixed_fill_area_m2' => $fixedArea / 1000000,
    'section_count' => count($sections),
    'mullion_count' => count($mullions),
    'opening_count' => count($openings),
    'sash_count' => count($sashes),
  ];
  $total = $unit;
  foreach (['frame_profile_axis_m','mullion_profile_axis_m','sash_profile_axis_m','profile_axis_total_m','gross_fill_area_m2','operable_fill_area_m2','fixed_fill_area_m2'] as $key) $total[$key] = round($unit[$key] * $quantity, 4);
  foreach (['section_count','mullion_count','opening_count','sash_count'] as $key) $total[$key] = $unit[$key] * $quantity;
  return [
    'status' => 'geometry_takeoff_unverified',
    'quantity' => $quantity,
    'per_unit' => $unit,
    'total' => $total,
    'method' => 'axis_geometry_v1',
    'notice' => 'Предварительная ведомость по осевым размерам эскиза. Не учитывает сечения профилей, монтажные и сварочные припуски, вычеты, армирование, штапик, уплотнители, раскрой, отходы и технологические ограничения. Площадь заполнения указана по габаритам секций/проёмов, а не как размер заказа стеклопакета.',
  ];
}

