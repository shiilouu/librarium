<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$manila = new DateTimeZone('Asia/Manila');
$todayDate = new DateTime('now', $manila);
$today = $todayDate->format('Y-m-d');

// Defaults, so the page still loads if a query fails
$todayOrders = 0;
$todaySales = 0.0;
$totalBooks = 0;
$lowStockCount = 0;
$pendingCount = 0;
$weekDays = [];
$topBooks = [];
$lowBooks = [];

// Start of the 7-day window (today and the 6 days before)
$weekStart = (clone $todayDate)->modify('-6 days')->format('Y-m-d');

try {
    // Makes the views group sales by the Manila date
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");

    // Today's orders and sales (cancelled orders are not counted by the view)
    $stmt = $pdo->prepare('SELECT total_orders, total_sales FROM v_sales_report WHERE sale_date = ?');
    $stmt->execute([$today]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $todayOrders = (int) $row['total_orders'];
        $todaySales = (float) $row['total_sales'];
    }

    $totalBooks = (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
    $lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM v_low_stock')->fetchColumn();
    $pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();

    // 7-day sales: days without orders show as zero
    $stmt = $pdo->prepare(
        'SELECT sale_date, total_orders, total_sales FROM v_sales_report
         WHERE sale_date BETWEEN ? AND ?'
    );
    $stmt->execute([$weekStart, $today]);
    $salesByDate = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $salesByDate[(string) $r['sale_date']] = $r;
    }
    for ($i = 6; $i >= 0; $i--) {
        $d = (clone $todayDate)->modify("-$i days");
        $key = $d->format('Y-m-d');
        $weekDays[] = [
            'label'  => $d->format('D, M j'),
            'orders' => (int) ($salesByDate[$key]['total_orders'] ?? 0),
            'sales'  => (float) ($salesByDate[$key]['total_sales'] ?? 0),
        ];
    }

    // Top 5 best sellers
    $topBooks = $pdo->query(
        'SELECT title, author, total_sold FROM v_best_sellers
         WHERE total_sold > 0
         ORDER BY total_sold DESC, title
         LIMIT 5'
    )->fetchAll(PDO::FETCH_ASSOC);

    // Books at or below their minimum stock
    $lowBooks = $pdo->query(
        'SELECT book_id, title, author, quantity, minimum_stock FROM v_low_stock
         ORDER BY quantity, title'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

// Highest sales of the week, used to size the bars
$maxSales = 0.0;
foreach ($weekDays as $day) {
    $maxSales = max($maxSales, $day['sales']);
}

// Same count for the sidebar badge
$pendingOrders = $pendingCount;

$pageTitle = 'Dashboard';
$activeAdmin = 'dashboard';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-label">Today's orders</span>
        <span class="stat-value"><?php echo $todayOrders; ?></span>
        <span class="stat-note">Cancelled orders not counted</span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Today's sales</span>
        <span class="stat-value">₱<?php echo number_format($todaySales, 2); ?></span>
        <span class="stat-note"><?php echo h($todayDate->format('M j, Y')); ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total books</span>
        <span class="stat-value"><?php echo $totalBooks; ?></span>
        <span class="stat-note">Including hidden books</span>
    </div>
    <div class="stat-card <?php echo $lowStockCount > 0 ? 'is-alert' : ''; ?>">
        <span class="stat-label">Low-stock books</span>
        <span class="stat-value"><?php echo $lowStockCount; ?></span>
        <span class="stat-note">At or below minimum stock</span>
    </div>
    <div class="stat-card <?php echo $pendingCount > 0 ? 'is-alert' : ''; ?>">
        <span class="stat-label">Pending orders</span>
        <span class="stat-value"><?php echo $pendingCount; ?></span>
        <span class="stat-note">Waiting to be processed</span>
    </div>
</div>

<div class="dash-grid">
    <div class="panel">
        <h2 class="panel-title">Sales, last 7 days</h2>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th class="num">Orders</th>
                        <th class="num">Sales</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($weekDays as $day): ?>
                    <?php $width = $maxSales > 0 ? round($day['sales'] / $maxSales * 100) : 0; ?>
                    <tr>
                        <td><?php echo h($day['label']); ?></td>
                        <td class="num"><?php echo $day['orders']; ?></td>
                        <td class="num">₱<?php echo number_format($day['sales'], 2); ?></td>
                        <td class="bar-cell">
                            <div class="bar-track"><div class="bar-fill" style="width: <?php echo (int) $width; ?>%;"></div></div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">Top 5 best sellers</h2>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Book</th>
                        <th class="num">Copies sold</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$topBooks): ?>
                    <tr><td colspan="3" class="empty">No sales yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($topBooks as $i => $b): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td>
                            <span class="cell-strong"><?php echo h($b['title']); ?></span><br>
                            <span class="cell-sub"><?php echo h($b['author']); ?></span>
                        </td>
                        <td class="num cell-strong"><?php echo (int) $b['total_sold']; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Low-stock books</h2>
        <a class="link-more" href="<?php echo BASE_URL; ?>/admin/low-stock-alerts.php">View alerts</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th class="num">Stock</th>
                    <th class="num">Minimum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$lowBooks): ?>
                <tr><td colspan="4" class="empty">All books have enough stock.</td></tr>
            <?php endif; ?>
            <?php foreach ($lowBooks as $b): ?>
                <tr class="<?php echo (int) $b['quantity'] <= 0 ? 'row-out' : 'row-low'; ?>">
                    <td>
                        <span class="cell-strong"><?php echo h($b['title']); ?></span><br>
                        <span class="cell-sub"><?php echo h($b['author']); ?></span>
                    </td>
                    <td class="num cell-strong"><?php echo (int) $b['quantity']; ?></td>
                    <td class="num"><?php echo (int) $b['minimum_stock']; ?></td>
                    <td class="cell-actions">
                        <a class="btn btn-soft btn-sm" href="<?php echo BASE_URL; ?>/admin/stock-in.php?book_id=<?php echo (int) $b['book_id']; ?>">Stock-In</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
