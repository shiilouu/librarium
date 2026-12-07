<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/my-account.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];   // never a user id from the form
$action = $_POST['action'] ?? '';

function backToAccount($type, $message)
{
    $_SESSION[$type === 'ok' ? 'success_msg' : 'error_msg'] = $message;
    header('Location: ' . BASE_URL . '/my-account.php');
    exit;
}

try {
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $address   = trim($_POST['address'] ?? '');

        if ($full_name === '' || $email === '') {
            backToAccount('err', 'Full name and email are required.');
        }
        if (mb_strlen($full_name) > 100) {
            backToAccount('err', 'Full name is too long (100 characters max).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            backToAccount('err', 'Please enter a valid email address.');
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            backToAccount('err', 'Please enter a valid phone number.');
        }
        if (mb_strlen($address) > 500) {
            backToAccount('err', 'Address is too long (500 characters max).');
        }

        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?) AND user_id <> ?');
        $stmt->execute([$email, $userId]);
        if ($stmt->fetchColumn()) {
            backToAccount('err', 'That email is already used by another account.');
        }

        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE user_id = ?');
        $stmt->execute([
            $full_name,
            $email,
            $phone !== '' ? $phone : null,
            $address !== '' ? $address : null,
            $userId,
        ]);

        $_SESSION['full_name'] = $full_name;
        backToAccount('ok', 'Your profile has been updated.');
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($current === '' || $new === '' || $confirm === '') {
            backToAccount('err', 'Please fill in all password fields.');
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $stmt->execute([$userId]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($current, $hash)) {
            backToAccount('err', 'Your current password is incorrect.');
        }
        if (strlen($new) < 8) {
            backToAccount('err', 'New password must be at least 8 characters.');
        }
        if ($new !== $confirm) {
            backToAccount('err', 'New passwords do not match.');
        }

        $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);

        session_regenerate_id(true);
        backToAccount('ok', 'Your password has been changed.');
    }

    backToAccount('err', 'Unknown action.');
} catch (PDOException $e) {
    backToAccount('err', dbErrorMessage($e));
}
