<?php
$pageTitle = 'Terms of Service';
require_once __DIR__ . '/../../includes/header.php';
?>
<main class="container kb-main">
    <div class="kb-legal-wrap">
        <div class="kb-page-head">
            <div>
                <span class="kb-badge badge-pink" style="margin-bottom:8px;">Legal &amp; Ordering Policy</span>
                <h1 class="kb-title">Terms of Service</h1>
                <p class="kb-sub">Last updated: <?= date('F Y') ?></p>
            </div>
            <a href="menu.php" class="kb-btn kb-btn-soft kb-btn-sm">&larr; Back to Menu</a>
        </div>

        <article class="kb-card kb-card-lg">
            <div class="kb-legal-section">
                <h2>1. Orders &amp; Acceptance</h2>
                <p>When you place an order through <?= e(APP_NAME) ?> for Counter Pickup or Dine-In, your order enters our queue as <strong>Received</strong>. Our baristas verify item availability before marking it <strong>Confirmed</strong>. We reserve the right to decline an order if an ingredient is temporarily out of stock.</p>
            </div>

            <div class="kb-legal-section">
                <h2>2. Pricing &amp; Payments</h2>
                <ul>
                    <li>All menu prices and customization add-ons are listed in Philippine Pesos (<?= KB_CURRENCY_SYMBOL ?>).</li>
                    <li>Accepted payment methods include Cash at the counter, QR / E-Wallet (GCash, Maya, QRPh), and Card.</li>
                    <li>Orders paid in-store must be settled upon pickup or table service.</li>
                </ul>
            </div>

            <div class="kb-legal-section">
                <h2>3. Promotions &amp; Discounts</h2>
                <p>Promo codes (such as welcome treats) apply only while active, cannot be combined unless stated otherwise, and have no cash value.</p>
            </div>

            <div class="kb-legal-section">
                <h2>4. Cancellations, Refunds &amp; Pickup</h2>
                <ul>
                    <li>You may request a cancellation before your drink status moves to <strong>Brewing</strong> by speaking with our counter crew.</li>
                    <li>Because drinks and pastries are prepared fresh to order, completed or already-brewed items are generally non-refundable unless incorrect or damaged.</li>
                    <li>Please collect pickup orders promptly using your order code (e.g., <span class="mono">KPB-...</span>) shown on the <a href="track.php" style="text-decoration:underline; font-weight:700;">Track Order</a> page.</li>
                </ul>
            </div>

            <div class="kb-legal-section">
                <h2>5. Contact Us</h2>
                <p>Questions about an order or refund? Reach us at <a href="mailto:<?= e(CAFE_EMAIL) ?>" style="font-weight:700; text-decoration:underline;"><?= e(CAFE_EMAIL) ?></a>, call <?= e(CAFE_PHONE) ?>, or visit <?= e(CAFE_ADDRESS) ?>.</p>
            </div>
        </article>
    </div>
</main>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>