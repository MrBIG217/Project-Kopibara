<?php

require_once __DIR__ . '/../../includes/functions.php';

$existingUser = currentUser();
if ($existingUser) {
    if (in_array($existingUser['role'], ['admin', 'staff'], true)) {
        header('Location: ' . ADMIN_URL . '/' . ($existingUser['role'] === 'admin' ? 'index.php' : 'orders.php'));
    } else {
        header('Location: index.php');
    }
    exit;
}

$pdo      = getDB();
$error    = '';
$authTab  = (($_GET['tab'] ?? '') === 'register') ? 'register' : 'login';
$regStep  = 1;
$redirect = $_GET['redirect'] ?? 'index.php';
$safeRedirect = basename($redirect);
if (!in_array($safeRedirect, ['index.php', 'menu.php', 'cart.php', 'checkout.php', 'account.php', 'track.php'], true)) {
    $safeRedirect = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'register') {
        $authTab     = 'register';
        $name        = trim($_POST['name'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $pass        = $_POST['password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if ($name === '') {
            $error   = 'Please enter your name.';
            $regStep = 1;
        } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error   = 'Please enter a valid email address.';
            $regStep = 2;
        } elseif (strlen($pass) < 6) {
            $error   = 'Password must be at least 6 characters.';
            $regStep = 3;
        } elseif ($pass !== $confirmPass) {
            $error   = 'Passwords do not match.';
            $regStep = 3;
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error   = 'That email is already registered. Try signing in instead.';
                $regStep = 2;
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, 'customer', 'active')");
                $stmt->execute([$name, $email, $phone !== '' ? $phone : null, $hash]);

                $_SESSION['user_id'] = $pdo->lastInsertId();
                setFlash('success', 'Welcome to Kopibara, ' . $name . '!');
                header('Location: ' . $safeRedirect);
                exit;
            }
        }
    } else {
        $authTab = 'login';
        $email   = trim($_POST['email'] ?? '');
        $pass    = $_POST['password'] ?? '';

        if ($email === '' || $pass === '') {
            $error = 'Please enter both your email and password.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($pass, $user['password_hash'])) {
                $error = 'Invalid email or password.';
            } elseif (($user['status'] ?? 'active') !== 'active') {
                $error = 'Your account has been deactivated. Please contact support.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                setFlash('success', 'Welcome back, ' . $user['name'] . '!');

                if (in_array($user['role'], ['admin', 'staff'], true)) {
                    header('Location: ' . ADMIN_URL . '/' . ($user['role'] === 'admin' ? 'index.php' : 'orders.php'));
                } else {
                    header('Location: ' . $safeRedirect);
                }
                exit;
            }
        }
    }
}

$flash     = getFlash();
$formQuery = isset($_GET['redirect']) ? '?redirect=' . urlencode($safeRedirect) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $authTab === 'register' ? 'Create Account' : 'Sign In' ?> | <?= APP_NAME ?></title>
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

<!-- Website Favicon -->
<link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/favicon.png">
<link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/images/favicon.png">
    
<body>
<main class="container kb-main" style="display:flex; align-items:center; justify-content:center; min-height:92vh;">
    <div style="width:100%; max-width:440px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <a href="<?= CUSTOMER_URL ?>/index.php" class="kb-btn kb-btn-soft kb-btn-sm">&larr; Back to Home</a>
            <button type="button" class="kb-theme-toggle" id="themeToggle" aria-label="Toggle color theme" title="Toggle light/dark mode">
                <svg class="kb-icon-sun" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
                <svg class="kb-icon-moon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
        </div>

        <section class="kb-card kb-card-lg">
            <div style="text-align:center; margin-bottom:18px;">
                <h1 class="kb-title" style="font-size:1.75rem; margin-top:6px;">Hello, Friend!</h1>
                <p class="kb-sub">Sign in or join in seconds for faster checkout.</p>
            </div>

            <div style="text-align:center;">
                <div class="kb-tabs" role="tablist">
                    <button type="button" class="kb-tab-btn <?= $authTab === 'login' ? 'active' : '' ?>" data-tab-target="loginPanel">Sign In</button>
                    <button type="button" class="kb-tab-btn <?= $authTab === 'register' ? 'active' : '' ?>" data-tab-target="registerPanel">Sign Up</button>
                </div>
            </div>

            <?php if ($safeRedirect === 'checkout.php' && getCartCount() > 0): ?>
                <div class="kb-alert" style="background:var(--peach-soft); color:var(--peach-ink); border-color:var(--peach); margin-bottom:16px;">
                    <span>Your <?= getCartCount() ?> <?= getCartCount() === 1 ? 'item is' : 'items are' ?> saved in your bag! Sign in or sign up to finish checking out.</span>
                </div>
            <?php endif; ?>

            <?php if ($flash): ?>
                <div class="kb-alert kb-alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>" style="margin-bottom:16px;">
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="kb-alert kb-alert-error" style="margin-bottom:16px;">
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Sign In Panel -->
            <div id="loginPanel" class="tab-panel <?= $authTab === 'login' ? 'active' : '' ?>">
                <form method="POST" action="login.php<?= $formQuery ?>">
                    <input type="hidden" name="action" value="login">

                    <div class="kb-field">
                        <label class="kb-label" for="cust_email">Email Address</label>
                        <input type="email" id="cust_email" name="email" class="kb-input" placeholder="you@example.com" value="<?= $authTab === 'login' ? e($_POST['email'] ?? '') : '' ?>" required>
                    </div>

                    <div class="kb-field">
                        <label class="kb-label" for="cust_pass">Password</label>
                        <div class="kb-input-wrap">
                            <input type="password" id="cust_pass" name="password" class="kb-input" style="padding-right:64px;" placeholder="Enter password" required>
                            <button type="button" class="kb-pass-toggle">Show</button>
                        </div>
                    </div>

                    <button type="submit" class="kb-btn kb-btn-pink kb-btn-lg kb-btn-block" style="margin-top:8px;">
                        Sign In &rarr;
                    </button>
                </form>
            </div>

            <!-- 3-Step Sign Up Panel -->
            <div id="registerPanel" class="tab-panel <?= $authTab === 'register' ? 'active' : '' ?>">
                <form method="POST" action="login.php<?= $formQuery ?>" id="registerForm" data-initial-step="<?= $regStep ?>">
                    <input type="hidden" name="action" value="register">

                    <div class="kb-step-bar" role="tablist">
                        <button type="button" class="kb-step-pill" data-step-btn="1">1. Name</button>
                        <button type="button" class="kb-step-pill" data-step-btn="2">2. Contact</button>
                        <button type="button" class="kb-step-pill" data-step-btn="3">3. Password</button>
                    </div>

                    <!-- Step 1: Name -->
                    <div class="kb-step-pane" data-step-pane="1">
                        <div class="kb-field" style="margin-bottom:0;">
                            <label class="kb-label" for="reg_name">
                                <span>What should we call you? *</span>
                                <span class="kb-hint">For your cup</span>
                            </label>
                            <input type="text" id="reg_name" name="name" class="kb-input" placeholder="Clara Santos" required value="<?= e($_POST['name'] ?? '') ?>">
                        </div>

                        <div class="kb-step-nav" style="justify-content:flex-end;">
                            <button type="button" class="kb-btn kb-btn-pink" data-next-step="2">Next&rarr;</button>
                        </div>
                    </div>

                    <!-- Step 2: Contact -->
                    <div class="kb-step-pane" data-step-pane="2">
                        <div class="kb-field">
                            <label class="kb-label" for="reg_email">Email Address *</label>
                            <input type="email" id="reg_email" name="email" class="kb-input" placeholder="you@example.com" required value="<?= $authTab === 'register' ? e($_POST['email'] ?? '') : '' ?>">
                        </div>

                        <div class="kb-field" style="margin-bottom:0;">
                            <label class="kb-label" for="reg_phone">
                                <span>Mobile Number</span>
                                <span class="kb-hint">Optional</span>
                            </label>
                            <input type="text" id="reg_phone" name="phone" class="kb-input" placeholder="+63 917 000 0000" value="<?= e($_POST['phone'] ?? '') ?>">
                        </div>

                        <div class="kb-step-nav">
                            <button type="button" class="kb-btn kb-btn-soft" data-prev-step="1">&larr; Back</button>
                            <button type="button" class="kb-btn kb-btn-pink" data-next-step="3">Next&rarr;</button>
                        </div>
                    </div>

                    <!-- Step 3: Password -->
                    <div class="kb-step-pane" data-step-pane="3">
                        <div class="kb-field">
                            <label class="kb-label" for="reg_pass">
                                <span>Create Password *</span>
                                <span class="kb-hint">6+ chars</span>
                            </label>
                            <div class="kb-input-wrap">
                                <input type="password" id="reg_pass" name="password" class="kb-input" style="padding-right:64px;" minlength="6" placeholder="At least 6 characters" required>
                                <button type="button" class="kb-pass-toggle">Show</button>
                            </div>
                        </div>

                        <div class="kb-field" style="margin-bottom:0;">
                            <label class="kb-label" for="reg_confirm">Confirm Password *</label>
                            <div class="kb-input-wrap">
                                <input type="password" id="reg_confirm" name="confirm_password" class="kb-input" style="padding-right:64px;" minlength="6" placeholder="Re-enter password" required>
                                <button type="button" class="kb-pass-toggle">Show</button>
                            </div>
                        </div>

                        <div class="kb-step-nav">
                            <button type="button" class="kb-btn kb-btn-soft" data-prev-step="2">&larr; Back</button>
                            <button type="submit" class="kb-btn kb-btn-pink">Create Account &#10003;</button>
                        </div>
                    </div>
                </form>
            </div>

            <div style="margin-top:20px; padding-top:16px; border-top:1.5px dashed var(--border); text-align:center;">
                <a href="<?= ADMIN_URL ?>/login.php" style="font-size:0.8rem; font-weight:700; color:var(--ink-subtle);">
                    Staff &amp; Admin Workspace Sign In &rarr;
                </a>
            </div>
        </section>
    </div>
</main>

<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
