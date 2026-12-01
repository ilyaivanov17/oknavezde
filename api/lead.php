<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['error' => 'method_not_allowed'], 405);
}

$rawBody = file_get_contents('php://input');
if ($rawBody === false || strlen($rawBody) > 65536) {
    json_response(['error' => 'request_too_large', 'message' => 'Слишком большой запрос.'], 413);
}
$body = json_decode($rawBody, true);
if (!is_array($body)) {
    json_response(['error' => 'invalid_json'], 400);
}

// A filled honeypot means this is almost certainly an automated submission.
if (!empty($body['website'])) {
    json_response(['ok' => true, 'leadId' => '']);
}

$name = text_substr(trim(strip_tags((string)($body['name'] ?? ''))), 0, 80);
$phoneValidated = validate_phone((string)($body['phone'] ?? ''));
$phone = $phoneValidated['phone'] ?? '';
$city = text_substr(trim(strip_tags((string)($body['city'] ?? ''))), 0, 100);
$comment = text_substr(trim(strip_tags((string)($body['comment'] ?? ''))), 0, 1000);
$specInput = $body['specification'] ?? null;

if (
    text_length($name) < 2 ||
    $phoneValidated === null ||
    text_length($city) < 2 ||
    text_length($comment) > 1000 ||
    empty($body['consent']) ||
    !is_array($specInput)
) {
    json_response([
        'error' => 'invalid_fields',
        'message' => 'Проверьте имя, телефон, город и согласие на обработку данных',
    ], 400);
}

// Защита от массовой автоматической рассылки заявок с одного IP.
// Лимит мягкий: 20 заявок в час не мешает легитимным посетителям.
if (!rl_hit('lead_submit', 20, 3600)) {
    json_response(['error' => 'too_many_requests', 'message' => 'Слишком много заявок с вашего адреса. Попробуйте позже.'], 429);
}

$allowedCategories = ['single', 'double', 'blind', 'balcony'];
$category = (string)($specInput['construction'] ?? '');
if (!in_array($category, $allowedCategories, true)) {
    json_response(['error' => 'invalid_specification'], 400);
}

$width = filter_var($specInput['width'] ?? null, FILTER_VALIDATE_INT);
$height = filter_var($specInput['height'] ?? null, FILTER_VALIDATE_INT);
$quantity = filter_var($specInput['quantity'] ?? 1, FILTER_VALIDATE_INT);
if (!$width || $width < 300 || $width > 6000 || !$height || $height < 300 || $height > 3500 || !$quantity || $quantity < 1 || $quantity > 20) {
    json_response(['error' => 'invalid_dimensions'], 400);
}

$productId = trim((string)($specInput['productId'] ?? ''));
$balconyOptionId = trim((string)($specInput['balconyOptionId'] ?? $productId));
$grade = (string)($specInput['grade'] ?? '');
$hardware = (string)($specInput['hardware'] ?? '');
if (
    $productId === '' || strlen($productId) > 100 ||
    $balconyOptionId === '' || strlen($balconyOptionId) > 100 ||
    !in_array($grade, ['Эконом', 'Комфорт', 'Бизнес'], true)
) {
    json_response(['error' => 'invalid_specification'], 400);
}
if (in_array($category, ['single', 'double'], true) && !in_array($hardware, ['VORNE', 'UPT', 'ROTO'], true)) {
    json_response(['error' => 'invalid_specification'], 400);
}
if (!in_array($category, ['single', 'double'], true)) {
    $hardware = '';
}

$allowedSashCounts = ['one', 'two', 'three'];
$allowedOpeningStyles = ['fixed', 'turn-left', 'turn-right', 'tilt-left', 'tilt-right', 'tilt-turn-left', 'tilt-turn-right'];
$allowedFrameColors = ['white', 'anthracite', 'brown', 'wood'];
$allowedFinishCategories = ['none', 'one-side', 'two-sides'];
$allowedSillColors = ['white', 'anthracite', 'brown'];
$sashCount = (string)($specInput['sashCount'] ?? 'two');
$openingStyle = (string)($specInput['openingStyle'] ?? 'tilt-right');
$frameColor = (string)($specInput['frameColor'] ?? 'white');
$finishCategory = (string)($specInput['profileFinishCategory'] ?? 'none');
$sillColor = (string)($specInput['sillColor'] ?? 'white');
$glass = (string)($specInput['glass'] ?? 'single');
if ($glass !== 'double') $glass = 'single';
if (
    !in_array($sashCount, $allowedSashCounts, true) ||
    !in_array($openingStyle, $allowedOpeningStyles, true) ||
    !in_array($frameColor, $allowedFrameColors, true) ||
    !in_array($finishCategory, $allowedFinishCategories, true) ||
    !in_array($sillColor, $allowedSillColors, true)
) {
    json_response(['error' => 'invalid_visual_preferences'], 400);
}

$finishId = text_substr(trim(strip_tags((string)($specInput['profileFinishId'] ?? ''))), 0, 100);
$finishId = preg_replace('/[\x00-\x1F\x7F]/u', '', $finishId) ?? '';
$addOnsInput = $specInput['addOns'] ?? [];
$addOns = [];
if (is_array($addOnsInput)) {
    foreach (array_slice($addOnsInput, 0, 10) as $addOn) {
        if (is_string($addOn)) {
            $value = text_substr(trim(strip_tags($addOn)), 0, 80);
            if ($value !== '') $addOns[] = $value;
        }
    }
}

// Store only recognized, bounded specification fields. Price calculation still
// uses the same catalog rate, area/unit and quantity formula as before.
$spec = [
    'construction' => $category,
    'productId' => $productId,
    'balconyOptionId' => $balconyOptionId,
    'grade' => $grade,
    'hardware' => $hardware,
    'width' => $width,
    'height' => $height,
    'doorWidth' => 700,
    'doorHeight' => 2100,
    'quantity' => $quantity,
    'glassPriority' => 'no_preference',
    'sashCount' => $sashCount,
    'openingStyle' => $openingStyle,
    'frameColor' => $frameColor,
    'profileFinishCategory' => $finishCategory,
    'profileFinishId' => $finishId,
    'sillColor' => $sillColor,
    'glass' => $glass,
    'addOns' => $addOns,
];

try {
    $pdo = db();
    $catalog = get_catalog($pdo);
    $markup = get_markup($pdo);
    $estimate = calculate_estimate($spec, $catalog, $markup, get_pricing_options($pdo));
    if (!$estimate) {
        json_response(['error' => 'invalid_price_option', 'message' => 'Выберите доступную комплектацию'], 400);
    }

    // Фиксация согласия на обработку персональных данных (152-ФЗ):
    // версия текста и момент согласия сохраняются вместе с заявкой.
    // Работает и до применения миграции R5 (тогда колонок ещё нет).
    if (table_has_columns($pdo, 'leads', ['consent_version', 'consent_at'])) {
        $stmt = $pdo->prepare('INSERT INTO leads(name,phone,city,comment,specification,estimate,consent_version,consent_at) VALUES(?,?,?,?,?,?,?,NOW())');
        $stmt->execute([
            $name,
            $phone,
            $city,
            $comment,
            json_encode($spec, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            json_encode($estimate, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            consent_version(),
        ]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO leads(name,phone,city,comment,specification,estimate) VALUES(?,?,?,?,?,?)');
        $stmt->execute([
            $name,
            $phone,
            $city,
            $comment,
            json_encode($spec, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            json_encode($estimate, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }
    $id = (string)$pdo->lastInsertId();

    $message = "<b>Новая заявка · ОкнаВезде</b>\n" .
        'Имя: ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "\n" .
        'Телефон: ' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . "\n" .
        'Город: ' . htmlspecialchars($city, ENT_QUOTES, 'UTF-8') . "\n" .
        'Конструкция: ' . htmlspecialchars($category, ENT_QUOTES, 'UTF-8') . "\n" .
        'Профиль: ' . htmlspecialchars((string)$estimate['productName'], ENT_QUOTES, 'UTF-8') . "\n" .
        "Размер: {$width} × {$height} мм\n" .
        "Количество: {$quantity}\n" .
        'Предварительная розница: ' . money((float)$estimate['retailTotal']) . "\n" .
        'Комментарий: ' . htmlspecialchars($comment, ENT_QUOTES, 'UTF-8') . "\n" .
        "Заявка №{$id}";
    $sent = send_telegram($message);
    json_response([
        'ok' => true,
        'leadId' => $id,
        'notification' => $sent ? 'sent' : 'not_configured_or_failed',
        'retailTotal' => $estimate['retailTotal'],
    ]);
} catch (Throwable $e) {
    error_log((string)$e);
    json_response(['error' => 'server_error', 'message' => 'Не удалось сохранить заявку. Попробуйте позже.'], 500);
}
