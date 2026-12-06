<?php
$pageTitle = 'Terms of Use';
require_once __DIR__ . '/../../includes/header.php';
?>
<main class="container kb-main">
    <div class="kb-legal-wrap">
        <div class="kb-page-head">
            <div>
                <span class="kb-badge badge-lavender" style="margin-bottom:8px;">Platform Rules</span>
                <h1 class="kb-title">Terms of Use</h1>
                <p class="kb-sub">Last updated: <?= date('F Y') ?></p>
            </div>
            <a href="index.php" class="kb-btn kb-btn-soft kb-btn-sm">&larr; Home</a>
        </div>

        <article class="kb-card kb-card-lg">
            <div class="kb-legal-section">
                <h2>1. Acceptable Use</h2>
                <p>By browsing or placing orders on <?= e(APP_NAME) ?>, you agree to provide accurate contact information (name, email, and mobile number) solely for order preparation and notifications, and not to misuse promo codes, automated scripts, or staff portals.</p>
            </div>

            <div class="kb-legal-section">
                <h2>2. Customer Accounts</h2>
                <ul>
                    <li>You are responsible for keeping your account password confidential.</li>
                    <li>We may suspend or deactivate accounts involved in fraudulent orders or abusive behavior.</li>
                </ul>
            </div>

            <div class="kb-legal-section">
                <h2>3. Privacy &amp; Order Data</h2>
                <p>Details submitted at checkout or registration are stored strictly to process your order, display your order history, and help baristas identify your cup. We do not sell customer information to third parties.</p>
            </div>

            <div class="kb-legal-section">
                <h2>4. Intellectual Property &amp; Changes</h2>
                <p>All <?= e(APP_NAME) ?> branding, menu photography, illustrations, and website design belong to <?= e(APP_NAME) ?>. We may update these Terms of Use and our menu availability at any time without prior notice.</p>
            </div>
        </article>
    </div>
</main>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>