<?php
// Home page: (Anyone can open it)
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Find your next favorite book';
$activeNav = 'home';

// Books on the shelf, in this order (by ISBN). Edit this list to change the shelf.
$shelfIsbns = [
    '9780439023528', // The Hunger Games
    '9780441172719', // Dune
    '9780593135204', // Project Hail Mary
    '9781335430991', // Before the Coffee Gets Cold
    '9781649374042', // Fourth Wing
    '9781534467637', // Better Than the Movies
    '9781335534637', // Heated Rivalry
    '9780062060624', // The Song of Achilles
    '9780593441275', // Happy Place
    '9780062662569', // The Poppy War
    '9781524798628', // Daisy Jones & The Six
    '9781538771570', // It's All in Your Head
    '9780316310277', // The Cruel Prince
    '9780735219090', // Where the Crawdads Sing
    '9780374602604', // Beautiful World, Where Are You
    '9781984822178', // Normal People
    '9781982112820', // My Friends
    '9780063204157', // Remarkably Bright Creatures
    '9780593619919', // Check & Mate
    '9781524798659', // Malibu Rising
];
$shelfCols = 'book_id, title, author, isbn, category_name, description, price, stock_label, cover_image';
$placeholders = implode(',', array_fill(0, count($shelfIsbns), '?'));
$shelfStmt = $pdo->prepare("SELECT $shelfCols FROM v_book_catalog WHERE isbn IN ($placeholders)");
$shelfStmt->execute($shelfIsbns);
$shelfBooks = $shelfStmt->fetchAll();
$shelfOrder = array_flip($shelfIsbns);
usort($shelfBooks, fn ($a, $b) => $shelfOrder[$a['isbn']] <=> $shelfOrder[$b['isbn']]);

// If none of those books are in the database yet, show the first 13 books instead
if (!$shelfBooks) {
    $shelfBooks = $pdo->query("SELECT $shelfCols FROM v_book_catalog ORDER BY book_id LIMIT 13")->fetchAll();
}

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
// The book that starts open on the shelf (by ISBN). If it isn't on the shelf, the 7th book opens.
$openIsbn = '9780062662569'; // The Poppy War
$openIndex = array_search($openIsbn, array_column($shelfBooks, 'isbn'), true);
if ($openIndex === false) {
    $openIndex = min(6, max(0, count($shelfBooks) - 1));
}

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
                        // Spine art: assets/images/spines/{isbn}.png, 600 px tall (width = the book's real thickness).
                        // No file: colored spine.
                        $spineFile = '/assets/images/spines/' . preg_replace('/\D/', '', (string) $book['isbn']) . '.png';
                        $artSize = is_file(__DIR__ . $spineFile) ? @getimagesize(__DIR__ . $spineFile) : false;
                        $hasArt = $artSize !== false && $artSize[1] > 0;
                        $spineH = $spineHeights[$i % 13];
                        $spineW = $hasArt ? (int) round($spineH * $artSize[0] / $artSize[1]) : $spineWidths[$i % 13];
                        $spineStyle = "width: {$spineW}px; height: {$spineH}px";
                        if ($hasArt) {
                            $spineStyle .= "; --spine-img: url('" . BASE_URL . $spineFile . "')";
                        }
                        $cover = coverUrl($book);
                        $initials = implode('', array_map(fn ($p) => mb_substr($p, 0, 1), explode(' ', $book['author'])));
                    ?>
                    <div class="shelf-book<?php echo $isOpen ? ' is-open' : ''; ?>" style="--spine-bg: <?php echo $bg; ?>; --spine-fg: <?php echo $fg; ?>">
                        <button type="button" class="spine<?php echo $hasArt ? ' has-art' : ''; ?>" data-open-book
                                style="<?php echo h($spineStyle); ?>"
                                aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>"
                                aria-label="Open <?php echo h($book['title']); ?>">
                            <span class="spine-title"><?php echo h($book['title']); ?></span>
                            <span class="spine-initials"><?php echo h(mb_substr($initials, 0, 3)); ?></span>
                        </button>
                        <div class="book-open">
                            <?php if ($cover !== ''): ?>
                            <div class="book-open-cover has-cover">
                                <img src="<?php echo h($cover); ?>" alt="Cover of <?php echo h($book['title']); ?>" loading="lazy">
                            </div>
                            <?php else: ?>
                            <div class="book-open-cover">
                                <span class="book-open-cat"><?php echo h($book['category_name']); ?></span>
                                <span class="book-open-title"><?php echo h($book['title']); ?></span>
                                <span class="book-open-author"><?php echo h($book['author']); ?></span>
                            </div>
                            <?php endif; ?>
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
            <?php
            // Cover shown on each category card (by ISBN). A category not listed here keeps the plain book icon.
            $categoryCovers = [
                'Fiction'                  => '9781534467637', // Better Than the Movies
                'Fantasy & Sci-Fi'         => '9781649374042', // Fourth Wing
                'Non-Fiction'              => '9780399590504', // Educated
                'Self-Help & Productivity' => '9780735211292', // Atomic Habits
                'Technology & Coding'      => '9781492040347', // Database Internals
                'Filipino Literature'      => '9789712722949', // Smaller and Smaller Circles
            ];
            ?>
            <?php foreach ($categories as $cat): ?>
            <?php $catCover = isset($categoryCovers[$cat['category_name']]) ? coverUrl(['isbn' => $categoryCovers[$cat['category_name']]]) : ''; ?>
            <a href="<?php echo BASE_URL; ?>/shop.php?category_id=<?php echo (int) $cat['category_id']; ?>" class="category-card">
                <?php if ($catCover !== ''): ?>
                <span class="category-icon has-cover"><img src="<?php echo h($catCover); ?>" alt="" loading="lazy"></span>
                <?php else: ?>
                <span class="category-icon"><span></span></span>
                <?php endif; ?>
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
        <a href="<?php echo BASE_URL; ?>/shop.php<?php echo $filipinoId ? '?category_id=' . (int) $filipinoId : ''; ?>" class="promo promo-purple has-photo">
            <span class="eyebrow">Filipino Literature</span>
            <span class="promo-title">Read the stories that shaped us</span>
            <span class="promo-link">Browse local works</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/shop.php<?php echo $techId ? '?category_id=' . (int) $techId : ''; ?>" class="promo promo-yellow has-photo">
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
