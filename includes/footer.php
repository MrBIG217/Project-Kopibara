<?php
// ============================================================
// includes/footer.php
// Clean single footer + toast + JavaScript includes.
// ============================================================
?>
<footer class="kb-footer">
    <div class="container kb-footer-inner">
        <div>
            <strong style="font-family:var(--font-display); color:var(--cocoa); font-size:1.05rem;"><?= APP_NAME ?></strong>
            <span>&bull; <?= APP_TAGLINE ?></span>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:14px;">
            <span><?= CAFE_ADDRESS ?></span>
            <span>Daily 7 AM &ndash; 10 PM</span>
            <span><?= CAFE_EMAIL ?></span>
        </div>
    </div>
</footer>

<div id="toast" class="toast"></div>

<script>const BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/cart.js"></script>
</body>
</html>
