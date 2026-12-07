<?php
require_once __DIR__ . '/config/db.php';

// Clear everything, then switch to a brand new session id (the old one is deleted)
$_SESSION = [];
session_regenerate_id(true);

$_SESSION['success_msg'] = 'You have been logged out.';
header('Location: ' . BASE_URL . '/index.php');
exit;
