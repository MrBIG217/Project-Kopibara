<?php
// ============================================================
// pages/admin/products.php
// Module 11: Product Management Page
// Add, edit, and delete products, upload product images,
// manage prices & categories, and set product availability.
// ============================================================

require_once __DIR__ . '/../../includes/admin_auth.php';
$adminUser = requireStaffOrAdmin(true); // Admin only

$pdo = getDB();

function redirectProducts($extra = []) {
    $query = [];
    if (!empty($_REQUEST['return_cat'])) {
        $query['cat'] = (int)$_REQUEST['return_cat'];
    }
    if (!empty($_REQUEST['return_q'])) {
        $query['q'] = trim($_REQUEST['return_q']);
    }
    $query = array_merge($query, $extra);
    $qs = !empty($query) ? '?' . http_build_query($query) : '';
    header('Location: products.php' . $qs);
    exit;
}

// Helper to generate URL-safe unique slugs
function makeUniqueSlug($pdo, $text, $table = 'products', $ignoreId = 0) {
    $base = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $text), '-'));
    if ($base === '') {
        $base = 'item';
    }
    $slug = $base;
    $counter = 1;

    while (true) {
        if ($ignoreId > 0) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $ignoreId]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ?");
            $stmt->execute([$slug]);
        }
        if ((int)$stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $counter++;
    }
}

// Helper for secure product image upload into assets/images/products/
function handleProductImageUpload($fileInputName, &$errorMsg) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No new file uploaded
    }

    $file = $_FILES[$fileInputName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'Image upload failed (error code ' . $file['error'] . ').';
        return false;
    }

    if ($file['size'] > 3 * 1024 * 1024) {
        $errorMsg = 'Image must be smaller than 3 MB.';
        return false;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($file['tmp_name']);
    } else {
        $imgInfo = @getimagesize($file['tmp_name']);
        $mime    = $imgInfo['mime'] ?? '';
    }

    if (!isset($allowedMimes[$mime])) {
        $errorMsg = 'Only JPG, PNG, WebP, or GIF images are allowed.';
        return false;
    }

    $uploadDir = __DIR__ . '/../../assets/images/products';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'prod_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
    $destPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $errorMsg = 'Could not save uploaded image to assets/images/products/.';
        return false;
    }

    return 'assets/images/products/' . $filename;
}

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add or Edit Product
    if ($action === 'save_product') {
        $productId      = (int)($_POST['product_id'] ?? 0);
        $name           = trim($_POST['name'] ?? '');
        $categoryId     = (int)($_POST['category_id'] ?? 0);
        $basePrice      = (float)($_POST['base_price'] ?? 0);
        $prepMinutes    = max(1, (int)($_POST['prep_minutes'] ?? 5));
        $description    = trim($_POST['description'] ?? '');
        $isCustomizable = isset($_POST['is_customizable']) ? 1 : 0;
        $isAvailable    = isset($_POST['is_available']) ? 1 : 0;
        $isBestseller   = isset($_POST['is_bestseller']) ? 1 : 0;
        $isFeatured     = isset($_POST['is_featured']) ? 1 : 0;
        $removeImage    = isset($_POST['remove_image']);

        if ($name === '' || $categoryId <= 0 || $basePrice <= 0) {
            setFlash('error', 'Please enter a valid product name, category, and price.');
            redirectProducts($productId > 0 ? ['edit' => $productId] : []);
            exit;
        }

        $uploadErr  = '';
        $uploadedTo = handleProductImageUpload('product_image', $uploadErr);
        if ($uploadedTo === false) {
            setFlash('error', $uploadErr);
            redirectProducts($productId > 0 ? ['edit' => $productId] : []);
            exit;
        }

        if ($productId > 0) {
            // Fetch existing product for current image_path
            $curStmt = $pdo->prepare("SELECT image_path FROM products WHERE id = ?");
            $curStmt->execute([$productId]);
            $existing = $curStmt->fetch();

            $finalImage = $existing['image_path'] ?? '';
            if ($removeImage) {
                if ($finalImage !== '' && file_exists(__DIR__ . '/../../' . $finalImage)) {
                    @unlink(__DIR__ . '/../../' . $finalImage);
                }
                $finalImage = '';
            }
            if ($uploadedTo !== null) {
                if ($finalImage !== '' && file_exists(__DIR__ . '/../../' . $finalImage)) {
                    @unlink(__DIR__ . '/../../' . $finalImage);
                }
                $finalImage = $uploadedTo;
            }

            $slug = makeUniqueSlug($pdo, $name, 'products', $productId);
            $stmt = $pdo->prepare("
                UPDATE products
                SET category_id = ?, name = ?, slug = ?, description = ?, base_price = ?,
                    image_path = ?, is_bestseller = ?, is_featured = ?, is_available = ?,
                    is_customizable = ?, prep_minutes = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $categoryId, $name, $slug, $description, $basePrice,
                $finalImage, $isBestseller, $isFeatured, $isAvailable,
                $isCustomizable, $prepMinutes, $productId
            ]);
            setFlash('success', "Updated '{$name}'!");
        } else {
            $slug       = makeUniqueSlug($pdo, $name, 'products', 0);
            $finalImage = $uploadedTo ?? '';
            $stmt = $pdo->prepare("
                INSERT INTO products
                    (category_id, name, slug, description, base_price, image_path,
                     is_bestseller, is_featured, is_available, is_customizable, prep_minutes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $categoryId, $name, $slug, $description, $basePrice, $finalImage,
                $isBestseller, $isFeatured, $isAvailable, $isCustomizable, $prepMinutes
            ]);
            setFlash('success', "Added '{$name}' to the menu!");
        }

        redirectProducts();
        exit;
    }

    // 2. Quick Toggle Availability
    if ($action === 'toggle_availability') {
        $productId = (int)($_POST['product_id'] ?? 0);
        if ($productId > 0) {
            $stmt = $pdo->prepare("UPDATE products SET is_available = IF(is_available = 1, 0, 1) WHERE id = ?");
            $stmt->execute([$productId]);
            setFlash('success', 'Product availability updated.');
        }
        redirectProducts();
        exit;
    }

    // 3. Inline Quick Price Update
    if ($action === 'quick_price') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $newPrice  = (float)($_POST['base_price'] ?? 0);
        if ($productId > 0 && $newPrice > 0) {
            $stmt = $pdo->prepare("UPDATE products SET base_price = ? WHERE id = ?");
            $stmt->execute([$newPrice, $productId]);
            setFlash('success', 'Product price updated to ' . formatPriceDecimal($newPrice) . '.');
        }
        redirectProducts();
        exit;
    }

    // 4. Delete Product
    if ($action === 'delete_product') {
        $productId = (int)($_POST['product_id'] ?? 0);
        if ($productId > 0) {
            $curStmt = $pdo->prepare("SELECT image_path FROM products WHERE id = ?");
            $curStmt->execute([$productId]);
            $existing = $curStmt->fetch();
            if ($existing && !empty($existing['image_path']) && file_exists(__DIR__ . '/../../' . $existing['image_path'])) {
                @unlink(__DIR__ . '/../../' . $existing['image_path']);
            }
            $delStmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $delStmt->execute([$productId]);
            setFlash('success', 'Product deleted from menu.');
        }
        redirectProducts();
        exit;
    }

    // 5. Add Category
    if ($action === 'add_category') {
        $catName = trim($_POST['cat_name'] ?? '');
        $sortOrd = (int)($_POST['sort_order'] ?? 0);
        if ($catName !== '') {
            $catSlug = makeUniqueSlug($pdo, $catName, 'categories', 0);
            $stmt = $pdo->prepare("INSERT INTO categories (name, slug, sort_order, is_active) VALUES (?, ?, ?, 1)");
            $stmt->execute([$catName, $catSlug, $sortOrd]);
            setFlash('success', "Category '{$catName}' created.");
        }
        header('Location: products.php?tab=categories');
        exit;
    }

    // 6. Toggle Category Active Status
    if ($action === 'toggle_category') {
        $catId = (int)($_POST['category_id'] ?? 0);
        if ($catId > 0) {
            $stmt = $pdo->prepare("UPDATE categories SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
            $stmt->execute([$catId]);
            setFlash('success', 'Category visibility updated.');
        }
        header('Location: products.php?tab=categories');
        exit;
    }

    // 7. Delete Category
    if ($action === 'delete_category') {
        $catId = (int)($_POST['category_id'] ?? 0);
        if ($catId > 0) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $check->execute([$catId]);
            if ((int)$check->fetchColumn() > 0) {
                setFlash('error', 'Cannot delete a category that still has products assigned to it.');
            } else {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$catId]);
                setFlash('success', 'Category deleted.');
            }
        }
        header('Location: products.php?tab=categories');
        exit;
    }
}

// Fetch Categories & Products
$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.sort_order ASC, c.id ASC
")->fetchAll();

$catFilter   = (int)($_GET['cat'] ?? 0);
$searchQuery = trim($_GET['q'] ?? '');
$editId      = (int)($_GET['edit'] ?? 0);
$activeTab   = ($_GET['tab'] ?? 'products') === 'categories' ? 'categories' : 'products';

$where  = [];
$params = [];
if ($catFilter > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $catFilter;
}
if ($searchQuery !== '') {
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY c.sort_order ASC, p.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$editProduct = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $eStmt->execute([$editId]);
    $editProduct = $eStmt->fetch();
}

$pageTitle = 'Product Management';
require_once __DIR__ . '/../../includes/admin_header.php';
?>

<main class="container kb-main" style="max-width: 1240px;">
    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">Product Management</h1>
            <p class="kb-sub">Manage drinks, pastries, prices, categories, images, and stock availability.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="products.php?tab=products" class="kb-chip-toggle <?= $activeTab === 'products' ? 'active' : '' ?>">
                Menu Items (<?= count($products) ?>)
            </a>
            <a href="products.php?tab=categories" class="kb-chip-toggle <?= $activeTab === 'categories' ? 'active' : '' ?>">
                Categories (<?= count($categories) ?>)
            </a>
        </div>
    </div>

    <?php if ($activeTab === 'categories'): ?>
        <!-- Category Management View -->
        <div class="kb-two-col">
            <section class="kb-card">
                <h2 class="kb-card-title" style="margin-bottom:14px;">Menu Categories</h2>
                <div class="kb-table-wrap">
                    <table class="kb-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Category Name</th>
                                <th>Items</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td class="mono"><?= (int)$cat['sort_order'] ?></td>
                                    <td><strong><?= e($cat['name']) ?></strong></td>
                                    <td><span class="kb-badge badge-neutral"><?= (int)$cat['product_count'] ?> items</span></td>
                                    <td>
                                        <span class="kb-badge <?= (int)$cat['is_active'] === 1 ? 'badge-mint' : 'badge-danger' ?>">
                                            <?= (int)$cat['is_active'] === 1 ? 'Visible' : 'Hidden' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:6px;">
                                            <form method="POST" style="margin:0;">
                                                <input type="hidden" name="action" value="toggle_category">
                                                <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                                                <button type="submit" class="kb-btn kb-btn-soft kb-btn-sm">
                                                    <?= (int)$cat['is_active'] === 1 ? 'Hide' : 'Show' ?>
                                                </button>
                                            </form>
                                            <?php if ((int)$cat['product_count'] === 0): ?>
                                                <form method="POST" style="margin:0;" onsubmit="return confirm('Delete this empty category?');">
                                                    <input type="hidden" name="action" value="delete_category">
                                                    <input type="hidden" name="category_id" value="<?= (int)$cat['id'] ?>">
                                                    <button type="submit" class="kb-btn kb-btn-danger">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <aside class="kb-card">
                <h2 class="kb-card-title" style="margin-bottom:14px;">Add New Category</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add_category">
                    <div class="kb-field">
                        <label class="kb-label" for="cat_name">Category Name *</label>
                        <input type="text" id="cat_name" name="cat_name" class="kb-input" placeholder="e.g., Seasonal Specials" required>
                    </div>
                    <div class="kb-field">
                        <label class="kb-label" for="sort_order">Display Order</label>
                        <input type="number" id="sort_order" name="sort_order" class="kb-input" value="<?= count($categories) + 1 ?>">
                    </div>
                    <button type="submit" class="kb-btn kb-btn-pink kb-btn-block">Create Category</button>
                </form>
            </aside>
        </div>

    <?php else: ?>
        <!-- Product Management View -->
        <div class="kb-two-col">
            <!-- Left: Product List Table -->
            <section class="kb-card">
                <form method="GET" action="products.php" style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                    <input type="text" name="q" class="kb-input" style="flex:1; min-width:180px; padding:8px 14px; border-radius:var(--radius-pill);" placeholder="Search menu items..." value="<?= e($searchQuery) ?>">
                    <select name="cat" class="kb-select" onchange="this.form.submit()">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= $catFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="kb-btn kb-btn-primary kb-btn-sm">Filter</button>
                    <?php if ($catFilter > 0 || $searchQuery !== ''): ?>
                        <a href="products.php" class="kb-btn kb-btn-ghost kb-btn-sm">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="kb-table-wrap">
                    <table class="kb-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Availability</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $prod): ?>
                                <?php $isAvail = ((int)$prod['is_available'] === 1); ?>
                                <tr style="<?= ($editProduct && (int)$editProduct['id'] === (int)$prod['id']) ? 'background:var(--pink-soft);' : '' ?>">
                                    <td>
                                        <div style="display:flex; align-items:center; gap:10px;">
                                            <img src="<?= getProductVisual($prod) ?>" alt="<?= e($prod['name']) ?>" style="width:46px; height:46px; object-fit:contain; border-radius:12px; background:var(--pink-soft); padding:4px; flex-shrink:0;">
                                            <div>
                                                <div style="font-weight:800; color:var(--cocoa);"><?= e($prod['name']) ?></div>
                                                <div style="display:flex; gap:4px; flex-wrap:wrap; margin-top:2px;">
                                                    <?php if (!empty($prod['is_bestseller'])): ?>
                                                        <span class="kb-badge badge-peach" style="font-size:0.68rem;">Bestseller</span>
                                                    <?php endif; ?>
                                                    <span class="kb-badge badge-neutral" style="font-size:0.68rem;">
                                                        <?= (int)$prod['is_customizable'] === 1 ? 'Drink' : 'Food/Bake' ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="font-weight:700; font-size:0.85rem;"><?= e($prod['category_name']) ?></td>
                                    <td>
                                        <form method="POST" style="display:flex; align-items:center; gap:4px; margin:0;">
                                            <input type="hidden" name="action" value="quick_price">
                                            <input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>">
                                            <input type="hidden" name="return_cat" value="<?= (int)$catFilter ?>">
                                            <input type="hidden" name="return_q" value="<?= e($searchQuery) ?>">
                                            <span style="font-weight:800; font-size:0.85rem;">₱</span>
                                            <input type="number" step="0.01" min="1" name="base_price" value="<?= number_format((float)$prod['base_price'], 2, '.', '') ?>" class="kb-input tabular" style="width:82px; padding:5px 8px; font-size:0.84rem;">
                                            <button type="submit" class="kb-btn kb-btn-soft kb-btn-sm" title="Save price">Save</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST" style="margin:0;">
                                            <input type="hidden" name="action" value="toggle_availability">
                                            <input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>">
                                            <input type="hidden" name="return_cat" value="<?= (int)$catFilter ?>">
                                            <input type="hidden" name="return_q" value="<?= e($searchQuery) ?>">
                                            <button type="submit" class="kb-badge <?= $isAvail ? 'badge-mint' : 'badge-danger' ?>" style="border:none; cursor:pointer;">
                                                <?= $isAvail ? '&#10003; In Stock' : 'Restocking' ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <a href="products.php?edit=<?= (int)$prod['id'] ?>&cat=<?= (int)$catFilter ?>&q=<?= urlencode($searchQuery) ?>">Edit</a>
                                            <form method="POST" style="margin:0;" onsubmit="return confirm('Delete <?= e($prod['name']) ?> permanently?');">
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>">
                                                <input type="hidden" name="return_cat" value="<?= (int)$catFilter ?>">
                                                <input type="hidden" name="return_q" value="<?= e($searchQuery) ?>">
                                                <button type="submit" class="kb-btn kb-btn-danger">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Right: Add / Edit Product Form -->
            <aside class="kb-card" style="position:sticky; top:90px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <h2 class="kb-card-title"><?= $editProduct ? 'Edit Product' : 'Add New Product' ?></h2>
                    <?php if ($editProduct): ?>
                        <a href="products.php" class="kb-btn kb-btn-ghost kb-btn-sm">+ New Instead</a>
                    <?php endif; ?>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_product">
                    <input type="hidden" name="product_id" value="<?= (int)($editProduct['id'] ?? 0) ?>">
                    <input type="hidden" name="return_cat" value="<?= (int)$catFilter ?>">
                    <input type="hidden" name="return_q" value="<?= e($searchQuery) ?>">

                    <div class="kb-field">
                        <label class="kb-label" for="prod_name">Product Name *</label>
                        <input type="text" id="prod_name" name="name" class="kb-input" placeholder="e.g., Brown Sugar Oat Latte" value="<?= e($editProduct['name'] ?? '') ?>" required>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="kb-field">
                            <label class="kb-label" for="prod_cat">Category *</label>
                            <select id="prod_cat" name="category_id" class="kb-input" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>" <?= ((int)($editProduct['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="kb-field">
                            <label class="kb-label" for="prod_price">Price (₱) *</label>
                            <input type="number" step="0.01" min="1" id="prod_price" name="base_price" class="kb-input tabular" placeholder="135.00" value="<?= e($editProduct['base_price'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <div class="kb-field">
                            <label class="kb-label" for="prod_prep">Prep Time (mins)</label>
                            <input type="number" min="1" max="60" id="prod_prep" name="prep_minutes" class="kb-input" value="<?= (int)($editProduct['prep_minutes'] ?? 5) ?>">
                        </div>

                        <div class="kb-field">
                            <label class="kb-label" for="prod_image">Product Photo</label>
                            <input type="file" id="prod_image" name="product_image" accept="image/jpeg,image/png,image/webp,image/gif" class="kb-input" style="padding:8px;">
                        </div>
                    </div>

                    <?php if ($editProduct && !empty($editProduct['image_path'])): ?>
                        <div style="display:flex; align-items:center; justify-content:space-between; padding:8px 12px; border-radius:var(--radius-sm); background:var(--surface-soft); border:1.5px solid var(--border); margin-bottom:14px;">
                            <div style="display:flex; align-items:center; gap:8px;">
                                <img src="<?= getProductVisual($editProduct) ?>" alt="" style="width:36px; height:36px; object-fit:contain; border-radius:8px;">
                                <span style="font-size:0.78rem; font-weight:700; color:var(--ink-muted);">Custom photo active</span>
                            </div>
                            <label style="font-size:0.78rem; font-weight:800; color:var(--danger-ink); cursor:pointer;">
                                <input type="checkbox" name="remove_image" value="1"> Remove photo
                            </label>
                        </div>
                    <?php endif; ?>

                    <div class="kb-field">
                        <label class="kb-label" for="prod_desc">Short Description</label>
                        <textarea id="prod_desc" name="description" rows="2" class="kb-input" placeholder="Tasting notes or ingredients..."><?= e($editProduct['description'] ?? '') ?></textarea>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:18px; font-size:0.86rem; font-weight:700;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" name="is_customizable" value="1" <?= (!isset($editProduct) || (int)$editProduct['is_customizable'] === 1) ? 'checked' : '' ?>>
                            <span>Drink customization (Size, Sugar, Ice options)</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" name="is_available" value="1" <?= (!isset($editProduct) || (int)$editProduct['is_available'] === 1) ? 'checked' : '' ?>>
                            <span>Available / In Stock</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" name="is_bestseller" value="1" <?= (!empty($editProduct['is_bestseller'])) ? 'checked' : '' ?>>
                            <span>Mark as Bestseller (Popular badge)</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" name="is_featured" value="1" <?= (!empty($editProduct['is_featured'])) ? 'checked' : '' ?>>
                            <span>Feature on Storefront</span>
                        </label>
                    </div>

                    <button type="submit" class="kb-btn kb-btn-pink kb-btn-lg kb-btn-block">
                        <?= $editProduct ? 'Save Product Changes' : 'Add Product to Menu' ?>
                    </button>
                </form>
            </aside>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>