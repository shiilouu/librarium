<?php

if (!function_exists('h')) {
    function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

require_once __DIR__ . '/covers.php';

// Shows a book cover: the uploaded image, the repo cover file, or a designed placeholder (color, title, author).
if (!function_exists('bookCover')) {
    function bookCover(array $book, string $extraClass = ''): string
    {
        $colors = ['#2F4858', '#B5562F', '#1F5F5B', '#7A2E3A', '#3D3B8E', '#234E70', '#2E5E3E',
                   '#8A4F7D', '#5B3A29', '#26292E', '#9C3D2E', '#3E5C76', '#4A2F5C', '#2D6A4F'];
        $class = trim('book-cover ' . $extraClass);
        $coverSrc = coverUrl($book);
        if ($coverSrc !== '') {
            return '<span class="' . $class . ' has-image"><img src="' . h($coverSrc)
                . '" alt="Cover of ' . h($book['title']) . '" loading="lazy"></span>';
        }
        $color = $colors[((int) $book['book_id']) % count($colors)];
        return '<span class="' . $class . '" style="background:' . $color . '" aria-hidden="true">'
            . '<span class="book-cover-title">' . h($book['title']) . '</span>'
            . '<span class="book-cover-author">' . h($book['author']) . '</span></span>';
    }
}

$activeNav = $activeNav ?? '';
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin = $isLoggedIn && ($_SESSION['role'] ?? '') === 'admin';

// Cart count for the cart icon (customers only)
$cartCount = 0;
if ($isLoggedIn && !$isAdmin) {
    $countStmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
    $countStmt->execute([$_SESSION['user_id']]);
    $cartCount = (int) $countStmt->fetchColumn();
}

// One-time messages set by other pages (for example after adding to cart)
$successMsg = $_SESSION['success_msg'] ?? '';
$errorMsg = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);

$searchValue = $_GET['q'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($pageTitle ?? 'Librarium'); ?> | Librarium</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/assets/images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
    <?php if (!empty($pageCss)): ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/<?php echo h($pageCss); ?>?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/' . basename($pageCss)); ?>">
    <?php endif; ?>
</head>
<body>

<div class="top-bar">
    <div class="container top-bar-inner">
        <span>Cash on delivery or store pickup, Biñan and nearby</span>
        <span class="top-bar-links">
            <?php if ($isLoggedIn && !$isAdmin): ?>
                <a href="<?php echo BASE_URL; ?>/my-orders.php">Track my order</a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <a href="<?php echo BASE_URL; ?>/admin/dashboard.php">Admin panel</a>
            <?php endif; ?>
        </span>
    </div>
</div>

<header class="site-header">
    <div class="container header-main">
        <a href="<?php echo BASE_URL; ?>/index.php" class="logo">
            <img src="<?php echo BASE_URL; ?>/assets/images/logo-icon.svg" alt="" class="logo-icon" width="38" height="50">            Librarium
        </a>

        <a href="<?php echo BASE_URL; ?>/shop.php" class="btn btn-primary btn-categories">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            Categories
        </a>

        <form class="search-form" action="<?php echo BASE_URL; ?>/shop.php" method="get" role="search">
            <label for="site-search" class="sr-only">Search books</label>
            <input id="site-search" type="search" name="q" value="<?php echo h($searchValue); ?>" placeholder="Search by title, author or ISBN">
            <button type="submit" class="search-btn" aria-label="Search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </button>
        </form>

        <nav class="header-actions" aria-label="Account">
            <?php if ($isLoggedIn): ?>
                <a href="<?php echo BASE_URL; ?>/my-account.php" class="account-link">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    Hi, <?php echo h(strtok($_SESSION['full_name'] ?? 'there', ' ')); ?>
                </a>
                <a href="<?php echo BASE_URL; ?>/logout.php" class="logout-link">Log out</a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/login.php" class="account-link">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    Log in
                </a>
            <?php endif; ?>
            <?php if (!$isAdmin): ?>
                <a href="<?php echo BASE_URL; ?>/cart.php" class="cart-link" aria-label="Cart, <?php echo $cartCount; ?> items">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 7h14l-1.5 12h-11z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                    <span class="cart-count"><?php echo $cartCount; ?></span>
                </a>
            <?php endif; ?>
        </nav>
    </div>

    <nav class="container main-nav" aria-label="Main">
        <a href="<?php echo BASE_URL; ?>/index.php" class="<?php echo $activeNav === 'home' ? 'active' : ''; ?>">Home</a>
        <a href="<?php echo BASE_URL; ?>/shop.php" class="<?php echo $activeNav === 'shop' ? 'active' : ''; ?>">Shop</a>
        <a href="<?php echo BASE_URL; ?>/shop.php?sort=newest" class="<?php echo $activeNav === 'new' ? 'active' : ''; ?>">New arrivals</a>
        <?php if ($isLoggedIn && !$isAdmin): ?>
            <a href="<?php echo BASE_URL; ?>/my-orders.php" class="<?php echo $activeNav === 'orders' ? 'active' : ''; ?>">My Orders</a>
        <?php endif; ?>
    </nav>
</header>

<?php if ($successMsg !== '' || $errorMsg !== ''): ?>
<div class="container flash-area">
    <?php if ($successMsg !== ''): ?>
        <p class="alert alert-success" role="status"><?php echo h($successMsg); ?></p>
    <?php endif; ?>
    <?php if ($errorMsg !== ''): ?>
        <p class="alert alert-error" role="alert"><?php echo h($errorMsg); ?></p>
    <?php endif; ?>
</div>
<?php endif; ?>
