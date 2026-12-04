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
</head>
<body>
<header class="kb-nav">
    <div class="container kb-nav-inner">
        <a href="<?= CUSTOMER_URL ?>/index.php" class="kb-brand">
            <span class="kb-brand-badge" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 64 64" fill="none">
                    <circle cx="19" cy="21" r="6" fill="#B87E56"/>
                    <circle cx="45" cy="21" r="6" fill="#B87E56"/>
                    <ellipse cx="32" cy="35" rx="20" ry="16" fill="#DFAA82"/>
                    <ellipse cx="32" cy="40" rx="10" ry="7" fill="#C48B62"/>
                    <circle cx="24" cy="31" r="2.4" fill="#47312B"/>
                    <circle cx="40" cy="31" r="2.4" fill="#47312B"/>
                    <ellipse cx="20" cy="36" rx="3.5" ry="2" fill="#FF9AB2"/>
                    <ellipse cx="44" cy="36" rx="3.5" ry="2" fill="#FF9AB2"/>
                    <path d="M29 41q3 3 6 0" stroke="#47312B" stroke-width="2.2" stroke-linecap="round"/>
                    <circle cx="32" cy="17" r="6" fill="#FFB85C"/>
                </svg>
            </span>
            <span><?= APP_NAME ?></span>
        </a>

        <ul class="kb-nav-links" id="navLinks">
            <li><a href="<?= CUSTOMER_URL ?>/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a></li>
            <li><a href="<?= CUSTOMER_URL ?>/menu.php" class="<?= in_array($currentPage, ['menu.php', 'product.php'], true) ? 'active' : '' ?>">Menu</a></li>
            <li><a href="<?= CUSTOMER_URL ?>/track.php" class="<?= $currentPage === 'track.php' ? 'active' : '' ?>">Track Order</a></li>
            <?php if ($user): ?>
                <li><a href="<?= CUSTOMER_URL ?>/orders.php" class="<?= $currentPage === 'orders.php' ? 'active' : '' ?>">My Orders</a></li>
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
                <?php if ($cartCount > 0): ?>
                    <span class="kb-badge-count"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>

            <?php if ($isWorkspaceUser): ?>
                <a href="<?= ADMIN_URL ?>/<?= $user['role'] === 'admin' ? 'index.php' : 'orders.php' ?>" class="kb-pill-link" style="background:var(--lavender-soft); color:var(--lavender-ink); border-color:var(--lavender);" title="Open Admin & Staff Workspace">
                    <span>Studio</span>
                </a>
            <?php else: ?>
                <a href="<?= ADMIN_URL ?>/login.php" class="kb-pill-link" title="Admin & Staff Sign In">
                    <span>Staff</span>
                </a>
            <?php endif; ?>

            <?php if ($user): ?>
                <a href="<?= CUSTOMER_URL ?>/profile.php" class="kb-pill-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>" title="My Profile">
                    <span class="kb-avatar"><?= e($userInitials) ?></span>
                    <span><?= e($firstName) ?></span>
                </a>
            <?php else: ?>
                <a href="<?= CUSTOMER_URL ?>/login.php" class="kb-btn kb-btn-primary kb-btn-sm">Sign In</a>
            <?php endif; ?>

            <button type="button" class="kb-burger" id="navBurger" aria-label="Toggle Menu">&#9776;</button>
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