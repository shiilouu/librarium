<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../includes/storage.php'; // uploadCover()

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

// A file bigger than the server's post limit arrives with an empty $_POST
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $_SESSION['error_msg'] = 'The upload is too big. Please use a cover of 2 MB or less.';
    header('Location: ' . BASE_URL . '/admin/books.php');
    exit;
}

$action = $_POST['action'] ?? '';
$bookId = (int) ($_POST['book_id'] ?? 0);

// Sends the admin back to the books page with a one-time message.
// On an error, $keepForm puts what they typed back into the form (the file must be chosen again).
function backToBooks($type, $message, $editId = 0, $keepForm = false)
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    if ($keepForm) {
        $_SESSION['book_old'] = [
            'title'         => trim($_POST['title'] ?? ''),
            'author'        => trim($_POST['author'] ?? ''),
            'isbn'          => trim($_POST['isbn'] ?? ''),
            'category_id'   => (string) ($_POST['category_id'] ?? ''),
            'description'   => trim($_POST['description'] ?? ''),
            'price'         => trim($_POST['price'] ?? ''),
            'quantity'      => trim($_POST['quantity'] ?? '0'),
            'minimum_stock' => trim($_POST['minimum_stock'] ?? '0'),
            'is_active'     => !empty($_POST['is_active']),
        ];
    }
    $url = BASE_URL . '/admin/books.php' . ($editId > 0 ? '?edit=' . $editId : '');
    header('Location: ' . $url);
    exit;
}

// Whole number 0 or more, or null when it is not one
function wholeNumber($value)
{
    $n = filter_var(trim((string) $value), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
    return $n === false ? null : $n;
}

try {
    if ($action === 'add' || $action === 'edit') {
        $isEdit = ($action === 'edit');
        $back   = $isEdit ? $bookId : 0;

        $title       = trim($_POST['title'] ?? '');
        $author      = trim($_POST['author'] ?? '');
        $isbn        = trim($_POST['isbn'] ?? '');
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $priceRaw    = trim($_POST['price'] ?? '');
        $minRaw      = trim($_POST['minimum_stock'] ?? '');
        $qtyRaw      = trim($_POST['quantity'] ?? '0');
        $isActive    = !empty($_POST['is_active']);

        // ---- Validation ----
        if ($title === '' || $author === '' || $isbn === '' || $categoryId <= 0 || $priceRaw === '' || $minRaw === '') {
            backToBooks('err', 'Please fill in title, author, ISBN, category, price and minimum stock.', $back, true);
        }
        if (mb_strlen($title) > 200) {
            backToBooks('err', 'Title is too long (200 characters max).', $back, true);
        }
        if (mb_strlen($author) > 150) {
            backToBooks('err', 'Author is too long (150 characters max).', $back, true);
        }
        if (!preg_match('/^[0-9Xx\-]{10,20}$/', $isbn)) {
            backToBooks('err', 'ISBN must be 10 to 20 characters: digits, X or hyphens.', $back, true);
        }
        if (mb_strlen($description) > 2000) {
            backToBooks('err', 'Description is too long (2000 characters max).', $back, true);
        }
        if (!is_numeric($priceRaw)) {
            backToBooks('err', 'Please enter a valid price.', $back, true);
        }
        if ((float) $priceRaw < 0) {
            backToBooks('err', 'Price cannot be negative.', $back, true);
        }
        if ((float) $priceRaw > 99999999.99) {
            backToBooks('err', 'Price is too high.', $back, true);
        }
        $price = number_format((float) $priceRaw, 2, '.', '');

        if (is_numeric($minRaw) && (float) $minRaw < 0) {
            backToBooks('err', 'Minimum stock cannot be negative.', $back, true);
        }
        $minimumStock = wholeNumber($minRaw);
        if ($minimumStock === null) {
            backToBooks('err', 'Minimum stock must be a whole number.', $back, true);
        }

        // Quantity is typed only when adding. Later it changes through orders and Stock-In.
        $quantity = null;
        if (!$isEdit) {
            if (is_numeric($qtyRaw) && (float) $qtyRaw < 0) {
                backToBooks('err', 'Quantity cannot be negative.', 0, true);
            }
            $quantity = wholeNumber($qtyRaw);
            if ($quantity === null) {
                backToBooks('err', 'Starting stock must be a whole number.', 0, true);
            }
        }

        // ---- Checks against the database ----
        if ($isEdit) {
            $stmt = $pdo->prepare('SELECT 1 FROM books WHERE book_id = ?');
            $stmt->execute([$bookId]);
            if (!$stmt->fetchColumn()) {
                backToBooks('err', 'Book not found.');
            }
        }

        $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = ?');
        $stmt->execute([$categoryId]);
        if (!$stmt->fetchColumn()) {
            backToBooks('err', 'Please choose a valid category.', $back, true);
        }

        $stmt = $pdo->prepare('SELECT 1 FROM books WHERE isbn = ? AND book_id <> ?');
        $stmt->execute([$isbn, $isEdit ? $bookId : 0]);
        if ($stmt->fetchColumn()) {
            backToBooks('err', 'That ISBN is already used by another book.', $back, true);
        }

        // ---- Cover (only when a file was chosen; done last so a failed form never leaves a stray upload) ----
        $coverUrl = null;
        $file = $_FILES['cover_image'] ?? null;
        if ($file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $coverUrl = uploadCover($file);
            } catch (RuntimeException $e) {
                backToBooks('err', $e->getMessage(), $back, true);
            }
        }

        // ---- Save ----
        // 'true' / 'false' text works with the pooler's emulated prepares
        $activeText = $isActive ? 'true' : 'false';

        if (!$isEdit) {
            $stmt = $pdo->prepare(
                'INSERT INTO books (category_id, title, author, isbn, description, price, quantity, minimum_stock, cover_image, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $categoryId, $title, $author, $isbn,
                $description !== '' ? $description : null,
                $price, $quantity, $minimumStock, $coverUrl, $activeText,
            ]);
            backToBooks('ok', 'Book added.');
        }

        // quantity is not touched here; cover_image only changes when a new file was uploaded
        $stmt = $pdo->prepare(
            'UPDATE books
             SET category_id = ?, title = ?, author = ?, isbn = ?, description = ?, price = ?,
                 minimum_stock = ?, cover_image = COALESCE(?, cover_image), is_active = ?
             WHERE book_id = ?'
        );
        $stmt->execute([
            $categoryId, $title, $author, $isbn,
            $description !== '' ? $description : null,
            $price, $minimumStock, $coverUrl, $activeText, $bookId,
        ]);
        backToBooks('ok', 'Book updated.');
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('SELECT 1 FROM books WHERE book_id = ?');
        $stmt->execute([$bookId]);
        if (!$stmt->fetchColumn()) {
            backToBooks('err', 'Book not found.');
        }

        // A book that already has orders can't be deleted: hide it from the shop instead
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE book_id = ?');
        $stmt->execute([$bookId]);
        if ((int) $stmt->fetchColumn() > 0) {
            backToBooks('err', "This book already has orders and can't be deleted. Edit it and untick \"Show in shop\" to hide it instead.");
        }

        $stmt = $pdo->prepare('DELETE FROM books WHERE book_id = ?');
        $stmt->execute([$bookId]);
        backToBooks('ok', 'Book deleted.');
    }

    backToBooks('err', 'Unknown action.');
} catch (PDOException $e) {
    $editBack = ($action === 'edit') ? $bookId : 0;
    // 23505 = same ISBN saved twice at the same moment
    if ($e->getCode() === '23505') {
        backToBooks('err', 'That ISBN is already used by another book.', $editBack, true);
    }
    // 23503 = the book has orders or stock history (foreign key)
    if ($e->getCode() === '23503' && $action === 'delete') {
        backToBooks('err', "This book has orders or stock history and can't be deleted. Edit it and untick \"Show in shop\" to hide it instead.");
    }
    backToBooks('err', dbErrorMessage($e), $editBack, in_array($action, ['add', 'edit'], true));
}
