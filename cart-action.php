<?php
// Cart actions: add, update and remove. POST only, always for the logged-in customer.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

// Admins can't buy
if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['error_msg'] = "Admin accounts can't buy books.";
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Only POST can change the cart
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/cart.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$success = '';
$error = '';

// After adding, go back to the shop page the customer came from (our own pages only)
$backUrl = BASE_URL . '/cart.php';
if ($action === 'add' && !empty($_SERVER['HTTP_REFERER'])) {
    $ref = parse_url($_SERVER['HTTP_REFERER']);
    $page = basename($ref['path'] ?? '');
    if ($page === '' || substr($page, -4) !== '.php') {
        $page = 'index.php';
    }
    if (in_array($page, ['index.php', 'shop.php', 'book.php', 'cart.php'], true)) {
        $query = isset($ref['query']) ? '?' . preg_replace('/[\r\n]/', '', $ref['query']) : '';
        $backUrl = BASE_URL . '/' . $page . $query;
    }
}

try {
    if ($action === 'add') {
        // Add a book, or increase its quantity if it is already in the cart
        $bookId = filter_var($_POST['book_id'] ?? '', FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);

        if (!$bookId || !$quantity || $quantity < 1) {
            $error = 'Please choose a valid book and quantity.';
        } else {
            $stmt = $pdo->prepare('SELECT title, quantity FROM v_book_catalog WHERE book_id = ?');
            $stmt->execute([$bookId]);
            $book = $stmt->fetch();

            if (!$book) {
                $error = 'That book is not available.';
            } else {
                $stock = (int) $book['quantity'];

                $stmt = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND book_id = ?');
                $stmt->execute([$userId, $bookId]);
                $inCart = (int) $stmt->fetchColumn();
                $newQuantity = $inCart + $quantity;

                if ($stock <= 0) {
                    $error = '"' . $book['title'] . '" is out of stock.';
                } elseif ($newQuantity > $stock) {
                    $error = 'Only ' . $stock . ' copies of "' . $book['title'] . '" are in stock'
                        . ($inCart > 0 ? ' (you already have ' . $inCart . ' in your cart).' : '.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO cart_items (user_id, book_id, quantity) VALUES (?, ?, ?)
                         ON CONFLICT (user_id, book_id) DO UPDATE SET quantity = EXCLUDED.quantity'
                    );
                    $stmt->execute([$userId, $bookId, $newQuantity]);
                    $success = '"' . $book['title'] . '" was added to your cart.';
                }
            }
        }
    } elseif ($action === 'update') {
        // Change the quantity of one cart item (must be at least 1 and within the stock)
        $itemId = filter_var($_POST['cart_item_id'] ?? '', FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);

        if (!$itemId || $quantity === false || $quantity === null) {
            $error = 'Please choose a valid quantity.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT ci.cart_item_id, b.title, b.quantity AS stock
                 FROM cart_items ci
                 JOIN v_book_catalog b ON b.book_id = ci.book_id
                 WHERE ci.cart_item_id = ? AND ci.user_id = ?'
            );
            $stmt->execute([$itemId, $userId]);
            $row = $stmt->fetch();

            if (!$row) {
                $error = 'That book is no longer in your cart.';
            } elseif ($quantity < 1) {
                $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?')->execute([$itemId, $userId]);
                $success = '"' . $row['title'] . '" was removed from your cart.';
            } elseif ($quantity > (int) $row['stock']) {
                $error = 'Only ' . (int) $row['stock'] . ' copies of "' . $row['title'] . '" are in stock.';
            } else {
                $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ? AND user_id = ?')
                    ->execute([$quantity, $itemId, $userId]);
                $success = 'Updated "' . $row['title'] . '" to ' . $quantity . ($quantity === 1 ? ' copy.' : ' copies.');
            }
        }
    } elseif ($action === 'remove') {
        // Remove one item (only from this customer's cart)
        $itemId = filter_var($_POST['cart_item_id'] ?? '', FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare(
            'DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?'
        );
        $stmt->execute([$itemId ?: 0, $userId]);
        if ($stmt->rowCount() > 0) {
            $success = 'The book was removed from your cart.';
        } else {
            $error = 'That book is no longer in your cart.';
        }
    } else {
        $error = 'Unknown cart action.';
    }
} catch (PDOException $e) {
    $error = dbErrorMessage($e);
}

if ($error !== '') {
    $_SESSION['error_msg'] = $error;
} else {
    $_SESSION['success_msg'] = $success;
}
header('Location: ' . $backUrl);
exit;
