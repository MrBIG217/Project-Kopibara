<?php
// ============================================================
// includes/header.php
// Shared Customer Storefront Navigation Bar + HTML <head>.
// Includes subtle Staff / Admin Studio link in top actions.
// ============================================================

require_once __DIR__ . '/functions.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$user        = currentUser();
$cartCount   = getCartCount();
$flash       = getFlash();

$userInitials = '';
$firstName    = '';
if ($user) {
    $parts        = preg_split('/\s+/', trim($user['name']));
    $firstName    = $parts[0] ?? 'Friend';
    $userInitials = strtoupper(substr($parts[0] ?? 'K', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}

$isWorkspaceUser = ($user && in_array($user['role'], ['admin', 'staff'], true));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' | ' : '' ?><?= APP_NAME ?></title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('kopibara-theme');
                var theme = (saved === 'light' || saved === 'dark')
                    ? saved
                    : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
    <script>const BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>
<header class="kb-nav">
    <div class="container kb-nav-inner">
        <a href="<?= CUSTOMER_URL ?>/index.php" class="kb-brand">
            <span><?= APP_NAME ?></span>
        </a>

        <ul class="kb-nav-links" id="navLinks">
            <li><a href="<?= CUSTOMER_URL ?>/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a></li>
            <li><a href="<?= CUSTOMER_URL ?>/menu.php" class="<?= in_array($currentPage, ['menu.php', 'product.php'], true) ? 'active' : '' ?>">Menu</a></li>
            <li><a href="<?= CUSTOMER_URL ?>/track.php" class="<?= $currentPage === 'track.php' ? 'active' : '' ?>">Track Order</a></li>
            <?php if ($user): ?>
                <li><a href="<?= CUSTOMER_URL ?>/account.php?tab=orders" class="<?= ($currentPage === 'account.php' && ($_GET['tab'] ?? 'orders') !== 'settings') ? 'active' : '' ?>">My Orders</a></li>
            <?php endif; ?>
        </ul>

        <div class="kb-nav-actions">
            <button type="button" class="kb-theme-toggle" id="themeToggle" aria-label="Toggle color theme" title="Toggle light/dark mode">
                <svg class="kb-icon-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
                <svg class="kb-icon-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>

            <a href="<?= CUSTOMER_URL ?>/cart.php" class="kb-pill-link <?= $currentPage === 'cart.php' ? 'active' : '' ?>" title="Shopping Bag">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span>Bag</span>
                <span class="kb-count-bubble" id="headerCartCount" <?= $cartCount > 0 ? '' : 'style="display:none;"' ?>><?= $cartCount ?></span>
            </a>

            <?php if ($isWorkspaceUser): ?>
                <a href="<?= ADMIN_URL ?>/<?= $user['role'] === 'admin' ? 'index.php' : 'orders.php' ?>" class="kb-pill-link" style="background:var(--lavender-soft); color:var(--lavender-ink); border-color:var(--lavender);" title="Open Admin & Staff Workspace">
                    <span>Studio</span>
                </a>
            <?php endif; ?>

            <?php if ($user): ?>
                <a href="<?= CUSTOMER_URL ?>/account.php?tab=settings" class="kb-pill-link <?= ($currentPage === 'account.php' && ($_GET['tab'] ?? '') === 'settings') ? 'active' : '' ?>" title="My Profile">
                    <span class="kb-avatar"><?= e($userInitials) ?></span>
                    <span><?= e($firstName) ?></span>
                </a>
            <?php else: ?>
                <a href="<?= CUSTOMER_URL ?>/login.php" class="kb-btn kb-btn-primary kb-btn-sm">Sign In</a>
            <?php endif; ?>

            <button type="button" class="kb-nav-toggle" id="navToggle" aria-label="Toggle Menu">&#9776;</button>
        </div>
    </div>
</header>

<?php if ($flash): ?>
<div class="container">
    <div class="kb-alert kb-alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>">
        <span><?= e($flash['message']) ?></span>
    </div>
</div>
<?php endif; ?>