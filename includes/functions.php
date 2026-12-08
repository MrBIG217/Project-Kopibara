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
        return APP_CURRENCY . number_format($val, 0);
    }
    return APP_CURRENCY . number_format($val, 2);
}

function formatPriceDecimal($amount) {
    return APP_CURRENCY . number_format((float)$amount, 2);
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

function refreshCartFromDB() {
    $pdo = getDB();

    if (!empty($_SESSION['cart'])) {
        $prodStmt  = $pdo->prepare("
            SELECT p.*
            FROM products p
            JOIN categories c ON c.id = p.category_id
            WHERE p.id = ? AND p.is_available = 1 AND c.is_active = 1
        ");
        $addonStmt = $pdo->prepare("SELECT id, name, price FROM product_addons WHERE id = ? AND is_active = 1");

        foreach ($_SESSION['cart'] as $key => $item) {
            $prodStmt->execute([(int)$item['product_id']]);
            $product = $prodStmt->fetch();

            if (!$product) {
                unset($_SESSION['cart'][$key]);
                continue;
            }

            $isDrink   = ((int)$product['is_customizable'] === 1);
            $sizeExtra = $isDrink ? getSizePriceModifier($item['size'] ?? 'Regular') : 0.0;

            $freshAddons = [];
            $addonsTotal = 0.0;
            if ($isDrink && !empty($item['addons'])) {
                foreach ($item['addons'] as $oldAddon) {
                    $addonStmt->execute([(int)$oldAddon['id']]);
                    $fresh = $addonStmt->fetch();
                    if ($fresh) {
                        $freshAddons[] = $fresh;
                        $addonsTotal += (float)$fresh['price'];
                    }
                }
            }

            $_SESSION['cart'][$key]['name']         = $product['name'];
            $_SESSION['cart'][$key]['addons']       = $freshAddons;
            $_SESSION['cart'][$key]['unit_price']   = (float)$product['base_price'] + $sizeExtra + $addonsTotal;
            $_SESSION['cart'][$key]['prep_minutes'] = (int)$product['prep_minutes'];
            $_SESSION['cart'][$key]['image_focus'] = normalizeImageFocus($product['image_focus'] ?? '50% 50%');
        }
    }

    if (!empty($_SESSION['promo']['code'])) {
        $promoStmt = $pdo->prepare("SELECT * FROM promotions WHERE UPPER(code) = UPPER(?) AND is_active = 1 LIMIT 1");
        $promoStmt->execute([$_SESSION['promo']['code']]);
        $freshPromo = $promoStmt->fetch();

        if ($freshPromo) {
            $_SESSION['promo'] = $freshPromo;
        } else {
            unset($_SESSION['promo']);
        }
    }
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
        $rootFile  = __DIR__ . '/../' . $cleanPath;
        if (is_file($rootFile)) {
            return BASE_URL . '/' . e($cleanPath) . '?v=' . filemtime($rootFile);
        }
        $imgFile = __DIR__ . '/../assets/images/' . $cleanPath;
        if (is_file($imgFile)) {
            return BASE_URL . '/assets/images/' . e($cleanPath) . '?v=' . filemtime($imgFile);
        }
    }

    $name    = $product['name'] ?? 'Kopibara';
    $isDrink = !empty($product['is_customizable']);
    return makeKawaiiProductSvg($name, $isDrink);
}

function isRealProductPhoto($imgSrc) {
    return strpos((string)$imgSrc, 'data:image/svg+xml') !== 0;
}

function normalizeImageFocus($focus) {
    if (preg_match('/^\s*(\d{1,3})%\s+(\d{1,3})%\s*$/', (string)$focus, $m)) {
        $x = max(0, min(100, (int)$m[1]));
        $y = max(0, min(100, (int)$m[2]));
        return "{$x}% {$y}%";
    }
    return '50% 50%';
}

/**
 * Generates an adorable kawaii pastel SVG for drinks and pastries.
 */
function makeKawaiiProductSvg($productName, $isDrink) {
    $n = strtolower((string)$productName);
    $uid = substr(md5((string)$productName), 0, 6);

    // Neutral grayscale palette: these are placeholders, not product photos.
    $ink       = '#777777';
    $fill      = '#D8D8D8';
    $fillLight = '#EEEEEE';
    $fillMid   = '#C5C5C5';
    $shade     = '#B2B2B2';
    $cheek     = '#BEBEBE';

    $isCroissant = strpos($n, 'croissant') !== false;
    $isPastry = $isCroissant ||
        strpos($n, 'pastry') !== false ||
        strpos($n, 'bread') !== false ||
        strpos($n, 'sandwich') !== false ||
        strpos($n, 'toast') !== false ||
        strpos($n, 'cookie') !== false ||
        strpos($n, 'cake') !== false;

    $isMilkTea = strpos($n, 'milk tea') !== false ||
        strpos($n, 'milktea') !== false ||
        strpos($n, 'boba') !== false ||
        strpos($n, 'brown sugar') !== false;

    $isCoffee = !$isMilkTea && (
        strpos($n, 'coffee') !== false ||
        strpos($n, 'espresso') !== false ||
        strpos($n, 'americano') !== false ||
        strpos($n, 'latte') !== false ||
        strpos($n, 'mocha') !== false ||
        strpos($n, 'cappuccino') !== false ||
        strpos($n, 'macchiato') !== false ||
        strpos($n, 'cold brew') !== false
    );

    // Shared kawaii face. Kept subtle so the silhouette remains recognizable.
    $face = '<circle cx="111" cy="112" r="3" fill="' . $ink . '"/>'
          . '<circle cx="133" cy="112" r="3" fill="' . $ink . '"/>'
          . '<ellipse cx="101" cy="120" rx="5" ry="2.8" fill="' . $cheek . '"/>'
          . '<ellipse cx="143" cy="120" rx="5" ry="2.8" fill="' . $cheek . '"/>'
          . '<path d="M117 122q5 5 10 0" fill="none" stroke="' . $ink . '" stroke-width="2.4" stroke-linecap="round"/>';

    // Small, quiet decorative details shared by every placeholder.
    $decor = '<ellipse cx="120" cy="158" rx="61" ry="8" fill="#E7E7E7"/>'
           . '<path d="M54 72l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="' . $fillLight . '"/>'
           . '<path d="M184 88l2.5 5.5 5.5 2.5-5.5 2.5-2.5 5.5-2.5-5.5-5.5-2.5 5.5-2.5z" fill="' . $fillLight . '"/>'
           . '<circle cx="72" cy="119" r="3" fill="' . $fillMid . '"/>'
           . '<circle cx="174" cy="130" r="3" fill="' . $fillMid . '"/>';

    if ($isCroissant) {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180">'
             . $decor
             . '<path d="M51 112c9-28 34-48 69-48s60 20 69 48c4 12-7 22-20 18-15-5-29-7-49-7s-34 2-49 7c-13 4-24-6-20-18z" fill="' . $fill . '" stroke="' . $ink . '" stroke-width="3.5" stroke-linejoin="round"/>'
             . '<path d="M76 119c5-19 18-38 35-48M164 119c-5-19-18-38-35-48" fill="none" stroke="' . $fillLight . '" stroke-width="9" stroke-linecap="round"/>'
             . '<path d="M104 68c-8 13-13 29-15 48M136 68c8 13 13 29 15 48" fill="none" stroke="' . $shade . '" stroke-width="3" stroke-linecap="round"/>'
             . '<path d="M93 91q27-16 54 0" fill="none" stroke="' . $fillLight . '" stroke-width="4" stroke-linecap="round"/>'
             . $face
             . '</svg>';
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }

    if ($isPastry || (!$isDrink && !$isCoffee && !$isMilkTea)) {
        // Generic plated pastry/food fallback, with a croissant-like baked shape.
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180">'
             . $decor
             . '<ellipse cx="120" cy="139" rx="72" ry="17" fill="' . $fillLight . '" stroke="' . $ink . '" stroke-width="3"/>'
             . '<ellipse cx="120" cy="134" rx="59" ry="12" fill="' . $fill . '" stroke="' . $shade . '" stroke-width="2"/>'
             . '<path d="M76 119c5-25 23-39 44-39s39 14 44 39c-15 8-29 11-44 11s-29-3-44-11z" fill="' . $fillMid . '" stroke="' . $ink . '" stroke-width="3" stroke-linejoin="round"/>'
             . '<path d="M91 112q29-18 58 0" fill="none" stroke="' . $fillLight . '" stroke-width="5" stroke-linecap="round"/>'
             . $face
             . '</svg>';
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }

    // Milk tea gets a wide sealed cup and visible boba pearls.
    if ($isMilkTea) {
        $cup = '<path d="M75 57h90l-9 85a14 14 0 0 1-14 12h-44a14 14 0 0 1-14-12z" fill="' . $fill . '" stroke="' . $ink . '" stroke-width="3.5" stroke-linejoin="round"/>'
             . '<path d="M82 67h76l-7 70a9 9 0 0 1-9 8h-44a9 9 0 0 1-9-8z" fill="' . $fillLight . '" opacity=".8"/>'
             . '<path d="M137 17l-13 42" stroke="' . $ink . '" stroke-width="10" stroke-linecap="round"/>'
             . '<path d="M137 17l-13 42" stroke="' . $fillMid . '" stroke-width="5" stroke-linecap="round"/>'
             . '<path d="M71 54q49-9 98 0v9q-49 9-98 0z" fill="' . $fillLight . '" stroke="' . $ink . '" stroke-width="3"/>'
             . '<g fill="' . $shade . '" stroke="' . $ink . '" stroke-width="1.8">'
             . '<circle cx="96" cy="139" r="6"/><circle cx="112" cy="145" r="6"/><circle cx="129" cy="139" r="6"/><circle cx="145" cy="145" r="6"/>'
             . '</g>';
    } else {
        // Coffee gets a rounded takeaway cup, lid and sleeve.
        $cup = '<path d="M79 60h82l-7 84a13 13 0 0 1-13 12h-42a13 13 0 0 1-13-12z" fill="' . $fill . '" stroke="' . $ink . '" stroke-width="3.5" stroke-linejoin="round"/>'
             . '<path d="M84 98h72l-3 34H87z" fill="' . $fillMid . '" stroke="' . $shade . '" stroke-width="2"/>'
             . '<path d="M73 54q47-9 94 0l-4 13q-43 8-86 0z" fill="' . $fillLight . '" stroke="' . $ink . '" stroke-width="3"/>'
             . '<path d="M105 45q15-13 30 0" fill="none" stroke="' . $shade . '" stroke-width="4" stroke-linecap="round"/>'
             . '<path d="M112 32q-7-9 0-16M132 32q7-9 0-16" fill="none" stroke="' . $shade . '" stroke-width="3" stroke-linecap="round"/>';
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 180">'
         . $decor
         . $cup
         . $face
         . '</svg>';

    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}

function getCategoryIconSvg($iconOrSlug) {
    $s   = strtolower((string)$iconOrSlug);
    $ink = 'currentColor';

    // Matcha / Non-Coffee / Tea / Cup
    if (in_array($s, ['cup', 'tea', 'matcha'], true) || strpos($s, 'matcha') !== false || strpos($s, 'tea') !== false || strpos($s, 'non-coffee') !== false) {
        return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' . $ink . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="10" y1="2" x2="10" y2="5"/><path d="M7 13h6"/></svg>';
    }
    // Cold / Iced / Refreshers
    if (in_array($s, ['cold', 'snowflake'], true) || strpos($s, 'cold') !== false || strpos($s, 'tonic') !== false) {
        return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' . $ink . '" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 2v20M2 12h20M4.9 4.9l14.2 14.2M19.1 4.9 4.9 19.1"/></svg>';
    }
    // Food / Savories / Pastries
    if (in_array($s, ['utensils', 'food', 'pastry'], true) || strpos($s, 'pastr') !== false || strpos($s, 'bake') !== false || strpos($s, 'toast') !== false || strpos($s, 'food') !== false) {
        return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' . $ink . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.6 13.11 10.2 5.4c1.5-2 4.5-2 6 0l3.2 4.4a3 3 0 0 1-2.4 4.8H7a3 3 0 0 1-2.4-1.49Z"/></svg>';
    }
    // Desserts / Cake
    if ($s === 'cake' || strpos($s, 'dessert') !== false || strpos($s, 'cake') !== false || strpos($s, 'sweet') !== false) {
        return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' . $ink . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8"/><path d="M4 16s.5-1 2-1 2.5 2 4 2 2.5-2 4-2 2.5 2 4 2 2-1 2-1"/><path d="M2 21h20"/><path d="M7 8v3"/><path d="M12 8v3"/><path d="M17 8v3"/><path d="M7 4h.01"/><path d="M12 4h.01"/><path d="M17 4h.01"/></svg>';
    }
    // Default Coffee
    return '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="' . $ink . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/></svg>';
}
function getDoodleRaysSvg($color = '#FFD66B') {
    return '<svg class="kb-doodle-rays" width="24" height="22" viewBox="0 0 24 22" fill="none" aria-hidden="true">'
         . '<path d="M3 8L11 3M4 13L18 11M5 18L14 20" stroke="' . e($color) . '" stroke-width="3" stroke-linecap="round"/>'
         . '</svg>';
}

function getDoodleRaysFlippedSvg($color = '#FFD66B') {
    return '<svg class="kb-doodle-rays kb-doodle-rays-flipped" width="24" height="22" viewBox="0 0 24 22" fill="none" aria-hidden="true">'
         . '<g transform="translate(24 0) scale(-1 1)">'
         . '<path d="M3 8L11 3M4 13L18 11M5 18L14 20" stroke="' . e($color) . '" stroke-width="3" stroke-linecap="round"/>'
         . '</g>'
         . '</svg>';
}