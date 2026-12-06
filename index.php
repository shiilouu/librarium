<?php
// Home page: (Anyone can open it)
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Find your next favorite book';
$activeNav = 'home';

// Books on the shelf (up to 13)
$shelfBooks = $pdo->query(
    'SELECT book_id, title, author, category_name, description, price, stock_label, cover_image
     FROM v_book_catalog ORDER BY book_id LIMIT 13'
)->fetchAll();

// Categories with how many active books each has
$categories = $pdo->query(
    'SELECT c.category_id, c.category_name, COUNT(b.book_id) AS book_count
     FROM categories c
     LEFT JOIN books b ON b.category_id = c.category_id AND b.is_active = TRUE
     GROUP BY c.category_id, c.category_name
     ORDER BY c.category_id'
)->fetchAll();

// Featured: best sellers first
$featured = $pdo->query(
    'SELECT bc.*
     FROM v_book_catalog bc
     JOIN v_best_sellers bs ON bs.book_id = bc.book_id
     ORDER BY bs.total_sold DESC, bc.book_id
     LIMIT 6'
)->fetchAll();

// New arrivals: newest books first
$newArrivals = $pdo->query(
    'SELECT * FROM v_book_catalog ORDER BY created_at DESC, book_id DESC LIMIT 6'
)->fetchAll();

// Category links for the two banners (found by name, so they still work if the ids change)
$bannerStmt = $pdo->prepare('SELECT category_id FROM categories WHERE category_name = ?');
$bannerStmt->execute(['Filipino Literature']);
$filipinoId = $bannerStmt->fetchColumn();
$bannerStmt->execute(['Technology & Coding']);
$techId = $bannerStmt->fetchColumn();

// Spine colors and sizes for the shelf: [background, text]
$spineColors = [['#F2B33D', '#1E1B1F'], ['#7A2E3A', '#fff'], ['#F7B9C4', '#1E1B1F'], ['#E8603C', '#fff'],
                ['#2E5E3E', '#fff'], ['#ECE4D8', '#1E1B1F'], ['#2F4858', '#fff'], ['#C73A26', '#fff'],
                ['#9DC3D9', '#1E1B1F'], ['#234E70', '#fff'], ['#1E1B1F', '#fff'], ['#8A4F7D', '#fff'],
                ['#FFD54A', '#1E1B1F']];
$spineWidths = [52, 60, 46, 66, 54, 48, 62, 56, 50, 58, 64, 52, 46];
$spineHeights = [250, 290, 230, 300, 270, 240, 310, 260, 280, 235, 295, 265, 245];
$openIndex = min(6, max(0, count($shelfBooks) - 1));

require_once __DIR__ . '/includes/header.php';
?>
<main>
    <section class="hero">
        <div class="container hero-text">
            <p class="eyebrow">New books every week</p>
            <h1 class="hero-title">Find your next favorite book</h1>
            <p class="hero-lead">Pull a book off the shelf to take a peek. Order online, then pay on delivery or pick it up at the store.</p>
            <div class="btn-row">
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-primary btn-lg">Shop now</a>
                <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-light btn-lg">Browse categories</a>
            </div>
        </div>

        <?php if ($shelfBooks): ?>
        <div class="container">
            <div class="shelf-scroll">
                <div class="shelf" data-shelf>
                    <?php foreach ($shelfBooks as $i => $book):
                        [$bg, $fg] = $spineColors[$i % count($spineColors)];
                        $isOpen = $i === $openIndex;
                        $initials = implode('', array_map(fn ($p) => mb_substr($p, 0, 1), explode(' ', $book['author'])));
                    ?>
                    <div class="shelf-book<?php echo $isOpen ? ' is-open' : ''; ?>" style="--spine-bg: <?php echo $bg; ?>; --spine-fg: <?php echo $fg; ?>">
                        <button type="button" class="spine" data-open-book
                                style="width: <?php echo $spineWidths[$i % 13]; ?>px; height: <?php echo $spineHeights[$i % 13]; ?>px"
                                aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>"
                                aria-label="Open <?php echo h($book['title']); ?>">
                            <span class="spine-title"><?php echo h($book['title']); ?></span>
                            <span class="spine-initials"><?php echo h(mb_substr($initials, 0, 3)); ?></span>
                        </button>
                        <div class="book-open">
                            <div class="book-open-cover">
                                <span class="book-open-cat"><?php echo h($book['category_name']); ?></span>
                                <span class="book-open-title"><?php echo h($book['title']); ?></span>
                                <span class="book-open-author"><?php echo h($book['author']); ?></span>
                            </div>
                            <div class="book-open-page">
                                <span class="muted small"><?php echo h($book['author']); ?></span>
                                <strong class="book-open-name"><?php echo h($book['title']); ?></strong>
                                <span class="book-open-desc"><?php echo h($book['description'] ?? ''); ?></span>
                                <span class="price">₱<?php echo number_format((float) $book['price'], 2); ?></span>
                                <span class="book-open-actions">
                                    <a href="<?php echo BASE_URL; ?>/book.php?id=<?php echo (int) $book['book_id']; ?>" class="btn btn-primary btn-sm">View book</a>
                                    <button type="button" class="icon-btn" data-close-book aria-label="Close book">×</button>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="shelf-board"></div>
            <p class="shelf-tip">Tip: hover a book to pull it out, click it to open.</p>
        </div>
        <?php endif; ?>
    </section>

    <section class="container section">
        <div class="category-grid">
            <?php foreach ($categories as $cat): ?>
            <a href="<?php echo BASE_URL; ?>/shop.php?category_id=<?php echo (int) $cat['category_id']; ?>" class="category-card">
                <span class="category-icon"><span></span></span>
                <span class="category-name"><?php echo h($cat['category_name']); ?></span>
                <span class="muted small"><?php echo (int) $cat['book_count']; ?> books</span>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container section">
        <div class="section-head">
            <h2>Featured books</h2>
            <span class="section-line"></span>
            <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-primary btn-sm">View all</a>
        </div>
        <div class="book-grid">
            <?php foreach ($featured as $book): ?>
                <?php include __DIR__ . '/includes/book-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="container section promo-grid">
        <a href="<?php echo BASE_URL; ?>/shop.php<?php echo $filipinoId ? '?category_id=' . (int) $filipinoId : ''; ?>" class="promo promo-purple">
            <span class="eyebrow">Filipino Literature</span>
            <span class="promo-title">Read the stories that shaped us</span>
            <span class="promo-link">Browse local works</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/shop.php<?php echo $techId ? '?category_id=' . (int) $techId : ''; ?>" class="promo promo-yellow">
            <span class="eyebrow">Technology &amp; Coding</span>
            <span class="promo-title">Level up your next project</span>
            <span class="promo-link">See coding books</span>
        </a>
    </section>

    <section class="container section section-last">
        <div class="section-head">
            <h2>New arrivals</h2>
            <span class="section-line"></span>
            <a href="<?php echo BASE_URL; ?>/shop.php?sort=newest" class="btn btn-primary btn-sm">View all</a>
        </div>
        <div class="book-grid">
            <?php foreach ($newArrivals as $book): ?>
                <?php include __DIR__ . '/includes/book-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
