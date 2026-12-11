<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/stock-in.php');
    exit;
}

$adminId = (int) $_SESSION['user_id'];   // never a user id from the form

// Sends the admin back to Stock-In with a one-time message.
// On an error, what they typed is put back into the form.
function backToStockIn($type, $message, $keepForm = false)
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    if ($keepForm) {
        $_SESSION['stock_old'] = [
            'book_id'    => (string) ($_POST['book_id'] ?? ''),
            'quantity'   => trim($_POST['quantity'] ?? ''),
            'unit_price' => trim($_POST['unit_price'] ?? ''),
            'remarks'    => trim($_POST['remarks'] ?? ''),
        ];
    }
    header('Location: ' . BASE_URL . '/admin/stock-in.php');
    exit;
}

$bookId   = (int) ($_POST['book_id'] ?? 0);
$qtyRaw   = trim($_POST['quantity'] ?? '');
$priceRaw = trim($_POST['unit_price'] ?? '');
$remarks  = trim($_POST['remarks'] ?? '');

// ---- Validation ----
if ($bookId <= 0 || $qtyRaw === '' || $priceRaw === '') {
    backToStockIn('err', 'Please choose a book and fill in quantity and unit price.', true);
}
$quantity = filter_var($qtyRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
if ($quantity === false) {
    backToStockIn('err', 'Quantity must be a whole number from 1 to 1,000,000.', true);
}
if (!is_numeric($priceRaw)) {
    backToStockIn('err', 'Please enter a valid unit price.', true);
}
if ((float) $priceRaw < 0) {
    backToStockIn('err', 'Unit price cannot be negative.', true);
}
if ((float) $priceRaw > 99999999.99) {
    backToStockIn('err', 'Unit price is too high.', true);
}
$unitPrice = number_format((float) $priceRaw, 2, '.', '');
if (mb_strlen($remarks) > 255) {
    backToStockIn('err', 'Remarks are too long (255 characters max).', true);
}

// ---- Call the stored procedure (it adds the stock and records the stock_in) ----
try {
    $pdo->prepare('CALL sp_stock_in(?, ?, ?, ?, ?)')
        ->execute([$bookId, $adminId, $quantity, $unitPrice, $remarks]);

    $stmt = $pdo->prepare('SELECT title FROM books WHERE book_id = ?');
    $stmt->execute([$bookId]);
    $title = (string) $stmt->fetchColumn();

    backToStockIn('ok', 'Added ' . $quantity . ' ' . ($quantity === 1 ? 'copy' : 'copies')
        . ($title !== '' ? ' of "' . $title . '"' : '') . ' to the stock.');
} catch (PDOException $e) {
    backToStockIn('err', dbErrorMessage($e), true);
}
