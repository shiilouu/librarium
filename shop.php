<?php
// Shop: all books with search (Anyone can open it)
require_once __DIR__ . '/config/db.php';

$q = trim($_GET['q'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: null;
$sort = $_GET['sort'] ?? 'newest';
$inStock = isset($_GET['in_stock']);

// Only these sort options are allowed (never put a GET value straight into SQL)
$sortOptions = [
    'newest'     => ['label' => 'Newest first',       'sql' => 'created_at DESC, book_id DESC'],
    'price_asc'  => ['label' => 'Price: low to high', 'sql' => 'price ASC, title ASC'],
    'price_desc' => ['label' => 'Price: high to low', 'sql' => 'price DESC, title ASC'],
    'title'      => ['label' => 'Title A to Z',       'sql' => 'title ASC'],
];
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}

// Build the query with placeholders only
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(title ILIKE ? OR author ILIKE ? OR isbn ILIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($categoryId) {
    $where[] = 'category_id = ?';
    $params[] = $categoryId;
}
if ($inStock) {
    $where[] = 'quantity > 0';
}
$sql = 'SELECT * FROM v_book_catalog'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY ' . $sortOptions[$sort]['sql'];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Sidebar categories with counts
$categories = $pdo->query(
    'SELECT c.category_id, c.category_name, COUNT(b.book_id) AS book_count
     FROM categories c
     LEFT JOIN books b ON b.category_id = c.category_id AND b.is_active = TRUE
     GROUP BY c.category_id, c.category_name
     ORDER BY c.category_id'
)->fetchAll();
$totalBooks = (int) $pdo->query('SELECT COUNT(*) FROM v_book_catalog')->fetchColumn();

$currentCategory = null;
foreach ($categories as $cat) {
    if ((int) $cat['category_id'] === $categoryId) {
        $currentCategory = $cat['category_name'];
    }
}

function shopUrl(array $changes): string
{
    $params = array_merge($_GET, $changes);
    $params = array_filter($params, fn ($v) => $v !== null && $v !== '');
    return BASE_URL . '/shop.php' . ($params ? '?' . http_build_query($params) : '');
}

$pageTitle = $currentCategory ?? ($q !== '' ? 'Search' : 'Shop');
$activeNav = ($sort === 'newest' && isset($_GET['sort'])) ? 'new' : 'shop';

require_once __DIR__ . '/includes/header.php';
?>
<main>
    <section class="page-band">
        <div class="container">
            <p class="breadcrumb"><a href="<?php echo BASE_URL; ?>/index.php">Home</a> / Shop</p>
            <h1 class="page-title">
                <?php if ($q !== ''): ?>
                    Results for "<?php echo h($q); ?>"
                <?php else: ?>
                    <?php echo h($currentCategory ?? 'All books'); ?>
                <?php endif; ?>
            </h1>
        </div>
    </section>

    <div class="container shop-layout">
        <aside class="shop-sidebar">
            <div>
                <h2 class="sidebar-title">Categories</h2>
                <nav class="category-list" aria-label="Categories">
                    <a href="<?php echo h(shopUrl(['category_id' => null])); ?>" class="<?php echo !$categoryId ? 'active' : ''; ?>">
                        <span>All books</span><span><?php echo $totalBooks; ?></span>
                    </a>
                    <?php foreach ($categories as $cat): ?>
                    <a href="<?php echo h(shopUrl(['category_id' => $cat['category_id']])); ?>" class="<?php echo (int) $cat['category_id'] === $categoryId ? 'active' : ''; ?>">
                        <span><?php echo h($cat['category_name']); ?></span><span><?php echo (int) $cat['book_count']; ?></span>
                    </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <div class="pay-note">
                <p class="pay-note-title">Pay when it arrives</p>
                <p>Choose cash on delivery or pick up your order at the store.</p>
            </div>
        </aside>

        <section class="shop-results">
            <form class="shop-toolbar" method="get" action="<?php echo BASE_URL; ?>/shop.php">
                <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?php echo h($q); ?>"><?php endif; ?>
                <?php if ($categoryId): ?><input type="hidden" name="category_id" value="<?php echo (int) $categoryId; ?>"><?php endif; ?>
                <p class="muted">Showing <strong><?php echo count($books); ?></strong> <?php echo count($books) === 1 ? 'book' : 'books'; ?></p>
                <label class="check">
                    <input type="checkbox" name="in_stock" value="1" <?php echo $inStock ? 'checked' : ''; ?> data-auto-submit>
                    In stock only
                </label>
                <label class="sort-label">Sort by
                    <select name="sort" data-auto-submit>
                        <?php foreach ($sortOptions as $key => $opt): ?>
                            <option value="<?php echo $key; ?>" <?php echo $key === $sort ? 'selected' : ''; ?>><?php echo $opt['label']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <noscript><button type="submit" class="btn btn-light btn-sm">Apply</button></noscript>
            </form>

            <?php if ($books): ?>
                <div class="book-grid book-grid-shop">
                    <?php foreach ($books as $book): ?>
                        <?php include __DIR__ . '/includes/book-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p class="empty-title">No books found</p>
                    <p class="muted">Try another word or category.</p>
                    <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-primary">See all books</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
