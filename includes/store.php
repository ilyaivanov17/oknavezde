<?php
declare(strict_types=1);

/** Session cart and order helpers. All prices are recalculated from the current price_items table. */
function store_cart_count(): int {
    $count = 0;
    $cart = $_SESSION['okna_cart'] ?? [];
    if (!is_array($cart)) return 0;
    foreach ($cart as $line) {
        if (is_array($line) && isset($line['spec']['quantity'])) {
            $count += max(0, min(20, (int)$line['spec']['quantity']));
        }
    }
    return min(999, $count);
}

function store_categories(): array {
    return [
        'single' => 'Одностворчатые окна',
        'double' => 'Двухстворчатые окна',
        'blind' => 'Глухие окна',
        'balcony' => 'Балконные блоки',
    ];
}

/** Returns a sourced profile cross-section image when editorial image_url is not set. */
function store_profile_image(string $name): string {
    // Lookup keys below are ASCII model names, so ASCII case-folding is enough
    // and avoids making mbstring a hard runtime dependency on shared hosting.
    $n = strtolower($name);
    $images = [
        'proplex basis' => 'https://okna-pro.com/image/proplex_basis58.jpg',
        'proplex hit' => 'https://www.proplex.ru/upload/webp/upload/medialibrary/a70/propleks-premium-1_070.webp',
        'kbe engine' => 'https://okna-pro.com/image/kbe_engine58.jpg',
        'kbe master' => 'https://okna-pro.com/image/kbe_master701.jpg',
        'brusbox aero' => 'https://okcomf.ru/image/cache/catalog/okna/brusbox/brusbox-aero-500x500.jpg',
        'brusbox super aero' => 'https://okna-pro.com/image/brusbox_super_aero701.jpg',
        'novotex techno 58' => 'https://okna-pro.com/image/novotex_techno58.jpg',
        'rehau blitz' => 'https://kupiokno.ru/uploads/ckeditor/pictures/16415/content_Kartinka_Rehau_blits.png',
        'rehau delight' => 'https://okna-pro.com/image/rehau_delight2.jpg',
        'kommerling 76' => 'https://www.fenetre24.com/fileadmin/images/fr/fenetre/Koemmerling/koemmerling-76-md-profile.jpg',
    ];
    foreach ($images as $needle => $url) {
        if (strpos($n, $needle) !== false) return $url;
    }
    return '';
}

function store_normalize_spec(array $input, PDO $pdo): array {
    $category = (string)($input['construction'] ?? '');
    if (!array_key_exists($category, store_categories())) throw new InvalidArgumentException('Выберите тип конструкции.');
    $id = trim((string)($input['productId'] ?? $input['balconyOptionId'] ?? ''));
    if ($id === '' || strlen($id) > 100) throw new InvalidArgumentException('Выберите профильную систему.');
    $st = $pdo->prepare('SELECT id,category,name,grade,hardware_prices,price_per_sqm,hardware,price_per_unit FROM price_items WHERE id=? AND category=? LIMIT 1');
    $st->execute([$id, $category]);
    $row = $st->fetch();
    if (!$row) throw new InvalidArgumentException('Выбранная позиция больше недоступна. Обновите каталог.');

    $width = filter_var($input['width'] ?? null, FILTER_VALIDATE_INT);
    $height = filter_var($input['height'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($input['quantity'] ?? 1, FILTER_VALIDATE_INT);
    if (!$width || $width < 300 || $width > 6000 || !$height || $height < 300 || $height > 3500 || !$quantity || $quantity < 1 || $quantity > 20) {
        throw new InvalidArgumentException('Проверьте размеры и количество. Ширина: 300–6000 мм, высота: 300–3500 мм, количество: 1–20.');
    }

    $hardware = '';
    if (in_array($category, ['single', 'double'], true)) {
        $hardwarePrices = json_decode((string)$row['hardware_prices'], true) ?: [];
        $hardware = (string)($input['hardware'] ?? '');
        if ($hardware === '' || !array_key_exists($hardware, $hardwarePrices)) throw new InvalidArgumentException('Выберите доступную фурнитуру.');
    }
    $allowedSashCounts = ['one', 'two', 'three'];
    $allowedOpeningStyles = ['fixed', 'turn-left', 'turn-right', 'tilt-left', 'tilt-right', 'tilt-turn-left', 'tilt-turn-right'];
    $allowedFrameColors = ['white', 'anthracite', 'brown', 'wood'];
    $allowedFinishCategories = ['none', 'one-side', 'two-sides'];
    $allowedSillColors = ['white', 'anthracite', 'brown'];
    $sashCount = (string)($input['sashCount'] ?? 'two');
    $openingStyle = (string)($input['openingStyle'] ?? 'tilt-right');
    $frameColor = (string)($input['frameColor'] ?? 'white');
    $finishCategory = (string)($input['profileFinishCategory'] ?? 'none');
    $sillColor = (string)($input['sillColor'] ?? 'white');
    $glass = (string)($input['glass'] ?? 'single');
    if ($glass !== 'double') $glass = 'single';
    if (!in_array($sashCount, $allowedSashCounts, true) || !in_array($openingStyle, $allowedOpeningStyles, true) || !in_array($frameColor, $allowedFrameColors, true) || !in_array($finishCategory, $allowedFinishCategories, true) || !in_array($sillColor, $allowedSillColors, true)) {
        throw new InvalidArgumentException('Проверьте выбранные визуальные параметры.');
    }
    $finishId = text_substr(trim(strip_tags((string)($input['profileFinishId'] ?? ''))), 0, 100);
    $finishId = preg_replace('/[\x00-\x1F\x7F]/u', '', $finishId) ?? '';
    $addOns = [];
    $rawAddOns = $input['addOns'] ?? [];
    if (is_array($rawAddOns)) {
        foreach (array_slice($rawAddOns, 0, 10) as $addOn) {
            if (is_string($addOn)) {
                $v = text_substr(trim(strip_tags($addOn)), 0, 80);
                if ($v !== '') $addOns[] = $v;
            }
        }
    }
    return [
        'construction' => $category,
        'productId' => (string)$row['id'],
        'balconyOptionId' => (string)$row['id'],
        'grade' => (string)$row['grade'],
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
}

function store_cart_lines(PDO $pdo): array {
    $cart = $_SESSION['okna_cart'] ?? [];
    if (!is_array($cart)) return [];
    $catalog = get_catalog($pdo);
    $markup = get_markup($pdo);
    $options = get_pricing_options($pdo);
    $lines = [];
    foreach ($cart as $key => $entry) {
        if (!is_string($key) || !preg_match('/^[a-f0-9]{20,40}$/', $key) || !is_array($entry) || !is_array($entry['spec'] ?? null)) continue;
        try {
            $spec = store_normalize_spec($entry['spec'], $pdo);
            $estimate = calculate_estimate($spec, $catalog, $markup, $options);
            if (!$estimate) continue;
            $lines[] = ['key' => $key, 'spec' => $spec, 'estimate' => $estimate];
            $_SESSION['okna_cart'][$key]['spec'] = $spec;
        } catch (Throwable $e) {
            unset($_SESSION['okna_cart'][$key]);
        }
    }
    return $lines;
}

function store_construction_label(string $category): string {
    return store_categories()[$category] ?? 'Оконная конструкция';
}

function store_spec_summary(array $spec): string {
    $colors = ['white'=>'Белый','anthracite'=>'Антрацит','brown'=>'Коричневый','wood'=>'Под дерево'];
    $openings = ['fixed'=>'Глухая','turn-left'=>'Поворотная влево','turn-right'=>'Поворотная вправо','tilt-left'=>'Откидная влево','tilt-right'=>'Поворотно-откидная вправо','tilt-turn-left'=>'Поворотно-откидная влево','tilt-turn-right'=>'Поворотно-откидная вправо'];
    // Все ключи читаются через ?? — старые JSON-строки заказов могут не
    // содержать часть полей, и это не должно порождать PHP warnings.
    $width = filter_var($spec['width'] ?? null, FILTER_VALIDATE_INT);
    $height = filter_var($spec['height'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($spec['quantity'] ?? 1, FILTER_VALIDATE_INT);
    $parts = [($width ?: 0) . ' × ' . ($height ?: 0) . ' мм', 'Количество: ' . ($quantity ?: 1)];
    if (!empty($spec['hardware'])) $parts[] = 'Фурнитура: ' . $spec['hardware'];
    $parts[] = 'Стеклопакет: ' . ((($spec['glass'] ?? 'single') === 'double') ? 'двухкамерный' : 'однокамерный');
    $sashMap = ['one'=>'1','two'=>'2','three'=>'3'];
    $parts[] = 'Створки: ' . ($sashMap[(string)($spec['sashCount'] ?? 'two')] ?? '2');
    $parts[] = 'Открывание: ' . ($openings[(string)($spec['openingStyle'] ?? '')] ?? 'по согласованию');
    $parts[] = 'Цвет рамы: ' . ($colors[(string)($spec['frameColor'] ?? 'white')] ?? 'Белый');
    $finish = (string)($spec['profileFinishCategory'] ?? 'none');
    if ($finish !== 'none') $parts[] = 'Ламинация: ' . ($finish === 'two-sides' ? 'две стороны' : 'одна сторона');
    return implode(' · ', $parts);
}
