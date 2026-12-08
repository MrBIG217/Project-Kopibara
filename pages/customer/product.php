<?php
// ============================================================
// pages/customer/product.php
// Simple, calm Product Detail & Drink Customizer page.
// ============================================================

require_once __DIR__ . '/../../includes/functions.php';

$id  = (int)($_GET['id'] ?? 0);
$pdo = getDB();

$stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug
                       FROM products p
                       JOIN categories c ON p.category_id = c.id
                       WHERE p.id = ? AND c.is_active = 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Item not found.');
    header('Location: menu.php');
    exit;
}

$addons  = $pdo->query("SELECT * FROM product_addons WHERE is_active = 1 ORDER BY price ASC")->fetchAll();
$isDrink = ((int)$product['is_customizable'] === 1);
$isAvail = ((int)$product['is_available'] === 1);

$pageTitle = $product['name'];
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="container kb-main">
    <div style="margin-bottom:18px;">
        <a href="menu.php?category=<?= urlencode($product['category_slug']) ?>" class="kb-btn kb-btn-soft kb-btn-sm">
            &larr; <?= e($product['category_name']) ?>
        </a>
    </div>

    <div class="kb-detail-grid">
        <!-- Left: Cute Stage & Short Note -->
        <aside class="kb-card">
            <?php
            $stageSrc     = getProductVisual($product);
            $stageIsPhoto = isRealProductPhoto($stageSrc);
            $stageFocus   = normalizeImageFocus($product['image_focus'] ?? '50% 50%');
            ?>
            <div class="kb-stage <?= $stageIsPhoto ? 'is-photo' : '' ?>">
                <img src="<?= $stageSrc ?>" alt="<?= e($product['name']) ?>" <?= $stageIsPhoto ? 'style="object-position:' . e($stageFocus) . ';"' : '' ?>>

                <?php if (!empty($product['is_bestseller'])): ?>
                    <span class="kb-badge badge-peach kb-thumb-tag">&#9733; Bestseller</span>
                <?php endif; ?>

                <span class="kb-badge badge-butter" style="position:absolute; bottom:12px; right:12px;">
                    ~<?= (int)($product['prep_minutes'] ?? 5) ?> min prep
                </span>
            </div>

            <p style="margin-top:16px; color:var(--ink-muted); font-size:0.94rem; line-height:1.6;">
                <?= e($product['description']) ?>
            </p>
        </aside>

        <!-- Right: Clean Customizer -->
        <section class="kb-card kb-card-lg">
            <span class="kb-badge badge-pink" style="margin-bottom:8px;"><?= e($product['category_name']) ?></span>
            <h1 class="kb-title"><?= e($product['name']) ?></h1>
            <div class="kb-price tabular" style="font-size:1.35rem; margin-top:4px;">
                <?= formatPriceDecimal($product['base_price']) ?>
            </div>

            <?php if (!$isAvail): ?>
                <div class="kb-alert kb-alert-error" style="margin-top:18px;">
                    <span>Currently restocking for today &mdash; check back soon!</span>
                </div>
                <div style="margin-top:18px;">
                    <a href="menu.php" class="kb-btn kb-btn-primary">Browse Other Treats</a>
                </div>
            <?php else: ?>
                <form id="productCustomForm" data-base-price="<?= (float)$product['base_price'] ?>">
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">

                    <?php if ($isDrink): ?>
                        <div class="kb-option-block">
                            <div class="kb-option-label">
                                <span>Cup Size</span>
                            </div>
                            <div class="kb-pills">
                                <label class="kb-pill-choice">
                                    <input type="radio" name="size" value="Regular" data-mod="0" checked>
                                    <span>Regular</span>
                                </label>
                                <label class="kb-pill-choice">
                                    <input type="radio" name="size" value="Large" data-mod="<?= (float)getSizePriceModifier('Large') ?>">
                                    <span>Large +<?= formatPrice(getSizePriceModifier('Large')) ?></span>
                                </label>
                                <label class="kb-pill-choice">
                                    <input type="radio" name="size" value="Upsize" data-mod="<?= (float)getSizePriceModifier('Upsize') ?>">
                                    <span>Upsize +<?= formatPrice(getSizePriceModifier('Upsize')) ?></span>
                                </label>
                            </div>
                        </div>

                        <div class="kb-option-block">
                            <div class="kb-option-label"><span>Sweetness</span></div>
                            <div class="kb-pills">
                                <?php foreach (['0%', '25%', '50%', '75%', '100%'] as $sugar): ?>
                                    <label class="kb-pill-choice">
                                        <input type="radio" name="sugar_level" value="<?= $sugar ?>" <?= $sugar === '100%' ? 'checked' : '' ?>>
                                        <span><?= $sugar ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="kb-option-block">
                            <div class="kb-option-label"><span>Ice</span></div>
                            <div class="kb-pills">
                                <?php foreach (['No Ice', 'Less Ice', 'Regular Ice', 'Extra Ice'] as $ice): ?>
                                    <label class="kb-pill-choice">
                                        <input type="radio" name="ice_level" value="<?= $ice ?>" <?= $ice === 'Regular Ice' ? 'checked' : '' ?>>
                                        <span><?= $ice ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($isDrink && !empty($addons)): ?>
                        <div class="kb-option-block">
                            <div class="kb-option-label">
                                <span>Yummy Extras</span>
                                <span class="kb-hint">Optional</span>
                            </div>
                            <div class="kb-pills">
                                <?php foreach ($addons as $addon): ?>
                                    <label class="kb-pill-choice">
                                        <input type="checkbox" name="addons[]" value="<?= (int)$addon['id'] ?>" data-price="<?= (float)$addon['price'] ?>">
                                        <span><?= e($addon['name']) ?> +<?= formatPrice($addon['price']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="display:flex; align-items:center; gap:12px; margin-top:26px; flex-wrap:wrap;">
                        <div class="kb-qty">
                            <button type="button" id="qtyMinus" class="kb-qty-btn" aria-label="Decrease">&minus;</button>
                            <input type="number" id="qtyInput" name="quantity" value="1" min="1" readonly class="kb-qty-val">
                            <button type="button" id="qtyPlus" class="kb-qty-btn" aria-label="Increase">+</button>
                        </div>

                        <button type="submit" class="kb-btn kb-btn-pink kb-btn-lg" style="flex:1; min-width:200px;">
                            Add to Bag &bull; <span id="liveProductPrice" class="tabular"><?= formatPrice($product['base_price']) ?></span>
                        </button>
                    </div>
                </form>

                <div id="postAddActions" class="kb-post-add">
                    <span style="font-weight:800; color:var(--mint-ink);">&#10003; Added to your bag!</span>
                    <div style="display:flex; gap:8px;">
                        <a href="menu.php" class="kb-btn kb-btn-soft kb-btn-sm">Keep Browsing</a>
                        <a href="cart.php" class="kb-btn kb-btn-primary kb-btn-sm">View Bag &rarr;</a>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
