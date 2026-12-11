<?php
// Order details: one order with its items and a status tracker.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

// Admins can't buy
if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['error_msg'] = "Admin accounts don't have orders.";
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$statusLabels = ['pending' => 'Pending', 'processing' => 'Processing', 'ready' => 'Ready',
                 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
$paymentLabels = ['cod' => 'Cash on delivery', 'pickup' => 'Store pickup'];
$trackerSteps = ['pending', 'processing', 'ready', 'completed'];

// Load the order only if it belongs to the logged-in customer
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$order = false;
$items = [];
try {
    if ($orderId) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
        $stmt->execute([$orderId, $_SESSION['user_id']]);
        $order = $stmt->fetch();
    }
    if ($order) {
        $stmt = $pdo->prepare(
            'SELECT oi.quantity, oi.unit_price, b.book_id, b.title, b.author, b.isbn, b.cover_image
             FROM order_items oi
             JOIN books b ON b.book_id = oi.book_id
             WHERE oi.order_id = ?
             ORDER BY oi.order_item_id'
        );
        $stmt->execute([$order['order_id']]);
        $items = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $order = false;
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

$pageTitle = $order ? 'Order #' . (int) $order['order_id'] : 'Order not found';
$pageCss = 'cart.css';
$activeNav = 'orders';

// Not found, or not this customer's order
if (!$order) {
    http_response_code(404);
    require_once __DIR__ . '/includes/header.php';
    ?>
    <main class="container cart-page">
        <div class="empty-state">
            <p class="empty-title">Order not found</p>
            <p class="muted">We couldn't find that order in your account.</p>
            <a href="<?php echo BASE_URL; ?>/my-orders.php" class="btn btn-primary">Back to My Orders</a>
        </div>
    </main>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$status = $order['status'];
$currentStep = array_search($status, $trackerSteps, true);
$date = (new DateTime($order['order_date']))->setTimezone(new DateTimeZone('Asia/Manila'));

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-band">
    <div class="container">
        <p class="breadcrumb"><a href="<?php echo BASE_URL; ?>/my-orders.php">My Orders</a> / Order #<?php echo (int) $order['order_id']; ?></p>
        <h1 class="page-title">Order #<?php echo (int) $order['order_id']; ?></h1>
    </div>
</section>

<main class="container cart-page">
    <section class="tracker-card" aria-label="Order status">
        <div class="tracker-head">
            <p class="muted small">Placed on <?php echo h($date->format('M j, Y, g:i A')); ?></p>
            <span class="status-badge status-<?php echo h($status); ?>"><?php echo h($statusLabels[$status] ?? $status); ?></span>
        </div>

        <?php if ($status === 'cancelled'): ?>
            <p class="tracker-note">This order was cancelled. The books were returned to stock.</p>
        <?php else: ?>
            <ol class="tracker">
                <?php foreach ($trackerSteps as $i => $step): ?>
                <li class="tracker-step<?php echo $i < $currentStep ? ' is-done' : ''; ?><?php echo $i === $currentStep ? ' is-current' : ''; ?>">
                    <span class="tracker-dot" aria-hidden="true"></span>
                    <span class="tracker-label"><?php echo h($statusLabels[$step]); ?></span>
                </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>

    <div class="cart-layout">
        <section class="cart-list" aria-label="Books in this order">
            <?php foreach ($items as $item):
                $qty = (int) $item['quantity'];
            ?>
            <article class="cart-item cart-item-readonly">
                <a href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $item['book_id']; ?>" class="cart-item-cover">
                    <?php echo bookCover($item, 'cart-thumb'); ?>
                </a>
                <div class="cart-item-info">
                    <a href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $item['book_id']; ?>" class="cart-item-title"><?php echo h($item['title']); ?></a>
                    <span class="cart-item-author"><?php echo h($item['author']); ?></span>
                    <span class="cart-item-price"><?php echo $qty; ?> × ₱<?php echo number_format((float) $item['unit_price'], 2); ?></span>
                </div>
                <span class="cart-item-total">₱<?php echo number_format((float) $item['unit_price'] * $qty, 2); ?></span>
            </article>
            <?php endforeach; ?>
        </section>

        <aside class="summary-card" aria-label="Order information">
            <h2>Order information</h2>
            <dl class="info-list">
                <div><dt class="muted">Payment</dt><dd><?php echo h($paymentLabels[$order['payment_method']] ?? $order['payment_method']); ?></dd></div>
                <div><dt class="muted">Contact number</dt><dd><?php echo h($order['contact_number']); ?></dd></div>
                <div><dt class="muted">Shipping address</dt><dd><?php echo nl2br(h($order['shipping_address'])); ?></dd></div>
            </dl>
            <dl class="summary-rows">
                <div class="summary-total"><dt>Total</dt><dd>₱<?php echo number_format((float) $order['total_amount'], 2); ?></dd></div>
            </dl>
            <?php if ($status === 'pending'): ?>
            <form action="<?php echo BASE_URL; ?>/checkout-action.php" method="post"
                  onsubmit="return confirm('Cancel this order?');">
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="order_id" value="<?php echo (int) $order['order_id']; ?>">
                <button type="submit" class="btn btn-danger btn-block">Cancel order</button>
            </form>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/my-orders.php" class="btn btn-light btn-block">Back to My Orders</a>
        </aside>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
