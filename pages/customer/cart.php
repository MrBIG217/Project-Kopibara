<?php
// ============================================================
// pages/customer/cart.php
// Clean kawaii Shopping Bag with focused summary & single promo hint.
// ============================================================

require_once __DIR__ . '/../../includes/functions.php';
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['apply_promo'])) {
        $code = strtoupper(trim($_POST['promo_code'] ?? ''));
        $stmt = $pdo->prepare("SELECT * FROM promotions WHERE UPPER(code) = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$code]);
        $promo = $stmt->fetch();

        if ($promo) {
            $_SESSION['promo'] = $promo;
            setFlash('success', "Promo '{$promo['code']}' applied ({$promo['discount_percent']}% OFF)!");
        } else {
            setFlash('error', 'Promo code not found or inactive.');
        }
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['remove_promo'])) {
        unset($_SESSION['promo']);
        setFlash('success', 'Promo removed.');
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['clear_cart'])) {
        unset($_SESSION['cart'], $_SESSION['promo']);
        setFlash('success', 'Your bag is now empty.');
        header('Location: cart.php');
        exit;
    }
}

$pageTitle = 'Bag';
require_once __DIR__ . '/../../includes/header.php';

refreshCartFromDB();
$cart     = getCart();
$user     = currentUser();
$subtotal = getCartSubtotal();
$promo    = getAppliedPromo();
$discount = getCartDiscount($subtotal);
$total    = max(0, $subtotal - $discount);

$estPrepMins = 0;
if (!empty($cart)) {
    $maxPrep = 5;
    foreach ($cart as $item) {
        $maxPrep = max($maxPrep, (int)($item['prep_minutes'] ?? 5));
    }
    $estPrepMins = min(60, $maxPrep + (getCartCount() * 2));
}

$topPromo = $pdo->query("SELECT code, discount_percent FROM promotions WHERE is_active = 1 ORDER BY discount_percent DESC LIMIT 1")->fetch();
?>

<main class="container kb-main">
    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">Your Bag</h1>
            <p class="kb-sub">Review your treats before heading to checkout.</p>
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
            <a href="menu.php" class="kb-btn kb-btn-soft kb-btn-sm">&larr; Menu</a>
            <?php if (!empty($cart)): ?>
                <form method="POST" style="margin:0;">
                    <button type="submit" name="clear_cart" class="kb-btn kb-btn-danger" onclick="return confirm('Clear your bag?');">Clear</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($cart)): ?>
        <div class="kb-card kb-empty">
            <h2 class="kb-card-title" style="font-size:1.4rem;">Your bag is feeling light</h2>
            <p class="kb-sub" style="margin-bottom:20px;">Pick out a cozy drink or pastry to get started.</p>
            <a href="menu.php" class="kb-btn kb-btn-pink">Explore Menu &rarr;</a>
        </div>
    <?php else: ?>
        <div class="kb-split">
            <!-- Left: Cart Items -->
            <section class="kb-card">
                <?php foreach ($cart as $key => $item): ?>
                    <?php
                    $isDrink = ($item['sugar_level'] !== 'N/A');
                    $thumb   = getProductVisual([
                        'name'            => $item['name'],
                        'is_customizable' => $isDrink ? 1 : 0,
                    ]);
                    $opts = [$item['size']];
                    if ($isDrink) {
                        $opts[] = $item['sugar_level'] . ' Sugar';
                        $opts[] = $item['ice_level'];
                    }
                    if (!empty($item['addons'])) {
                        $opts[] = '+ ' . implode(', ', array_column($item['addons'], 'name'));
                    }
                    ?>
                    <div class="kb-cart-row">
                        <?php
                        $thumbIsPhoto = isRealProductPhoto($thumb);
                        $thumbFocus   = normalizeImageFocus($item['image_focus'] ?? '50% 50%');
                        ?>
                        <img src="<?= $thumb ?>" alt="<?= e($item['name']) ?>" class="kb-cart-thumb <?= $thumbIsPhoto ? 'is-photo' : '' ?>" <?= $thumbIsPhoto ? 'style="object-position:' . e($thumbFocus) . ';"' : '' ?>>

                        <div>
                            <a href="product.php?id=<?= (int)$item['product_id'] ?>" class="kb-card-title" style="font-size:1.05rem;">
                                <?= e($item['name']) ?>
                            </a>
                            <div style="font-size:0.82rem; color:var(--ink-muted); margin:3px 0 10px;">
                                <?= e(implode(' • ', $opts)) ?>
                            </div>

                            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                <div class="kb-qty">
                                    <button type="button" class="kb-qty-btn" onclick="updateCartItem('<?= e($key) ?>', -1)" aria-label="Decrease">&minus;</button>
                                    <span class="kb-qty-val"><?= (int)$item['quantity'] ?></span>
                                    <button type="button" class="kb-qty-btn" onclick="updateCartItem('<?= e($key) ?>', 1)" aria-label="Increase">+</button>
                                </div>
                                <button type="button" class="kb-btn kb-btn-danger" onclick="removeCartItem('<?= e($key) ?>')">Remove</button>
                            </div>
                        </div>

                        <strong class="tabular" style="font-size:1.05rem; color:var(--cocoa); text-align:right;">
                            <?= formatPriceDecimal($item['unit_price'] * $item['quantity']) ?>
                        </strong>
                    </div>
                <?php endforeach; ?>
            </section>

            <!-- Right: Clean Summary -->
            <aside class="kb-card kb-sticky">
                <h2 class="kb-card-title" style="margin-bottom:14px;">Summary</h2>

                <?php if (!$promo): ?>
                    <form method="POST" style="display:flex; gap:8px; margin-bottom:10px;">
                        <input type="text" name="promo_code" id="promoCodeInput" class="kb-input mono" placeholder="Promo code" style="text-transform:uppercase;" required>
                        <button type="submit" name="apply_promo" class="kb-btn kb-btn-soft kb-btn-sm">Apply</button>
                    </form>
                    <?php if ($topPromo): ?>
                        <div style="margin-bottom:14px;">
                            <button type="button"
                                    class="kb-badge badge-butter"
                                    style="border:none; cursor:pointer;"
                                    onclick="document.getElementById('promoCodeInput').value='<?= e($topPromo['code']) ?>';">
                                Tap to use <span class="mono"><?= e($topPromo['code']) ?></span> (<?= (int)$topPromo['discount_percent'] ?>% OFF)
                            </button>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <form method="POST" style="display:flex; justify-content:space-between; align-items:center; background:var(--mint-soft); color:var(--mint-ink); padding:9px 14px; border-radius:var(--radius-sm); margin-bottom:14px; font-size:0.86rem; font-weight:800;">
                        <span><span class="mono"><?= e($promo['code']) ?></span> &bull; <?= (int)$promo['discount_percent'] ?>% OFF</span>
                        <button type="submit" name="remove_promo" style="background:none; border:none; color:var(--danger-ink); font-weight:800; cursor:pointer;">Remove</button>
                    </form>
                <?php endif; ?>

                <div class="kb-summary-line">
                    <span>Subtotal (<?= getCartCount() ?>)</span>
                    <strong class="tabular"><?= formatPriceDecimal($subtotal) ?></strong>
                </div>

                <div class="kb-summary-line">
                    <span>Est. Prep</span>
                    <strong>~<?= $estPrepMins ?> mins</strong>
                </div>

                <?php if ($discount > 0): ?>
                    <div class="kb-summary-line" style="color:var(--mint-ink);">
                        <span>Discount</span>
                        <strong class="tabular">&minus;<?= formatPriceDecimal($discount) ?></strong>
                    </div>
                <?php endif; ?>

                <div class="kb-summary-total">
                    <span>Total</span>
                    <span class="tabular"><?= formatPriceDecimal($total) ?></span>
                </div>

                <?php if ($user): ?>
                <a href="checkout.php" class="kb-btn kb-btn-pink kb-btn-lg kb-btn-block" style="margin-top:18px;">
                    Checkout &rarr;
                </a>
                <?php else: ?>
                    <div style="margin-top:18px; padding-top:14px; border-top:1.5px dashed var(--border);">
                        <p style="font-size:0.82rem; color:var(--ink-muted); font-weight:700; text-align:center; margin-bottom:10px;">
                            Sign in or create a free account to place your order.
                        </p>
                        <a href="login.php?redirect=checkout.php" class="kb-btn kb-btn-pink kb-btn-lg kb-btn-block">
                            Sign In to Checkout &rarr;
                        </a>
                        <a href="login.php?redirect=checkout.php&amp;tab=register" class="kb-btn kb-btn-soft kb-btn-sm kb-btn-block" style="margin-top:8px;">
                            Create Account
                        </a>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
