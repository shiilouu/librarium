<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$myId   = (int) $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$userId = (int) ($_POST['user_id'] ?? 0);

function backToUsers($type, $message, $editId = 0)
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    $url = BASE_URL . '/admin/users.php' . ($editId > 0 ? '?edit=' . $editId : '');
    header('Location: ' . $url);
    exit;
}

if ($userId <= 0) {
    backToUsers('err', 'User not found.');
}

try {
    $stmt = $pdo->prepare('SELECT user_id, role FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);
    $target = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$target) {
        backToUsers('err', 'User not found.');
    }

    if ($action === 'edit') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $role      = $_POST['role'] ?? '';

        if ($full_name === '' || $email === '') {
            backToUsers('err', 'Full name and email are required.', $userId);
        }
        if (mb_strlen($full_name) > 100) {
            backToUsers('err', 'Full name is too long (100 characters max).', $userId);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            backToUsers('err', 'Please enter a valid email address.', $userId);
        }
        if (!in_array($role, ['admin', 'customer'], true)) {
            backToUsers('err', 'Invalid role.', $userId);
        }
        // An admin can't demote their own account
        if ($userId === $myId && $role !== 'admin') {
            backToUsers('err', "You can't change your own role.", $userId);
        }

        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?) AND user_id <> ?');
        $stmt->execute([$email, $userId]);
        if ($stmt->fetchColumn()) {
            backToUsers('err', 'That email is already used by another account.', $userId);
        }

        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, role = ? WHERE user_id = ?');
        $stmt->execute([$full_name, $email, $role, $userId]);

        if ($userId === $myId) {
            $_SESSION['full_name'] = $full_name;
        }
        backToUsers('ok', 'User updated.');
    }

    if ($action === 'delete') {
        // An admin can't delete their own account
        if ($userId === $myId) {
            backToUsers('err', "You can't delete your own account.");
        }

        // A customer with orders can't be deleted
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id = ?');
        $stmt->execute([$userId]);
        if ((int) $stmt->fetchColumn() > 0) {
            backToUsers('err', "This user has orders and can't be deleted.");
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$userId]);
            $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$userId]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            throw $e;
        }
        backToUsers('ok', 'User deleted.');
    }

    backToUsers('err', 'Unknown action.');
} catch (PDOException $e) {
    backToUsers('err', dbErrorMessage($e));
}
