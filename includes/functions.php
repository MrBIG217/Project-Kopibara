<?php
// ============================================================
// includes/functions.php
// Shared helper functions used across all pages.
// ============================================================

require_once __DIR__ . '/../config/db.php';

// ------------------------------------------------------------
// 1. Formatting & Security Helpers
// ------------------------------------------------------------

function e($text) {
    return htmlspecialchars((string)($text ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatPrice($amount) {
    $val = (float)$amount;
    if (abs($val - round($val)) < 0.005) {
        return CURRENCY_SYMBOL . number_format($val, 0);
    }
    return CURRENCY_SYMBOL . number_format($val, 2);
}

function formatPriceDecimal($amount) {
    return CURRENCY_SYMBOL . number_format((float)$amount, 2);
}

// ------------------------------------------------------------
// 2. User / Login Helpers
// ------------------------------------------------------------

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function currentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, name, email, phone, role, status, created_at FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

// ------------------------------------------------------------
// 3. Shopping Cart & Promo Helpers
// ------------------------------------------------------------

function getCart() {
    return $_SESSION['cart'] ?? [];
}

function getCartCount() {
    $count = 0;
    foreach (getCart() as $item) {
        $count += (int)$item['quantity'];
    }
    return $count;
}

function getCartSubtotal() {
    $total = 0.0;
    foreach (getCart() as $item) {
        $total += (float)$item['unit_price'] * (int)$item['quantity'];
    }
    return $total;
}

function getAppliedPromo() {
    return $_SESSION['promo'] ?? null;
}

function getCartDiscount($subtotal) {
    $promo = getAppliedPromo();
    if (!$promo || empty($promo['discount_percent'])) {
        return 0.0;
    }
    return round($subtotal * ((float)$promo['discount_percent'] / 100), 2);
}

// ------------------------------------------------------------
// 4. Flash Message Helpers
// ------------------------------------------------------------

function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlash() {
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// ------------------------------------------------------------
// 5. Product & Kawaii Visual Helpers
// ------------------------------------------------------------

function getSizePriceModifier($size) {
    if ($size === 'Large') {
        return 20.00;
    }
    if ($size === 'Upsize') {
        return 35.00;
    }
    return 0.00;
}

/**
 * Maps an order status to a friendly label and pastel badge class.
 */
function getOrderStatusMeta($status) {
    $map = [
        'pending'   => ['label' => 'Received',  'class' => 'badge-butter'],
        'accepted'  => ['label' => 'Confirmed', 'class' => 'badge-lavender'],
        'preparing' => ['label' => 'Brewing',   'class' => 'badge-peach'],
        'ready'     => ['label' => 'Ready!',    'class' => 'badge-mint'],
        'completed' => ['label' => 'Completed', 'class' => 'badge-mint'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'badge-danger'],
        'rejected'  => ['label' => 'Declined',  'class' => 'badge-danger'],
    ];
    return $map[$status] ?? ['label' => ucfirst((string)$status), 'class' => 'badge-neutral'];
}

/**
 * Returns a product image URL if an asset exists, or a kawaii pastel SVG illustration.
 */
function getProductVisual($product) {
    $imgPath = $product['image_path'] ?? '';

    if ($imgPath !== '') {
        $cleanPath = ltrim($imgPath, '/');
        if (file_exists(__DIR__ . '/../' . $cleanPath)) {
            return BASE_URL . '/' . e($cleanPath);
        }
        if (file_exists(__DIR__ . '/../assets/images/' . $cleanPath)) {
            return BASE_URL . '/assets/images/' . e($cleanPath);
        }
    }

    $name    = $product['name'] ?? 'Kopibara';
    $isDrink = !empty($product['is_customizable']);
    return makeKawaiiProductSvg($name, $isDrink);
}

/**
 * Generates an adorable kawaii pastel SVG for drinks and pastries.
 */
function makeKawaiiProductSvg($productName, $isDrink) {
    $n   = strtolower($productName);
    $uid = substr(md5($productName), 0, 6);

    // Cute face helper snippet reused inside each item
    $face = '<circle cx="108" cy="108" r="2.8" fill="#47312B"/>'
          . '<circle cx="132" cy="108" r="2.8" fill="#47312B"/>'
          . '<ellipse cx="101" cy="113" rx="4.5" ry="2.6" fill="#FF9AB2" opacity="0.75"/>'
          . '<ellipse cx="139" cy="113" rx="4.5" ry="2.6" fill="#FF9AB2" opacity="0.75"/>'
          . '<path d="M115 112q5 5 10 0" stroke="#47312B" stroke-width="2.2" fill="none" stroke-linecap="round"/>';

    $sparkles = '<path d="M44 48l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="#FFD66B"/>'
              . '<circle cx="192" cy="54" r="4" fill="#FFB5C8"/>'
              . '<circle cx="182" cy="134" r="3" fill="#A6E3BD"/>';

    if (!$isDrink || strpos($n, 'croissant') !== false || strpos($n, 'sandwich') !== false) {
        if (strpos($n, 'croissant') !== false) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180">'
                 . $sparkles
                 . '<ellipse cx="120" cy="144" rx="74" ry="13" fill="#F6DFD4"/>'
                 . '<ellipse cx="120" cy="138" rx="64" ry="10" fill="#FFFDFB" stroke="#F0D5C8" stroke-width="2.5"/>'
                 . '<path d="M56 112c12-28 36-44 64-44s52 16 64 44c3 8-5 15-14 13-14-3-25-4-50-4s-36 1-50 4c-9 2-17-5-14-13z" fill="#F2B87D"/>'
                 . '<path d="M78 118c8-25 22-45 42-49 20 4 34 24 42 49-14-3-28-4-42-4s-28 1-42 4z" fill="#FAD09E"/>'
                 . '<path d="M98 116c4-22 11-41 22-46 11 5 18 24 22 46-7-1-14-2-22-2s-15 1-22 2z" fill="#FFE0B8"/>'
                 . '<circle cx="109" cy="100" r="2.6" fill="#47312B"/><circle cx="131" cy="100" r="2.6" fill="#47312B"/>'
                 . '<ellipse cx="102" cy="105" rx="4" ry="2.4" fill="#FF9AB2" opacity="0.8"/>'
                 . '<ellipse cx="138" cy="105" rx="4" ry="2.4" fill="#FF9AB2" opacity="0.8"/>'
                 . '<path d="M116 104q4 4 8 0" stroke="#47312B" stroke-width="2" fill="none" stroke-linecap="round"/>'
                 . '</svg>';
            return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
        }

        if (strpos($n, 'cheesecake') !== false || strpos($n, 'cake') !== false) {
            $isMatcha = strpos($n, 'matcha') !== false;
            $top  = $isMatcha ? '#BCE5B4' : '#FFE7A8';
            $side = $isMatcha ? '#9AD190' : '#F8D488';
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180">'
                 . $sparkles
                 . '<ellipse cx="120" cy="144" rx="74" ry="13" fill="#F6DFD4"/>'
                 . '<ellipse cx="120" cy="138" rx="64" ry="10" fill="#FFFDFB" stroke="#F0D5C8" stroke-width="2.5"/>'
                 . '<polygon points="70,126 168,126 168,84 70,94" fill="' . $side . '"/>'
                 . '<polygon points="70,94 168,84 148,54 80,66" fill="' . $top . '"/>'
                 . '<path d="M148 54 L168 84 L168 126 L156 126 L156 85 L140 58 Z" fill="#8C5947" opacity="0.72"/>'
                 . '<circle cx="118" cy="60" r="9" fill="#FF8DA8"/>'
                 . '<path d="M118 51q4-7 10-7" stroke="#539967" stroke-width="2.5" fill="none" stroke-linecap="round"/>'
                 . $face
                 . '</svg>';
            return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180">'
             . $sparkles
             . '<ellipse cx="120" cy="142" rx="70" ry="13" fill="#F6DFD4"/>'
             . '<circle cx="120" cy="96" r="48" fill="#FFFDFB" stroke="#F0D5C8" stroke-width="3"/>'
             . '<circle cx="120" cy="96" r="34" fill="#FFEFE5"/>'
             . '<path d="M90 104c0-17 13-28 30-28s30 11 30 28z" fill="#E8B282"/>'
             . $face
             . '</svg>';
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }

    // Pastel drink palettes
    $top    = '#FFF1E4';
    $mid    = '#E6BA95';
    $bottom = '#B98562';
    $straw  = '#FF9AB2';

    if (strpos($n, 'strawberry') !== false && strpos($n, 'matcha') !== false) {
        $top = '#A8DCA0'; $mid = '#FFF3F6'; $bottom = '#FFA3B8'; $straw = '#86C98A';
    } elseif (strpos($n, 'matcha') !== false) {
        $top = '#9AD89B'; $mid = '#CBECC9'; $bottom = '#FFF4E9'; $straw = '#FF9AB2';
    } elseif (strpos($n, 'hojicha') !== false) {
        $top = '#C89E7E'; $mid = '#E4C4AA'; $bottom = '#FFF3E8'; $straw = '#FFC594';
    } elseif (strpos($n, 'cold brew') !== false) {
        $top = '#9D715E'; $mid = '#7A5241'; $bottom = '#5B3A2C'; $straw = '#FFE38A';
    } elseif (strpos($n, 'tonic') !== false || strpos($n, 'orange') !== false || strpos($n, 'yuzu') !== false) {
        $top = '#FFF4C2'; $mid = '#FFD480'; $bottom = '#FFA96B'; $straw = '#9AD8B0';
    } elseif (strpos($n, 'peach') !== false || strpos($n, 'oolong') !== false) {
        $top = '#FFE2CE'; $mid = '#FFC2A3'; $bottom = '#F4977E'; $straw = '#FFE38A';
    } elseif (strpos($n, 'strawberry') !== false) {
        $top = '#FFEBF0'; $mid = '#FFC2D1'; $bottom = '#FF9AB2'; $straw = '#FFE38A';
    }

    $hasPearls = strpos($n, 'brown sugar') !== false || strpos($n, 'boba') !== false;
    $hasIce    = strpos($n, 'iced') !== false || strpos($n, 'cold') !== false || strpos($n, 'tonic') !== false || strpos($n, 'fizz') !== false || strpos($n, 'cooler') !== false || strpos($n, 'cloud') !== false || strpos($n, 'latte') !== false;

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180">'
         . '<defs>'
         . '<linearGradient id="g' . $uid . '" x1="0" y1="0" x2="0" y2="1">'
         . '<stop offset="0%" stop-color="' . $top . '"/>'
         . '<stop offset="52%" stop-color="' . $mid . '"/>'
         . '<stop offset="100%" stop-color="' . $bottom . '"/>'
         . '</linearGradient>'
         . '<clipPath id="c' . $uid . '">'
         . '<path d="M78 48h84l-9 94a14 14 0 0 1-14 12h-38a14 14 0 0 1-14-12L78 48z"/>'
         . '</clipPath>'
         . '</defs>'
         . $sparkles
         . '<ellipse cx="120" cy="158" rx="46" ry="8" fill="#F2DCD2"/>';

    if ($hasIce) {
        $svg .= '<path d="M140 14 L128 56" stroke="' . $straw . '" stroke-width="7" stroke-linecap="round"/>';
    }

    $svg .= '<path d="M75 46h90l-10 98a15 15 0 0 1-15 12h-40a15 15 0 0 1-15-12L75 46z" fill="#FFFFFF" stroke="#EAD2C6" stroke-width="3"/>'
          . '<g clip-path="url(#c' . $uid . ')">'
          . '<rect x="70" y="56" width="100" height="102" fill="url(#g' . $uid . ')"/>'
          . '<path d="M74 60 Q97 52 120 60 T166 60 L166 46 L74 46 Z" fill="#FFFFFF" opacity="0.92"/>';

    if ($hasIce) {
        $svg .= '<rect x="88" y="66" width="18" height="16" rx="5" transform="rotate(-10 97 74)" fill="#FFFFFF" fill-opacity="0.4"/>'
              . '<rect x="128" y="70" width="18" height="16" rx="5" transform="rotate(14 137 78)" fill="#FFFFFF" fill-opacity="0.36"/>';
    }

    if ($hasPearls) {
        $svg .= '<circle cx="96" cy="144" r="5" fill="#5A3C35"/><circle cx="110" cy="146" r="5" fill="#5A3C35"/>'
              . '<circle cx="124" cy="144" r="5" fill="#5A3C35"/><circle cx="138" cy="145" r="5" fill="#5A3C35"/>';
    }

    $svg .= '</g>'
          . '<path d="M73 46h94" stroke="#F4DED4" stroke-width="5" stroke-linecap="round"/>'
          . '<circle cx="120" cy="109" r="24" fill="#FFFFFF" fill-opacity="0.72"/>'
          . $face
          . '</svg>';

    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}

/**
 * Cute Capybara + Yuzu mascot SVG for hero and empty states.
 */
function getKawaiiMascotSvg($size = 190) {
    $w = (int)$size;
    return '<svg width="' . $w . '" height="' . $w . '" viewBox="0 0 220 220" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
         . '<circle cx="110" cy="116" r="88" fill="#FFFFFF" fill-opacity="0.75"/>'
         . '<path d="M40 58l4 9 9 4-9 4-4 9-4-9-9-4 9-4z" fill="#FFE38A"/>'
         . '<circle cx="176" cy="64" r="6" fill="#FF9AB2"/>'
         . '<circle cx="48" cy="154" r="5" fill="#9AD8B0"/>'
         . '<ellipse cx="110" cy="182" rx="60" ry="12" fill="#F2D7CE"/>'
         // Capybara body
         . '<ellipse cx="110" cy="146" rx="54" ry="38" fill="#D59F76"/>'
         // Ears
         . '<circle cx="70" cy="78" r="13" fill="#B87E56"/>'
         . '<circle cx="70" cy="79" r="7" fill="#FFB8C9"/>'
         . '<circle cx="150" cy="78" r="13" fill="#B87E56"/>'
         . '<circle cx="150" cy="79" r="7" fill="#FFB8C9"/>'
         // Head
         . '<ellipse cx="110" cy="106" rx="52" ry="40" fill="#DFAA82"/>'
         // Snout
         . '<ellipse cx="110" cy="118" rx="25" ry="17" fill="#C48B62"/>'
         // Eyes & Blush
         . '<circle cx="84" cy="100" r="4.5" fill="#47312B"/>'
         . '<circle cx="136" cy="100" r="4.5" fill="#47312B"/>'
         . '<circle cx="82.5" cy="98.5" r="1.5" fill="#FFFFFF"/>'
         . '<circle cx="134.5" cy="98.5" r="1.5" fill="#FFFFFF"/>'
         . '<ellipse cx="72" cy="110" rx="8" ry="4.5" fill="#FF9AB2" opacity="0.78"/>'
         . '<ellipse cx="148" cy="110" rx="8" ry="4.5" fill="#FF9AB2" opacity="0.78"/>'
         // Cute nose + smile
         . '<ellipse cx="110" cy="111" rx="5" ry="3.5" fill="#47312B"/>'
         . '<path d="M104 119q6 5 12 0" stroke="#47312B" stroke-width="2.6" stroke-linecap="round"/>'
         // Yuzu orange on head!
         . '<circle cx="110" cy="60" r="16" fill="#FFB85C"/>'
         . '<ellipse cx="116" cy="45" rx="7" ry="4" transform="rotate(-20 116 45)" fill="#7DC98F"/>'
         . '<circle cx="105" cy="56" r="3" fill="#FFE3A8" opacity="0.7"/>'
         // Tiny pastel coffee cup in paws
         . '<rect x="92" y="138" width="36" height="30" rx="9" fill="#FFFDFB" stroke="#FF9AB2" stroke-width="3"/>'
         . '<path d="M104 150c0-3 3-5 6-2 3-3 6-1 6 2 0 4-6 8-6 8s-6-4-6-8z" fill="#FF9AB2"/>'
         . '<circle cx="82" cy="150" r="10" fill="#DFAA82"/>'
         . '<circle cx="138" cy="150" r="10" fill="#DFAA82"/>'
         . '</svg>';
}
