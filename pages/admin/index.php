<?php
// ============================================================
// pages/admin/index.php
// Module 8: Admin Dashboard
// Total sales, total orders, pending orders, bestselling products,
// recent transactions, and 7-day sales overview.
// ============================================================

require_once __DIR__ . '/../../includes/admin_auth.php';
$adminUser = requireStaffOrAdmin(true);

$pdo = getDB();

// 1. KPI Summary Metrics (excluding cancelled & rejected orders from revenue)

$salesRow = $pdo->query("
    SELECT
        COALESCE(SUM(
            CASE
                WHEN payment_status = 'paid'
                 AND order_status NOT IN ('cancelled', 'rejected')
                THEN total
                ELSE 0
            END
        ), 0) AS total_sales,

        COALESCE(SUM(
            CASE
                WHEN DATE(created_at) = CURDATE()
                 AND payment_status = 'paid'
                 AND order_status NOT IN ('cancelled', 'rejected')
                THEN total
                ELSE 0
            END
        ), 0) AS today_sales,

        COUNT(*) AS total_orders,

        SUM(CASE
            WHEN order_status = 'pending' THEN 1
            ELSE 0
        END) AS pending_orders,

        SUM(CASE
            WHEN order_source = 'online' THEN 1
            ELSE 0
        END) AS online_orders,

        SUM(CASE
            WHEN order_source = 'kiosk' THEN 1
            ELSE 0
        END) AS kiosk_orders

    FROM orders
")->fetch();


$totalSales    = (float)($salesRow['total_sales'] ?? 0);
$todaySales    = (float)($salesRow['today_sales'] ?? 0);
$totalOrders   = (int)($salesRow['total_orders'] ?? 0);
$pendingOrders = (int)($salesRow['pending_orders'] ?? 0);
$onlineOrders  = (int)($salesRow['online_orders'] ?? 0);
$kioskOrders   = (int)($salesRow['kiosk_orders'] ?? 0);

// Low-stock alert count from Inventory
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM inventory_items WHERE current_stock <= reorder_level")->fetchColumn();

// 2. Sales Overview (Last 7 Days)
$dailyRows = $pdo->query("
    SELECT
        DATE(created_at) AS sale_date,
        COALESCE(SUM(total), 0) AS daily_total,
        COUNT(*) AS order_count
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
      AND order_status NOT IN ('cancelled', 'rejected')
    GROUP BY DATE(created_at)
    ORDER BY sale_date ASC
")->fetchAll();

$salesByDate = [];
foreach ($dailyRows as $r) {
    $salesByDate[$r['sale_date']] = [
        'total' => (float)$r['daily_total'],
        'count' => (int)$r['order_count'],
    ];
}

$chartDays = [];
$maxDailySales = 100.0; // Minimum baseline so empty charts still scale cleanly
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $val = $salesByDate[$d]['total'] ?? 0.0;
    $cnt = $salesByDate[$d]['count'] ?? 0;
    if ($val > $maxDailySales) {
        $maxDailySales = $val;
    }
    $chartDays[] = [
        'date'  => $d,
        'label' => date('M d', strtotime($d)),
        'day'   => date('D', strtotime($d)),
        'total' => $val,
        'count' => $cnt,
    ];
}

// 3. Bestselling Products (Top 5 by quantity sold from valid orders)
$bestsellers = $pdo->query("
    SELECT
        oi.product_name,
        SUM(oi.quantity) AS units_sold,
        SUM(oi.line_total) AS revenue
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.order_status NOT IN ('cancelled', 'rejected')
    GROUP BY oi.product_name
    ORDER BY units_sold DESC, revenue DESC
    LIMIT 5
")->fetchAll();

// Fallback to catalog bestsellers if no orders have been placed yet
$isCatalogFallback = false;
if (empty($bestsellers)) {
    $isCatalogFallback = true;
    $bestsellers = $pdo->query("
        SELECT name AS product_name, 0 AS units_sold, base_price AS revenue
        FROM products
        WHERE is_bestseller = 1
        ORDER BY id ASC
        LIMIT 5
    ")->fetchAll();
}

// 4. Recent Transactions (Latest 8 orders)
$recentOrders = $pdo->query("
    SELECT id, order_number, customer_name, order_source, order_type, payment_method, order_status, total, created_at
    FROM orders
    ORDER BY created_at DESC
    LIMIT 8
")->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../../includes/admin_header.php';
?>

<main class="container kb-main" style="max-width: 1240px;">
    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">Café Overview</h1>
            <p class="kb-sub">Daily revenue, order volume, and kitchen activity at a glance.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="orders.php" class="kb-btn kb-btn-pink kb-btn-sm">Manage Orders &rarr;</a>
            <a href="kitchen.php" class="kb-btn kb-btn-soft kb-btn-sm">Kitchen Display</a>
            <a href="reports.php" class="kb-btn kb-btn-soft kb-btn-sm">Full Reports</a>
        </div>
    </div>

    <?php if ($lowStockCount > 0): ?>
        <div class="kb-alert kb-alert-error" style="margin-bottom:20px; justify-content:space-between; flex-wrap:wrap;">
            <span>Low-stock alert: <strong><?= $lowStockCount ?></strong> <?= $lowStockCount === 1 ? 'ingredient is' : 'ingredients are' ?> at or below reorder level.</span>
            <a href="inventory.php" class="kb-btn kb-btn-soft kb-btn-sm">Restock Inventory &rarr;</a>
        </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <section class="kb-kpi-grid">
        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Total Sales</span>
            <span class="kb-kpi-value tabular"><?= formatPriceDecimal($totalSales) ?></span>
            <span style="font-size:0.82rem; color:var(--mint-ink); font-weight:700;">
                Today: <?= formatPriceDecimal($todaySales) ?>
            </span>
        </div>

        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Total Orders</span>
            <span class="kb-kpi-value tabular"><?= number_format($totalOrders) ?></span>
            <span style="font-size:0.82rem; color:var(--ink-muted); font-weight:700;">
                Online: <?= $onlineOrders ?> &bull; Kiosk: <?= $kioskOrders ?>
            </span>
        </div>

        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Pending Orders</span>
            <span class="kb-kpi-value tabular" style="color:<?= $pendingOrders > 0 ? 'var(--pink-ink)' : 'var(--cocoa)' ?>;">
                <?= number_format($pendingOrders) ?>
            </span>
            <a href="orders.php?status=pending" style="font-size:0.82rem; color:var(--pink-ink); font-weight:800;">
                <?= $pendingOrders > 0 ? 'Review waiting orders &rarr;' : 'Queue is clear' ?>
            </a>
        </div>

        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Inventory Status</span>
            <span class="kb-kpi-value tabular"><?= $lowStockCount ?> <span style="font-size:1rem; font-weight:700; color:var(--ink-muted);">Low</span></span>
            <a href="inventory.php" style="font-size:0.82rem; color:var(--ink-muted); font-weight:700;">
                Open stock tracker &rarr;
            </a>
        </div>
    </section>

    <!-- Sales Overview Chart + Bestselling Products -->
    <section class="kb-two-col" style="margin-bottom:24px;">
        <!-- 7-Day Sales Overview -->
        <div class="kb-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; flex-wrap:wrap; gap:8px;">
                <div>
                    <h2 class="kb-card-title">Sales Overview (Last 7 Days)</h2>
                    <p style="font-size:0.82rem; color:var(--ink-muted);">Completed and active daily revenue</p>
                </div>
                <span class="kb-badge badge-peach">7-Day Trend</span>
            </div>

            <div style="display:grid; grid-template-columns:repeat(7, 1fr); gap:10px; align-items:end; height:210px; padding:16px 8px 6px; background:var(--surface-soft); border-radius:var(--radius-sm); border:1.5px solid var(--border);">
                <?php foreach ($chartDays as $day): ?>
                    <?php
                    $pct = $maxDailySales > 0 ? round(($day['total'] / $maxDailySales) * 100) : 0;
                    $barHeight = $day['total'] > 0 ? max(12, $pct) : 6;
                    $isToday = ($day['date'] === date('Y-m-d'));
                    ?>
                    <div style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end; gap:6px;">
                        <span class="tabular" style="font-size:0.72rem; font-weight:800; color:var(--ink-muted);">
                            <?= $day['total'] > 0 ? formatPrice($day['total']) : '₱0' ?>
                        </span>
                        <div title="<?= e($day['label']) ?>: <?= formatPriceDecimal($day['total']) ?> (<?= $day['count'] ?> orders)"
                             style="width:100%; max-width:38px; height:<?= $barHeight ?>%; border-radius:10px 10px 6px 6px; background:<?= $isToday ? 'var(--pink)' : 'var(--peach)' ?>; transition:height 0.3s ease;">
                        </div>
                        <div style="text-align:center; line-height:1.15;">
                            <div style="font-size:0.76rem; font-weight:800; color:<?= $isToday ? 'var(--pink-ink)' : 'var(--ink)' ?>;"><?= e($day['day']) ?></div>
                            <div style="font-size:0.68rem; color:var(--ink-subtle);"><?= e($day['label']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Bestselling Products -->
        <div class="kb-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <div>
                    <h2 class="kb-card-title">Bestselling Products</h2>
                    <p style="font-size:0.82rem; color:var(--ink-muted);">
                        <?= $isCatalogFallback ? 'Featured menu bestsellers (awaiting sales)' : 'Top ordered items by quantity' ?>
                    </p>
                </div>
                <a href="products.php" class="kb-btn kb-btn-soft kb-btn-sm">Menu</a>
            </div>

            <?php if (empty($bestsellers)): ?>
                <p class="kb-sub">No product data available yet.</p>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:10px;">
                    <?php foreach ($bestsellers as $idx => $item): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 12px; border-radius:var(--radius-sm); background:var(--surface-soft); border:1.5px solid var(--border);">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span class="kb-badge <?= $idx === 0 ? 'badge-butter' : 'badge-neutral' ?>">#<?= $idx + 1 ?></span>
                                <div>
                                    <div style="font-weight:800; font-size:0.92rem; color:var(--cocoa);"><?= e($item['product_name']) ?></div>
                                    <div style="font-size:0.78rem; color:var(--ink-muted);">
                                        <?= $isCatalogFallback ? 'Catalog price: ' . formatPrice($item['revenue']) : (int)$item['units_sold'] . ' sold' ?>
                                    </div>
                                </div>
                            </div>
                            <strong class="tabular" style="font-size:0.92rem; color:var(--cocoa);">
                                <?= formatPriceDecimal($item['revenue']) ?>
                            </strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Recent Transactions -->
    <section class="kb-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
            <div>
                <h2 class="kb-card-title">Recent Transactions</h2>
                <p style="font-size:0.82rem; color:var(--ink-muted);">Latest incoming and completed customer orders</p>
            </div>
            <a href="orders.php" class="kb-btn kb-btn-soft kb-btn-sm">View All Orders &rarr;</a>
        </div>

        <?php if (empty($recentOrders)): ?>
            <div style="text-align:center; padding:32px 16px;">
                <h3 class="kb-card-title" style="margin-top:8px;">No transactions recorded yet</h3>
                <p class="kb-sub" style="margin-bottom:14px;">Place a test order from the storefront or kiosk to see live sales data here.</p>
                <a href="<?= CUSTOMER_URL ?>/menu.php" class="kb-btn kb-btn-pink kb-btn-sm">Open Customer Menu &rarr;</a>
            </div>
        <?php else: ?>
            <div class="kb-table-wrap">
                <table class="kb-table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Source</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Time</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $ord): ?>
                            <?php $meta = getOrderStatusMeta($ord['order_status']); ?>
                            <tr>
                                <td><strong class="mono"><?= e($ord['order_number']) ?></strong></td>
                                <td>
                                    <div style="font-weight:700;"><?= e($ord['customer_name']) ?></div>
                                    <div style="font-size:0.78rem; color:var(--ink-muted);"><?= e(ucfirst(str_replace('_', ' ', $ord['order_type']))) ?></div>
                                </td>
                                <td>
                                    <span class="kb-badge <?= $ord['order_source'] === 'kiosk' ? 'badge-lavender' : 'badge-peach' ?>">
                                        <?= e(ucfirst($ord['order_source'])) ?>
                                    </span>
                                </td>
                                <td style="font-weight:700; font-size:0.84rem;"><?= e(strtoupper(str_replace('_', ' ', $ord['payment_method']))) ?></td>
                                <td><span class="kb-badge <?= $meta['class'] ?>"><?= e($meta['label']) ?></span></td>
                                <td><strong class="tabular"><?= formatPriceDecimal($ord['total']) ?></strong></td>
                                <td style="font-size:0.82rem; color:var(--ink-muted);"><?= date('M d, h:i A', strtotime($ord['created_at'])) ?></td>
                                <td style="text-align:right;">
                                    <a href="orders.php?view=<?= (int)$ord['id'] ?>" class="kb-btn kb-btn-soft kb-btn-sm">Inspect</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>