<?php
// ============================================================
// pages/customer/track.php
// Calm, focused Live Order Tracking & Digital Receipt.
// ============================================================

$pageTitle = 'Track Order';
require_once __DIR__ . '/../../includes/header.php';

$pdo   = getDB();
$ref   = trim($_GET['ref'] ?? '');
$order = null;
$items = [];

if ($ref !== '') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->execute([$ref]);
    $order = $stmt->fetch();

    if ($order) {
        $itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itemStmt->execute([$order['id']]);
        $items = $itemStmt->fetchAll();
    }
}

$steps = [
    'pending'   => 'Received',
    'accepted'  => 'Confirmed',
    'preparing' => 'Brewing',
    'ready'     => 'Ready!',
    'completed' => 'Done',
];
$stepOrder    = array_keys($steps);
$currentIndex = $order ? array_search($order['order_status'], $stepOrder, true) : false;

$recentOrders = [];
if (!$order) {
    $sessionRefs = $_SESSION['recent_orders'] ?? [];
    if (!empty($sessionRefs)) {
        $refStmt = $pdo->prepare("SELECT order_number, order_status, total, created_at FROM orders WHERE order_number = ?");
        foreach ($sessionRefs as $orderRef) {
            $refStmt->execute([$orderRef]);
            $found = $refStmt->fetch();
            if ($found) {
                $recentOrders[] = $found;
            }
        }
    } elseif (isLoggedIn()) {
        $recentStmt = $pdo->prepare("SELECT order_number, order_status, total, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 4");
        $recentStmt->execute([$_SESSION['user_id']]);
        $recentOrders = $recentStmt->fetchAll();
    }
}
?>

<main class="container kb-main">
    <div class="kb-page-head kb-no-print">
        <div>
            <h1 class="kb-title">Track Order</h1>
            <p class="kb-sub">Follow your drink status in real time.</p>
        </div>
        <?php if ($order): ?>
            <a href="track.php" class="kb-btn kb-btn-soft kb-btn-sm">Look Up Another</a>
        <?php else: ?>
            <a href="menu.php" class="kb-btn kb-btn-soft kb-btn-sm">Order More</a>
        <?php endif; ?>
    </div>

    <?php if (!$order): ?>
        <div class="kb-card kb-card-lg" style="max-width:540px; margin:0 auto;">
            <div style="text-align:center; margin-bottom:16px;">
                <?= getKawaiiMascotSvg(110) ?>
                <h2 class="kb-card-title" style="font-size:1.35rem; margin-top:6px;">Enter your order code</h2>
            </div>

            <form method="GET" action="track.php" style="display:flex; gap:8px; flex-wrap:wrap;">
                <input type="text"
                       name="ref"
                       class="kb-input mono"
                       style="flex:1; min-width:200px; text-transform:uppercase;"
                       placeholder="KPB-YYYYMMDD-XXXXX"
                       value="<?= e($ref) ?>"
                       required>
                <button type="submit" class="kb-btn kb-btn-pink">Track</button>
            </form>

            <?php if ($ref !== ''): ?>
                <div class="kb-alert kb-alert-error" style="margin-top:16px;">
                    <span>No order found for <strong class="mono"><?= e($ref) ?></strong>.</span>
                </div>
            <?php endif; ?>

            <?php if (!empty($recentOrders)): ?>
                <div style="margin-top:22px; padding-top:16px; border-top:1.5px dashed var(--border);">
                    <div style="font-size:0.82rem; font-weight:800; color:var(--ink-muted); margin-bottom:10px;">Recent Orders</div>
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <?php foreach ($recentOrders as $ro): ?>
                            <?php $meta = getOrderStatusMeta($ro['order_status']); ?>
                            <a href="track.php?ref=<?= urlencode($ro['order_number']) ?>"
                               style="display:flex; justify-content:space-between; align-items:center; padding:10px 14px; border-radius:var(--radius-sm); background:var(--surface-soft); border:1.5px solid var(--border);">
                                <span class="mono" style="font-weight:700; font-size:0.88rem;"><?= e($ro['order_number']) ?></span>
                                <span style="display:flex; align-items:center; gap:8px;">
                                    <span class="kb-badge <?= $meta['class'] ?>"><?= e($meta['label']) ?></span>
                                    <strong class="tabular" style="font-size:0.88rem;"><?= formatPriceDecimal($ro['total']) ?></strong>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php
        $statusMeta = getOrderStatusMeta($order['order_status']);
        $isFinished = in_array($order['order_status'], ['completed', 'cancelled', 'rejected'], true);
        ?>
        <div class="kb-card kb-card-lg" style="max-width:760px; margin:0 auto;">
            <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:14px; align-items:center; padding-bottom:18px; border-bottom:1.5px dashed var(--border);">
                <div>
                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
                        <span class="kb-badge <?= $statusMeta['class'] ?>"><?= e($statusMeta['label']) ?></span>
                        <?php if (!$isFinished): ?>
                            <span class="kb-badge badge-neutral">Auto-updating</span>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <h2 class="mono" style="font-size:1.35rem; color:var(--cocoa);"><?= e($order['order_number']) ?></h2>
                        <button type="button" class="kb-btn kb-btn-soft kb-btn-sm js-copy-ref kb-no-print" data-copy="<?= e($order['order_number']) ?>">Copy</button>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:12px;">
                    <span class="kb-badge badge-peach">~<?= (int)$order['estimated_prep_minutes'] ?> mins</span>
                    <button type="button" class="kb-btn kb-btn-soft kb-btn-sm kb-no-print" onclick="window.print()">Print</button>
                </div>
            </div>

            <?php if ($order['order_status'] === 'cancelled' || $order['order_status'] === 'rejected'): ?>
                <div class="kb-alert kb-alert-error">
                    <span>This order was <?= e($order['order_status']) ?>. Please ask our counter staff for help.</span>
                </div>
            <?php elseif ($order['order_status'] === 'ready'): ?>
                <div class="kb-alert kb-alert-success">
                    <span>Your order is ready! Please pick it up at the counter.</span>
                </div>
            <?php else: ?>
                <div class="kb-timeline" id="orderStepper" data-ref="<?= e($order['order_number']) ?>" data-status="<?= e($order['order_status']) ?>">
                    <?php
                    $stepIndex = 0;
                    foreach ($steps as $label):
                        $cls = '';
                        if ($currentIndex !== false) {
                            if ($stepIndex < $currentIndex || ($order['order_status'] === 'completed' && $stepIndex === $currentIndex)) {
                                $cls = 'done';
                            } elseif ($stepIndex === $currentIndex) {
                                $cls = 'active';
                            }
                        }
                        $stepIndex++;
                    ?>
                        <div class="kb-tl-step <?= $cls ?>">
                            <div class="kb-tl-dot"><?= $cls === 'done' ? '&#10003;' : $stepIndex ?></div>
                            <span><?= e($label) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="display:flex; flex-wrap:wrap; gap:16px; font-size:0.86rem; color:var(--ink-muted); background:var(--surface-soft); padding:12px 16px; border-radius:var(--radius-sm); margin-bottom:18px;">
                <span><strong>For:</strong> <?= e($order['customer_name']) ?></span>
                <span><strong>Type:</strong> <?= e(ucfirst(str_replace('_', ' ', $order['order_type']))) ?></span>
                <span><strong>Pay:</strong> <?= e(strtoupper(str_replace('_', ' ', $order['payment_method']))) ?></span>
                <span><strong>Time:</strong> <?= date('M d, h:i A', strtotime($order['created_at'])) ?></span>
            </div>

            <?php if (!empty($order['notes'])): ?>
                <div style="padding:10px 14px; border-radius:var(--radius-sm); background:var(--butter-soft); font-size:0.86rem; margin-bottom:18px;">
                    <strong>Note:</strong> <?= e($order['notes']) ?>
                </div>
            <?php endif; ?>

            <!-- Compact Receipt Items -->
            <?php foreach ($items as $item): ?>
                <?php
                $addons = json_decode($item['addons_json'] ?? '[]', true);
                $isDrink = (($item['sugar_level'] ?? 'N/A') !== 'N/A');
                ?>
                <div style="display:flex; justify-content:space-between; gap:12px; padding:10px 0; border-bottom:1.5px dashed var(--border); font-size:0.92rem;">
                    <div>
                        <strong><?= (int)$item['quantity'] ?>&times; <?= e($item['product_name']) ?></strong>
                        <div style="font-size:0.8rem; color:var(--ink-muted);">
                            <?= e($item['size']) ?>
                            <?= $isDrink ? ' • ' . e($item['sugar_level']) . ' • ' . e($item['ice_level']) : '' ?>
                            <?= (is_array($addons) && !empty($addons)) ? ' • +' . e(implode(', ', array_column($addons, 'name'))) : '' ?>
                        </div>
                    </div>
                    <strong class="tabular"><?= formatPriceDecimal($item['line_total']) ?></strong>
                </div>
            <?php endforeach; ?>

            <div style="margin-top:12px;">
                <?php if ((float)$order['discount'] > 0): ?>
                    <div class="kb-summary-line" style="color:var(--mint-ink);">
                        <span>Discount <?= $order['promo_code'] ? '(' . e($order['promo_code']) . ')' : '' ?></span>
                        <strong class="tabular">&minus;<?= formatPriceDecimal($order['discount']) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="kb-summary-total">
                    <span>Total</span>
                    <span class="tabular"><?= formatPriceDecimal($order['total']) ?></span>
                </div>
            </div>
        </div>

        <script>
        const stepper = document.getElementById('orderStepper');
        if (stepper) {
            const currentStatus = stepper.dataset.status;
            const isFinished = ['completed', 'cancelled', 'rejected'].includes(currentStatus);

            if (!isFinished) {
                setInterval(async function () {
                    try {
                        const url = BASE_URL + '/api/order_status.php?ref=' + encodeURIComponent(stepper.dataset.ref);
                        const response = await fetch(url);
                        const data = await response.json();
                        if (data.success && data.order.order_status !== currentStatus) {
                            window.location.reload();
                        }
                    } catch (e) {
                        console.error('Status check failed:', e);
                    }
                }, 10000);
            }
        }
        </script>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
