<?php
// ============================================================
// api/cart_handler.php
// Handles AJAX requests from JavaScript to add, update, or remove cart items.
// Always returns JSON so JavaScript can update the page without reloading.
// ============================================================

require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

/**
 * Helper to send a JSON response and stop the script.
 */
function sendJson($data) {
    echo json_encode($data);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['success' => false, 'message' => 'Invalid request method']);
}

// Make sure the cart array exists in the session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_POST['action'] ?? '';
$pdo = getDB();

if ($action === 'add') {
    handleAddToCart($pdo);
} elseif ($action === 'update') {
    handleUpdateCart();
} elseif ($action === 'remove') {
    handleRemoveFromCart();
} else {
    sendJson(['success' => false, 'message' => 'Unknown action']);
}

/**
 * Adds a product (with optional size, sugar, ice, and add-ons) to $_SESSION['cart'].
 */
function handleAddToCart($pdo) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity  = max(1, (int)($_POST['quantity'] ?? 1));
    $size      = $_POST['size'] ?? 'Regular';
    $sugar     = $_POST['sugar_level'] ?? '100%';
    $ice       = $_POST['ice_level'] ?? 'Regular Ice';
    $addonIds  = $_POST['addons'] ?? [];

    if (!is_array($addonIds)) {
        $addonIds = [];
    }

    // 1. Check that the product exists and is available
    $stmt = $pdo->prepare("
    SELECT p.*
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.id = ? AND p.is_available = 1 AND c.is_active = 1
    ");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        sendJson(['success' => false, 'message' => 'Product is unavailable']);
    }

    // 2. Non-drink items (like pastries/sandwiches) do not have drink options
$isDrink = ((int)$product['is_customizable'] === 1);
    if (!$isDrink) {
        $size     = 'Standard';
        $sugar    = 'N/A';
        $ice      = 'N/A';
        $addonIds = [];
    } else {
        $allowedSizes = ['Regular', 'Large', 'Upsize'];
        if (!in_array($size, $allowedSizes, true)) {
            $size = 'Regular';
        }
        $addonIds = array_values(array_unique(array_map('intval', $addonIds)));
    }

    $selectedAddons = [];
    $addonsTotal    = 0.0;
    $addonStmt      = $pdo->prepare("SELECT id, name, price FROM product_addons WHERE id = ? AND is_active = 1");

    foreach ($addonIds as $addonId) {
        $addonStmt->execute([$addonId]);
        $addon = $addonStmt->fetch();
        if ($addon) {
            $selectedAddons[] = $addon;
            $addonsTotal += (float)$addon['price'];
        }
    }

    $sizeExtra = $isDrink ? getSizePriceModifier($size) : 0.0;
    $unitPrice = (float)$product['base_price'] + $sizeExtra + $addonsTotal;

    // 5. Build a unique key for this product + options so identical orders combine
    sort($addonIds);
    $cartKey = md5($productId . '|' . $size . '|' . $sugar . '|' . $ice . '|' . implode(',', $addonIds));

    if (isset($_SESSION['cart'][$cartKey])) {
        // Same item + options already in cart: just increase quantity
        $_SESSION['cart'][$cartKey]['quantity'] += $quantity;
    } else {
        // New item in cart
        $_SESSION['cart'][$cartKey] = [
            'key'          => $cartKey,
            'product_id'   => $productId,
            'name'         => $product['name'],
            'image'        => getProductVisual($product),
            'image_focus'  => normalizeImageFocus($product['image_focus'] ?? '50% 50%'),
            'size'         => $size,
            'sugar_level'  => $sugar,
            'ice_level'    => $ice,
            'addons'       => $selectedAddons,
            'unit_price'   => $unitPrice,
            'prep_minutes' => (int)$product['prep_minutes'],
            'quantity'     => $quantity,
        ];
    }

    sendJson([
        'success'   => true,
        'message'   => $product['name'] . ' added to cart!',
        'cartCount' => getCartCount(),
        'subtotal'  => getCartSubtotal(),
    ]);
}

/**
 * Increases or decreases the quantity of an item already in the cart.
 */
function handleUpdateCart() {
    $key   = $_POST['key'] ?? '';
    $delta = (int)($_POST['delta'] ?? 0);

    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['quantity'] += $delta;

        // Remove the item completely if quantity drops to 0 or below
        if ($_SESSION['cart'][$key]['quantity'] <= 0) {
            unset($_SESSION['cart'][$key]);
        }
    }

    sendJson([
        'success'   => true,
        'cartCount' => getCartCount(),
        'subtotal'  => getCartSubtotal(),
    ]);
}

/**
 * Removes an item completely from the cart.
 */
function handleRemoveFromCart() {
    $key = $_POST['key'] ?? '';
    unset($_SESSION['cart'][$key]);

    sendJson([
        'success'   => true,
        'cartCount' => getCartCount(),
        'subtotal'  => getCartSubtotal(),
    ]);
}
