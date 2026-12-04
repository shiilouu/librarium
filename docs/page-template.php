<?php
// Copy this file when you make a new page, then rename it (kebab-case, e.g. stock-in.php).
// Shop pages: use header.php and footer.php. Admin pages: use the admin-* files and check_admin.php.
require_once __DIR__ . '/../config/db.php';        // database + session (always first)
require_once __DIR__ . '/../auth/check_auth.php';  // remove this line on public pages (Home, Shop, Book)

$pageTitle = 'Page Title';
$pageCss = '';   // optional, e.g. 'cart.css' (goes in assets/css/)

// PHP for this page goes here (read data with prepared statements)

require_once __DIR__ . '/../includes/header.php';
?>
<main class="page-content">
    <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
    <!-- page content goes here -->
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
