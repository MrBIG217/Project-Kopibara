<footer class="kb-footer">
    <svg class="kb-footer-wave" viewBox="0 0 1200 16" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 16 H1200 V8 Q1150 0 1100 8 T1000 8 T900 8 T800 8 T700 8 T600 8 T500 8 T400 8 T300 8 T200 8 T100 8 T0 8 Z" fill="var(--footer-bg)"/>
        <path d="M0 8 Q50 0 100 8 T200 8 T300 8 T400 8 T500 8 T600 8 T700 8 T800 8 T900 8 T1000 8 T1100 8 T1200 8" fill="none" stroke="var(--border-strong)" stroke-width="2.2" stroke-linecap="round"/>
    </svg>
    <div class="container kb-footer-inner">
        <div class="kb-footer-brand">
            <strong><?= APP_NAME ?></strong> &mdash; <?= APP_TAGLINE ?>
        </div>
        <div class="kb-footer-links">
            <!-- <a href="<?= CUSTOMER_URL ?>/index.php">Home</a>
            <a href="<?= CUSTOMER_URL ?>/menu.php">Menu</a>
            <a href="<?= CUSTOMER_URL ?>/track.php">Track Order</a>
            <a href="<?= CUSTOMER_URL ?>/cart.php">Bag</a> -->
            <a href="<?= CUSTOMER_URL ?>/terms-of-service.php">Terms of Service</a>
            <a href="<?= CUSTOMER_URL ?>/terms-of-use.php">Terms of Use</a>
            <a href="<?= CUSTOMER_URL ?>/certifications.php">Certifications</a>
            <a href="<?= ADMIN_URL ?>/login.php">Staff Portal</a>
        </div>
        <div class="kb-footer-copy">
            &copy; <?= date('Y') ?> <?= APP_NAME ?>. Brewed with calm vibes.
        </div>
    </div>
</footer>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/cart.js"></script>
</body>
</html>