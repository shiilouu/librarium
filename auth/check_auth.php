<?php
// auth/check_auth.php
// Include after config/db.php on any page that needs a logged-in user.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user_id'])) {
    // Remember the current page as a simple file name, e.g. book.php?id=3
    $current = basename($_SERVER['SCRIPT_NAME']);
    if (!empty($_SERVER['QUERY_STRING'])) {
        $current .= '?' . $_SERVER['QUERY_STRING'];
    }
    $_SESSION['error_msg'] = 'Please log in to continue.';
    header('Location: ' . BASE_URL . '/login.php?redirect=' . urlencode($current));
    exit;
}
