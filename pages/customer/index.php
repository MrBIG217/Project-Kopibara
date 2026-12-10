<?php
// ============================================================
// pages/customer/index.php
// Kawaii pastel Home page: playful hero, quick category pills,
// 3-card spotlight, and a single promo strip.
// ============================================================

$pageTitle = 'Home';
require_once __DIR__ . '/../../includes/header.php';

$pdo = getDB();

$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();
$picks = $pdo->query("
    SELECT p.*
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE
        p.is_available = 1
        AND p.is_featured = 1
        AND c.is_active = 1
    ORDER BY
        p.is_bestseller DESC,
        p.id ASC
    LIMIT 3
")->fetchAll();
$topPromo   = $pdo->query("SELECT * FROM promotions WHERE is_active = 1 ORDER BY discount_percent DESC, id DESC LIMIT 1")->fetch();
?>

<main class="kb-main kb-main-flush">
    <!-- 1. FULL-WIDTH BAND (spans 100% of screen width!) -->
    <section class="kb-hero-band" style="
    position: relative;
    isolation: isolate;
    overflow: hidden;
    margin-top: -85px;
    padding-top: 85px;
    ">

    <!-- Background Image - Theme Aware -->
        <div class="kb-hero-background" aria-hidden="true">

            <img
                class="kb-hero-bg-light"
                src="../../assets/images/Cozy Café Widescreen.webp"
                alt=""
            >

            <img
                class="kb-hero-bg-dark"
                src="../../assets/images/Cozy Café Widescreen DM.webp"
                alt=""
            >

        </div>
    </div>

    <!-- HERO CONTENT -->
    <div class="container" style="
    position: relative;
    z-index: 1;
    padding-top: 55px;
    padding-bottom: 65px;
    ">

        <div class="kb-hero-content">

            <span class="kb-badge badge-pink">
                &#9829; Freshly brewed with capybara calm
            </span>

            <h1 class="kb-hero-title">
                Sip Happy,<br>
                Stay Cozy. <?= getDoodleRaysSvg('#FFD66B') ?>
            </h1>

            <p class="kb-hero-sub">
                Pastel matcha, velvety lattes, and warm flaky bakes made fresh to order.
            </p>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="menu.php" class="kb-btn kb-btn-pink kb-btn-lg">
                    Browse Menu &rarr;
                </a>

                <a href="track.php" class="kb-btn kb-btn-soft kb-btn-lg">
                    Track Order
                </a>
            </div>

        </div>
    </div>

    <!-- BOTTOM WAVY EDGE -->
    <svg
    viewBox="0 0 1200 24"
    preserveAspectRatio="none"
    aria-hidden="true"
    style="
        position: absolute;
        bottom: 0;
        left: 0;
        width: 150%;
        height: 32px;
        z-index: 2;
        display: block;
        pointer-events: none;
    "
>
    <!-- Cream wave fill -->
    <path
        d="M0 12 Q50 2 100 12 T200 12 T300 12 T400 12 T500 12 T600 12 T700 12 T800 12 T900 12 T1000 12 T1100 12 T1200 12 V24 H0 Z"
        fill="var(--bg)"
    />

    <!-- Exact matching wave outline -->
    <path
        d="M0 12 Q50 2 100 12 T200 12 T300 12 T400 12 T500 12 T600 12 T700 12 T800 12 T900 12 T1000 12 T1100 12 T1200 12"
        fill="none"
        stroke="var(--border-strong)"
        stroke-width="2.4"
        stroke-linecap="round"
    />
</svg>

</section>

    <div class="container" style="padding-top: 26px;">

    <!-- Quick Category Shortcuts -->
    <?php if (!empty($categories)): ?>
    <nav class="kb-cat-strip" aria-label="Quick categories">
        <?php foreach ($categories as $cat): ?>
            <a href="menu.php?category=<?= urlencode($cat['slug']) ?>" class="kb-cat-pill">
                <?= getCategoryIconSvg($cat['icon'] ?: $cat['slug']) ?>
                <span><?= e($cat['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <!-- 3-Item Curated Spotlight -->
    <?php if (!empty($picks)): ?>
    <section>
        <div class="kb-page-head" style="margin-bottom:18px;">
            <div>
                <h2 class="kb-title" style="font-size:1.55rem;"><?= getDoodleRaysFlippedSvg('#FF9AB2') ?> Capy&rsquo;s Top Picks <?= getDoodleRaysSvg('#FF9AB2') ?></h2>
                <p class="kb-sub" style="padding-left: 15px;">Three cozy favorites to start with</p>
            </div>
            <a href="menu.php" class="kb-btn kb-btn-soft kb-btn-sm">See All &rarr;</a>
        </div>

        <div class="kb-grid-3">
            <?php foreach ($picks as $product): ?>
                <?php require __DIR__ . '/../../components/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Single Compact Promo Ribbon -->
    <?php if ($topPromo): ?>
    <section class="kb-promo-banner">
        <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
            <div>
                <span class="kb-badge badge-butter" style="margin-bottom:6px;">&#10022; <?= (int)$topPromo['discount_percent'] ?>% OFF</span>
                <div class="kb-card-title"><?= e($topPromo['title']) ?></div>
                <p style="font-size:0.88rem; color:var(--ink-muted);"><?= e($topPromo['subtitle']) ?></p>
            </div>
        </div>
        <button type="button"
                class="kb-btn kb-btn-primary kb-btn-sm js-copy-ref"
                data-copy="<?= e($topPromo['code']) ?>">
            Copy Code: <span class="mono"><?= e($topPromo['code']) ?></span>
        </button>
    </section>
    <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
