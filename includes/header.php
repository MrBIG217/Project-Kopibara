<?php
// ============================================================
// includes/header.php
// Unified kawaii pastel navigation bar + HTML <head>.
// ============================================================

require_once __DIR__ . '/functions.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$cartCount   = getCartCount();
$flash       = getFlash();
$headerUser  = isLoggedIn() ? currentUser() : null;

$userInitials  = '';
$userFirstName = '';
if ($headerUser) {
    $parts = preg_split('/\s+/', trim($headerUser['name']));
    $userFirstName = $parts[0] ?? 'Account';
    $userInitials  = strtoupper(substr($parts[0] ?? 'K', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}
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

        <button class="kb-nav-toggle" id="navToggle" aria-label="Toggle menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                <line x1="4" y1="7" x2="20" y2="7"/>
                <line x1="4" y1="12" x2="20" y2="12"/>
                <line x1="4" y1="17" x2="20" y2="17"/>
            </svg>
        </button>

        <ul class="kb-nav-links" id="navLinks">
            <li><a href="<?= CUSTOMER_URL ?>/index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a></li>
            <li><a href="<?= CUSTOMER_URL ?>/menu.php" class="<?= ($currentPage === 'menu.php' || $currentPage === 'product.php') ? 'active' : '' ?>">Menu</a></li>
            <li><a href="<?= CUSTOMER_URL ?>/track.php" class="<?= $currentPage === 'track.php' ? 'active' : '' ?>">Track</a></li>
        </ul>

        <div class="kb-nav-actions">
            <button type="button"
                    class="kb-theme-toggle"
                    id="themeToggle"
                    aria-label="Toggle color theme"
                    title="Toggle light/dark mode">
                <svg class="kb-icon-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                </svg>
                <svg class="kb-icon-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
            </button>

            <a href="<?= CUSTOMER_URL ?>/cart.php"
               class="kb-pill-link <?= ($currentPage === 'cart.php' || $currentPage === 'checkout.php') ? 'active' : '' ?>"
               aria-label="Shopping Bag">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 7h12l1 13H5L6 7z"/>
                    <path d="M9 7V5a3 3 0 0 1 6 0v2"/>
                </svg>
                <span>Bag</span>
                <span class="kb-count-bubble" id="headerCartCount"><?= $cartCount ?></span>
            </a>

            <a href="<?= CUSTOMER_URL ?>/account.php"
               class="kb-pill-link <?= $currentPage === 'account.php' ? 'active' : '' ?>"
               aria-label="<?= $headerUser ? 'Account' : 'Sign In' ?>">
                <?php if ($headerUser): ?>
                    <span class="kb-avatar"><?= e($userInitials) ?></span>
                    <span><?= e($userFirstName) ?></span>
                <?php else: ?>
                    <span>Sign In</span>
                <?php endif; ?>
            </a>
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
