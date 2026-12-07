<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/check_auth.php';

try {
    $stmt = $pdo->prepare('SELECT full_name, username, email, phone, address FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $me = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $me = false;
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

if (!$me) {
    // Account was removed while logged in
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['error_msg'] = 'Your account could not be found. Please log in again.';
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$pageTitle = 'My Account';
$pageCss = 'auth.css';
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-band">
    <div class="container">
        <h1 class="page-title">My Account</h1>
    </div>
</section>

<section class="auth-wrap">
    <div class="auth-card">
        <h2>Profile</h2>
        <form method="post" action="<?php echo BASE_URL; ?>/account-action.php" class="auth-form" novalidate>
            <input type="hidden" name="action" value="update_profile">

            <label for="username">Username</label>
            <input type="text" id="username" value="<?php echo h($me['username']); ?>" disabled>

            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" value="<?php echo h($me['full_name']); ?>" autocomplete="name" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo h($me['email']); ?>" autocomplete="email" required>

            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?php echo h($me['phone'] ?? ''); ?>" autocomplete="tel">

            <label for="address">Address</label>
            <textarea id="address" name="address" rows="3" autocomplete="street-address"><?php echo h($me['address'] ?? ''); ?></textarea>

            <button type="submit" class="btn btn-primary auth-submit">Save changes</button>
        </form>
    </div>

    <div class="auth-card">
        <h2>Change password</h2>
        <form method="post" action="<?php echo BASE_URL; ?>/account-action.php" class="auth-form" novalidate>
            <input type="hidden" name="action" value="change_password">

            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>

            <label for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" autocomplete="new-password" required>
            <small class="auth-hint">At least 8 characters.</small>

            <label for="confirm_password">Confirm new password</label>
            <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>

            <button type="submit" class="btn btn-primary auth-submit">Update password</button>
        </form>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
