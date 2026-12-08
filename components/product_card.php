<?php
// ============================================================
// components/product_card.php
// Clean kawaii product card shared by Home and Menu pages.
// Expects $product array to be set before including this file.
// ============================================================

$imgSrc       = getProductVisual($product);
$isAvailable  = ((int)$product['is_available'] === 1);
$isBestseller = !empty($product['is_bestseller']);
$productUrl   = CUSTOMER_URL . '/product.php?id=' . (int)$product['id'];
?>
<article class="kb-product-card <?= $isAvailable ? '' : 'is-soldout' ?>">
        <?php
        $isPhoto = isRealProductPhoto($imgSrc);
        $focus   = normalizeImageFocus($product['image_focus'] ?? '50% 50%');
        ?>
            <a href="<?= $productUrl ?>" class="kb-product-thumb <?= $isPhoto ? 'is-photo' : '' ?>" aria-label="<?= e($product['name']) ?>">
                <img src="<?= $imgSrc ?>" alt="<?= e($product['name']) ?>" loading="lazy" <?= $isPhoto ? 'style="object-position:' . e($focus) . ';"' : '' ?>>

        <?php if ($isBestseller): ?>
            <span class="kb-badge badge-peach kb-thumb-tag">&#9733; Popular</span>
        <?php endif; ?>

        <?php if (!$isAvailable): ?>
            <div class="kb-soldout-veil">
                <span class="kb-badge badge-danger">Restocking</span>
            </div>
        <?php endif; ?>
    </a>

    <a href="<?= $productUrl ?>">
        <h3 class="kb-product-name"><?= e($product['name']) ?></h3>
    </a>

    <div class="kb-product-foot">
        <span class="kb-price tabular"><?= formatPrice($product['base_price']) ?></span>

        <?php if ($isAvailable): ?>
            <button type="button"
                    class="kb-add-btn js-quick-add"
                    data-id="<?= (int)$product['id'] ?>"
                    title="Quick add <?= e($product['name']) ?>"
                    aria-label="Add <?= e($product['name']) ?> to bag">+</button>
        <?php else: ?>
            <span class="kb-badge badge-neutral">Sold out</span>
        <?php endif; ?>
    </div>
</article>
