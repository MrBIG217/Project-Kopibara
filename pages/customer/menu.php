<?php
// ============================================================
// pages/customer/menu.php
// Clean kawaii pastel Menu with simple filtering and bag dock.
// ============================================================

$pageTitle = 'Menu';
require_once __DIR__ . '/../../includes/header.php';

$pdo = getDB();

$selectedSlug  = $_GET['category'] ?? 'all';
$search        = trim($_GET['q'] ?? '');
$sort          = $_GET['sort'] ?? 'recommended';
$availableOnly = (($_GET['available'] ?? '') === '1');

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS item_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY c.sort_order ASC
")->fetchAll();

$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM products p
        JOIN categories c ON p.category_id = c.id
        WHERE c.is_active = 1";
$params = [];

if ($selectedSlug !== 'all') {
    $sql .= " AND c.slug = ?";
    $params[] = $selectedSlug;
}

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($availableOnly) {
    $sql .= " AND p.is_available = 1";
}

switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.is_available DESC, p.base_price ASC, p.name ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.is_available DESC, p.base_price DESC, p.name ASC";
        break;
    default:
        $sort = 'recommended';
        $sql .= " ORDER BY p.is_available DESC, p.is_bestseller DESC, p.is_featured DESC, p.name ASC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$headingTitle = 'Our Menu';
foreach ($categories as $cat) {
    if ($cat['slug'] === $selectedSlug) {
        $headingTitle = $cat['name'];
        break;
    }
}

function buildMenuUrl($overrides = []) {
    $query = array_merge([
        'category'  => $_GET['category'] ?? 'all',
        'q'         => trim($_GET['q'] ?? ''),
        'sort'      => $_GET['sort'] ?? 'recommended',
        'available' => $_GET['available'] ?? '',
    ], $overrides);

    $clean = [];
    if ($query['category'] !== '' && $query['category'] !== 'all') {
        $clean['category'] = $query['category'];
    }
    if ($query['q'] !== '') {
        $clean['q'] = $query['q'];
    }
    if ($query['sort'] !== '' && $query['sort'] !== 'recommended') {
        $clean['sort'] = $query['sort'];
    }
    if ($query['available'] === '1') {
        $clean['available'] = '1';
    }
    return 'menu.php' . (empty($clean) ? '' : '?' . http_build_query($clean));
}

$hasFilters       = ($selectedSlug !== 'all' || $search !== '' || $sort !== 'recommended' || $availableOnly);
$menuCartCount    = getCartCount();
$menuCartSubtotal = getCartSubtotal();
?>

<main class="container kb-main">
    <div class="kb-page-head" style="margin-bottom:18px;">
        <div>
            <h1 class="kb-title"><?= e($headingTitle) ?></h1>
            <p class="kb-sub">Tap any drink to customize, or press + to quick add.</p>
        </div>
        <span class="kb-badge badge-mint"><?= count($products) ?> <?= count($products) === 1 ? 'treat' : 'treats' ?></span>
    </div>

    <!-- Search & Filter Bar -->
    <form method="GET" action="menu.php" class="kb-toolbar">
        <?php if ($selectedSlug !== 'all'): ?>
            <input type="hidden" name="category" value="<?= e($selectedSlug) ?>">
        <?php endif; ?>
        <?php if ($availableOnly): ?>
            <input type="hidden" name="available" value="1">
        <?php endif; ?>

        <div class="kb-search-box">
            <div class="kb-input-wrap" style="flex:1;">
                <span class="kb-input-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </span>
                <input type="text" name="q" class="kb-input has-icon" placeholder="Search drinks or bakes..." value="<?= e($search) ?>">
            </div>
            <button type="submit" class="kb-btn kb-btn-primary kb-btn-sm">Find</button>
        </div>

        <a href="<?= e(buildMenuUrl(['available' => $availableOnly ? '' : '1'])) ?>"
           class="kb-chip-toggle <?= $availableOnly ? 'active' : '' ?>">
            &#10003; In Stock
        </a>

        <select name="sort" class="kb-select" aria-label="Sort menu" onchange="this.form.submit()">
            <option value="recommended" <?= $sort === 'recommended' ? 'selected' : '' ?>>Popular</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low &rarr; High</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High &rarr; Low</option>
        </select>

        <?php if ($hasFilters): ?>
            <a href="menu.php" class="kb-btn kb-btn-ghost kb-btn-sm">Clear</a>
        <?php endif; ?>
    </form>

    <!-- Category Pills -->
    <div class="kb-cat-strip" style="justify-content:flex-start; margin-bottom:24px;">
        <a href="<?= e(buildMenuUrl(['category' => 'all'])) ?>"
           class="kb-cat-pill <?= $selectedSlug === 'all' ? 'active' : '' ?>">All</a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= e(buildMenuUrl(['category' => $cat['slug']])) ?>"
               class="kb-cat-pill <?= $selectedSlug === $cat['slug'] ? 'active' : '' ?>">
                <?= getCategoryIconSvg($cat['icon'] ?: $cat['slug']) ?>
                <span><?= e($cat['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Product Grid -->
    <?php if (empty($products)): ?>
        <div class="kb-card kb-empty">
            <h2 class="kb-card-title" style="font-size:1.3rem;">Nothing matched that search</h2>
            <p class="kb-sub" style="margin-bottom:18px;">Try another keyword or clear your filters.</p>
            <a href="menu.php" class="kb-btn kb-btn-pink kb-btn-sm">Show All Menu</a>
        </div>
    <?php else: ?>
        <div class="kb-grid">
            <?php foreach ($products as $product): ?>
                <?php require __DIR__ . '/../../components/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Floating Bag Dock -->
    <div id="ovMenuCartDock" class="kb-bag-dock <?= $menuCartCount > 0 ? 'visible' : '' ?>">
        <div>
            <div style="font-size:0.74rem; opacity:0.8; font-weight:700; text-transform:uppercase; letter-spacing:0.05em;">Your Bag</div>
            <div id="ovMenuCartSummary" class="tabular" style="font-weight:800; font-size:1rem;">
                <?= $menuCartCount ?> <?= $menuCartCount === 1 ? 'item' : 'items' ?> &bull; <?= formatPriceDecimal($menuCartSubtotal) ?>
            </div>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="cart.php" class="kb-btn kb-btn-soft kb-btn-sm">View Bag</a>
            <a href="checkout.php" class="kb-btn kb-btn-pink kb-btn-sm">Checkout &rarr;</a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
