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
$picks      = $pdo->query("SELECT * FROM products WHERE is_available = 1 ORDER BY is_bestseller DESC, is_featured DESC, id ASC LIMIT 3")->fetchAll();
$topPromo   = $pdo->query("SELECT * FROM promotions WHERE is_active = 1 ORDER BY discount_percent DESC, id DESC LIMIT 1")->fetch();
?>

<main class="container kb-main">
    <!-- Playful Pastel Hero -->
    <section class="kb-hero">
        <div>
            <span class="kb-badge badge-pink">&#9829; Freshly brewed with capybara calm</span>
            <h1 class="kb-hero-title">Sip Happy,<br>Stay Cozy.</h1>
            <p class="kb-hero-sub">
                Pastel matcha, velvety lattes, and warm flaky bakes made fresh to order.
            </p>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="menu.php" class="kb-btn kb-btn-pink kb-btn-lg">Browse Menu &rarr;</a>
                <a href="track.php" class="kb-btn kb-btn-soft kb-btn-lg">Track Order</a>
            </div>
        </div>

        <div class="kb-hero-art">
            <div class="kb-float">
                <?= getKawaiiMascotSvg(220) ?>
            </div>
        </div>
    </section>

    <!-- Quick Category Shortcuts -->
    <?php if (!empty($categories)): ?>
    <nav class="kb-cat-strip" aria-label="Quick categories">
        <?php foreach ($categories as $cat): ?>
            <a href="menu.php?category=<?= urlencode($cat['slug']) ?>" class="kb-cat-pill">
                <?= e($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <!-- 3-Item Curated Spotlight -->
    <?php if (!empty($picks)): ?>
    <section>
        <div class="kb-page-head" style="margin-bottom:18px;">
            <div>
                <h2 class="kb-title" style="font-size:1.55rem;">Capy&rsquo;s Top Picks</h2>
                <p class="kb-sub">Three cozy favorites to start with</p>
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
        <div>
            <span class="kb-badge badge-butter" style="margin-bottom:6px;">&#10022; <?= (int)$topPromo['discount_percent'] ?>% OFF</span>
            <div class="kb-card-title"><?= e($topPromo['title']) ?></div>
            <p style="font-size:0.88rem; color:var(--ink-muted);"><?= e($topPromo['subtitle']) ?></p>
        </div>
        <button type="button"
                class="kb-btn kb-btn-primary kb-btn-sm js-copy-ref"
                data-copy="<?= e($topPromo['code']) ?>">
            Copy Code: <span class="mono"><?= e($topPromo['code']) ?></span>
        </button>
    </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
