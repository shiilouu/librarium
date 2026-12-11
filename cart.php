<?php
// Cart page: items, quantity change, remove, totals and the Checkout button.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

// Admins can't buy
if (($_SESSION['role'] ?? '') === 'admin') {
    $_SESSION['error_msg'] = "Admin accounts can't buy books.";
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$cartItems = [];
try {
    $stmt = $pdo->prepare(
        'SELECT ci.cart_item_id, ci.quantity AS cart_quantity,
                b.book_id, b.title, b.author, b.isbn, b.cover_image, b.price, b.quantity AS stock
         FROM cart_items ci
         JOIN v_book_catalog b ON b.book_id = ci.book_id
         WHERE ci.user_id = ?
         ORDER BY ci.added_at DESC, ci.cart_item_id DESC'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

// Totals
$subtotal = 0;
$totalCopies = 0;
foreach ($cartItems as $item) {
    $subtotal += (float) $item['price'] * (int) $item['cart_quantity'];
    $totalCopies += (int) $item['cart_quantity'];
}

$pageTitle = 'Your Cart';
$pageCss = 'cart.css';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-band">
    <div class="container">
        <h1 class="page-title">Your Cart</h1>
    </div>
</section>

<main class="container cart-page">
<?php if (!$cartItems): ?>
    <div class="empty-state">
        <p class="empty-title">Your cart is empty</p>
        <p class="muted">Find a book you like and add it to your cart.</p>
        <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-primary">Browse the shop</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <section class="cart-list" aria-label="Cart items">
            <?php foreach ($cartItems as $item):
                $qty = (int) $item['cart_quantity'];
                $stock = (int) $item['stock'];
                $lineTotal = (float) $item['price'] * $qty;
            ?>
            <article class="cart-item">
                <a href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $item['book_id']; ?>" class="cart-item-cover">
                    <?php echo bookCover($item, 'cart-thumb'); ?>
                </a>

                <div class="cart-item-info">
                    <a href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $item['book_id']; ?>" class="cart-item-title"><?php echo h($item['title']); ?></a>
                    <span class="cart-item-author"><?php echo h($item['author']); ?></span>
                    <span class="cart-item-price">₱<?php echo number_format((float) $item['price'], 2); ?> each</span>
                    <?php if ($qty > $stock): ?>
                        <span class="cart-item-warn">Only <?php echo $stock; ?> in stock. Please lower the quantity.</span>
                    <?php endif; ?>
                </div>

                <form class="cart-qty" action="<?php echo BASE_URL; ?>/cart-action.php" method="post">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="cart_item_id" value="<?php echo (int) $item['cart_item_id']; ?>">
                    <button type="submit" name="quantity" value="<?php echo $qty - 1; ?>"
                            aria-label="One less" <?php echo $qty <= 1 ? 'disabled' : ''; ?>>−</button>
                    <span class="cart-qty-value" aria-label="Quantity"><?php echo $qty; ?></span>
                    <button type="submit" name="quantity" value="<?php echo $qty + 1; ?>"
                            aria-label="One more" <?php echo $qty >= $stock ? 'disabled' : ''; ?>>+</button>
                </form>

                <form action="<?php echo BASE_URL; ?>/cart-action.php" method="post">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="cart_item_id" value="<?php echo (int) $item['cart_item_id']; ?>">
                    <button type="submit" class="link-button">Remove</button>
                </form>

                <span class="cart-item-total">₱<?php echo number_format($lineTotal, 2); ?></span>
            </article>
            <?php endforeach; ?>
        </section>

        <aside class="summary-card" aria-label="Order summary">
            <h2>Order summary</h2>
            <dl class="summary-rows">
                <div><dt>Books</dt><dd><?php echo $totalCopies; ?></dd></div>
                <div><dt>Subtotal</dt><dd>₱<?php echo number_format($subtotal, 2); ?></dd></div>
                <div class="summary-total"><dt>Total</dt><dd>₱<?php echo number_format($subtotal, 2); ?></dd></div>
            </dl>
            <p class="muted small">Pay with cash on delivery or when you pick up at the store.</p>
            <?php
            $overStock = false;
            foreach ($cartItems as $item) {
                if ((int) $item['cart_quantity'] > (int) $item['stock']) {
                    $overStock = true;
                }
            }
            ?>
            <?php if ($overStock): ?>
                <span class="btn btn-primary btn-block is-disabled" aria-disabled="true">Checkout</span>
                <p class="cart-item-warn">Lower the quantities marked above to continue.</p>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/checkout.php" class="btn btn-primary btn-block">Checkout</a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-light btn-block">Continue shopping</a>
        </aside>
    </div>
<?php endif; ?>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
