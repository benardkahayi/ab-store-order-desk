<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit;
}

require_csrf_param();

$order_id = $_GET['order_id'] ?? '';
$status   = $_GET['status'] ?? '';
$allowed  = ['Processing', 'Shipped', 'In Transit', 'Arrived TZ', 'Delivered', 'Cancelled'];

if ($order_id && in_array($status, $allowed, true)) {
    try {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$status, $order_id]);
    } catch (PDOException $e) {
        // Usually: the database does not allow this status yet. Run migrations/2026-11-29_security_fixes.sql.
        error_log('[update_order_status] ' . $e->getMessage());
        header("Location: orders.php?status_error=1"); exit;
    }
}

header("Location: orders.php?updated=1");
exit;
