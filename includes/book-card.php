<?php

// One book in a grid (Home and Shop). Expects $book, a row from v_book_catalog.
$bookUrl = BASE_URL . '/book.php?id=' . (int) $book['book_id'];
$isOut = $book['stock_label'] === 'Out of stock';
$canBuy = isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') !== 'admin';
?>
<article class="book-card">
    <a href="<?php echo $bookUrl; ?>" class="book-card-cover">
        <?php echo bookCover($book); ?>
        <?php if ($book['stock_label'] !== 'In stock'): ?>
            <span class="stock-badge<?php echo $isOut ? ' is-out' : ''; ?>">
                <?php echo $isOut ? 'Out of stock' : 'Few left (' . (int) $book['quantity'] . ')'; ?>
            </span>
        <?php endif; ?>
    </a>
    <span class="book-card-cat"><?php echo h($book['category_name']); ?></span>
    <a href="<?php echo $bookUrl; ?>" class="book-card-title"><?php echo h($book['title']); ?></a>
    <span class="book-card-author"><?php echo h($book['author']); ?></span>
    <div class="book-card-bottom">
        <span class="price">₱<?php echo number_format((float) $book['price'], 2); ?></span>
        <?php if (!$isOut && ($_SESSION['role'] ?? '') !== 'admin'): ?>
            <?php if ($canBuy): ?>
                <form action="<?php echo BASE_URL; ?>/cart-action.php" method="post">
                    <input type="hidden" name="book_id" value="<?php echo (int) $book['book_id']; ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="action" value="add">
                    <button type="submit" class="quick-add" aria-label="Add <?php echo h($book['title']); ?> to cart">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 7h14l-1.5 12h-11z"/><path d="M12 10v6M9 13h6"/></svg>
                    </button>
                </form>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/login.php?redirect=<?php echo urlencode('book.php?id=' . (int) $book['book_id']); ?>" class="quick-add" aria-label="Log in to buy <?php echo h($book['title']); ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M5 7h14l-1.5 12h-11z"/><path d="M12 10v6M9 13h6"/></svg>
                </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</article>
