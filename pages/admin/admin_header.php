<?php
// ============================================================
// includes/admin_header.php
// Shared Kopibara Admin & Staff navigation bar + HTML <head>
// Includes smooth Kopibara micro-animations & UI extensions.
// ============================================================

$currentAdminPage = basename($_SERVER['PHP_SELF']);
$flash            = getFlash();
$queueCount       = getActiveQueueCount();
$isAdminRole      = ($adminUser['role'] === 'admin');

$parts         = preg_split('/\s+/', trim($adminUser['name']));
$adminFirst    = $parts[0] ?? 'Staff';
$adminInitials = strtoupper(substr($parts[0] ?? 'K', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' | ' : '' ?><?= APP_NAME ?> Studio</title>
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
    <style>
        /* ============================================================
           Kopibara Admin & Staff Workspace + Micro-Animations
           ============================================================ */
        @keyframes kbFadeSlideUp {
            from {
                opacity: 0;
                transform: translateY(12px) scale(0.985);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes kbSlideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes kbPulseBeacon {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 154, 178, 0.55);
            }
            70% {
                box-shadow: 0 0 0 8px rgba(255, 154, 178, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(255, 154, 178, 0);
            }
        }

        @keyframes kbBarGrow {
            from {
                transform: scaleY(0);
            }
            to {
                transform: scaleY(1);
            }
        }

        /* Apply smooth entrance animations */
        .kb-main .kb-page-head {
            animation: kbFadeSlideUp 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .kb-main .kb-card,
        .kb-main .kb-kpi-card {
            animation: kbFadeSlideUp 0.34s cubic-bezier(0.22, 1, 0.36, 1) both;
            transition: transform 0.22s var(--bounce), box-shadow 0.22s ease, border-color 0.2s ease;
        }
        .kb-kpi-card:hover {
            transform: translateY(-3px);
            border-color: var(--pink);
            box-shadow: var(--shadow-md);
        }
        .kb-kpi-grid .kb-kpi-card:nth-child(1) { animation-delay: 0.03s; }
        .kb-kpi-grid .kb-kpi-card:nth-child(2) { animation-delay: 0.07s; }
        .kb-kpi-grid .kb-kpi-card:nth-child(3) { animation-delay: 0.11s; }
        .kb-kpi-grid .kb-kpi-card:nth-child(4) { animation-delay: 0.15s; }

        .kb-alert {
            animation: kbSlideDown 0.26s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        /* Live pulsing dot for active orders & KDS */
        .kb-live-dot {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--pink);
            animation: kbPulseBeacon 1.8s infinite;
        }
        .kb-live-dot.is-mint {
            background: var(--mint);
        }

        /* Animated chart bars */
        .kb-chart-bar {
            transform-origin: bottom;
            animation: kbBarGrow 0.45s cubic-bezier(0.34, 1.56, 0.64, 1) both;
            transition: filter 0.2s ease, transform 0.2s var(--bounce);
        }
        .kb-chart-bar:hover {
            filter: brightness(1.05);
            transform: scaleY(1.04);
        }

        /* Navigation & Layout */
        .kb-admin-nav-wrap {
            overflow-x: auto;
            scrollbar-width: none;
        }
        .kb-admin-nav-wrap::-webkit-scrollbar { display: none; }

        .kb-kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .kb-kpi-card {
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-md);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .kb-kpi-label {
            font-size: 0.82rem;
            font-weight: 800;
            color: var(--ink-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .kb-kpi-value {
            font-family: var(--font-display);
            font-size: 1.85rem;
            font-weight: 700;
            color: var(--cocoa);
            line-height: 1.15;
        }

        .kb-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .kb-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.9rem;
        }
        .kb-table th {
            padding: 12px 14px;
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--ink-muted);
            border-bottom: 1.5px solid var(--border);
            white-space: nowrap;
        }
        .kb-table td {
            padding: 13px 14px;
            border-bottom: 1.5px dashed var(--border);
            vertical-align: middle;
        }
        .kb-table tr:last-child td { border-bottom: none; }
        .kb-table tbody tr {
            transition: background-color 0.16s ease, transform 0.16s ease;
        }
        .kb-table tbody tr:hover {
            background: var(--surface-soft);
        }

        .kb-two-col {
            display: grid;
            grid-template-columns: 1.25fr 0.75fr;
            gap: 20px;
            align-items: start;
        }

        /* Kitchen Ticket Grid */
        .kb-kds-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 18px;
        }
        .kb-kds-ticket {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: var(--radius-md);
            padding: 18px;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            animation: kbFadeSlideUp 0.32s cubic-bezier(0.22, 1, 0.36, 1) both;
            transition: transform 0.22s var(--bounce), box-shadow 0.22s ease, border-color 0.2s ease;
        }
        .kb-kds-ticket:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-float);
        }
        .kb-kds-ticket.is-pending { border-color: var(--butter); }
        .kb-kds-ticket.is-preparing { border-color: var(--peach); }
        .kb-kds-ticket.is-ready { border-color: var(--mint); }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        @media (max-width: 860px) {
            .kb-two-col { grid-template-columns: 1fr; }
        }
        @media print {
            .kb-nav, .kb-footer, .kb-no-print { display: none !important; }
            body { background: #fff !important; color: #000 !important; }
            .kb-card { box-shadow: none !important; border: 1px solid #ddd !important; }
        }
    </style>
</head>
<body>
<header class="kb-nav kb-no-print">
    <div class="container kb-nav-inner" style="max-width: 1240px;">
        <a href="<?= ADMIN_URL ?>/<?= $isAdminRole ? 'index.php' : 'orders.php' ?>" class="kb-brand">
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
            <span class="kb-badge <?= $isAdminRole ? 'badge-lavender' : 'badge-mint' ?>" style="font-size:0.7rem;">
                <?= $isAdminRole ? 'Admin' : 'Staff' ?>
            </span>
        </a>

        <div class="kb-admin-nav-wrap">
            <ul class="kb-nav-links" id="navLinks">
                <?php if ($isAdminRole): ?>
                    <li><a href="<?= ADMIN_URL ?>/index.php" class="<?= $currentAdminPage === 'index.php' ? 'active' : '' ?>">Dashboard</a></li>
                <?php endif; ?>
                <li>
                    <a href="<?= ADMIN_URL ?>/orders.php" class="<?= $currentAdminPage === 'orders.php' ? 'active' : '' ?>">
                        Orders <?= $queueCount > 0 ? "($queueCount)" : '' ?>
                    </a>
                </li>
                <li><a href="<?= ADMIN_URL ?>/kitchen.php" class="<?= $currentAdminPage === 'kitchen.php' ? 'active' : '' ?>">Kitchen</a></li>
                <?php if ($isAdminRole): ?>
                    <li><a href="<?= ADMIN_URL ?>/products.php" class="<?= $currentAdminPage === 'products.php' ? 'active' : '' ?>">Products</a></li>
                    <li><a href="<?= ADMIN_URL ?>/inventory.php" class="<?= $currentAdminPage === 'inventory.php' ? 'active' : '' ?>">Inventory</a></li>
                    <li><a href="<?= ADMIN_URL ?>/reports.php" class="<?= $currentAdminPage === 'reports.php' ? 'active' : '' ?>">Reports</a></li>
                    <li><a href="<?= ADMIN_URL ?>/users.php" class="<?= $currentAdminPage === 'users.php' ? 'active' : '' ?>">Users</a></li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="kb-nav-actions">
            <button type="button" class="kb-theme-toggle" id="themeToggle" aria-label="Toggle color theme" title="Toggle light/dark mode">
                <svg class="kb-icon-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
                <svg class="kb-icon-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>

            <a href="<?= CUSTOMER_URL ?>/index.php" class="kb-pill-link" title="View Customer Storefront">
                <span>Storefront</span>
            </a>

            <a href="<?= CUSTOMER_URL ?>/logout.php" class="kb-pill-link" title="Sign Out">
                <span class="kb-avatar"><?= e($adminInitials) ?></span>
                <span>Sign Out</span>
            </a>
        </div>
    </div>
</header>

<?php if ($flash): ?>
<div class="container" style="max-width: 1240px;">
    <div class="kb-alert kb-alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>">
        <span><?= e($flash['message']) ?></span>
    </div>
</div>
<?php endif; ?>