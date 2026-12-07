<?php
// ============================================================
// pages/admin/login.php
// Dedicated Admin & Staff Portal Login.
// Includes one-click demo password sync for local XAMPP setup.
// ============================================================

require_once __DIR__ . '/../../includes/functions.php';

// Redirect if already signed in as admin or staff
$existingUser = currentUser();
if ($existingUser && in_array($existingUser['role'], ['admin', 'staff'], true)) {
    header('Location: ' . ($existingUser['role'] === 'admin' ? 'index.php' : 'orders.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    // One-click demo account sync (sets admin@kopibara.ph & staff@kopibara.ph to password: admin123)
    if ($action === 'sync_demo') {
        $pdo = getDB();
        $hash = password_hash('admin123', PASSWORD_DEFAULT);

        $accounts = [
            ['Kopibara Admin', 'admin@kopibara.ph', 'admin'],
            ['Kopibara Barista', 'staff@kopibara.ph', 'staff'],
        ];

        foreach ($accounts as [$fullName, $demoEmail, $demoRole]) {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $check->execute([$demoEmail]);
            $row = $check->fetch();

            if ($row) {
                $upd = $pdo->prepare("UPDATE users SET password_hash = ?, role = ?, status = 'active' WHERE id = ?");
                $upd->execute([$hash, $demoRole, $row['id']]);
            } else {
                $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'active')");
                $ins->execute([$fullName, $demoEmail, $hash, $demoRole]);
            }
        }

        setFlash('success', 'Demo accounts synced! Password is now admin123.');
        header('Location: login.php');
        exit;
    }

    // Normal Sign In
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $error = 'Please enter both your email and password.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($pass, $user['password_hash'])) {
            $error = 'Invalid email or password.';
        } elseif ($user['status'] !== 'active') {
            $error = 'This account has been deactivated. Contact the café owner.';
        } elseif (!in_array($user['role'], ['admin', 'staff'], true)) {
            $error = 'Access denied. Customer accounts cannot access the staff dashboard.';
        } else {
            $_SESSION['user_id'] = $user['id'];
            setFlash('success', 'Welcome back, ' . $user['name'] . '!');
            header('Location: ' . ($user['role'] === 'admin' ? 'index.php' : 'orders.php'));
            exit;
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff &amp; Admin Sign In | <?= APP_NAME ?></title>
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
        <div style="text-align:center; margin-bottom:20px;">
            <div style="margin-top:6px;">
                <span class="kb-badge badge-lavender">Admin &amp; Crew Portal</span>
            </div>
            <h1 class="kb-title" style="font-size:1.75rem; margin-top:8px;"><?= APP_NAME ?> Workspace</h1>
            <p class="kb-sub">Sign in to manage orders, kitchen queue, and inventory.</p>
        </div>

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

        <form method="POST" action="login.php">
            <input type="hidden" name="action" value="login">

            <div class="kb-field">
                <label class="kb-label" for="staff_email">Work Email</label>
                <input type="email" id="staff_email" name="email" class="kb-input" placeholder="admin@kopibara.ph" value="<?= e($_POST['email'] ?? 'admin@kopibara.ph') ?>" required>
            </div>

            <div class="kb-field">
                <label class="kb-label" for="staff_pass">Password</label>
                <div class="kb-input-wrap">
                    <input type="password" id="staff_pass" name="password" class="kb-input" style="padding-right:64px;" placeholder="Enter password" required>
                    <button type="button" class="kb-pass-toggle">Show</button>
                </div>
            </div>

            <button type="submit" class="kb-btn kb-btn-primary kb-btn-lg kb-btn-block" style="margin-top:8px;">
                Sign In to Workspace &rarr;
            </button>
        </form>

        <!-- Quick Demo Account Autofill & Password Sync -->
        <div style="margin-top:20px; padding-top:16px; border-top:1.5px dashed var(--border); text-align:center;">
            <div style="font-size:0.78rem; font-weight:800; color:var(--ink-muted); margin-bottom:8px;">
                Quick Test Accounts (Password: admin123)
            </div>
            <div style="display:flex; gap:8px; justify-content:center; flex-wrap:wrap; margin-bottom:10px;">
                <button type="button" class="kb-btn kb-btn-soft kb-btn-sm" onclick="fillDemo('admin@kopibara.ph')">Fill Admin</button>
                <button type="button" class="kb-btn kb-btn-soft kb-btn-sm" onclick="fillDemo('staff@kopibara.ph')">Fill Staff</button>
                <a href="<?= CUSTOMER_URL ?>/index.php" class="kb-btn kb-btn-ghost kb-btn-sm">Storefront &rarr;</a>
            </div>

            <form method="POST" action="login.php" style="margin:0;">
                <input type="hidden" name="action" value="sync_demo">
                <button type="submit" class="kb-btn kb-btn-ghost kb-btn-sm" style="font-size:0.75rem; text-decoration:underline;">
                    Sync Demo Accounts in Database
                </button>
            </form>
        </div>
        </section>
    </div>
</main>

<script>
function fillDemo(email) {
    document.getElementById('staff_email').value = email;
    document.getElementById('staff_pass').value = 'admin123';
}
</script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
