<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/orders.php');
    exit;
}

$statuses = ['pending' => 'Pending', 'processing' => 'Processing', 'ready' => 'Ready',
             'completed' => 'Completed', 'cancelled' => 'Cancelled'];

$orderId   = (int) ($_POST['order_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

// Sends the admin back with a one-time message.
function backToOrder($type, $message, $orderId = 0)
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    $page = $orderId > 0 ? '/admin/order-view.php?id=' . $orderId : '/admin/orders.php';
    header('Location: ' . BASE_URL . $page);
    exit;
}

// Basic validation: a real order and one of the 5 valid statuses
if ($orderId <= 0) {
    backToOrder('err', 'Order not found.');
}
if (!array_key_exists($newStatus, $statuses)) {
    backToOrder('err', 'Please choose a valid status.', $orderId);
}

try {
    $stmt = $pdo->prepare('SELECT user_id, status FROM orders WHERE order_id = ?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        backToOrder('err', 'Order not found.');
    }

    if ($order['status'] === $newStatus) {
        backToOrder('err', 'This order is already ' . strtolower($statuses[$newStatus]) . '.', $orderId);
    }

    if ($newStatus === 'cancelled') {
        // Cancelling goes through the procedure so the stock is returned
        $stmt = $pdo->prepare('CALL sp_cancel_order(?, ?)');
        $stmt->execute([$orderId, (int) $order['user_id']]);
        backToOrder('ok', 'Order #' . $orderId . ' cancelled and the books were returned to stock.', $orderId);
    }

    // The trigger trg_orders_status_check blocks changes to completed or cancelled orders
    $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?');
    $stmt->execute([$newStatus, $orderId]);
    backToOrder('ok', 'Order #' . $orderId . ' is now ' . strtolower($statuses[$newStatus]) . '.', $orderId);
} catch (PDOException $e) {
    backToOrder('err', dbErrorMessage($e), $orderId);
}
