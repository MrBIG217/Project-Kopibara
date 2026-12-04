<?php
// ============================================================
// pages/admin/kitchen.php
// Module 10: Kitchen Order Display (KDS)
// Live animated barista queue: incoming orders, customer details,
// preparation status, Mark as Preparing / Ready, and Completion.
// ============================================================

require_once __DIR__ . '/../../includes/admin_auth.php';
$adminUser = requireStaffOrAdmin(false); // Accessible by both Admin and Staff

$pdo = getDB();

// Handle Barista Workflow Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId   = (int)($_POST['order_id'] ?? 0);
    $newStatus = $_POST['new_status'] ?? '';
    $allowed   = ['accepted', 'preparing', 'ready', 'completed'];

    if ($orderId > 0 && in_array($newStatus, $allowed, true)) {
        if ($newStatus === 'completed') {
            $stmt = $pdo->prepare("UPDATE orders SET order_status = 'completed', payment_status = 'paid' WHERE id = ?");
            $stmt->execute([$orderId]);
            setFlash('success', 'Order completed and handed off!');
        } else {
            $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $orderId]);
            setFlash('success', 'Ticket moved to ' . ucfirst($newStatus) . '.');
        }
    }

    $stage = $_GET['stage'] ?? 'active';
    header('Location: kitchen.php?stage=' . urlencode($stage));
    exit;
}

$stageFilter = $_GET['stage'] ?? 'active';

if ($stageFilter === 'completed') {
    $orders = $pdo->query("
        SELECT * FROM orders
        WHERE order_status = 'completed'
        ORDER BY updated_at DESC
        LIMIT 12
    ")->fetchAll();
} else {
    $stageFilter = 'active';
    $orders = $pdo->query("
        SELECT * FROM orders
        WHERE order_status IN ('pending', 'accepted', 'preparing', 'ready')
        ORDER BY FIELD(order_status, 'preparing', 'accepted', 'pending', 'ready'), created_at ASC
    ")->fetchAll();
}

// Fetch itemized drinks & pastries for all visible tickets in one query
$itemsByOrder = [];
if (!empty($orders)) {
    $orderIds     = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemStmt     = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders) ORDER BY id ASC");
    $itemStmt->execute($orderIds);

    foreach ($itemStmt->fetchAll() as $row) {
        $itemsByOrder[(int)$row['order_id']][] = $row;
    }
}

// Stage counters
$stageCounts = $pdo->query("
    SELECT
        SUM(CASE WHEN order_status IN ('pending', 'accepted') THEN 1 ELSE 0 END) AS incoming_count,
        SUM(CASE WHEN order_status = 'preparing' THEN 1 ELSE 0 END) AS preparing_count,
        SUM(CASE WHEN order_status = 'ready' THEN 1 ELSE 0 END) AS ready_count
    FROM orders
")->fetch();

$pageTitle = 'Kitchen Display';
require_once __DIR__ . '/../../includes/admin_header.php';
?>

<main class="container kb-main" style="max-width: 1240px;">
    <div class="kb-page-head">
        <div>
            <div style="display:flex; align-items:center; gap:10px;">
                <h1 class="kb-title">Kitchen Display</h1>
                <span class="kb-badge badge-pink" style="gap:7px;">
                    <span class="kb-live-dot"></span> Live Sync
                </span>
            </div>
            <p class="kb-sub">Tap tickets as you brew and assemble drinks. Auto-refreshes every 15 seconds.</p>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <a href="kitchen.php?stage=active" class="kb-chip-toggle <?= $stageFilter === 'active' ? 'active' : '' ?>">
                Active Queue (<?= (int)$stageCounts['incoming_count'] + (int)$stageCounts['preparing_count'] + (int)$stageCounts['ready_count'] ?>)
            </a>
            <a href="kitchen.php?stage=completed" class="kb-chip-toggle <?= $stageFilter === 'completed' ? 'active' : '' ?>">
                Recently Completed
            </a>
            <button type="button" class="kb-btn kb-btn-soft kb-btn-sm" onclick="window.location.reload()">Refresh Now</button>
        </div>
    </div>

    <!-- Barista Stage Counters -->
    <section class="kb-kpi-grid" style="grid-template-columns: repeat(3, 1fr);">
        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Incoming / Waiting</span>
            <span class="kb-kpi-value tabular"><?= (int)$stageCounts['incoming_count'] ?></span>
            <span style="font-size:0.8rem; color:var(--butter-ink); font-weight:700;">New tickets to start</span>
        </div>
        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Now Brewing</span>
            <span class="kb-kpi-value tabular" style="color:var(--peach-ink);"><?= (int)$stageCounts['preparing_count'] ?></span>
            <span style="font-size:0.8rem; color:var(--peach-ink); font-weight:700;">In progress at bar</span>
        </div>
        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Ready for Pickup</span>
            <span class="kb-kpi-value tabular" style="color:var(--mint-ink);"><?= (int)$stageCounts['ready_count'] ?></span>
            <span style="font-size:0.8rem; color:var(--mint-ink); font-weight:700;">Waiting at counter</span>
        </div>
    </section>

    <!-- Auto-refresh subtle progress bar -->
    <?php if ($stageFilter === 'active'): ?>
        <div style="height:4px; width:100%; background:var(--border); border-radius:999px; overflow:hidden; margin-bottom:20px;">
            <div id="kdsRefreshBar" style="height:100%; width:0%; background:var(--pink); transition:width 1s linear;"></div>
        </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="kb-card" style="text-align:center; padding:44px 20px;">
            <div class="kb-float" style="margin:0 auto 8px;"><?= getKawaiiMascotSvg(130) ?></div>
            <h2 class="kb-card-title" style="font-size:1.4rem;">All caught up at the bar!</h2>
            <p class="kb-sub">No <?= $stageFilter === 'active' ? 'active' : 'completed' ?> orders in the kitchen queue right now.</p>
        </div>
    <?php else: ?>
        <section class="kb-kds-grid">
            <?php foreach ($orders as $idx => $ord): ?>
                <?php
                $meta        = getOrderStatusMeta($ord['order_status']);
                $ticketItems = $itemsByOrder[(int)$ord['id']] ?? [];
                $minsElapsed = max(0, (int)round((time() - strtotime($ord['created_at'])) / 60));
                $stateClass  = 'is-pending';
                if ($ord['order_status'] === 'preparing') $stateClass = 'is-preparing';
                if ($ord['order_status'] === 'ready')     $stateClass = 'is-ready';
                $delay = min(0.4, $idx * 0.05);
                ?>
                <article class="kb-kds-ticket <?= $stateClass ?>" style="animation-delay: <?= $delay ?>s;">
                    <!-- Ticket Header -->
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; padding-bottom:12px; border-bottom:1.5px dashed var(--border);">
                        <div>
                            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-bottom:4px;">
                                <span class="kb-badge <?= $meta['class'] ?>">
                                    <?php if ($ord['order_status'] === 'preparing'): ?>
                                        <span class="kb-live-dot" style="width:7px; height:7px;"></span>
                                    <?php endif; ?>
                                    <?= e($meta['label']) ?>
                                </span>
                                <span class="kb-badge <?= $ord['order_source'] === 'kiosk' ? 'badge-lavender' : 'badge-peach' ?>">
                                    <?= e(ucfirst($ord['order_source'])) ?>
                                </span>
                            </div>
                            <div class="mono" style="font-weight:800; font-size:1.05rem; color:var(--cocoa);">
                                <?= e($ord['order_number']) ?>
                            </div>
                        </div>

                        <div style="text-align:right;">
                            <span class="kb-badge badge-neutral tabular"><?= $minsElapsed ?>m ago</span>
                            <div style="font-size:0.75rem; color:var(--ink-muted); margin-top:4px; font-weight:700;">
                                Est. <?= (int)$ord['estimated_prep_minutes'] ?>m
                            </div>
                        </div>
                    </div>

                    <!-- Customer & Service Type -->
                    <div style="padding:10px 12px; margin:12px 0; border-radius:var(--radius-sm); background:var(--surface-soft); font-size:0.85rem; display:flex; justify-content:space-between; align-items:center;">
                        <div>
                            <strong style="color:var(--cocoa);"><?= e($ord['customer_name']) ?></strong>
                            <div style="font-size:0.76rem; color:var(--ink-muted);"><?= e(ucfirst(str_replace('_', ' ', $ord['order_type']))) ?></div>
                        </div>
                        <span class="kb-badge <?= $ord['payment_status'] === 'paid' ? 'badge-mint' : 'badge-butter' ?>">
                            <?= e(strtoupper($ord['payment_status'])) ?>
                        </span>
                    </div>

                    <?php if (!empty($ord['notes'])): ?>
                        <div style="padding:8px 12px; border-radius:var(--radius-sm); background:var(--butter-soft); color:var(--butter-ink); font-size:0.82rem; font-weight:800; margin-bottom:12px;">
                            Note: <?= e($ord['notes']) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Drink & Food Checklist -->
                    <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:16px; flex:1;">
                        <?php foreach ($ticketItems as $item): ?>
                            <?php
                            $addons  = json_decode($item['addons_json'] ?? '[]', true);
                            $isDrink = (($item['sugar_level'] ?? 'N/A') !== 'N/A');
                            ?>
                            <div style="padding:9px 12px; border-radius:var(--radius-sm); border:1.5px solid var(--border); background:var(--surface);">
                                <div style="font-weight:800; font-size:0.95rem; color:var(--cocoa);">
                                    <?= (int)$item['quantity'] ?>&times; <?= e($item['product_name']) ?>
                                </div>
                                <div style="font-size:0.8rem; color:var(--ink-muted); font-weight:700; margin-top:2px;">
                                    <?= e($item['size']) ?>
                                    <?= $isDrink ? ' &bull; ' . e($item['sugar_level']) . ' Sugar &bull; ' . e($item['ice_level']) : '' ?>
                                </div>
                                <?php if (is_array($addons) && !empty($addons)): ?>
                                    <div style="font-size:0.78rem; color:var(--pink-ink); font-weight:800; margin-top:2px;">
                                        + <?= e(implode(', ', array_column($addons, 'name'))) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- One-Tap Barista Action Buttons -->
                    <div style="margin-top:auto;">
                        <?php if (in_array($ord['order_status'], ['pending', 'accepted'], true)): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                                <input type="hidden" name="new_status" value="preparing">
                                <button type="submit" class="kb-btn kb-btn-primary kb-btn-block">
                                    Start Preparing &rarr;
                                </button>
                            </form>
                        <?php elseif ($ord['order_status'] === 'preparing'): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                                <input type="hidden" name="new_status" value="ready">
                                <button type="submit" class="kb-btn kb-btn-pink kb-btn-block">
                                    Mark as Ready!
                                </button>
                            </form>
                        <?php elseif ($ord['order_status'] === 'ready'): ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                                <input type="hidden" name="new_status" value="completed">
                                <button type="submit" class="kb-btn kb-btn-soft kb-btn-block" style="border-color:var(--mint); color:var(--mint-ink);">
                                    &#10003; Complete &amp; Hand Off
                                </button>
                            </form>
                        <?php else: ?>
                            <div style="text-align:center; font-size:0.82rem; font-weight:800; color:var(--mint-ink); padding:8px; background:var(--mint-soft); border-radius:var(--radius-pill);">
                                &#10003; Completed at <?= date('h:i A', strtotime($ord['updated_at'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

<?php if ($stageFilter === 'active'): ?>
<script>
(function () {
    const bar = document.getElementById('kdsRefreshBar');
    const totalSeconds = 15;
    let elapsed = 0;

    setInterval(function () {
        elapsed += 1;
        if (bar) {
            bar.style.width = Math.min(100, (elapsed / totalSeconds) * 100) + '%';
        }
        if (elapsed >= totalSeconds) {
            window.location.reload();
        }
    }, 1000);
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>