<?php
/**
 * includes/admin-header.php
 * Opens every admin page: <head>, sidebar, top bar and session messages.
 *
 * Expected from the page (keep these names exactly):
 *   $pageTitle   - text for the tab, breadcrumb and big title
 *   $activeAdmin - which sidebar link is highlighted
 * Optional (shows a small yellow badge in the sidebar when > 0):
 *   $pendingOrders, $unreadAlerts
 *
 * Closed by includes/admin-footer.php
 */

// config/db.php (required by the page first) already starts the session and defines BASE_URL.

// Same helper as the shop header (includes/header.php).
if (!function_exists('h')) {
    function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$pageTitle   = isset($pageTitle) && $pageTitle !== '' ? $pageTitle : 'Admin';
$activeAdmin = isset($activeAdmin) ? $activeAdmin : '';

// Sidebar badge counts on every admin page (a page may set them first).
if (isset($pdo) && (!isset($pendingOrders) || !isset($unreadAlerts))) {
    try {
        if (!isset($pendingOrders)) {
            $pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
        }
        if (!isset($unreadAlerts)) {
            $unreadAlerts = (int) $pdo->query('SELECT COUNT(*) FROM low_stock_alerts WHERE is_read = FALSE')->fetchColumn();
        }
    } catch (PDOException $e) {
        // Badges are optional; the page still loads without them.
    }
}

// Admin name with a circle initial. Falls back to "Admin" when empty.
$adminName = trim((string) ($_SESSION['full_name'] ?? ''));
if ($adminName === '') {
    $adminName = 'Admin';
}
$adminInitial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($adminName, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($adminName, 0, 1));

// One-time messages: read, then unset so they only show once.
$successMsg = $_SESSION['success_msg'] ?? '';
$errorMsg   = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($pageTitle); ?> · Librarium Admin</title>

    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/assets/images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/admin.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/admin.css'); ?>">
</head>
<body class="admin-body">
<div class="admin-layout">

    <?php require_once __DIR__ . '/admin-sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-title">
                <p class="admin-breadcrumb">Admin / <?php echo h($pageTitle); ?></p>
                <h1 class="admin-page-title"><?php echo h($pageTitle); ?></h1>
            </div>
            <div class="admin-user">
                <span class="admin-user-initial" aria-hidden="true"><?php echo h($adminInitial); ?></span>
                <span class="admin-user-name"><?php echo h($adminName); ?></span>
            </div>
        </header>

        <main class="admin-content">
            <?php if ($successMsg !== ''): ?>
                <div class="alert-success" role="status"><?php echo h($successMsg); ?></div>
            <?php endif; ?>
            <?php if ($errorMsg !== ''): ?>
                <div class="alert-error" role="alert"><?php echo h($errorMsg); ?></div>
            <?php endif; ?>
