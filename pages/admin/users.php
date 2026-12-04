<?php
// ============================================================
// pages/admin/users.php
// Module 14: User Management Page
// Manage admin and staff accounts, create or edit users,
// assign roles, and activate or deactivate accounts.
// ============================================================

require_once __DIR__ . '/../../includes/admin_auth.php';
$adminUser = requireStaffOrAdmin(true); // Admin only

$pdo = getDB();

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Create or Edit User
    if ($action === 'save_user') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $role     = $_POST['role'] ?? 'staff';
        $status   = $_POST['status'] ?? 'active';
        $password = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Please enter a valid full name and email address.');
            header('Location: users.php' . ($targetId > 0 ? '?edit=' . $targetId : ''));
            exit;
        }

        if (!in_array($role, ['admin', 'staff', 'customer'], true)) {
            $role = 'staff';
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = 'active';
        }

        // Prevent self-demotion or self-deactivation
        if ($targetId === (int)$adminUser['id']) {
            if ($role !== 'admin') {
                setFlash('error', 'You cannot remove your own Admin role while signed in.');
                header('Location: users.php?edit=' . $targetId);
                exit;
            }
            if ($status !== 'active') {
                setFlash('error', 'You cannot deactivate your own active Admin account.');
                header('Location: users.php?edit=' . $targetId);
                exit;
            }
        }

        // Check duplicate email
        if ($targetId > 0) {
            $dupStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ?");
            $dupStmt->execute([$email, $targetId]);
        } else {
            $dupStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $dupStmt->execute([$email]);
        }

        if ((int)$dupStmt->fetchColumn() > 0) {
            setFlash('error', 'Another account is already using that email address.');
            header('Location: users.php' . ($targetId > 0 ? '?edit=' . $targetId : ''));
            exit;
        }

        if ($targetId > 0) {
            if ($password !== '') {
                if (strlen($password) < 6) {
                    setFlash('error', 'New password must be at least 6 characters long.');
                    header('Location: users.php?edit=' . $targetId);
                    exit;
                }
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET name = ?, email = ?, phone = ?, role = ?, status = ?, password_hash = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $email, $phone !== '' ? $phone : null, $role, $status, $hash, $targetId]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET name = ?, email = ?, phone = ?, role = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $email, $phone !== '' ? $phone : null, $role, $status, $targetId]);
            }
            setFlash('success', "Updated user account for {$name}.");
        } else {
            if (strlen($password) < 6) {
                setFlash('error', 'Please set a password with at least 6 characters for the new user.');
                header('Location: users.php');
                exit;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, phone, password_hash, role, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $email, $phone !== '' ? $phone : null, $hash, $role, $status]);
            setFlash('success', "Created {$role} account for {$name}!");
        }

        header('Location: users.php');
        exit;
    }

    // 2. Quick Toggle Active / Inactive Status
    if ($action === 'toggle_status') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId === (int)$adminUser['id']) {
            setFlash('error', 'You cannot deactivate your own account.');
        } elseif ($targetId > 0) {
            $stmt = $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
            $stmt->execute([$targetId]);
            setFlash('success', 'User account status updated.');
        }
        header('Location: users.php');
        exit;
    }

    // 3. Delete User Account
    if ($action === 'delete_user') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId === (int)$adminUser['id']) {
            setFlash('error', 'You cannot delete your own active Admin account.');
        } elseif ($targetId > 0) {
            $delStmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $delStmt->execute([$targetId]);
            setFlash('success', 'User account removed.');
        }
        header('Location: users.php');
        exit;
    }
}

// Filters (Default view highlights team accounts or shows all)
$roleFilter   = $_GET['role'] ?? 'team';
$statusFilter = $_GET['status'] ?? 'all';
$searchQuery  = trim($_GET['q'] ?? '');
$editId       = (int)($_GET['edit'] ?? 0);

$where  = [];
$params = [];

if ($roleFilter === 'team') {
    $where[] = "role IN ('admin', 'staff')";
} elseif (in_array($roleFilter, ['admin', 'staff', 'customer'], true)) {
    $where[]  = 'role = ?';
    $params[] = $roleFilter;
}

if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $where[]  = 'status = ?';
    $params[] = $statusFilter;
}

if ($searchQuery !== '') {
    $where[]  = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}

$sql = "SELECT * FROM users";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY FIELD(role, 'admin', 'staff', 'customer'), status ASC, name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Role counters for filter pills
$countsRow = $pdo->query("
    SELECT
        COUNT(*) AS all_count,
        SUM(CASE WHEN role IN ('admin', 'staff') THEN 1 ELSE 0 END) AS team_count,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admin_count,
        SUM(CASE WHEN role = 'staff' THEN 1 ELSE 0 END) AS staff_count,
        SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) AS customer_count
    FROM users
")->fetch();

// Fetch single user if editing
$editUser = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $eStmt->execute([$editId]);
    $editUser = $eStmt->fetch();
}

$pageTitle = 'User Management';
require_once __DIR__ . '/../../includes/admin_header.php';
?>

<main class="container kb-main" style="max-width: 1240px;">
    <div class="kb-page-head">
        <div>
            <h1 class="kb-title">User Management</h1>
            <p class="kb-sub">Manage admin and barista accounts, assign access roles, and activate or deactivate users.</p>
        </div>
    </div>

    <!-- Role & Status Filter Card -->
    <div class="kb-card" style="margin-bottom:20px; padding:16px 20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                <a href="users.php?role=team" class="kb-chip-toggle <?= $roleFilter === 'team' ? 'active' : '' ?>">
                    Admin &amp; Staff (<?= (int)$countsRow['team_count'] ?>)
                </a>
                <a href="users.php?role=admin" class="kb-chip-toggle <?= $roleFilter === 'admin' ? 'active' : '' ?>">
                    Admins (<?= (int)$countsRow['admin_count'] ?>)
                </a>
                <a href="users.php?role=staff" class="kb-chip-toggle <?= $roleFilter === 'staff' ? 'active' : '' ?>">
                    Staff (<?= (int)$countsRow['staff_count'] ?>)
                </a>
                <a href="users.php?role=customer" class="kb-chip-toggle <?= $roleFilter === 'customer' ? 'active' : '' ?>">
                    Customers (<?= (int)$countsRow['customer_count'] ?>)
                </a>
                <a href="users.php?role=all" class="kb-chip-toggle <?= $roleFilter === 'all' ? 'active' : '' ?>">
                    All Users (<?= (int)$countsRow['all_count'] ?>)
                </a>
            </div>

            <form method="GET" action="users.php" style="display:flex; gap:8px; flex-wrap:wrap;">
                <input type="hidden" name="role" value="<?= e($roleFilter) ?>">
                <input type="text" name="q" class="kb-input" style="padding:8px 14px; border-radius:var(--radius-pill); min-width:210px;" placeholder="Search name or email..." value="<?= e($searchQuery) ?>">
                <button type="submit" class="kb-btn kb-btn-primary kb-btn-sm">Find</button>
                <?php if ($searchQuery !== '' || $statusFilter !== 'all'): ?>
                    <a href="users.php?role=<?= e($roleFilter) ?>" class="kb-btn kb-btn-ghost kb-btn-sm">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="kb-two-col">
        <!-- Left: Users Table -->
        <section class="kb-card">
            <?php if (empty($users)): ?>
                <div style="text-align:center; padding:32px 16px;">
                    <?= getKawaiiMascotSvg(105) ?>
                    <h2 class="kb-card-title" style="margin-top:8px;">No matching accounts</h2>
                    <p class="kb-sub">Switch role tabs above or create a new user account on the right.</p>
                </div>
            <?php else: ?>
                <div class="kb-table-wrap">
                    <table class="kb-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <?php
                                $isSelf   = ((int)$u['id'] === (int)$adminUser['id']);
                                $isActive = ($u['status'] === 'active');
                                $roleBadge = 'badge-neutral';
                                if ($u['role'] === 'admin') $roleBadge = 'badge-lavender';
                                if ($u['role'] === 'staff') $roleBadge = 'badge-peach';
                                ?>
                                <tr style="<?= ($editUser && (int)$editUser['id'] === (int)$u['id']) ? 'background:var(--pink-soft);' : '' ?>">
                                    <td>
                                        <div style="font-weight:800; color:var(--cocoa);">
                                            <?= e($u['name']) ?>
                                            <?php if ($isSelf): ?>
                                                <span class="kb-badge badge-mint" style="font-size:0.68rem; margin-left:4px;">You</span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size:0.8rem; color:var(--ink-muted);">
                                            <?= e($u['email']) ?>
                                            <?= !empty($u['phone']) ? ' &bull; ' . e($u['phone']) : '' ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="kb-badge <?= $roleBadge ?>"><?= e(ucfirst($u['role'])) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($isSelf): ?>
                                            <span class="kb-badge badge-mint">Active</span>
                                        <?php else: ?>
                                            <form method="POST" style="margin:0;">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                                <button type="submit" class="kb-badge <?= $isActive ? 'badge-mint' : 'badge-danger' ?>" style="border:none; cursor:pointer;" title="Click to toggle active/inactive">
                                                    <?= $isActive ? '&#10003; Active' : 'Deactivated' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:0.8rem; color:var(--ink-muted);">
                                        <?= date('M d, Y', strtotime($u['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:6px; align-items:center;">
                                            <a href="users.php?role=<?= e($roleFilter) ?>&edit=<?= (int)$u['id'] ?>" class="kb-btn kb-btn-soft kb-btn-sm">Edit</a>
                                            <?php if (!$isSelf): ?>
                                                <form method="POST" style="margin:0;" onsubmit="return confirm('Delete account for <?= e($u['name']) ?>?');">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                                    <button type="submit" class="kb-btn kb-btn-danger">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Right: Create / Edit User Form -->
        <aside class="kb-card" style="position:sticky; top:90px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <h2 class="kb-card-title"><?= $editUser ? 'Edit User Account' : 'Create Team Account' ?></h2>
                <?php if ($editUser): ?>
                    <a href="users.php?role=<?= e($roleFilter) ?>" class="kb-btn kb-btn-ghost kb-btn-sm">+ New Instead</a>
                <?php endif; ?>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="save_user">
                <input type="hidden" name="user_id" value="<?= (int)($editUser['id'] ?? 0) ?>">

                <div class="kb-field">
                    <label class="kb-label" for="u_name">Full Name *</label>
                    <input type="text" id="u_name" name="name" class="kb-input" placeholder="e.g., Leo Santos" value="<?= e($editUser['name'] ?? '') ?>" required>
                </div>

                <div class="kb-field">
                    <label class="kb-label" for="u_email">Email Address *</label>
                    <input type="email" id="u_email" name="email" class="kb-input" placeholder="barista@kopibara.ph" value="<?= e($editUser['email'] ?? '') ?>" required>
                </div>

                <div class="kb-field">
                    <label class="kb-label" for="u_phone">Mobile Number (Optional)</label>
                    <input type="text" id="u_phone" name="phone" class="kb-input" placeholder="0917 000 0000" value="<?= e($editUser['phone'] ?? '') ?>">
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="kb-field">
                        <label class="kb-label" for="u_role">Role *</label>
                        <select id="u_role" name="role" class="kb-input">
                            <option value="staff" <?= (($editUser['role'] ?? 'staff') === 'staff') ? 'selected' : '' ?>>Staff (Barista)</option>
                            <option value="admin" <?= (($editUser['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin (Full Access)</option>
                            <option value="customer" <?= (($editUser['role'] ?? '') === 'customer') ? 'selected' : '' ?>>Customer</option>
                        </select>
                    </div>

                    <div class="kb-field">
                        <label class="kb-label" for="u_status">Account Status *</label>
                        <select id="u_status" name="status" class="kb-input">
                            <option value="active" <?= (($editUser['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= (($editUser['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Deactivated</option>
                        </select>
                    </div>
                </div>

                <div class="kb-field">
                    <label class="kb-label" for="u_pass">
                        <?= $editUser ? 'New Password (leave blank to keep current)' : 'Initial Password *' ?>
                    </label>
                    <input type="password" id="u_pass" name="password" class="kb-input" placeholder="<?= $editUser ? 'Optional reset...' : 'Min. 6 characters' ?>" <?= $editUser ? '' : 'required' ?>>
                </div>

                <button type="submit" class="kb-btn kb-btn-pink kb-btn-lg kb-btn-block">
                    <?= $editUser ? 'Save Account Changes' : 'Create User Account' ?>
                </button>
            </form>
        </aside>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>