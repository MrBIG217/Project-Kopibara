<?php
// ============================================================
// pages/customer/checkout.php
// Calm 3-step guided Checkout (Dining -> Details -> Payment).
// ============================================================

require_once __DIR__ . '/../../includes/functions.php';

refreshCartFromDB();
$cart = getCart();
if (empty($cart)) {
    setFlash('error', 'Your bag is empty. Add items before checking out.');
    header('Location: menu.php');
    exit;
}

$user = currentUser();
if (!$user) {
    setFlash('error', 'Please sign in or create an account to continue to checkout.');
    header('Location: login.php?redirect=checkout.php');
    exit;
}

$user     = currentUser();
$subtotal = getCartSubtotal();
$promo    = getAppliedPromo();
$discount = getCartDiscount($subtotal);
$total    = max(0, $subtotal - $discount);
$errors   = [];

$maxPrep = 5;
foreach ($cart as $item) {
    $maxPrep = max($maxPrep, (int)($item['prep_minutes'] ?? 5));
}
$estPrepMins = min(60, $maxPrep + (getCartCount() * 2));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['customer_name'] ?? '');
    $email   = trim($_POST['customer_email'] ?? '');
    $phone   = trim($_POST['customer_phone'] ?? '');
    $type    = $_POST['order_type'] ?? 'pickup';
    $table   = trim($_POST['table_number'] ?? '');
    $payment = $_POST['payment_method'] ?? 'cash';
    $notes   = trim($_POST['notes'] ?? '');

    if ($type !== 'pickup' && $type !== 'dine_in') {
        $type = 'pickup';
    }
    if (!in_array($payment, ['cash', 'qr_ewallet', 'card'], true)) {
        $payment = 'cash';
    }
    if ($type === 'dine_in' && $table !== '') {
        $notes = "[Table: $table] " . $notes;
    }

    if ($name === '' || $email === '' || $phone === '') {
        $errors[] = 'Please fill in your name, email, and mobile number.';
    }

    if (empty($errors)) {
        $orderNumber = placeOrder($cart, $user, [
            'name'     => $name,
            'email'    => $email,
            'phone'    => $phone,
            'type'     => $type,
            'payment'  => $payment,
            'notes'    => $notes,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total'    => $total,
            'promo'    => $promo,
        ]);

        if ($orderNumber !== null) {
            $recent = $_SESSION['recent_orders'] ?? [];
            if (!in_array($orderNumber, $recent, true)) {
                array_unshift($recent, $orderNumber);
            }
            $_SESSION['recent_orders'] = array_slice($recent, 0, 5);

            unset($_SESSION['cart'], $_SESSION['promo']);

            setFlash('success', 'Yay! Order placed: ' . $orderNumber);
            header('Location: track.php?ref=' . urlencode($orderNumber));
            exit;
        }
        $errors[] = 'Could not place order. Please try again.';
    }
}

function placeOrder($cart, $user, $data) {
    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        $randomCode  = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $orderNumber = 'KPB-' . date('Ymd') . '-' . $randomCode;

        $maxPrep = 5;
        foreach ($cart as $item) {
            $maxPrep = max($maxPrep, (int)($item['prep_minutes'] ?? 5));
        }
        $estPrep = min(60, $maxPrep + (getCartCount() * 2));

        $stmt = $pdo->prepare("INSERT INTO orders
            (order_number, user_id, customer_name, customer_phone, customer_email,
             order_source, order_type, payment_method, payment_status, order_status,
             subtotal, discount, total, promo_code, notes, estimated_prep_minutes)
            VALUES (?, ?, ?, ?, ?, 'online', ?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, ?)");

        $stmt->execute([
            $orderNumber,
            $user['id'] ?? null,
            $data['name'],
            $data['phone'],
            $data['email'],
            $data['type'],
            $data['payment'],
            $data['subtotal'],
            $data['discount'],
            $data['total'],
            $data['promo']['code'] ?? null,
            $data['notes'] !== '' ? $data['notes'] : null,
            $estPrep,
        ]);

        $orderId = $pdo->lastInsertId();

        $itemStmt = $pdo->prepare("INSERT INTO order_items
            (order_id, product_id, product_name, size, sugar_level, ice_level,
             addons_json, unit_price, quantity, line_total, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)");

        foreach ($cart as $item) {
            $lineTotal = $item['unit_price'] * $item['quantity'];
            $itemStmt->execute([
                $orderId,
                $item['product_id'],
                $item['name'],
                $item['size'],
                $item['sugar_level'],
                $item['ice_level'],
                json_encode($item['addons']),
                $item['unit_price'],
                $item['quantity'],
                $lineTotal,
            ]);
        }

        $pdo->commit();
        return $orderNumber;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Checkout error: ' . $e->getMessage());
        return null;
    }
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/../../includes/header.php';

$selectedOrderType = $_POST['order_type'] ?? 'pickup';
$selectedPayment   = $_POST['payment_method'] ?? 'cash';
$initialStep       = !empty($errors) ? 2 : 1;
?>

<main class="container kb-main">
    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">Checkout</h1>
            <p class="kb-sub">Three quick steps and we&rsquo;ll start brewing.</p>
        </div>
        <a href="cart.php" class="kb-btn kb-btn-soft kb-btn-sm">&larr; Edit Bag</a>
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="kb-alert kb-alert-error" style="margin-bottom:18px;">
            <span><?= e($err) ?></span>
        </div>
    <?php endforeach; ?>

    <form method="POST" id="checkoutForm" class="kb-split" data-initial-step="<?= $initialStep ?>">
        <!-- Left: Guided 3-Step Card -->
        <div class="kb-card kb-card-lg">
            <div class="kb-step-bar" role="tablist">
                <button type="button" class="kb-step-pill" data-step-btn="1">1. Dining</button>
                <button type="button" class="kb-step-pill" data-step-btn="2">2. Your Info</button>
                <button type="button" class="kb-step-pill" data-step-btn="3">3. Payment</button>
            </div>

            <!-- Step 1: Dining -->
            <div class="kb-step-pane" data-step-pane="1">
                <h2 class="kb-card-title" style="margin-bottom:14px;">How would you like your order?</h2>

                <div class="kb-choice-grid" style="margin-bottom:16px;">
                    <label class="kb-choice-tile">
                        <input type="radio" name="order_type" value="pickup" <?= $selectedOrderType === 'pickup' ? 'checked' : '' ?>>
                        <span class="kb-choice-tile-box">
                            <strong>Counter Pickup</strong>
                            <span class="kb-hint">Grab &amp; go at the bar</span>
                        </span>
                    </label>

                    <label class="kb-choice-tile">
                        <input type="radio" name="order_type" value="dine_in" <?= $selectedOrderType === 'dine_in' ? 'checked' : '' ?>>
                        <span class="kb-choice-tile-box">
                            <strong>Dine-In</strong>
                            <span class="kb-hint">Brought to your table</span>
                        </span>
                    </label>
                </div>

                <div class="kb-field" id="tableField" style="display:<?= $selectedOrderType === 'dine_in' ? 'block' : 'none' ?>;">
                    <label class="kb-label" for="table_number">
                        <span>Table Number</span>
                        <span class="kb-hint">Optional</span>
                    </label>
                    <input type="text" id="table_number" name="table_number" class="kb-input" placeholder="e.g., Table 4" value="<?= e($_POST['table_number'] ?? '') ?>">
                </div>

                <div class="kb-field" style="margin-bottom:0;">
                    <label class="kb-label" for="order_notes">
                        <span>Notes for the Barista</span>
                        <span class="kb-hint">Optional</span>
                    </label>
                    <textarea id="order_notes" name="notes" rows="2" class="kb-input" placeholder="Allergies or extra requests..."><?= e($_POST['notes'] ?? '') ?></textarea>
                </div>

                <div class="kb-step-nav" style="justify-content:flex-end;">
                    <button type="button" class="kb-btn kb-btn-pink" data-next-step="2">Next: Your Info &rarr;</button>
                </div>
            </div>

            <!-- Step 2: Contact Info -->
            <div class="kb-step-pane" data-step-pane="2">
                <h2 class="kb-card-title" style="margin-bottom:14px;">Who is this order for?</h2>

                <div class="kb-field">
                    <label class="kb-label" for="customer_name">Full Name *</label>
                    <input type="text" id="customer_name" name="customer_name" class="kb-input" placeholder="Clara Santos" required value="<?= e($_POST['customer_name'] ?? ($user['name'] ?? '')) ?>">
                </div>

                <div class="kb-field">
                    <label class="kb-label" for="customer_email">Email *</label>
                    <input type="email" id="customer_email" name="customer_email" class="kb-input" placeholder="you@example.com" required value="<?= e($_POST['customer_email'] ?? ($user['email'] ?? '')) ?>">
                </div>

                <div class="kb-field" style="margin-bottom:0;">
                    <label class="kb-label" for="customer_phone">Mobile Number *</label>
                    <input type="text" id="customer_phone" name="customer_phone" class="kb-input" placeholder="+63 917 000 0000" required value="<?= e($_POST['customer_phone'] ?? ($user['phone'] ?? '')) ?>">
                </div>

                <div class="kb-step-nav">
                    <button type="button" class="kb-btn kb-btn-soft" data-prev-step="1">&larr; Back</button>
                    <button type="button" class="kb-btn kb-btn-pink" data-next-step="3">Next: Payment &rarr;</button>
                </div>
            </div>

            <!-- Step 3: Payment -->
            <div class="kb-step-pane" data-step-pane="3">
                <h2 class="kb-card-title" style="margin-bottom:14px;">Choose payment method</h2>

                <div class="kb-choice-grid">
                    <label class="kb-choice-tile">
                        <input type="radio" name="payment_method" value="cash" <?= $selectedPayment === 'cash' ? 'checked' : '' ?>>
                        <span class="kb-choice-tile-box">
                            <strong>Cash</strong>
                            <span class="kb-hint">Pay at counter</span>
                        </span>
                    </label>

                    <label class="kb-choice-tile">
                        <input type="radio" name="payment_method" value="qr_ewallet" <?= $selectedPayment === 'qr_ewallet' ? 'checked' : '' ?>>
                        <span class="kb-choice-tile-box">
                            <strong>QR / E-Wallet</strong>
                            <span class="kb-hint">GCash, Maya, QRPh</span>
                        </span>
                    </label>

                    <label class="kb-choice-tile">
                        <input type="radio" name="payment_method" value="card" <?= $selectedPayment === 'card' ? 'checked' : '' ?>>
                        <span class="kb-choice-tile-box">
                            <strong>Card</strong>
                            <span class="kb-hint">Credit or Debit</span>
                        </span>
                    </label>
                </div>

                <div class="kb-step-nav">
                    <button type="button" class="kb-btn kb-btn-soft" data-prev-step="2">&larr; Back</button>
                    <button type="submit" class="kb-btn kb-btn-pink kb-btn-lg">
                        Place Order &bull; <span class="tabular"><?= formatPriceDecimal($total) ?></span>
                    </button>
                </div>
                <div style="text-align: center;">
                <p style="font-size:0.8rem; color:var(--ink-muted); margin-top:14px;">
                    By placing your order, you agree to our
                    <a href="terms-of-service.php" target="_blank" rel="noopener" style="text-decoration:underline; font-weight:700;">Terms of Service</a>
                    and
                    <a href="terms-of-use.php" target="_blank" rel="noopener" style="text-decoration:underline; font-weight:700;">Terms of Use</a>.
                </p>
                </div>
                
            </div>
        </div>

        <!-- Right: Compact Order Summary -->
        <aside class="kb-card kb-sticky">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
                <h2 class="kb-card-title">Your Order</h2>
                <span class="kb-badge badge-peach">~<?= $estPrepMins ?> mins</span>
            </div>

            <div style="display:flex; flex-direction:column; gap:10px; padding-bottom:12px; border-bottom:1.5px dashed var(--border); margin-bottom:10px;">
                <?php foreach ($cart as $item): ?>
                    <div style="display:flex; justify-content:space-between; gap:10px; font-size:0.9rem;">
                        <span>
                            <strong><?= (int)$item['quantity'] ?>&times;</strong> <?= e($item['name']) ?>
                            <span style="display:block; font-size:0.78rem; color:var(--ink-muted);"><?= e($item['size']) ?></span>
                        </span>
                        <strong class="tabular"><?= formatPriceDecimal($item['unit_price'] * $item['quantity']) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="kb-summary-line">
                <span>Subtotal</span>
                <strong class="tabular"><?= formatPriceDecimal($subtotal) ?></strong>
            </div>

            <?php if ($discount > 0): ?>
                <div class="kb-summary-line" style="color:var(--mint-ink);">
                    <span>Promo (<?= e($promo['code']) ?>)</span>
                    <strong class="tabular">&minus;<?= formatPriceDecimal($discount) ?></strong>
                </div>
            <?php endif; ?>

            <div class="kb-summary-total">
                <span>Total</span>
                <span class="tabular"><?= formatPriceDecimal($total) ?></span>
            </div>
        </aside>
    </form>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
