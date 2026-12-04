<?php
// ============================================================
// includes/admin_auth.php
// Role-based session guard & helper utilities for Admin/Staff.
// ============================================================

require_once __DIR__ . '/functions.php';

/**
 * Ensures the logged-in user is an active 'admin' or 'staff'.
 * If $adminOnly is true, redirects 'staff' users to orders.php.
 */
function requireStaffOrAdmin($adminOnly = false) {
    $user = currentUser();

    if (!$user || !in_array($user['role'], ['admin', 'staff'], true)) {
        setFlash('error', 'Please sign in with an Admin or Staff account.');
        header('Location: ' . ADMIN_URL . '/login.php');
        exit;
    }

    if ($adminOnly && $user['role'] !== 'admin') {
        setFlash('error', 'Admin access is required for that section.');
        header('Location: ' . ADMIN_URL . '/orders.php');
        exit;
    }

    return $user;
}

/**
 * Counts active incoming orders for the top navigation pill badge.
 */
function getActiveQueueCount() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending', 'accepted', 'preparing')");
    return (int)$stmt->fetchColumn();
}