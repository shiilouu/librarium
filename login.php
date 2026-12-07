<?php
require_once __DIR__ . '/config/db.php';

/**
 * Only accept our own pages: a simple file name, optionally with a query,
 * e.g. book.php?id=3. Anything else (//, http, leading /, ..) returns ''.
 */
function safeRedirect($target)
{
    $target = trim((string) $target);
    if ($target === '' || strlen($target) > 200) {
        return '';
    }
    if (strpos($target, '//') !== false || stripos($target, 'http') === 0 || $target[0] === '/' || strpos($target, '..') !== false || strpos($target, '\\') !== false) {
        return '';
    }
    if (!preg_match('/^[A-Za-z0-9_\-]+\.php(\?[A-Za-z0-9_=&%.\-]*)?$/', $target)) {
        return '';
    }
    if (preg_match('/^(login|register|logout)\.php/', $target)) {
        return '';
    }
    return $target;
}

// Already logged in
if (!empty($_SESSION['user_id'])) {
    $dest = ($_SESSION['role'] ?? '') === 'admin' ? 'admin/dashboard.php' : 'index.php';
    header('Location: ' . BASE_URL . '/' . $dest);
    exit;
}

$redirect = safeRedirect($_POST['redirect'] ?? ($_GET['redirect'] ?? ''));
$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT user_id, full_name, username, password_hash, role FROM users WHERE LOWER(username) = LOWER(?)');
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Always run password_verify so a wrong username and a wrong password look the same
            $hash = $user ? $user['password_hash'] : password_hash('not-a-real-password', PASSWORD_DEFAULT);
            $ok = password_verify($password, $hash) && $user;

            if ($ok) {
                session_regenerate_id(true);
                $_SESSION['user_id']   = (int) $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['success_msg'] = 'Welcome back, ' . $user['full_name'] . '!';

                if ($user['role'] === 'admin') {
                    $dest = 'admin/dashboard.php';
                } else {
                    $dest = $redirect !== '' ? $redirect : 'index.php';
                }
                header('Location: ' . BASE_URL . '/' . $dest);
                exit;
            }
            $error = 'Invalid username or password.';
        } catch (PDOException $e) {
            $error = dbErrorMessage($e);
        }
    }
}

$pageTitle = 'Log in';
$authKicker = 'Log in to';
$authTitle = 'Where every story finds its reader';
require_once __DIR__ . '/includes/auth-top.php';
?>
                <?php if ($error !== ''): ?>
                    <div class="alert alert-error" role="alert"><?php echo h($error); ?></div>
                <?php endif; ?>

                <form method="post" action="<?php echo BASE_URL; ?>/login.php" class="auth-form" novalidate>
                    <input type="hidden" name="redirect" value="<?php echo h($redirect); ?>">

                    <label for="username" class="sr-only">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo h($username); ?>" placeholder="Enter username" autocomplete="username" required>

                    <label for="password" class="sr-only">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter password" autocomplete="current-password" required>

                    <button type="submit" class="btn btn-primary auth-submit">Log in</button>
                </form>

                <p class="auth-alt">Don't have an account?
                    <a href="<?php echo BASE_URL; ?>/register.php<?php echo $redirect !== '' ? '?redirect=' . urlencode($redirect) : ''; ?>">Sign up</a>
                </p>
<?php require_once __DIR__ . '/includes/auth-bottom.php'; ?>
