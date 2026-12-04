<?php
// ============================================================
// pages/admin/reports.php
// Module 13: Sales and Reports Page
// Daily, weekly, and monthly sales, order statistics,
// bestselling products, revenue summary, and print/CSV export.
// ============================================================

require_once __DIR__ . '/../../includes/admin_auth.php';
$adminUser = requireStaffOrAdmin(true); // Admin only

$pdo = getDB();

// Determine Date Range Preset (daily, weekly, monthly, all, custom)
$period    = $_GET['period'] ?? 'monthly';
$startDate = trim($_GET['start'] ?? '');
$endDate   = trim($_GET['end'] ?? '');

if ($period === 'daily') {
    $startDate   = date('Y-m-d');
    $endDate     = date('Y-m-d');
    $periodLabel = 'Daily Sales Report (' . date('M d, Y') . ')';
} elseif ($period === 'weekly') {
    $startDate   = date('Y-m-d', strtotime('-6 days'));
    $endDate     = date('Y-m-d');
    $periodLabel = 'Weekly Sales Report (' . date('M d', strtotime($startDate)) . ' – ' . date('M d, Y') . ')';
} elseif ($period === 'custom' && $startDate !== '' && $endDate !== '') {
    $periodLabel = 'Custom Report (' . date('M d, Y', strtotime($startDate)) . ' – ' . date('M d, Y', strtotime($endDate)) . ')';
} elseif ($period === 'all') {
    $startDate   = '';
    $endDate     = '';
    $periodLabel = 'All-Time Sales Report';
} else {
    $period      = 'monthly';
    $startDate   = date('Y-m-01');
    $endDate     = date('Y-m-t');
    $periodLabel = 'Monthly Sales Report (' . date('F Y') . ')';
}

// Build reusable WHERE clause
$where  = [];
$params = [];
if ($startDate !== '' && $endDate !== '') {
    $where[]  = 'DATE(o.created_at) BETWEEN ? AND ?';
    $params[] = $startDate;
    $params[] = $endDate;
}
$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// 1. Revenue & Order Statistics Summary
$summaryStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_orders,
        SUM(CASE WHEN o.order_status NOT IN ('cancelled', 'rejected') THEN 1 ELSE 0 END) AS valid_orders,
        SUM(CASE WHEN o.order_status = 'completed' THEN 1 ELSE 0 END) AS completed_orders,
        SUM(CASE WHEN o.order_status IN ('cancelled', 'rejected') THEN 1 ELSE 0 END) AS cancelled_orders,
        SUM(CASE WHEN o.order_source = 'online' AND o.order_status NOT IN ('cancelled', 'rejected') THEN 1 ELSE 0 END) AS online_orders,
        SUM(CASE WHEN o.order_source = 'kiosk' AND o.order_status NOT IN ('cancelled', 'rejected') THEN 1 ELSE 0 END) AS kiosk_orders,
        COALESCE(SUM(CASE WHEN o.order_status NOT IN ('cancelled', 'rejected') THEN o.subtotal ELSE 0 END), 0) AS gross_sales,
        COALESCE(SUM(CASE WHEN o.order_status NOT IN ('cancelled', 'rejected') THEN o.discount ELSE 0 END), 0) AS total_discounts,
        COALESCE(SUM(CASE WHEN o.order_status NOT IN ('cancelled', 'rejected') THEN o.total ELSE 0 END), 0) AS net_revenue
    FROM orders o
    {$whereSql}
");
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

$totalOrders     = (int)($summary['total_orders'] ?? 0);
$validOrders     = (int)($summary['valid_orders'] ?? 0);
$completedOrders = (int)($summary['completed_orders'] ?? 0);
$cancelledOrders = (int)($summary['cancelled_orders'] ?? 0);
$onlineOrders    = (int)($summary['online_orders'] ?? 0);
$kioskOrders     = (int)($summary['kiosk_orders'] ?? 0);
$grossSales      = (float)($summary['gross_sales'] ?? 0);
$totalDiscounts  = (float)($summary['total_discounts'] ?? 0);
$netRevenue      = (float)($summary['net_revenue'] ?? 0);
$avgOrderValue   = $validOrders > 0 ? ($netRevenue / $validOrders) : 0.0;

// 2. Payment Method Breakdown
$payStmt = $pdo->prepare("
    SELECT
        o.payment_method,
        COUNT(*) AS order_count,
        COALESCE(SUM(o.total), 0) AS method_total
    FROM orders o
    {$whereSql}
    " . (!empty($where) ? "AND" : "WHERE") . " o.order_status NOT IN ('cancelled', 'rejected')
    GROUP BY o.payment_method
    ORDER BY method_total DESC
");
$payStmt->execute($params);
$paymentBreakdown = $payStmt->fetchAll();

// 3. Bestselling Products in Period
$bestStmt = $pdo->prepare("
    SELECT
        oi.product_name,
        SUM(oi.quantity) AS units_sold,
        COALESCE(SUM(oi.line_total), 0) AS product_revenue
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    {$whereSql}
    " . (!empty($where) ? "AND" : "WHERE") . " o.order_status NOT IN ('cancelled', 'rejected')
    GROUP BY oi.product_name
    ORDER BY units_sold DESC, product_revenue DESC
    LIMIT 10
");
$bestStmt->execute($params);
$bestsellers = $bestStmt->fetchAll();

// 4. Daily Sales Ledger Rows
$dailyStmt = $pdo->prepare("
    SELECT
        DATE(o.created_at) AS sale_date,
        COUNT(*) AS orders_count,
        SUM(CASE WHEN o.order_source = 'online' THEN 1 ELSE 0 END) AS online_cnt,
        SUM(CASE WHEN o.order_source = 'kiosk' THEN 1 ELSE 0 END) AS kiosk_cnt,
        COALESCE(SUM(o.subtotal), 0) AS day_gross,
        COALESCE(SUM(o.discount), 0) AS day_discount,
        COALESCE(SUM(o.total), 0) AS day_net
    FROM orders o
    {$whereSql}
    " . (!empty($where) ? "AND" : "WHERE") . " o.order_status NOT IN ('cancelled', 'rejected')
    GROUP BY DATE(o.created_at)
    ORDER BY sale_date DESC
");
$dailyStmt->execute($params);
$dailyRows = $dailyStmt->fetchAll();

// 5. Handle CSV Download BEFORE outputting any HTML
if (($_GET['export'] ?? '') === 'csv') {
    $filename = 'kopibara-sales-report-' . date('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kopibara Sales Report', $periodLabel]);
    fputcsv($out, ['Generated By', $adminUser['name'], 'Generated At', date('Y-m-d H:i:s')]);
    fputcsv($out, []);

    fputcsv($out, ['REVENUE SUMMARY']);
    fputcsv($out, ['Total Orders', 'Valid Orders', 'Cancelled/Rejected', 'Gross Sales', 'Discounts', 'Net Revenue', 'Avg Order Value']);
    fputcsv($out, [
        $totalOrders,
        $validOrders,
        $cancelledOrders,
        number_format($grossSales, 2, '.', ''),
        number_format($totalDiscounts, 2, '.', ''),
        number_format($netRevenue, 2, '.', ''),
        number_format($avgOrderValue, 2, '.', ''),
    ]);
    fputcsv($out, []);

    fputcsv($out, ['DAILY SALES BREAKDOWN']);
    fputcsv($out, ['Date', 'Valid Orders', 'Online', 'Kiosk', 'Gross Sales', 'Discounts', 'Net Revenue']);
    foreach ($dailyRows as $r) {
        fputcsv($out, [
            $r['sale_date'],
            $r['orders_count'],
            $r['online_cnt'],
            $r['kiosk_cnt'],
            number_format((float)$r['day_gross'], 2, '.', ''),
            number_format((float)$r['day_discount'], 2, '.', ''),
            number_format((float)$r['day_net'], 2, '.', ''),
        ]);
    }
    fputcsv($out, []);

    fputcsv($out, ['BESTSELLING PRODUCTS']);
    fputcsv($out, ['Rank', 'Product Name', 'Units Sold', 'Revenue']);
    foreach ($bestsellers as $idx => $b) {
        fputcsv($out, [
            $idx + 1,
            $b['product_name'],
            $b['units_sold'],
            number_format((float)$b['product_revenue'], 2, '.', ''),
        ]);
    }

    fclose($out);
    exit;
}

// Build current query string for CSV export link
$csvQuery = $_GET;
$csvQuery['export'] = 'csv';
$csvUrl = 'reports.php?' . http_build_query($csvQuery);

$pageTitle = 'Sales & Reports';
require_once __DIR__ . '/../../includes/admin_header.php';
?>

<main class="container kb-main" style="max-width: 1240px;">
    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">Sales &amp; Reports</h1>
            <p class="kb-sub"><?= e($periodLabel) ?></p>
        </div>

        <div class="kb-no-print" style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?= e($csvUrl) ?>" class="kb-btn kb-btn-soft kb-btn-sm">&#8681; Download CSV</a>
            <button type="button" class="kb-btn kb-btn-pink kb-btn-sm" onclick="window.print()">&#128424; Print Report</button>
        </div>
    </div>

    <!-- Period Switcher & Custom Date Filter -->
    <div class="kb-card kb-no-print" style="margin-bottom:20px; padding:16px 20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <a href="reports.php?period=daily" class="kb-chip-toggle <?= $period === 'daily' ? 'active' : '' ?>">Daily (Today)</a>
                <a href="reports.php?period=weekly" class="kb-chip-toggle <?= $period === 'weekly' ? 'active' : '' ?>">Weekly (7 Days)</a>
                <a href="reports.php?period=monthly" class="kb-chip-toggle <?= $period === 'monthly' ? 'active' : '' ?>">Monthly (This Month)</a>
                <a href="reports.php?period=all" class="kb-chip-toggle <?= $period === 'all' ? 'active' : '' ?>">All-Time</a>
            </div>

            <form method="GET" action="reports.php" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <input type="hidden" name="period" value="custom">
                <input type="date" name="start" class="kb-input" style="padding:7px 12px; width:auto;" value="<?= e($startDate) ?>" required>
                <span style="font-weight:800; color:var(--ink-muted);">to</span>
                <input type="date" name="end" class="kb-input" style="padding:7px 12px; width:auto;" value="<?= e($endDate) ?>" required>
                <button type="submit" class="kb-btn kb-btn-primary kb-btn-sm">Apply</button>
            </form>
        </div>
    </div>

    <!-- Revenue & Order Statistics KPIs -->
    <section class="kb-kpi-grid">
        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Net Revenue</span>
            <span class="kb-kpi-value tabular"><?= formatPriceDecimal($netRevenue) ?></span>
            <span style="font-size:0.8rem; color:var(--ink-muted); font-weight:700;">
                Gross: <?= formatPriceDecimal($grossSales) ?> (&minus;<?= formatPriceDecimal($totalDiscounts) ?> disc.)
            </span>
        </div>

        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Valid Orders</span>
            <span class="kb-kpi-value tabular"><?= number_format($validOrders) ?></span>
            <span style="font-size:0.8rem; color:var(--mint-ink); font-weight:700;">
                Completed: <?= $completedOrders ?> &bull; Cancelled/Rej: <?= $cancelledOrders ?>
            </span>
        </div>

        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Average Order Value</span>
            <span class="kb-kpi-value tabular"><?= formatPriceDecimal($avgOrderValue) ?></span>
            <span style="font-size:0.8rem; color:var(--ink-muted); font-weight:700;">Per active/completed ticket</span>
        </div>

        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Order Channels</span>
            <span class="kb-kpi-value tabular"><?= $onlineOrders ?> <span style="font-size:0.95rem; font-weight:700; color:var(--ink-muted);">Online</span> / <?= $kioskOrders ?> <span style="font-size:0.95rem; font-weight:700; color:var(--ink-muted);">Kiosk</span></span>
            <span style="font-size:0.8rem; color:var(--ink-muted); font-weight:700;">Source split for period</span>
        </div>
    </section>

    <!-- Bestselling Products + Payment Method Revenue Summary -->
    <section class="kb-two-col" style="margin-bottom:24px;">
        <!-- Bestselling Products Table -->
        <div class="kb-card">
            <h2 class="kb-card-title" style="margin-bottom:4px;">Bestselling Products</h2>
            <p style="font-size:0.82rem; color:var(--ink-muted); margin-bottom:14px;">Top menu items ranked by units sold in this period</p>

            <?php if (empty($bestsellers)): ?>
                <p class="kb-sub">No product sales recorded for this date range.</p>
            <?php else: ?>
                <div class="kb-table-wrap">
                    <table class="kb-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Product</th>
                                <th>Units Sold</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bestsellers as $idx => $item): ?>
                                <tr>
                                    <td><span class="kb-badge <?= $idx === 0 ? 'badge-butter' : 'badge-neutral' ?>">#<?= $idx + 1 ?></span></td>
                                    <td><strong><?= e($item['product_name']) ?></strong></td>
                                    <td class="tabular"><?= number_format((int)$item['units_sold']) ?></td>
                                    <td class="tabular"><strong><?= formatPriceDecimal($item['product_revenue']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Revenue Summary by Payment Method -->
        <div class="kb-card">
            <h2 class="kb-card-title" style="margin-bottom:4px;">Revenue by Payment</h2>
            <p style="font-size:0.82rem; color:var(--ink-muted); margin-bottom:14px;">Breakdown across Cash, QR/E-Wallet, and Card</p>

            <?php if (empty($paymentBreakdown)): ?>
                <p class="kb-sub">No payment transactions in this period.</p>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:16px;">
                    <?php foreach ($paymentBreakdown as $pm): ?>
                        <?php
                        $pct = $netRevenue > 0 ? round(((float)$pm['method_total'] / $netRevenue) * 100) : 0;
                        ?>
                        <div style="padding:12px 14px; border-radius:var(--radius-sm); background:var(--surface-soft); border:1.5px solid var(--border);">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <div>
                                    <strong style="font-size:0.92rem; color:var(--cocoa);">
                                        <?= e(strtoupper(str_replace('_', ' ', $pm['payment_method']))) ?>
                                    </strong>
                                    <span style="font-size:0.78rem; color:var(--ink-muted); margin-left:6px;">
                                        (<?= (int)$pm['order_count'] ?> orders &bull; <?= $pct ?>%)
                                    </span>
                                </div>
                                <strong class="tabular"><?= formatPriceDecimal($pm['method_total']) ?></strong>
                            </div>
                            <div style="height:6px; background:var(--border); border-radius:999px; overflow:hidden;">
                                <div style="height:100%; width:<?= $pct ?>%; background:var(--pink); border-radius:999px;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="padding-top:12px; border-top:1.5px dashed var(--border); font-size:0.9rem;">
                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                    <span style="color:var(--ink-muted);">Gross Subtotal</span>
                    <strong class="tabular"><?= formatPriceDecimal($grossSales) ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; margin-bottom:6px; color:var(--mint-ink);">
                    <span>Promo Discounts</span>
                    <strong class="tabular">&minus;<?= formatPriceDecimal($totalDiscounts) ?></strong>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:1.1rem; font-weight:800; color:var(--cocoa);">
                    <span>Net Revenue</span>
                    <span class="tabular"><?= formatPriceDecimal($netRevenue) ?></span>
                </div>
            </div>
        </div>
    </section>

    <!-- Daily Sales Breakdown Table -->
    <section class="kb-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <div>
                <h2 class="kb-card-title">Daily Sales Breakdown</h2>
                <p style="font-size:0.82rem; color:var(--ink-muted);">Date-by-date summary of valid orders and net revenue</p>
            </div>
            <span class="kb-badge badge-peach"><?= count($dailyRows) ?> <?= count($dailyRows) === 1 ? 'Day' : 'Days' ?></span>
        </div>

        <?php if (empty($dailyRows)): ?>
            <p class="kb-sub">No sales data found for the selected date range.</p>
        <?php else: ?>
            <div class="kb-table-wrap">
                <table class="kb-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Orders</th>
                            <th>Online / Kiosk</th>
                            <th>Gross Sales</th>
                            <th>Discounts</th>
                            <th>Net Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dailyRows as $row): ?>
                            <tr>
                                <td><strong><?= date('M d, Y (D)', strtotime($row['sale_date'])) ?></strong></td>
                                <td class="tabular"><?= (int)$row['orders_count'] ?></td>
                                <td style="font-size:0.84rem; color:var(--ink-muted); font-weight:700;">
                                    <?= (int)$row['online_cnt'] ?> Online &bull; <?= (int)$row['kiosk_cnt'] ?> Kiosk
                                </td>
                                <td class="tabular"><?= formatPriceDecimal($row['day_gross']) ?></td>
                                <td class="tabular" style="color:var(--mint-ink);">&minus;<?= formatPriceDecimal($row['day_discount']) ?></td>
                                <td class="tabular"><strong><?= formatPriceDecimal($row['day_net']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>