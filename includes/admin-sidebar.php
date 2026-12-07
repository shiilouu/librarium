<?php
/**
 * includes/admin-sidebar.php
 * Dark left sidebar. Included by admin-header.php, so $activeAdmin and h() already exist.
 */

if (!function_exists('h')) {
    function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$activeAdmin = isset($activeAdmin) ? $activeAdmin : '';

// Optional yellow badges (a page may set these; hidden when 0).
$navBadges = [
    'orders' => (int) ($pendingOrders ?? 0),
    'alerts' => (int) ($unreadAlerts ?? 0),
];

// Exact order, labels and files from the spec sheet: key => [label, file].
$adminLinks = [
    'dashboard'  => ['Dashboard',           'admin/dashboard.php'],
    'orders'     => ['Orders',              'admin/orders.php'],
    'books'      => ['Books',               'admin/books.php'],
    'categories' => ['Categories',          'admin/categories.php'],
    'inventory'  => ['Inventory',           'admin/inventory.php'],
    'stock-in'   => ['Stock-In',            'admin/stock-in.php'],
    'history'    => ['Transaction History', 'admin/transaction-history.php'],
    'alerts'     => ['Low-Stock Alerts',    'admin/low-stock-alerts.php'],
    'users'      => ['Users',               'admin/users.php'],
];
?>
<aside class="admin-sidebar">
    <a class="admin-logo" href="<?php echo BASE_URL; ?>/admin/dashboard.php">
        <img class="admin-logo-icon" src="<?php echo BASE_URL; ?>/assets/images/logo-icon.svg" alt="" width="24" height="31">
        <span class="admin-logo-text">Librarium</span>
    </a>

    <p class="admin-sidebar-label">Admin</p>

    <nav class="admin-nav" aria-label="Admin menu">
        <?php foreach ($adminLinks as $key => $link): ?>
            <?php
            $isActive = ($activeAdmin === $key);
            $badge    = $navBadges[$key] ?? 0;
            ?>
            <a class="admin-nav-link<?php echo $isActive ? ' is-active' : ''; ?>"
               href="<?php echo BASE_URL . '/' . h($link[1]); ?>"
               <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
                <span><?php echo h($link[0]); ?></span>
                <?php if ($badge > 0): ?>
                    <span class="nav-badge"><?php echo $badge > 99 ? '99+' : $badge; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-bottom">
        <a class="admin-nav-link" href="<?php echo BASE_URL; ?>/index.php">View store</a>
        <a class="admin-nav-link" href="<?php echo BASE_URL; ?>/logout.php">Log out</a>
    </div>
</aside>
