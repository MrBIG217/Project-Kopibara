<?php
// ============================================================
// pages/admin/inventory.php
// Module 12: Inventory Management Page
// Ingredient list, current stock, stock-in / stock-out records,
// low-stock notifications, and inventory history.
// ============================================================

require_once __DIR__ . '/../../includes/admin_auth.php';
$adminUser = requireStaffOrAdmin(true); // Admin only

$pdo = getDB();

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add New Ingredient / Supply Item
    if ($action === 'add_item') {
        $name         = trim($_POST['name'] ?? '');
        $category     = trim($_POST['category'] ?? 'Ingredients');
        $unit         = trim($_POST['unit'] ?? 'pcs');
        $initialStock = max(0, (float)($_POST['current_stock'] ?? 0));
        $reorderLevel = max(0, (float)($_POST['reorder_level'] ?? 5));

        if ($name === '' || $unit === '') {
            setFlash('error', 'Please enter an ingredient name and unit.');
            header('Location: inventory.php');
            exit;
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO inventory_items (name, category, unit, current_stock, reorder_level)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $category !== '' ? $category : 'Ingredients', $unit, $initialStock, $reorderLevel]);
            $newItemId = (int)$pdo->lastInsertId();

            if ($initialStock > 0) {
                $logStmt = $pdo->prepare("
                    INSERT INTO inventory_logs (item_id, user_id, action_type, quantity, notes)
                    VALUES (?, ?, 'stock_in', ?, 'Initial stock entry')
                ");
                $logStmt->execute([$newItemId, $adminUser['id'], $initialStock]);
            }

            $pdo->commit();
            setFlash('success', "Added '{$name}' to inventory!");
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('error', 'Could not add inventory item.');
        }

        header('Location: inventory.php');
        exit;
    }

    // 2. Record Stock-In, Stock-Out, or Exact Adjustment
    if ($action === 'record_movement') {
        $itemId     = (int)($_POST['item_id'] ?? 0);
        $moveType   = $_POST['action_type'] ?? 'stock_in';
        $qty        = (float)($_POST['quantity'] ?? 0);
        $notes      = trim($_POST['notes'] ?? '');

        if ($itemId <= 0 || !in_array($moveType, ['stock_in', 'stock_out', 'adjustment'], true) || $qty < 0) {
            setFlash('error', 'Please enter a valid stock movement quantity.');
            header('Location: inventory.php');
            exit;
        }

        if ($moveType !== 'adjustment' && $qty <= 0) {
            setFlash('error', 'Stock-in and stock-out quantities must be greater than zero.');
            header('Location: inventory.php');
            exit;
        }

        $pdo->beginTransaction();
        try {
            $curStmt = $pdo->prepare("SELECT * FROM inventory_items WHERE id = ? FOR UPDATE");
            $curStmt->execute([$itemId]);
            $item = $curStmt->fetch();

            if (!$item) {
                throw new RuntimeException('Item not found.');
            }

            $current = (float)$item['current_stock'];
            if ($moveType === 'stock_in') {
                $newStock = $current + $qty;
            } elseif ($moveType === 'stock_out') {
                if ($qty > $current) {
                    $pdo->rollBack();
                    setFlash('error', "Cannot stock out {$qty} {$item['unit']} — only {$current} {$item['unit']} available.");
                    header('Location: inventory.php');
                    exit;
                }
                $newStock = $current - $qty;
            } else {
                $newStock = $qty;
            }

            $updStmt = $pdo->prepare("UPDATE inventory_items SET current_stock = ? WHERE id = ?");
            $updStmt->execute([$newStock, $itemId]);

            $logStmt = $pdo->prepare("
                INSERT INTO inventory_logs (item_id, user_id, action_type, quantity, notes)
                VALUES (?, ?, ?, ?, ?)
            ");
            $logStmt->execute([
                $itemId,
                $adminUser['id'],
                $moveType,
                $qty,
                $notes !== '' ? $notes : ucfirst(str_replace('_', ' ', $moveType))
            ]);

            $pdo->commit();
            setFlash('success', "Updated stock for {$item['name']} (Now {$newStock} {$item['unit']}).");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('error', 'Could not update stock record.');
        }

        header('Location: inventory.php');
        exit;
    }

    // 3. Delete Inventory Item
    if ($action === 'delete_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        if ($itemId > 0) {
            $delStmt = $pdo->prepare("DELETE FROM inventory_items WHERE id = ?");
            $delStmt->execute([$itemId]);
            setFlash('success', 'Inventory item removed.');
        }
        header('Location: inventory.php');
        exit;
    }
}

// Filters
$searchQuery  = trim($_GET['q'] ?? '');
$catFilter    = trim($_GET['category'] ?? 'all');
$lowStockOnly = (($_GET['low'] ?? '') === '1');

$where  = [];
$params = [];

if ($searchQuery !== '') {
    $where[]  = '(name LIKE ? OR category LIKE ?)';
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}
if ($catFilter !== '' && $catFilter !== 'all') {
    $where[]  = 'category = ?';
    $params[] = $catFilter;
}
if ($lowStockOnly) {
    $where[]  = 'current_stock <= reorder_level';
}

$sql = "SELECT * FROM inventory_items";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY (current_stock <= reorder_level) DESC, category ASC, name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Summary Metrics & Low Stock List
$allItems = $pdo->query("SELECT * FROM inventory_items ORDER BY name ASC")->fetchAll();
$lowStockItems = array_filter($allItems, function ($it) {
    return (float)$it['current_stock'] <= (float)$it['reorder_level'];
});

$categories = $pdo->query("SELECT DISTINCT category FROM inventory_items ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);

// Recent Inventory History Logs (Latest 20)
$logs = $pdo->query("
    SELECT l.*, i.name AS item_name, i.unit AS item_unit, u.name AS user_name
    FROM inventory_logs l
    JOIN inventory_items i ON i.id = l.item_id
    LEFT JOIN users u ON u.id = l.user_id
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT 20
")->fetchAll();

function formatStockQty($qty) {
    $val = (float)$qty;
    return (abs($val - round($val)) < 0.005) ? number_format($val, 0) : number_format($val, 2);
}

$pageTitle = 'Inventory Management';
require_once __DIR__ . '/../../includes/admin_header.php';
?>

<main class="container kb-main" style="max-width: 1240px;">
    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">Inventory Management</h1>
            <p class="kb-sub">Track beans, syrups, milk, and cups with live stock-in/out logs and low-stock alerts.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="inventory.php<?= $lowStockOnly ? '' : '?low=1' ?>" class="kb-chip-toggle <?= $lowStockOnly ? 'active' : '' ?>">
                Low Stock Only (<?= count($lowStockItems) ?>)
            </a>
        </div>
    </div>

    <!-- Low-Stock Notification Banner -->
    <?php if (!empty($lowStockItems)): ?>
        <div class="kb-alert kb-alert-error" style="margin-bottom:20px; flex-direction:column; align-items:flex-start; gap:8px;">
            <div style="display:flex; align-items:center; gap:8px;">
                <span class="kb-live-dot"></span>
                <strong>Low-Stock Notification (<?= count($lowStockItems) ?> <?= count($lowStockItems) === 1 ? 'item needs' : 'items need' ?> restocking):</strong>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <?php foreach ($lowStockItems as $low): ?>
                    <span class="kb-badge badge-danger">
                        <?= e($low['name']) ?>: <?= formatStockQty($low['current_stock']) ?> <?= e($low['unit']) ?> left (Min: <?= formatStockQty($low['reorder_level']) ?>)
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- KPI Strip -->
    <section class="kb-kpi-grid" style="grid-template-columns: repeat(3, 1fr);">
        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Total Tracked Items</span>
            <span class="kb-kpi-value tabular"><?= count($allItems) ?></span>
            <span style="font-size:0.8rem; color:var(--ink-muted); font-weight:700;">Across <?= count($categories) ?> supply groups</span>
        </div>
        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Low / Out of Stock</span>
            <span class="kb-kpi-value tabular" style="color:<?= count($lowStockItems) > 0 ? 'var(--danger-ink)' : 'var(--mint-ink)' ?>;">
                <?= count($lowStockItems) ?>
            </span>
            <span style="font-size:0.8rem; color:var(--ink-muted); font-weight:700;">At or below reorder threshold</span>
        </div>
        <div class="kb-kpi-card">
            <span class="kb-kpi-label">Recent Movements</span>
            <span class="kb-kpi-value tabular"><?= count($logs) ?></span>
            <span style="font-size:0.8rem; color:var(--ink-muted); font-weight:700;">Logged stock-in &amp; stock-out entries</span>
        </div>
    </section>

    <div class="kb-two-col" style="margin-bottom:24px;">
        <!-- Left: Ingredient & Stock Table -->
        <section class="kb-card">
            <form method="GET" action="inventory.php" style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                <?php if ($lowStockOnly): ?>
                    <input type="hidden" name="low" value="1">
                <?php endif; ?>
                <input type="text" name="q" class="kb-input" style="flex:1; min-width:180px; padding:8px 14px; border-radius:var(--radius-pill);" placeholder="Search ingredient..." value="<?= e($searchQuery) ?>">
                <select name="category" class="kb-select" onchange="this.form.submit()">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="kb-btn kb-btn-primary kb-btn-sm">Find</button>
                <?php if ($searchQuery !== '' || $catFilter !== 'all' || $lowStockOnly): ?>
                    <a href="inventory.php" class="kb-btn kb-btn-ghost kb-btn-sm">Reset</a>
                <?php endif; ?>
            </form>

            <?php if (empty($items)): ?>
                <div style="text-align:center; padding:32px 16px;">
                    <?= getKawaiiMascotSvg(105) ?>
                    <h2 class="kb-card-title" style="margin-top:8px;">No matching ingredients</h2>
                    <p class="kb-sub">Clear your filters or add a new ingredient on the right.</p>
                </div>
            <?php else: ?>
                <div class="kb-table-wrap">
                    <table class="kb-table">
                        <thead>
                            <tr>
                                <th>Ingredient</th>
                                <th>Current Stock</th>
                                <th>Min Level</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <?php
                                $cur   = (float)$it['current_stock'];
                                $min   = (float)$it['reorder_level'];
                                $isOut = ($cur <= 0);
                                $isLow = (!$isOut && $cur <= $min);
                                ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:800; color:var(--cocoa);"><?= e($it['name']) ?></div>
                                        <div style="font-size:0.76rem; color:var(--ink-muted);"><?= e($it['category']) ?></div>
                                    </td>
                                    <td>
                                        <strong class="tabular" style="font-size:1rem;"><?= formatStockQty($cur) ?></strong>
                                        <span style="font-size:0.8rem; color:var(--ink-muted); font-weight:700;"><?= e($it['unit']) ?></span>
                                    </td>
                                    <td class="tabular" style="font-size:0.84rem; color:var(--ink-muted);">
                                        <?= formatStockQty($min) ?> <?= e($it['unit']) ?>
                                    </td>
                                    <td>
                                        <?php if ($isOut): ?>
                                            <span class="kb-badge badge-danger">Out of Stock</span>
                                        <?php elseif ($isLow): ?>
                                            <span class="kb-badge badge-butter">Low Stock</span>
                                        <?php else: ?>
                                            <span class="kb-badge badge-mint">Healthy</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                            <button type="button"
                                                    class="kb-btn kb-btn-soft kb-btn-sm"
                                                    onclick="prefillStockMove(<?= (int)$it['id'] ?>, 'stock_in')">
                                                + In
                                            </button>
                                            <button type="button"
                                                    class="kb-btn kb-btn-soft kb-btn-sm"
                                                    onclick="prefillStockMove(<?= (int)$it['id'] ?>, 'stock_out')">
                                                &minus; Out
                                            </button>
                                            <form method="POST" style="margin:0;" onsubmit="return confirm('Delete <?= e($it['name']) ?> and its history logs?');">
                                                <input type="hidden" name="action" value="delete_item">
                                                <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                                <button type="submit" class="kb-btn kb-btn-danger">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Right: Stock-In/Out Form + Add Ingredient Form -->
        <aside style="display:flex; flex-direction:column; gap:18px;">
            <!-- Record Stock Movement -->
            <div class="kb-card" id="stockMoveCard">
                <h2 class="kb-card-title" style="margin-bottom:12px;">Record Stock-In / Stock-Out</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="record_movement">

                    <div class="kb-field">
                        <label class="kb-label" for="move_item_id">Select Ingredient *</label>
                        <select id="move_item_id" name="item_id" class="kb-input" required>
                            <?php foreach ($allItems as $opt): ?>
                                <option value="<?= (int)$opt['id'] ?>">
                                    <?= e($opt['name']) ?> (<?= formatStockQty($opt['current_stock']) ?> <?= e($opt['unit']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="kb-field">
                            <label class="kb-label" for="move_type">Action *</label>
                            <select id="move_type" name="action_type" class="kb-input">
                                <option value="stock_in">Stock-In (+ Add)</option>
                                <option value="stock_out">Stock-Out (&minus; Use)</option>
                                <option value="adjustment">Set Exact Count</option>
                            </select>
                        </div>

                        <div class="kb-field">
                            <label class="kb-label" for="move_qty">Quantity *</label>
                            <input type="number" step="0.01" min="0" id="move_qty" name="quantity" class="kb-input tabular" placeholder="e.g., 5" required>
                        </div>
                    </div>

                    <div class="kb-field">
                        <label class="kb-label" for="move_notes">Reason / Supplier Note</label>
                        <input type="text" id="move_notes" name="notes" class="kb-input" placeholder="e.g., Morning delivery or shift usage">
                    </div>

                    <button type="submit" class="kb-btn kb-btn-pink kb-btn-block">Save Stock Record</button>
                </form>
            </div>

            <!-- Add New Ingredient -->
            <div class="kb-card">
                <h2 class="kb-card-title" style="margin-bottom:12px;">Add New Ingredient</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add_item">

                    <div class="kb-field">
                        <label class="kb-label" for="new_ing_name">Ingredient / Supply Name *</label>
                        <input type="text" id="new_ing_name" name="name" class="kb-input" placeholder="e.g., Vanilla Syrup" required>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="kb-field">
                            <label class="kb-label" for="new_ing_cat">Category</label>
                            <input type="text" id="new_ing_cat" name="category" class="kb-input" value="Ingredients" placeholder="Syrups / Dairy">
                        </div>
                        <div class="kb-field">
                            <label class="kb-label" for="new_ing_unit">Unit *</label>
                            <input type="text" id="new_ing_unit" name="unit" class="kb-input" placeholder="kg, L, g, pcs" required>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="kb-field">
                            <label class="kb-label" for="new_ing_stock">Initial Stock</label>
                            <input type="number" step="0.01" min="0" id="new_ing_stock" name="current_stock" class="kb-input tabular" value="0">
                        </div>
                        <div class="kb-field">
                            <label class="kb-label" for="new_ing_min">Low-Stock Alert At</label>
                            <input type="number" step="0.01" min="0" id="new_ing_min" name="reorder_level" class="kb-input tabular" value="5">
                        </div>
                    </div>

                    <button type="submit" class="kb-btn kb-btn-primary kb-btn-block">Add to Inventory</button>
                </form>
            </div>
        </aside>
    </div>

    <!-- Inventory History Log -->
    <section class="kb-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <div>
                <h2 class="kb-card-title">Inventory History</h2>
                <p style="font-size:0.82rem; color:var(--ink-muted);">Audit trail of recent stock-in, stock-out, and count adjustments</p>
            </div>
            <span class="kb-badge badge-neutral">Last 20 Entries</span>
        </div>

        <?php if (empty($logs)): ?>
            <p class="kb-sub">No stock movements recorded yet.</p>
        <?php else: ?>
            <div class="kb-table-wrap">
                <table class="kb-table">
                    <thead>
                        <tr>
                            <th>Date &amp; Time</th>
                            <th>Ingredient</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Note</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $badgeClass = 'badge-neutral';
                            $typeLabel  = ucfirst($log['action_type']);
                            $prefix     = '';
                            if ($log['action_type'] === 'stock_in') {
                                $badgeClass = 'badge-mint';
                                $typeLabel  = 'Stock-In';
                                $prefix     = '+';
                            } elseif ($log['action_type'] === 'stock_out') {
                                $badgeClass = 'badge-peach';
                                $typeLabel  = 'Stock-Out';
                                $prefix     = '−';
                            } else {
                                $badgeClass = 'badge-lavender';
                                $typeLabel  = 'Adjusted';
                                $prefix     = '=';
                            }
                            ?>
                            <tr>
                                <td style="font-size:0.82rem; color:var(--ink-muted);"><?= date('M d, Y • h:i A', strtotime($log['created_at'])) ?></td>
                                <td><strong><?= e($log['item_name']) ?></strong></td>
                                <td><span class="kb-badge <?= $badgeClass ?>"><?= e($typeLabel) ?></span></td>
                                <td class="tabular" style="font-weight:800;">
                                    <?= $prefix . formatStockQty($log['quantity']) ?> <?= e($log['item_unit']) ?>
                                </td>
                                <td style="font-size:0.85rem; color:var(--ink-muted);"><?= e($log['notes']) ?></td>
                                <td style="font-size:0.84rem; font-weight:700;"><?= e($log['user_name'] ?? 'System') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
function prefillStockMove(itemId, actionType) {
    const itemSelect = document.getElementById('move_item_id');
    const typeSelect = document.getElementById('move_type');
    const qtyInput   = document.getElementById('move_qty');
    const card       = document.getElementById('stockMoveCard');

    if (itemSelect) itemSelect.value = String(itemId);
    if (typeSelect) typeSelect.value = actionType;
    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (qtyInput) {
        qtyInput.value = '';
        qtyInput.focus();
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>