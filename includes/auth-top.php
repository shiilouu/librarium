<?php
// Split-card layout for Log in and Create account (no shop header or footer).
// Set before including: $pageTitle, $authKicker, $authTitle

if (!function_exists('h')) {
    function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// One-time messages from other pages, for example "Please log in to continue."
$flashSuccess = $_SESSION['success_msg'] ?? '';
$flashError = $_SESSION['error_msg'] ?? '';
unset($_SESSION['success_msg'], $_SESSION['error_msg']);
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
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/auth.css?v=<?php echo (int) @filemtime(__DIR__ . '/../assets/css/auth.css'); ?>">
</head>
<body class="auth-page">
<div class="auth-bg" style="background-image: url('<?php echo BASE_URL; ?>/assets/images/auth-art.png');" aria-hidden="true"></div>

<main class="auth-shell">
    <div class="auth-split">
        <div class="auth-art">
            <img src="<?php echo BASE_URL; ?>/assets/images/auth-art.png" alt="Illustration of a reader in a green armchair beside a tall bookshelf">
        </div>

        <div class="auth-panel">
            <a class="auth-back" href="<?php echo BASE_URL; ?>/index.php">
                <span aria-hidden="true">&larr;</span> Back to shop
            </a>

            <div class="auth-body">
                <p class="auth-kicker"><?php echo h($authKicker); ?></p>
                <h1 class="auth-title"><?php echo h($authTitle); ?></h1>

                <?php if ($flashSuccess !== ''): ?>
                    <div class="alert alert-success" role="status"><?php echo h($flashSuccess); ?></div>
                <?php endif; ?>
                <?php if ($flashError !== ''): ?>
                    <div class="alert alert-error" role="alert"><?php echo h($flashError); ?></div>
                <?php endif; ?>
