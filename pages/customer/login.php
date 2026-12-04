<?php
// ============================================================
// pages/customer/login.php
// Customer Sign-In Page (also routes admin/staff to Studio).
// ============================================================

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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        } elseif (($user['status'] ?? 'active') !== 'active') {
            $error = 'Your account has been deactivated. Please contact support.';
        } else {
            $_SESSION['user_id'] = $user['id'];
            setFlash('success', 'Welcome back, ' . $user['name'] . '!');

            if (in_array($user['role'], ['admin', 'staff'], true)) {
                header('Location: ' . ADMIN_URL . '/' . ($user['role'] === 'admin' ? 'index.php' : 'orders.php'));
            } else {
                $redirect = $_GET['redirect'] ?? 'index.php';
                $safeRedirect = basename($redirect);
                if (!in_array($safeRedirect, ['index.php', 'menu.php', 'cart.php', 'checkout.php', 'orders.php', 'profile.php'], true)) {
                    $safeRedirect = 'index.php';
                }
                header('Location: ' . $safeRedirect);
            }
            exit;
        }
    }
}

$pageTitle = 'Sign In';
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="container kb-main" style="display:flex; align-items:center; justify-content:center; min-height:76vh;">
    <section class="kb-card kb-card-lg" style="width:100%; max-width:440px;">
        <div style="text-align:center; margin-bottom:20px;">
            <?= getKawaiiMascotSvg(115) ?>
            <h1 class="kb-title" style="font-size:1.8rem; margin-top:8px;">Welcome Back</h1>
            <p class="kb-sub">Sign in to order your favorite drinks and track your rewards.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="kb-alert kb-alert-error" style="margin-bottom:16px;">
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php<?= isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>">
            <div class="kb-field">
                <label class="kb-label" for="cust_email">Email Address</label>
                <input type="email" id="cust_email" name="email" class="kb-input" placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="kb-field">
                <label class="kb-label" for="cust_pass">Password</label>
                <div class="kb-input-wrap">
                    <input type="password" id="cust_pass" name="password" class="kb-input" style="padding-right:64px;" placeholder="Enter password" required>
                    <button type="button" class="kb-pass-toggle" onclick="toggleCustPass()">Show</button>
                </div>
            </div>

            <button type="submit" class="kb-btn kb-btn-primary kb-btn-lg kb-btn-block" style="margin-top:8px;">
                Sign In &rarr;
            </button>
        </form>

        <div style="margin-top:20px; padding-top:16px; border-top:1.5px dashed var(--border); text-align:center; font-size:0.88rem; color:var(--ink-muted);">
            Don't have an account yet?
            <a href="register.php" style="font-weight:800; color:var(--pink-ink);">Create one</a>
            <div style="margin-top:8px;">
                <a href="<?= ADMIN_URL ?>/login.php" style="font-size:0.8rem; font-weight:700; color:var(--ink-subtle);">
                    Staff &amp; Admin Workspace Sign In &rarr;
                </a>
            </div>
        </div>
    </section>
</main>

<script>
function toggleCustPass() {
    var input = document.getElementById('cust_pass');
    var btn = document.querySelector('.kb-pass-toggle');
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'Hide';
    } else {
        input.type = 'password';
        btn.textContent = 'Show';
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>