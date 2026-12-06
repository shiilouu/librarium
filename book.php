<?php

// Book details
require_once __DIR__ . '/config/db.php';

$bookId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$book = false;
if ($bookId) {
    $stmt = $pdo->prepare('SELECT * FROM v_book_catalog WHERE book_id = ?');
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
}

if (!$book) {
    http_response_code(404);
    $pageTitle = 'Book not found';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <main class="container section section-last">
        <div class="empty-state">
            <p class="empty-title">Book not found</p>
            <p class="muted">It may have been removed from the shop.</p>
            <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-primary">Back to the shop</a>
        </div>
    </main>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// More books from the same category
$moreStmt = $pdo->prepare('SELECT * FROM v_book_catalog WHERE category_id = ? AND book_id <> ? ORDER BY book_id LIMIT 4');
$moreStmt->execute([$book['category_id'], $book['book_id']]);
$moreBooks = $moreStmt->fetchAll();

$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';
$stock = (int) $book['quantity'];
$isOut = $stock <= 0;
$stockClass = $isOut ? 'is-out' : ($book['stock_label'] === 'Few left' ? 'is-few' : 'is-in');
$loginUrl = BASE_URL . '/login.php?redirect=' . urlencode('book.php?id=' . (int) $book['book_id']);

$pageTitle = $book['title'];
require_once __DIR__ . '/includes/header.php';
?>
<main>
    <div class="container">
        <p class="breadcrumb breadcrumb-top">
            <a href="<?php echo BASE_URL; ?>/index.php">Home</a> /
            <a href="<?php echo BASE_URL; ?>/shop.php?category_id=<?php echo (int) $book['category_id']; ?>"><?php echo h($book['category_name']); ?></a> /
            <?php echo h($book['title']); ?>
        </p>
    </div>

    <section class="container book-detail">
        <div class="book-detail-art">
            <?php echo bookCover($book, 'book-cover-lg'); ?>
        </div>

        <div class="book-detail-info">
            <span class="pill"><?php echo h($book['category_name']); ?></span>
            <h1 class="book-detail-title"><?php echo h($book['title']); ?></h1>
            <p class="book-detail-author">by <strong><?php echo h($book['author']); ?></strong></p>
            <p class="price price-xl">₱<?php echo number_format((float) $book['price'], 2); ?></p>
            <p class="stock-line <?php echo $stockClass; ?>">
                <span class="stock-dot"></span>
                <?php if ($isOut): ?>
                    Out of stock
                <?php else: ?>
                    <?php echo h($book['stock_label']); ?> (<?php echo $stock; ?> available)
                <?php endif; ?>
            </p>
            <?php if (!empty($book['description'])): ?>
                <p class="book-detail-desc"><?php echo nl2br(h($book['description'])); ?></p>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <p class="alert alert-info">You are logged in as admin. Admin accounts can't buy books.</p>
            <?php elseif ($isOut): ?>
                <button type="button" class="btn btn-primary btn-lg" disabled>Out of stock</button>
            <?php elseif ($isLoggedIn): ?>
                <form class="buy-row" action="<?php echo BASE_URL; ?>/cart-action.php" method="post">
                    <input type="hidden" name="book_id" value="<?php echo (int) $book['book_id']; ?>">
                    <input type="hidden" name="action" value="add">
                    <div class="qty" data-qty>
                        <button type="button" data-qty-minus aria-label="Less">−</button>
                        <label for="quantity" class="sr-only">Quantity</label>
                        <input id="quantity" type="number" name="quantity" value="1" min="1" max="<?php echo $stock; ?>">
                        <button type="button" data-qty-plus aria-label="More">+</button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-grow">Add to cart</button>
                </form>
            <?php else: ?>
                <div class="buy-row">
                    <a href="<?php echo h($loginUrl); ?>" class="btn btn-primary btn-lg btn-grow">Log in to add to cart</a>
                </div>
                <p class="muted small">You need an account to buy. After logging in, you come back to this book.</p>
            <?php endif; ?>

            <dl class="book-facts">
                <div><dt>ISBN</dt><dd><?php echo h($book['isbn']); ?></dd></div>
                <div><dt>Payment</dt><dd>COD or pickup</dd></div>
                <div><dt>Category</dt><dd><?php echo h($book['category_name']); ?></dd></div>
            </dl>
        </div>
    </section>

    <?php if ($moreBooks): ?>
    <section class="container section section-last">
        <div class="section-head">
            <h2>More in <?php echo h($book['category_name']); ?></h2>
            <span class="section-line"></span>
        </div>
        <div class="book-grid">
            <?php foreach ($moreBooks as $book): ?>
                <?php include __DIR__ . '/includes/book-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
