<?php
// auth/check_admin.php
// Include after config/db.php on every admin page. Requires login + role admin.
require_once __DIR__ . '/check_auth.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    $_SESSION['error_msg'] = 'You do not have access to that page.';
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}
