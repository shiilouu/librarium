<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$statuses = ['pending' => 'Pending', 'processing' => 'Processing', 'ready' => 'Ready',
             'completed' => 'Completed', 'cancelled' => 'Cancelled'];
$paymentLabels = ['cod' => 'Cash on Delivery', 'pickup' => 'Pay on Pickup'];

// Filters from the URL (status must be one of the 5 valid values)
$status = $_GET['status'] ?? '';
if (!array_key_exists($status, $statuses)) {
    $status = '';
}
$q = trim($_GET['q'] ?? '');

$orders = [];
try {
    $where = [];
    $params = [];
    if ($status !== '') {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if ($q !== '') {
        // Search by customer name or order number
        $where[] = '(customer_name ILIKE ? OR CAST(order_id AS TEXT) = ?)';
        $params[] = '%' . $q . '%';
        $params[] = ltrim($q, '#');
    }

    $sql = 'SELECT order_id, customer_name, order_date, status, payment_method, total_amount, total_items
            FROM v_order_summary';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY order_date DESC, order_id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

$filtered = ($status !== '' || $q !== '');

$pageTitle = 'Orders';
$activeAdmin = 'orders';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="panel">
    <form method="get" action="<?php echo BASE_URL; ?>/admin/orders.php" class="toolbar">
        <input type="text" name="q" value="<?php echo h($q); ?>" placeholder="Search customer or order number">

        <select name="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?php echo h($value); ?>" <?php echo $status === $value ? 'selected' : ''; ?>>
                    <?php echo h($label); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-light btn-sm">Filter</button>
        <?php if ($filtered): ?>
            <a href="<?php echo BASE_URL; ?>/admin/orders.php" class="btn btn-light btn-sm">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Payment</th>
                    <th class="num">Items</th>
                    <th class="num">Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="8" class="empty"><?php echo $filtered ? 'No orders match these filters.' : 'No orders yet.'; ?></td></tr>
            <?php endif; ?>
            <?php foreach ($orders as $o): ?>
                <?php
                $st = $o['status'];
                $stBadge = array_key_exists($st, $statuses) ? 'badge-' . $st : 'badge-gray';
                ?>
                <tr>
                    <td class="cell-strong">#<?php echo (int) $o['order_id']; ?></td>
                    <td><?php echo h($o['customer_name']); ?></td>
                    <td><?php echo h(formatManilaDate($o['order_date'])); ?></td>
                    <td><?php echo h($paymentLabels[$o['payment_method']] ?? $o['payment_method']); ?></td>
                    <td class="num"><?php echo (int) $o['total_items']; ?></td>
                    <td class="num">₱<?php echo number_format((float) $o['total_amount'], 2); ?></td>
                    <td><span class="badge <?php echo $stBadge; ?>"><?php echo h($statuses[$st] ?? $st); ?></span></td>
                    <td class="cell-actions">
                        <a class="btn btn-soft btn-sm" href="<?php echo BASE_URL; ?>/admin/order-view.php?id=<?php echo (int) $o['order_id']; ?>">View</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
