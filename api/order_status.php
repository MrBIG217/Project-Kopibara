<?php
// ============================================================
// api/order_status.php
// Used by track.php every 10 seconds to check if an order's status changed.
// Example request: /api/order_status.php?ref=KPB-20261203-ABC12
// ============================================================

require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$ref = trim($_GET['ref'] ?? '');
if ($ref === '') {
    echo json_encode(['success' => false]);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare("SELECT order_number, order_status, estimated_prep_minutes, updated_at FROM orders WHERE order_number = ?");
$stmt->execute([$ref]);
$order = $stmt->fetch();

if ($order) {
    echo json_encode(['success' => true, 'order' => $order]);
} else {
    echo json_encode(['success' => false]);
}
