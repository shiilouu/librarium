<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/low-stock-alerts.php');
    exit;
}

$action  = $_POST['action'] ?? '';
$alertId = (int) ($_POST['alert_id'] ?? 0);

// Sends the admin back to the alerts page with a one-time message.
function backToAlerts($type, $message)
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    header('Location: ' . BASE_URL . '/admin/low-stock-alerts.php');
    exit;
}

if ($action !== 'mark_read' || $alertId <= 0) {
    backToAlerts('err', 'Unknown action.');
}

try {
    $stmt = $pdo->prepare('UPDATE low_stock_alerts SET is_read = TRUE WHERE alert_id = ? AND is_read = FALSE');
    $stmt->execute([$alertId]);
    if ($stmt->rowCount() === 0) {
        backToAlerts('err', 'That alert was not found or is already read.');
    }
    backToAlerts('ok', 'Alert marked as read.');
} catch (PDOException $e) {
    backToAlerts('err', dbErrorMessage($e));
}
