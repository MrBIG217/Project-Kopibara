<footer class="kb-footer">
    <div class="container kb-footer-inner">
        <div class="kb-footer-brand">
            <strong><?= APP_NAME ?></strong> &mdash; <?= APP_TAGLINE ?>
        </div>
        <div class="kb-footer-links">
            <a href="<?= CUSTOMER_URL ?>/index.php">Home</a>
            <a href="<?= CUSTOMER_URL ?>/menu.php">Menu</a>
            <a href="<?= CUSTOMER_URL ?>/track.php">Track Order</a>
            <a href="<?= CUSTOMER_URL ?>/cart.php">Bag</a>
            <a href="<?= ADMIN_URL ?>/login.php">Admin / Staff Portal</a>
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