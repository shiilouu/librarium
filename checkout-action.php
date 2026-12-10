<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/my-orders.php');
    exit;
}

// Only customers buy. Admins have no cart or orders.
if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['error_msg'] = 'Admin accounts cannot place orders.';
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];   // never a user id from the form
$action = $_POST['action'] ?? '';

// Sends the customer to a page with a one-time message.
function backTo($page, $type, $message)
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    header('Location: ' . BASE_URL . '/' . $page);
    exit;
}

// ---------------------------------------------------------------- place order
if ($action === 'place') {
    $address = trim($_POST['shipping_address'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');
    $payment = $_POST['payment_method'] ?? '';

    if ($address === '' || $contact === '' || $payment === '') {
        backTo('checkout.php', 'err', 'Please fill in your address, contact number and payment method.');
    }
    if (mb_strlen($address) > 500) {
        backTo('checkout.php', 'err', 'Address is too long (500 characters max).');
    }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $contact)) {
        backTo('checkout.php', 'err', 'Please enter a valid contact number.');
    }
    if (!in_array($payment, ['cod', 'pickup'], true)) {
        backTo('checkout.php', 'err', 'Please choose Cash on Delivery or Pay on Pickup.');
    }

    try {
        // The 5th value is the new order id, returned by the CALL
        $stmt = $pdo->prepare('CALL sp_place_order(?, ?, ?, ?, NULL)');
        $stmt->execute([$userId, $address, $contact, $payment]);
        $orderId = (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        // "Not enough stock for ...", "Your cart is empty.", etc. Nothing was saved.
        backTo('checkout.php', 'err', dbErrorMessage($e));
    }

    if ($orderId <= 0) {
        backTo('my-orders.php', 'ok', 'Your order was placed.');
    }
    $_SESSION['success_msg'] = 'Order #' . $orderId . ' placed';
    header('Location: ' . BASE_URL . '/order-details.php?id=' . $orderId);
    exit;
}

// --------------------------------------------------------------- cancel order
if ($action === 'cancel') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    if ($orderId <= 0) {
        backTo('my-orders.php', 'err', 'Order not found.');
    }

    try {
        // Pending orders of this user only; the stock goes back
        $pdo->prepare('CALL sp_cancel_order(?, ?)')->execute([$orderId, $userId]);
    } catch (PDOException $e) {
        backTo('my-orders.php', 'err', dbErrorMessage($e));
    }
    backTo('my-orders.php', 'ok', 'Order #' . $orderId . ' cancelled. The books were returned to stock.');
}

backTo('my-orders.php', 'err', 'Unknown action.');
