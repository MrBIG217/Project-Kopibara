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


// ============================================================
// PRODUCT IMAGE MANAGEMENT
// Stores images inside category folders using product names.
// ============================================================

// Generate a filename using the product name.
function makeProductImageFilename($productName, $extension) {
    $baseName = strtolower(
        trim(
            preg_replace('/[^A-Za-z0-9]+/', '-', $productName),
            '-'
        )
    );

    if ($baseName === '') {
        $baseName = 'product';
    }

    // Random suffix prevents filename conflicts.
    return $baseName . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
}


// Create or retrieve the category image folder.
function getProductCategoryImageFolder($categorySlug, &$errorMsg) {

    $categorySlug = strtolower(trim((string)$categorySlug));

    // Only allow safe folder names.
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $categorySlug)) {
        $errorMsg = 'Invalid product category folder name.';
        return false;
    }

    $productsDir = __DIR__ . '/../../assets/images/products';

    $categoryDir = $productsDir . DIRECTORY_SEPARATOR . $categorySlug;

    if (!is_dir($categoryDir)) {
        if (!mkdir($categoryDir, 0755, true) && !is_dir($categoryDir)) {
            $errorMsg = 'Could not create product category folder.';
            return false;
        }
    }

    return [
        'dir' => $categoryDir,
        'slug' => $categorySlug
    ];
}


// Upload a product image into its category folder.
function handleProductImageUpload($fileInputName, $productName, $categorySlug, &$errorMsg) {

    if (
        !isset($_FILES[$fileInputName]) ||
        $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    $file = $_FILES[$fileInputName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'Image upload failed.';
        return false;
    }

    // Maximum image size: 3 MB.
    if ($file['size'] > 3 * 1024 * 1024) {
        $errorMsg = 'Image must be smaller than 3 MB.';
        return false;
    }

    // Validate actual image MIME type.
    $mime = '';

    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($file['tmp_name']);
    } else {
        $imgInfo = @getimagesize($file['tmp_name']);
        $mime = $imgInfo['mime'] ?? '';
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif'
    ];

    if (!isset($allowedMimes[$mime])) {
        $errorMsg = 'Only JPG, PNG, WebP, or GIF images are allowed.';
        return false;
    }

    // Get or create category folder.
    $folder = getProductCategoryImageFolder($categorySlug, $errorMsg);

    if ($folder === false) {
        return false;
    }

    // Generate filename based on product name.
    $filename = makeProductImageFilename(
        $productName,
        $allowedMimes[$mime]
    );

    $destPath = $folder['dir'] . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $errorMsg = 'Could not save uploaded product image.';
        return false;
    }

    // Return the relative path for MySQL.
    return 'assets/images/products/' . $folder['slug'] . '/' . $filename;
}


// Move and rename an existing product image when its
// product name or category changes.
function moveProductImageToCategory($relativePath, $productName, $categorySlug, &$errorMsg) {

    $relativePath = str_replace('\\', '/', trim((string)$relativePath));

    if ($relativePath === '') {
        return '';
    }

    // Only manage files inside the products image directory.
    if (strpos($relativePath, 'assets/images/products/') !== 0) {
        $errorMsg = 'Existing image path is outside the products folder.';
        return false;
    }

    $sourcePath = __DIR__ . '/../../' . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    // Keep the original path if the file is already missing.
    if (!is_file($sourcePath)) {
        return $relativePath;
    }

    $folder = getProductCategoryImageFolder($categorySlug, $errorMsg);

    if ($folder === false) {
        return false;
    }

    $sourceReal = realpath($sourcePath);
    $productsRoot = realpath(__DIR__ . '/../../assets/images/products');

    // Prevent moving files outside the products directory.
    if (
        !$sourceReal ||
        !$productsRoot ||
        strpos($sourceReal, $productsRoot . DIRECTORY_SEPARATOR) !== 0
    ) {
        $errorMsg = 'Invalid existing product image location.';
        return false;
    }

    $extension = strtolower(pathinfo($sourceReal, PATHINFO_EXTENSION));

    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        $errorMsg = 'Unsupported existing product image format.';
        return false;
    }

    $filename = makeProductImageFilename($productName, $extension);

    $destination = $folder['dir'] . DIRECTORY_SEPARATOR . $filename;

    if (!rename($sourceReal, $destination)) {
        $errorMsg = 'Could not reorganize the existing product image.';
        return false;
    }

    return 'assets/images/products/' . $folder['slug'] . '/' . $filename;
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

        
        $uploadErr = '';

        // Get the category slug from MySQL.
        $categoryStmt = $pdo->prepare(
            "SELECT slug FROM categories WHERE id = ?"
        );

        $categoryStmt->execute([$categoryId]);

        $categorySlug = $categoryStmt->fetchColumn();

        if (!$categorySlug) {
            setFlash('error', 'Selected product category does not exist.');

            redirectProducts($productId > 0 ? ['edit' => $productId] : []);
        }

        // Upload using both the product name and category.
        $uploadedTo = handleProductImageUpload(
            'product_image',
            $name,
            $categorySlug,
            $uploadErr
        );

        if ($uploadedTo === false) {
            setFlash('error', $uploadErr);

            redirectProducts($productId > 0 ? ['edit' => $productId] : []);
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
            } elseif (!$removeImage && $finalImage !== '') {
                $moveErr = '';
                $movedImage = moveProductImageToCategory(
                    $finalImage,
                    $name,
                    $categorySlug,
                    $moveErr
                );

                if ($movedImage === false) {
                    setFlash('error', $moveErr);
                    redirectProducts(['edit' => $productId]);
                }

                $finalImage = $movedImage;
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


    // 6. Edit Existing Category
    if ($action === 'edit_category') {

        $catId = (int)($_POST['category_id'] ?? 0);
        $catName = trim($_POST['cat_name'] ?? '');
        $sortOrd = max(0, (int)($_POST['sort_order'] ?? 0));

        // Validate category ID and name.
        if ($catId <= 0 || $catName === '') {

            setFlash('error', 'Please provide a valid category name.');

        } elseif (preg_match('/^.{1,80}$/us', $catName) !== 1) {

            setFlash('error', 'Category name must not exceed 80 characters.');

        } else {

            // Make sure the category exists.
            $existingStmt = $pdo->prepare(
                "SELECT id FROM categories WHERE id = ?"
            );

            $existingStmt->execute([$catId]);

            $existingCategory = $existingStmt->fetch();

            if (!$existingCategory) {

                setFlash('error', 'Category could not be found.');

            } else {

                // Prevent duplicate category names.
                $duplicateStmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM categories
                    WHERE LOWER(name) = LOWER(?)
                    AND id != ?
                ");

                $duplicateStmt->execute([$catName, $catId]);

                if ((int)$duplicateStmt->fetchColumn() > 0) {

                    setFlash('error', 'A category with that name already exists.');

                } else {

                    // Only update display name and display order.
                    // Keep the original slug to preserve image folders.
                    $updateStmt = $pdo->prepare("
                        UPDATE categories
                        SET name = ?, sort_order = ?
                        WHERE id = ?
                    ");

                    $updateStmt->execute([
                        $catName,
                        $sortOrd,
                        $catId
                    ]);

                    setFlash(
                        'success',
                        "Category '{$catName}' updated successfully!"
                    );
                }
            }
        }

        header('Location: products.php?tab=categories');
        exit;
    }


    // 7. Toggle Category Active Status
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

    // 8. Delete Category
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


// Load category details when editing a category.
$editCategoryId = (int)($_GET['edit_category'] ?? 0);
$editCategory = null;

if ($activeTab === 'categories' && $editCategoryId > 0) {

    foreach ($categories as $category) {

        if ((int)$category['id'] === $editCategoryId) {
            $editCategory = $category;
            break;
        }
    }

}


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
                                        <div style="display:flex; gap:6px; flex-wrap:wrap;">

                                            <a href="products.php?tab=categories&amp;edit_category=<?= (int)$cat['id'] ?>"
                                            class="kb-btn kb-btn-soft kb-btn-sm">
                                                Edit
                                            </a>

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

                <h2 class="kb-card-title" style="margin-bottom:14px;">
                    <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
                </h2>

                <form method="POST">

                    <input type="hidden"
                        name="action"
                        value="<?= $editCategory ? 'edit_category' : 'add_category' ?>">

                    <?php if ($editCategory): ?>
                        <input type="hidden"
                            name="category_id"
                            value="<?= (int)$editCategory['id'] ?>">
                    <?php endif; ?>

                    <div class="kb-field">

                        <label class="kb-label" for="cat_name">
                            Category Name *
                        </label>

                        <input type="text"
                            id="cat_name"
                            name="cat_name"
                            class="kb-input"
                            placeholder="e.g., Seasonal Specials"
                            maxlength="80"
                            value="<?= e($editCategory['name'] ?? '') ?>"
                            required>

                    </div>

                    <div class="kb-field">

                        <label class="kb-label" for="sort_order">
                            Display Order
                        </label>

                        <input type="number"
                            id="sort_order"
                            name="sort_order"
                            class="kb-input"
                            min="0"
                            value="<?= (int)($editCategory['sort_order'] ?? (count($categories) + 1)) ?>">

                    </div>

                    <button type="submit"
                            class="kb-btn kb-btn-pink kb-btn-block">

                        <?= $editCategory ? 'Save Category Changes' : 'Create Category' ?>

                    </button>

                    <?php if ($editCategory): ?>

                        <a href="products.php?tab=categories"
                        class="kb-btn kb-btn-ghost kb-btn-block"
                        style="margin-top:8px; text-align:center;">

                            Cancel Editing

                        </a>

                    <?php endif; ?>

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

                    <div class="kb-field">
                        <label class="kb-label" for="prod_prep">Prep Time (mins)</label>
                        <input type="number" min="1" max="60" id="prod_prep" name="prep_minutes" class="kb-input" value="<?= (int)($editProduct['prep_minutes'] ?? 5) ?>">
                    </div>

                    <?php
                    $hasCustomPhoto = ($editProduct && !empty($editProduct['image_path']));
                    $existingPhotoUrl = $hasCustomPhoto ? getProductVisual($editProduct) : '';
                    $existingPhotoName = $hasCustomPhoto ? basename($editProduct['image_path']) : '';
                    ?>
                    <div class="kb-field">
                        <label class="kb-label" for="prod_image">
                            <span>Product Photo</span>
                            <span class="kb-hint">JPG, PNG, WebP, GIF &bull; Max 3 MB</span>
                        </label>

                        <div class="kb-upload-card <?= $hasCustomPhoto ? 'has-preview' : '' ?>"
                             id="prodUploadCard"
                             data-existing-url="<?= e($existingPhotoUrl) ?>"
                             data-existing-name="<?= e($existingPhotoName) ?>">
                            <input type="file"
                                   id="prod_image"
                                   name="product_image"
                                   accept="image/jpeg,image/png,image/webp,image/gif"
                                   class="kb-upload-input">

                            <?php if ($hasCustomPhoto): ?>
                                <input type="checkbox" id="remove_image_cb" name="remove_image" value="1" hidden>
                            <?php endif; ?>

                            <!-- Dropzone Empty State -->
                            <div class="kb-upload-empty" id="uploadEmptyState">
                                <div class="kb-upload-icon-ring" aria-hidden="true">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="14" rx="3"/>
                                        <circle cx="8.5" cy="10.5" r="1.5"/>
                                        <path d="M21 15l-4.5-4.5L9 18"/>
                                    </svg>
                                </div>
                                <div class="kb-upload-title">Drop a cozy photo here</div>
                                <div class="kb-upload-sub">or <span class="kb-upload-link">browse files</span> &bull; opens crop editor</div>
                            </div>

                            <!-- Thumbnail Preview State -->
                            <div class="kb-upload-preview" id="uploadPreviewState">
                                <div class="kb-upload-thumb-wrap">
                                    <img id="uploadPreviewImg" src="<?= e($existingPhotoUrl) ?>" alt="Product preview">
                                    <span class="kb-badge badge-mint kb-upload-status" id="uploadStatusBadge">Saved</span>
                                </div>

                                <div class="kb-upload-meta">
                                    <div class="kb-upload-filename" id="uploadFileName"><?= e($existingPhotoName) ?></div>
                                    <div class="kb-upload-dims" id="uploadFileMeta"><?= $hasCustomPhoto ? 'Active storefront photo' : '' ?></div>

                                    <div class="kb-upload-actions">
                                        <button type="button" class="kb-btn kb-btn-soft kb-btn-sm" id="btnChangePhoto">Change</button>
                                        <button type="button" class="kb-btn kb-btn-pink kb-btn-sm" id="btnCropPhoto">Crop</button>
                                        <button type="button" class="kb-btn kb-btn-danger" id="btnRemovePhoto">Remove</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Removed State -->
                            <div class="kb-upload-removed" id="uploadRemovedState">
                                <span class="kb-badge badge-danger">Photo will be removed on save</span>
                                <div style="display:flex; gap:8px; justify-content:center; margin-top:10px;">
                                    <button type="button" class="kb-btn kb-btn-soft kb-btn-sm" id="btnUndoRemove">Undo</button>
                                    <button type="button" class="kb-btn kb-btn-pink kb-btn-sm" id="btnPickReplacement">Upload New</button>
                                </div>
                            </div>
                        </div>
                    </div>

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

<!-- Crop Editor Modal (placed outside <main> so transforms never clip fixed positioning) -->
<div class="kb-crop-backdrop" id="cropModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="cropModalTitle">
    <div class="kb-crop-modal">
        <div class="kb-crop-head">
            <div>
                <h2 class="kb-card-title" id="cropModalTitle" style="font-size:1.35rem;">Adjust &amp; Crop Photo</h2>
                <p style="font-size:0.84rem; color:var(--ink-muted);">Frame your treat cleanly for the storefront menu card.</p>
            </div>
            <button type="button" class="kb-btn kb-btn-soft kb-btn-sm" id="btnCropClose" aria-label="Close crop editor">&times;</button>
        </div>

        <div class="kb-crop-body">
            <div class="kb-crop-stage-wrap">
                <div class="kb-crop-stage" id="cropStage">
                    <canvas id="cropCanvas"></canvas>
                </div>
                <div class="kb-crop-hint">
                    Drag box to move &bull; Drag corners to resize &bull; Scroll or drag outside to zoom &amp; pan
                </div>
            </div>

            <aside class="kb-crop-sidebar">
                <div class="kb-crop-live-card">
                    <div class="kb-crop-group-label">
                        <span>Card Preview</span>
                        <span id="cropLiveDims" class="mono" style="text-transform:none;">&mdash;</span>
                    </div>
                    <div class="kb-crop-live-thumb">
                        <canvas id="cropLiveCanvas"></canvas>
                    </div>
                </div>

                <div>
                    <div class="kb-crop-group-label"><span>Aspect Ratio</span></div>
                    <div class="kb-crop-ratio-grid">
                        <button type="button" class="kb-crop-pill active" data-crop-ratio="4:3">4:3 Menu</button>
                        <button type="button" class="kb-crop-pill" data-crop-ratio="1:1">1:1 Square</button>
                        <button type="button" class="kb-crop-pill" data-crop-ratio="3:4">3:4 Tall</button>
                        <button type="button" class="kb-crop-pill" data-crop-ratio="free">Free</button>
                    </div>
                </div>

                <div>
                    <div class="kb-crop-group-label">
                        <span>Zoom</span>
                        <span id="cropZoomValue" class="tabular">100%</span>
                    </div>
                    <div class="kb-crop-zoom-row">
                        <button type="button" class="kb-qty-btn" id="cropZoomOut" aria-label="Zoom out">&minus;</button>
                        <input type="range" id="cropZoomRange" class="kb-crop-range" min="1" max="3" step="0.05" value="1">
                        <button type="button" class="kb-qty-btn" id="cropZoomIn" aria-label="Zoom in">+</button>
                    </div>
                </div>

                <div>
                    <div class="kb-crop-group-label"><span>Transform</span></div>
                    <div class="kb-crop-tools">
                        <button type="button" class="kb-crop-pill" id="btnCropRotateL" title="Rotate Left 90°">&#8634; 90°</button>
                        <button type="button" class="kb-crop-pill" id="btnCropRotateR" title="Rotate Right 90°">&#8635; 90°</button>
                        <button type="button" class="kb-crop-pill" id="btnCropFlipH" title="Flip Horizontally">&#8644; Flip</button>
                    </div>
                    <button type="button" class="kb-btn kb-btn-ghost kb-btn-sm kb-btn-block" id="btnCropReset" style="margin-top:6px;">
                        Reset Framing
                    </button>
                </div>
            </aside>
        </div>

        <div class="kb-crop-foot">
            <button type="button" class="kb-btn kb-btn-ghost kb-btn-sm" id="btnUseOriginal">
                Skip &amp; Use Original
            </button>
            <div style="display:flex; gap:8px;">
                <button type="button" class="kb-btn kb-btn-soft" id="btnCropCancel">Cancel</button>
                <button type="button" class="kb-btn kb-btn-pink" id="btnApplyCrop">Apply Crop &#10003;</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/image-cropper.js"></script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>