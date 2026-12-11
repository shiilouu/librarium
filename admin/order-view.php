<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$statuses = ['pending' => 'Pending', 'processing' => 'Processing', 'ready' => 'Ready',
             'completed' => 'Completed', 'cancelled' => 'Cancelled'];
$paymentLabels = ['cod' => 'Cash on Delivery', 'pickup' => 'Pay on Pickup'];

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$order = false;
$items = [];

try {
    if ($orderId) {
        $stmt = $pdo->prepare(
            'SELECT o.order_id, o.order_date, o.status, o.payment_method, o.shipping_address,
                    o.contact_number, o.total_amount, o.updated_at,
                    u.full_name, u.username, u.email
             FROM orders o
             JOIN users u ON u.user_id = o.user_id
             WHERE o.order_id = ?'
        );
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if ($order) {
        $stmt = $pdo->prepare(
            'SELECT b.title, b.author, b.isbn, oi.quantity, oi.unit_price
             FROM order_items oi
             JOIN books b ON b.book_id = oi.book_id
             WHERE oi.order_id = ?
             ORDER BY oi.order_item_id'
        );
        $stmt->execute([$order['order_id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $order = false;
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

// Unknown order: back to the list
if (!$order) {
    if (!isset($_SESSION['error_msg'])) {
        $_SESSION['error_msg'] = 'Order not found.';
    }
    header('Location: ' . BASE_URL . '/admin/orders.php');
    exit;
}

$status = $order['status'];
$isFinal = in_array($status, ['completed', 'cancelled'], true);

$pageTitle = 'Order #' . (int) $order['order_id'];
$activeAdmin = 'orders';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<p style="margin:0 0 14px;">
    <a href="<?php echo BASE_URL; ?>/admin/orders.php" class="btn btn-light btn-sm">&larr; Back to orders</a>
</p>

<div class="split">
    <div class="split-main">
        <div class="panel">
            <h2 class="panel-title">Items</h2>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th class="num">Price</th>
                            <th class="num">Qty</th>
                            <th class="num">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$items): ?>
                        <tr><td colspan="4" class="empty">This order has no items.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td>
                                <span class="cell-strong"><?php echo h($it['title']); ?></span><br>
                                <span class="cell-sub"><?php echo h($it['author']); ?></span><br>
                                <span class="cell-sub">ISBN <?php echo h($it['isbn']); ?></span>
                            </td>
                            <td class="num">₱<?php echo number_format((float) $it['unit_price'], 2); ?></td>
                            <td class="num"><?php echo (int) $it['quantity']; ?></td>
                            <td class="num">₱<?php echo number_format((float) $it['unit_price'] * (int) $it['quantity'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="num">Total</td>
                            <td class="num">₱<?php echo number_format((float) $order['total_amount'], 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="split-side">
        <div class="panel panel-accent">
            <h2 class="panel-title">Order status</h2>
            <p style="margin:0 0 12px;">
                <span class="badge badge-<?php echo h($status); ?>"><?php echo h($statuses[$status] ?? $status); ?></span>
            </p>

            <form method="post" action="<?php echo BASE_URL; ?>/admin/order-action.php" class="form-stack">
                <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                <div class="field">
                    <label for="status">Change status to</label>
                    <select id="status" name="status" required>
                        <?php foreach ($statuses as $value => $label): ?>
                            <option value="<?php echo h($value); ?>" <?php echo $status === $value ? 'selected' : ''; ?>>
                                <?php echo h($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isFinal): ?>
                        <span class="field-hint">This order is <?php echo h(strtolower($statuses[$status])); ?>. The database will block any change.</span>
                    <?php else: ?>
                        <span class="field-hint">Choosing Cancelled returns the books to stock.</span>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Update status</button>
            </form>
        </div>

        <div class="panel">
            <h2 class="panel-title">Order details</h2>
            <dl class="detail-list">
                <div><dt>Order</dt><dd>#<?php echo (int) $order['order_id']; ?></dd></div>
                <div><dt>Placed</dt><dd><?php echo h(formatManilaDate($order['order_date'])); ?></dd></div>
                <div><dt>Last updated</dt><dd><?php echo h(formatManilaDate($order['updated_at'])); ?></dd></div>
                <div><dt>Payment</dt><dd><?php echo h($paymentLabels[$order['payment_method']] ?? $order['payment_method']); ?></dd></div>
            </dl>
        </div>

        <div class="panel">
            <h2 class="panel-title">Customer</h2>
            <dl class="detail-list">
                <div><dt>Name</dt><dd><?php echo h($order['full_name']); ?></dd></div>
                <div><dt>Username</dt><dd><?php echo h($order['username']); ?></dd></div>
                <div><dt>Email</dt><dd><?php echo h($order['email']); ?></dd></div>
                <div><dt>Contact number</dt><dd><?php echo h($order['contact_number']); ?></dd></div>
                <div><dt>Address</dt><dd><?php echo nl2br(h($order['shipping_address'])); ?></dd></div>
            </dl>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
