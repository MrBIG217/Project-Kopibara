<?php

require_once __DIR__ . '/../../includes/functions.php';

$user = currentUser();
if (!$user) {
    $tab = ($_GET['tab'] ?? '') === 'register' ? '&tab=register' : '';
    header('Location: login.php?redirect=account.php' . $tab);
    exit;
}

$pdo        = getDB();
$errors     = [];
$accountTab = ($_GET['tab'] ?? 'orders') === 'settings' ? 'settings' : 'orders';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $accountTab = 'settings';
    $err = updateCustomerProfile($pdo);
    if ($err !== null) {
        $errors[] = $err;
    }
}

function updateCustomerProfile($pdo) {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $newPass = $_POST['new_password'] ?? '';

    if ($name === '') {
        return 'Name cannot be empty.';
    }

    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
    $stmt->execute([$name, $phone !== '' ? $phone : null, $_SESSION['user_id']]);

    if ($newPass !== '') {
        if (strlen($newPass) < 6) {
            return 'New password must be at least 6 characters.';
        }
        $pStmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $pStmt->execute([password_hash($newPass, PASSWORD_DEFAULT), $_SESSION['user_id']]);
    }

    setFlash('success', 'Profile saved!');
    header('Location: account.php?tab=settings');
    exit;
}

$oStmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$oStmt->execute([$user['id']]);
$orders = $oStmt->fetchAll();

$parts     = preg_split('/\s+/', trim($user['name']));
$firstName = $parts[0] ?? $user['name'];

$pageTitle = 'My Account';
require_once __DIR__ . '/../../includes/header.php';
?>

<main class="container kb-main">
    <?php foreach ($errors as $err): ?>
        <div class="kb-alert kb-alert-error" style="max-width:520px; margin:0 auto 18px;">
            <span><?= e($err) ?></span>
        </div>
    <?php endforeach; ?>

    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">Hi, <?= e($firstName) ?>!</h1>
            <p class="kb-sub"><?= e($user['email']) ?></p>
        </div>
        <div style="display:flex; gap:8px;">
            <a href="menu.php" class="kb-btn kb-btn-pink kb-btn-sm">New Order</a>
            <a href="logout.php" class="kb-btn kb-btn-soft kb-btn-sm">Sign Out</a>
        </div>
    </div>

    <div class="kb-tabs" role="tablist">
        <button type="button" class="kb-tab-btn <?= $accountTab === 'orders' ? 'active' : '' ?>" data-tab-target="ordersPanel">
            My Orders (<?= count($orders) ?>)
        </button>
        <button type="button" class="kb-tab-btn <?= $accountTab === 'settings' ? 'active' : '' ?>" data-tab-target="settingsPanel">
            Profile
        </button>
    </div>

    <!-- Orders Panel -->
    <div id="ordersPanel" class="tab-panel <?= $accountTab === 'orders' ? 'active' : '' ?>">
        <div class="kb-card">
            <?php if (empty($orders)): ?>
                <div class="kb-empty">
                    <?= getKawaiiMascotSvg(110) ?>
                    <h2 class="kb-card-title" style="margin-top:8px;">No orders yet</h2>
                    <p class="kb-sub" style="margin-bottom:16px;">Your past orders and receipts will appear here.</p>
                    <a href="menu.php" class="kb-btn kb-btn-pink kb-btn-sm">Browse Menu</a>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $ord): ?>
                    <?php $meta = getOrderStatusMeta($ord['order_status']); ?>
                    <div class="kb-order-row">
                        <div>
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <strong class="mono" style="font-size:0.95rem;"><?= e($ord['order_number']) ?></strong>
                                <span class="kb-badge <?= $meta['class'] ?>"><?= e($meta['label']) ?></span>
                            </div>
                            <div style="font-size:0.82rem; color:var(--ink-muted); margin-top:2px;">
                                <?= date('M d, Y • h:i A', strtotime($ord['created_at'])) ?>
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <strong class="tabular"><?= formatPriceDecimal($ord['total']) ?></strong>
                            <a href="track.php?ref=<?= urlencode($ord['order_number']) ?>" class="kb-btn kb-btn-soft kb-btn-sm">View &rarr;</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Settings Panel -->
    <div id="settingsPanel" class="tab-panel <?= $accountTab === 'settings' ? 'active' : '' ?>">
        <div class="kb-card" style="max-width:520px;">
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                <div class="kb-field">
                    <label class="kb-label" for="prof_name">Name *</label>
                    <input type="text" id="prof_name" name="name" class="kb-input" value="<?= e($user['name']) ?>" required>
                </div>
                <div class="kb-field">
                    <label class="kb-label" for="prof_phone">Mobile</label>
                    <input type="text" id="prof_phone" name="phone" class="kb-input" value="<?= e($user['phone']) ?>" placeholder="+63 917 000 0000">
                </div>
                <div class="kb-field">
                    <label class="kb-label" for="prof_email">
                        <span>Email</span>
                        <span class="kb-hint">Read-only</span>
                    </label>
                    <input type="email" id="prof_email" class="kb-input" value="<?= e($user['email']) ?>" disabled>
                </div>
                <div class="kb-field">
                    <label class="kb-label" for="prof_pass">
                        <span>New Password</span>
                        <span class="kb-hint">Optional</span>
                    </label>
                    <div class="kb-input-wrap">
                        <input type="password" id="prof_pass" name="new_password" class="kb-input" style="padding-right:64px;" minlength="6" placeholder="Leave blank to keep current">
                        <button type="button" class="kb-pass-toggle">Show</button>
                    </div>
                </div>
                <button type="submit" class="kb-btn kb-btn-pink">Save Changes</button>
            </form>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>