<?php
// ============================================================
// pages/admin/orders.php
// Module 9: Order Management Page
// Manage online & kiosk orders, view full item details, and
// accept, reject, cancel, or update order/payment statuses.
// ============================================================

require_once __DIR__ . '/../../includes/admin_auth.php';
$adminUser = requireStaffOrAdmin(false); // Accessible by both Admin and Staff

$pdo = getDB();

function getNextOrderAction($status) {
    $flow = [
        'pending'   => ['next' => 'accepted',  'label' => 'Confirm Order',    'btn' => 'kb-btn-pink'],
        'accepted'  => ['next' => 'preparing', 'label' => 'Start Brewing',    'btn' => 'kb-btn-primary'],
        'preparing' => ['next' => 'ready',     'label' => 'Mark Ready!',      'btn' => 'kb-btn-pink'],
        'ready'     => ['next' => 'completed', 'label' => 'Complete & Paid',  'btn' => 'kb-btn-soft'],
    ];
    return $flow[$status] ?? null;
}

// Handle Order Status & Payment Status Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($orderId > 0 && $action === 'update_status') {
        $newStatus = $_POST['new_status'] ?? '';
        $allowed   = ['pending', 'accepted', 'preparing', 'ready', 'completed', 'cancelled', 'rejected'];

        if (in_array($newStatus, $allowed, true)) {
            if ($newStatus === 'completed') {
                $stmt = $pdo->prepare("UPDATE orders SET order_status = ?, payment_status = 'paid' WHERE id = ?");
                $stmt->execute([$newStatus, $orderId]);
            } else {
                $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
                $stmt->execute([$newStatus, $orderId]);
            }
            setFlash('success', 'Order status updated to ' . ucfirst($newStatus) . '.');
        }
    } elseif ($orderId > 0 && $action === 'toggle_payment') {
        $payStatus = $_POST['payment_status'] ?? 'paid';
        if (in_array($payStatus, ['pending', 'paid', 'refunded'], true)) {
            $stmt = $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?");
            $stmt->execute([$payStatus, $orderId]);
            setFlash('success', 'Payment marked as ' . strtoupper($payStatus) . '.');
        }
    }

    // Preserve active query filters on redirect
    $qs = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
    header('Location: orders.php' . $qs);
    exit;
}

// Filters
$sourceFilter = $_GET['source'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery  = trim($_GET['q'] ?? '');
$inspectId    = (int)($_GET['view'] ?? 0);

$where  = [];
$params = [];

if (in_array($sourceFilter, ['online', 'kiosk'], true)) {
    $where[]  = 'order_source = ?';
    $params[] = $sourceFilter;
}

if (in_array($statusFilter, ['pending', 'accepted', 'preparing', 'ready', 'completed', 'cancelled', 'rejected'], true)) {
    $where[]  = 'order_status = ?';
    $params[] = $statusFilter;
}

if ($searchQuery !== '') {
    $where[]  = '(order_number LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)';
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}

$sql = "SELECT * FROM orders";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY FIELD(order_status, 'pending', 'accepted', 'preparing', 'ready', 'completed', 'cancelled', 'rejected'), created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Status counts for quick pills
$countsRow = $pdo->query("
    SELECT
        COUNT(*) AS all_count,
        SUM(CASE WHEN order_status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN order_status IN ('accepted', 'preparing') THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN order_status = 'ready' THEN 1 ELSE 0 END) AS ready_count,
        SUM(CASE WHEN order_source = 'online' THEN 1 ELSE 0 END) AS online_count,
        SUM(CASE WHEN order_source = 'kiosk' THEN 1 ELSE 0 END) AS kiosk_count
    FROM orders
")->fetch();

// Fetch single order details if inspecting
$inspectedOrder = null;
$inspectedItems = [];
if ($inspectId > 0) {
    $oStmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $oStmt->execute([$inspectId]);
    $inspectedOrder = $oStmt->fetch();

    if ($inspectedOrder) {
        $iStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $iStmt->execute([$inspectId]);
        $inspectedItems = $iStmt->fetchAll();
    }
}

function buildOrdersUrl($overrides = []) {
    $q = array_merge([
        'source' => $_GET['source'] ?? 'all',
        'status' => $_GET['status'] ?? 'all',
        'q'      => trim($_GET['q'] ?? ''),
        'view'   => $_GET['view'] ?? '',
    ], $overrides);

    $clean = [];
    if ($q['source'] !== '' && $q['source'] !== 'all') $clean['source'] = $q['source'];
    if ($q['status'] !== '' && $q['status'] !== 'all') $clean['status'] = $q['status'];
    if ($q['q'] !== '') $clean['q'] = $q['q'];
    if ($q['view'] !== '' && (int)$q['view'] > 0) $clean['view'] = (int)$q['view'];

    return 'orders.php' . (empty($clean) ? '' : '?' . http_build_query($clean));
}

$pageTitle = 'Order Management';
require_once __DIR__ . '/../../includes/admin_header.php';
?>

<main class="container kb-main" style="max-width: 1240px;">
    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">Order Management</h1>
            <p class="kb-sub">Review incoming online &amp; kiosk orders, inspect drink specs, and update order statuses.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="kitchen.php" class="kb-btn kb-btn-pink kb-btn-sm">Open Kitchen Display &rarr;</a>
        </div>
    </div>

    <!-- Source & Status Filter Bar -->
    <div class="kb-card" style="margin-bottom:20px; padding:16px 20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
            <!-- Order Source Pills -->
            <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                <span style="font-size:0.78rem; font-weight:800; color:var(--ink-muted); text-transform:uppercase; margin-right:4px;">Source:</span>
                <a href="<?= e(buildOrdersUrl(['source' => 'all', 'view' => ''])) ?>"
                   class="kb-chip-toggle <?= $sourceFilter === 'all' ? 'active' : '' ?>">
                    All (<?= (int)$countsRow['all_count'] ?>)
                </a>
                <a href="<?= e(buildOrdersUrl(['source' => 'online', 'view' => ''])) ?>"
                   class="kb-chip-toggle <?= $sourceFilter === 'online' ? 'active' : '' ?>">
                    Online (<?= (int)$countsRow['online_count'] ?>)
                </a>
                <a href="<?= e(buildOrdersUrl(['source' => 'kiosk', 'view' => ''])) ?>"
                   class="kb-chip-toggle <?= $sourceFilter === 'kiosk' ? 'active' : '' ?>">
                    Kiosk (<?= (int)$countsRow['kiosk_count'] ?>)
                </a>
            </div>

            <!-- Search Box -->
            <form method="GET" action="orders.php" style="display:flex; gap:8px; min-width:260px;">
                <?php if ($sourceFilter !== 'all'): ?>
                    <input type="hidden" name="source" value="<?= e($sourceFilter) ?>">
                <?php endif; ?>
                <?php if ($statusFilter !== 'all'): ?>
                    <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                <?php endif; ?>
                <input type="text" name="q" class="kb-input" style="padding:8px 14px; border-radius:var(--radius-pill);" placeholder="Order # or customer..." value="<?= e($searchQuery) ?>">
                <button type="submit" class="kb-btn kb-btn-primary kb-btn-sm">Find</button>
                <?php if ($sourceFilter !== 'all' || $statusFilter !== 'all' || $searchQuery !== ''): ?>
                    <a href="orders.php" class="kb-btn kb-btn-ghost kb-btn-sm">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Order Status Pills -->
        <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
            <span style="font-size:0.78rem; font-weight:800; color:var(--ink-muted); text-transform:uppercase; margin-right:4px;">Status:</span>
            <?php
            $statusTabs = [
                'all'       => 'All',
                'pending'   => 'Received (' . (int)$countsRow['pending_count'] . ')',
                'accepted'  => 'Confirmed',
                'preparing' => 'Brewing',
                'ready'     => 'Ready (' . (int)$countsRow['ready_count'] . ')',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
                'rejected'  => 'Declined',
            ];
            foreach ($statusTabs as $key => $label):
            ?>
                <a href="<?= e(buildOrdersUrl(['status' => $key, 'view' => ''])) ?>"
                   class="kb-chip-toggle <?= $statusFilter === $key ? 'active' : '' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Split Layout when Inspecting an Order, Full Width Otherwise -->
    <div class="<?= $inspectedOrder ? 'kb-two-col' : '' ?>">
        <!-- Orders Table -->
        <section class="kb-card">
            <?php if (empty($orders)): ?>
                <div style="text-align:center; padding:36px 16px;">
                    <h2 class="kb-card-title" style="margin-top:8px;">No matching orders</h2>
                    <p class="kb-sub">Try clearing your filters or wait for new customer orders to arrive.</p>
                </div>
            <?php else: ?>
                <div class="kb-table-wrap">
                    <table class="kb-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Source</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): ?>
                                <?php
                                $meta       = getOrderStatusMeta($ord['order_status']);
                                $isSelected = ($inspectedOrder && (int)$inspectedOrder['id'] === (int)$ord['id']);
                                ?>
                                <tr style="<?= $isSelected ? 'background:var(--pink-soft);' : '' ?>">
                                    <td>
                                        <a href="<?= e(buildOrdersUrl(['view' => $ord['id']])) ?>" class="mono" style="font-weight:800; color:var(--cocoa); text-decoration:underline;">
                                            <?= e($ord['order_number']) ?>
                                        </a>
                                        <div style="font-size:0.75rem; color:var(--ink-muted);">
                                            <?= date('M d, h:i A', strtotime($ord['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight:800;"><?= e($ord['customer_name']) ?></div>
                                        <div style="font-size:0.78rem; color:var(--ink-muted);">
                                            <?= e(ucfirst(str_replace('_', ' ', $ord['order_type']))) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="kb-badge <?= $ord['order_source'] === 'kiosk' ? 'badge-lavender' : 'badge-peach' ?>">
                                            <?= e(ucfirst($ord['order_source'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="tabular"><?= formatPriceDecimal($ord['total']) ?></strong>
                                        <div style="font-size:0.72rem; font-weight:800; color:<?= $ord['payment_status'] === 'paid' ? 'var(--mint-ink)' : 'var(--ink-muted)' ?>;">
                                            <?= e(strtoupper($ord['payment_status'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="kb-badge <?= $meta['class'] ?>"><?= e($meta['label']) ?></span>
                                    </td>
                                    <?php $nextAction = getNextOrderAction($ord['order_status']); ?>
                                    <td>
                                        <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                            <?php if ($nextAction): ?>
                                                <form method="POST" style="margin:0;">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="order_id" value="<?= (int)$ord['id'] ?>">
                                                    <input type="hidden" name="new_status" value="<?= e($nextAction['next']) ?>">
                                                    <button type="submit"
                                                            class="kb-btn <?= $nextAction['btn'] ?> kb-btn-sm"
                                                            <?= $ord['order_status'] === 'ready' ? 'style="border-color:var(--mint); color:var(--mint-ink);"' : '' ?>>
                                                        <?= e($nextAction['label']) ?> &rarr;
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <a href="<?= e(buildOrdersUrl(['view' => $ord['id']])) ?>" class="kb-btn kb-btn-soft kb-btn-sm">
                                                <?= $isSelected ? 'Viewing' : 'Details' ?>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Order Details Drawer / Card -->
        <?php if ($inspectedOrder): ?>
            <?php $dMeta = getOrderStatusMeta($inspectedOrder['order_status']); ?>
            <!-- Order Details Drawer / Card -->
        <?php if ($inspectedOrder): ?>
            <?php
            $dMeta      = getOrderStatusMeta($inspectedOrder['order_status']);
            $drawerNext = getNextOrderAction($inspectedOrder['order_status']);
            $flowSteps  = [
                'pending'   => 'Received',
                'accepted'  => 'Confirmed',
                'preparing' => 'Brewing',
                'ready'     => 'Ready',
                'completed' => 'Done',
            ];
            $flowKeys     = array_keys($flowSteps);
            $currentStage = array_search($inspectedOrder['order_status'], $flowKeys, true);
            ?>
            <aside id="orderInspectorDrawer" class="kb-card" style="position:sticky; top:90px;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; padding-bottom:14px; border-bottom:1.5px dashed var(--border);">
                    <div>
                        <div style="display:flex; gap:6px; align-items:center; margin-bottom:4px;">
                            <span class="kb-badge <?= $dMeta['class'] ?>"><?= e($dMeta['label']) ?></span>
                            <span class="kb-badge <?= $inspectedOrder['order_source'] === 'kiosk' ? 'badge-lavender' : 'badge-peach' ?>">
                                <?= e(ucfirst($inspectedOrder['order_source'])) ?>
                            </span>
                        </div>
                        <h2 class="mono" style="font-size:1.2rem; color:var(--cocoa);"><?= e($inspectedOrder['order_number']) ?></h2>
                    </div>
                    <a href="<?= e(buildOrdersUrl(['view' => ''])) ?>" class="kb-btn kb-btn-ghost kb-btn-sm">Close &times;</a>
                </div>

                <!-- Mini 5-Step Progress Indicator -->
                <?php if ($currentStage !== false): ?>
                    <div style="display:grid; grid-template-columns:repeat(5, 1fr); gap:4px; margin:14px 0 6px;">
                        <?php $stepNum = 0; foreach ($flowSteps as $label): ?>
                            <?php
                            $isDone   = ($stepNum < $currentStage) || ($inspectedOrder['order_status'] === 'completed' && $stepNum === $currentStage);
                            $isActive = ($stepNum === $currentStage && $inspectedOrder['order_status'] !== 'completed');
                            $bg       = $isDone ? 'var(--mint-soft)' : ($isActive ? 'var(--peach-soft)' : 'var(--surface-soft)');
                            $fg       = $isDone ? 'var(--mint-ink)'  : ($isActive ? 'var(--peach-ink)'  : 'var(--ink-subtle)');
                            $bd       = $isDone ? 'var(--mint)'      : ($isActive ? 'var(--peach)'      : 'var(--border)');
                            $stepNum++;
                            ?>
                            <div style="text-align:center; padding:6px 2px; border-radius:10px; background:<?= $bg ?>; color:<?= $fg ?>; border:1.5px solid <?= $bd ?>; font-size:0.68rem; font-weight:800;">
                                <?= $isDone ? '&#10003; ' : '' ?><?= e($label) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="kb-alert kb-alert-error" style="margin:14px 0 6px; padding:8px 12px; font-size:0.82rem;">
                        <span>This order is <?= e(strtolower($dMeta['label'])) ?>.</span>
                    </div>
                <?php endif; ?>

                <!-- Customer & Order Info -->
                <div style="margin:12px 0; padding:12px 14px; border-radius:var(--radius-sm); background:var(--surface-soft); font-size:0.86rem; display:flex; flex-direction:column; gap:5px;">
                    <div><strong>Customer:</strong> <?= e($inspectedOrder['customer_name']) ?></div>
                    <div><strong>Contact:</strong> <?= e($inspectedOrder['customer_phone']) ?> &bull; <?= e($inspectedOrder['customer_email']) ?></div>
                    <div><strong>Service:</strong> <?= e(ucfirst(str_replace('_', ' ', $inspectedOrder['order_type']))) ?></div>
                    <div><strong>Payment:</strong> <?= e(strtoupper(str_replace('_', ' ', $inspectedOrder['payment_method']))) ?> (<?= e(strtoupper($inspectedOrder['payment_status'])) ?>)</div>
                    <div><strong>Placed:</strong> <?= date('M d, Y • h:i A', strtotime($inspectedOrder['created_at'])) ?></div>
                </div>

                <?php if (!empty($inspectedOrder['notes'])): ?>
                    <div style="padding:10px 12px; border-radius:var(--radius-sm); background:var(--butter-soft); color:var(--butter-ink); font-size:0.84rem; font-weight:700; margin-bottom:14px;">
                        Note: <?= e($inspectedOrder['notes']) ?>
                    </div>
                <?php endif; ?>

                <!-- Itemized Drinks & Food -->
                <h3 class="kb-card-title" style="font-size:1rem; margin-bottom:8px;">Order Items (<?= count($inspectedItems) ?>)</h3>
                <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:14px;">
                    <?php foreach ($inspectedItems as $item): ?>
                        <?php
                        $addons  = json_decode($item['addons_json'] ?? '[]', true);
                        $isDrink = (($item['sugar_level'] ?? 'N/A') !== 'N/A');
                        ?>
                        <div style="padding:10px 12px; border-radius:var(--radius-sm); border:1.5px solid var(--border); display:flex; justify-content:space-between; gap:10px;">
                            <div>
                                <div style="font-weight:800; font-size:0.9rem;">
                                    <?= (int)$item['quantity'] ?>&times; <?= e($item['product_name']) ?>
                                </div>
                                <div style="font-size:0.78rem; color:var(--ink-muted);">
                                    <?= e($item['size']) ?>
                                    <?= $isDrink ? ' • ' . e($item['sugar_level']) . ' Sugar • ' . e($item['ice_level']) : '' ?>
                                    <?= (is_array($addons) && !empty($addons)) ? ' • +' . e(implode(', ', array_column($addons, 'name'))) : '' ?>
                                </div>
                            </div>
                            <strong class="tabular" style="font-size:0.9rem;"><?= formatPriceDecimal($item['line_total']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Totals -->
                <div style="padding-top:10px; border-top:1.5px dashed var(--border); margin-bottom:16px; font-size:0.9rem;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                        <span style="color:var(--ink-muted);">Subtotal</span>
                        <strong class="tabular"><?= formatPriceDecimal($inspectedOrder['subtotal']) ?></strong>
                    </div>
                    <?php if ((float)$inspectedOrder['discount'] > 0): ?>
                        <div style="display:flex; justify-content:space-between; margin-bottom:4px; color:var(--mint-ink);">
                            <span>Discount <?= $inspectedOrder['promo_code'] ? '(' . e($inspectedOrder['promo_code']) . ')' : '' ?></span>
                            <strong class="tabular">&minus;<?= formatPriceDecimal($inspectedOrder['discount']) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div style="display:flex; justify-content:space-between; font-size:1.1rem; font-weight:800; color:var(--cocoa); margin-top:6px;">
                        <span>Total</span>
                        <span class="tabular"><?= formatPriceDecimal($inspectedOrder['total']) ?></span>
                    </div>
                </div>

                <!-- Primary Next-Step & Payment Controls -->
                <div style="display:flex; flex-direction:column; gap:8px;">
                    <?php if ($drawerNext): ?>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?= (int)$inspectedOrder['id'] ?>">
                            <input type="hidden" name="new_status" value="<?= e($drawerNext['next']) ?>">
                            <button type="submit"
                                    class="kb-btn <?= $drawerNext['btn'] ?> kb-btn-block"
                                    <?= $inspectedOrder['order_status'] === 'ready' ? 'style="border-color:var(--mint); color:var(--mint-ink);"' : '' ?>>
                                <?= e($drawerNext['label']) ?> &rarr;
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($inspectedOrder['payment_status'] !== 'paid'): ?>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="action" value="toggle_payment">
                            <input type="hidden" name="order_id" value="<?= (int)$inspectedOrder['id'] ?>">
                            <input type="hidden" name="payment_status" value="paid">
                            <button type="submit" class="kb-btn kb-btn-soft kb-btn-sm kb-btn-block">
                                &#10003; Mark Payment as Paid
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- Collapsible Manual Override & Danger Zone -->
                    <details style="margin-top:8px; padding-top:12px; border-top:1.5px dashed var(--border);">
                        <summary style="font-size:0.8rem; font-weight:800; color:var(--ink-muted); cursor:pointer; user-select:none;">
                            Manual Override / Cancel Order
                        </summary>
                        <div style="display:flex; flex-direction:column; gap:8px; margin-top:10px;">
                            <form method="POST" style="display:flex; gap:8px; margin:0;">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?= (int)$inspectedOrder['id'] ?>">
                                <select name="new_status" class="kb-select" style="flex:1;">
                                    <?php foreach (['pending', 'accepted', 'preparing', 'ready', 'completed', 'cancelled', 'rejected'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $inspectedOrder['order_status'] === $st ? 'selected' : '' ?>>
                                            <?= e(getOrderStatusMeta($st)['label']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="kb-btn kb-btn-primary kb-btn-sm">Save</button>
                            </form>

                            <?php if ($inspectedOrder['order_status'] === 'pending'): ?>
                                <form method="POST" style="margin:0;" onsubmit="return confirm('Decline this order?');">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= (int)$inspectedOrder['id'] ?>">
                                    <input type="hidden" name="new_status" value="rejected">
                                    <button type="submit" class="kb-btn kb-btn-danger kb-btn-block">Decline Order</button>
                                </form>
                            <?php elseif (in_array($inspectedOrder['order_status'], ['accepted', 'preparing', 'ready'], true)): ?>
                                <form method="POST" style="margin:0;" onsubmit="return confirm('Cancel this active order?');">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= (int)$inspectedOrder['id'] ?>">
                                    <input type="hidden" name="new_status" value="cancelled">
                                    <button type="submit" class="kb-btn kb-btn-danger kb-btn-block">Cancel Order</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </details>
                </div>
            </aside>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<script>
(function () {
    const drawer = document.getElementById('orderInspectorDrawer');

    // On mobile/tablet, scroll down to the drawer when inspecting an order
    if (drawer && window.innerWidth <= 860) {
        drawer.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Auto-refresh every 20s when no drawer is open (or while watching Received queue)
    const watchingPending = <?= json_encode($statusFilter === 'pending') ?>;
    if (!drawer || watchingPending) {
        setInterval(function () {
            const activeTag = document.activeElement ? document.activeElement.tagName : '';
            if (activeTag === 'INPUT' || activeTag === 'SELECT' || activeTag === 'TEXTAREA') {
                return; // Don't interrupt staff while typing or picking a filter
            }
            window.location.reload();
        }, 20000);
    }
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>