<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/categories.php');
    exit;
}

$action     = $_POST['action'] ?? '';
$categoryId = (int) ($_POST['category_id'] ?? 0);

// Sends the admin back to the categories page with a one-time message.
// On an error, $keepForm puts what they typed back into the form.
function backToCategories($type, $message, $editId = 0, $keepForm = false)
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    if ($keepForm) {
        $_SESSION['category_old'] = [
            'category_name' => trim($_POST['category_name'] ?? ''),
            'description'   => trim($_POST['description'] ?? ''),
        ];
    }
    $url = BASE_URL . '/admin/categories.php' . ($editId > 0 ? '?edit=' . $editId : '');
    header('Location: ' . $url);
    exit;
}

try {
    if ($action === 'add' || $action === 'edit') {
        $name = trim($_POST['category_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $back = ($action === 'edit') ? $categoryId : 0;

        if ($name === '') {
            backToCategories('err', 'Category name is required.', $back, true);
        }
        if (mb_strlen($name) > 100) {
            backToCategories('err', 'Category name is too long (100 characters max).', $back, true);
        }
        if (mb_strlen($desc) > 500) {
            backToCategories('err', 'Description is too long (500 characters max).', $back, true);
        }

        if ($action === 'edit') {
            $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = ?');
            $stmt->execute([$categoryId]);
            if (!$stmt->fetchColumn()) {
                backToCategories('err', 'Category not found.');
            }
        }

        // No duplicate names (ignore upper/lower case; skip itself when editing)
        $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE LOWER(category_name) = LOWER(?) AND category_id <> ?');
        $stmt->execute([$name, $action === 'edit' ? $categoryId : 0]);
        if ($stmt->fetchColumn()) {
            backToCategories('err', 'A category with that name already exists.', $back, true);
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
            $stmt->execute([$name, $desc !== '' ? $desc : null]);
            backToCategories('ok', 'Category added.');
        }

        $stmt = $pdo->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?');
        $stmt->execute([$name, $desc !== '' ? $desc : null, $categoryId]);
        backToCategories('ok', 'Category updated.');
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = ?');
        $stmt->execute([$categoryId]);
        if (!$stmt->fetchColumn()) {
            backToCategories('err', 'Category not found.');
        }

        // A category that still has books can't be deleted
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM books WHERE category_id = ?');
        $stmt->execute([$categoryId]);
        $bookCount = (int) $stmt->fetchColumn();
        if ($bookCount > 0) {
            backToCategories(
                'err',
                "This category still has $bookCount " . ($bookCount === 1 ? 'book' : 'books')
                . " and can't be deleted. Move those books to another category first."
            );
        }

        $stmt = $pdo->prepare('DELETE FROM categories WHERE category_id = ?');
        $stmt->execute([$categoryId]);
        backToCategories('ok', 'Category deleted.');
    }

    backToCategories('err', 'Unknown action.');
} catch (PDOException $e) {
    // 23505 = same name saved twice at the same moment, 23503 = a book was added to it just now
    if ($e->getCode() === '23505') {
        backToCategories('err', 'A category with that name already exists.', $action === 'edit' ? $categoryId : 0, true);
    }
    if ($e->getCode() === '23503') {
        backToCategories('err', "This category still has books and can't be deleted.");
    }
    backToCategories('err', dbErrorMessage($e));
}
