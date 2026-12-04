<?php
// ============================================================
// pages/customer/logout.php
// Logs out the current user and returns to the Home page.
// ============================================================

require_once __DIR__ . '/../../includes/functions.php';

unset($_SESSION['user_id']);
setFlash('success', 'You have been logged out.');
header('Location: index.php');
exit;
