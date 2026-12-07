<?php
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Same rule as login.php: only our own simple file names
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

$redirect = safeRedirect($_POST['redirect'] ?? ($_GET['redirect'] ?? ''));
$errors = [];
$full_name = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $username === '' || $email === '' || $password === '' || $confirm === '') {
        $errors[] = 'All fields are required.';
    } else {
        if (mb_strlen($full_name) > 100) {
            $errors[] = 'Full name is too long (100 characters max).';
        }
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
            $errors[] = 'Username must be 3 to 30 characters: letters, numbers, underscore or dot.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE LOWER(username) = LOWER(?)');
            $stmt->execute([$username]);
            if ($stmt->fetchColumn()) {
                $errors[] = 'That username is already taken.';
            }
            $stmt = $pdo->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(?)');
            $stmt->execute([$email]);
            if ($stmt->fetchColumn()) {
                $errors[] = 'That email is already registered.';
            }

            if (!$errors) {
                // Role is always customer, never taken from the form
                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, username, email, password_hash, role)
                     VALUES (?, ?, ?, ?, 'customer') RETURNING user_id"
                );
                $stmt->execute([$full_name, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $newId = (int) $stmt->fetchColumn();

                // Log them in right away
                session_regenerate_id(true);
                $_SESSION['user_id']   = $newId;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['username']  = $username;
                $_SESSION['role']      = 'customer';
                $_SESSION['success_msg'] = 'Account created. Welcome to Librarium, ' . $full_name . '!';

                header('Location: ' . BASE_URL . '/' . ($redirect !== '' ? $redirect : 'index.php'));
                exit;
            }
        } catch (PDOException $e) {
            // 23505 = unique violation (two people registering at the same moment)
            $errors[] = $e->getCode() === '23505'
                ? 'That username or email is already taken.'
                : dbErrorMessage($e);
        }
    }
}

$pageTitle = 'Create account';
$authKicker = 'Join Librarium';
$authTitle = 'Find your next favorite book';
require_once __DIR__ . '/includes/auth-top.php';
?>
                <?php if ($errors): ?>
                    <div class="alert alert-error" role="alert">
                        <?php foreach ($errors as $msg): ?>
                            <div><?php echo h($msg); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?php echo BASE_URL; ?>/register.php" class="auth-form" novalidate>
                    <input type="hidden" name="redirect" value="<?php echo h($redirect); ?>">

                    <label for="full_name" class="sr-only">Full name</label>
                    <input type="text" id="full_name" name="full_name" value="<?php echo h($full_name); ?>" placeholder="Full name" autocomplete="name" required>

                    <div class="auth-row">
                        <div>
                            <label for="username" class="sr-only">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo h($username); ?>" placeholder="Username" autocomplete="username" required>
                        </div>
                        <div>
                            <label for="email" class="sr-only">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo h($email); ?>" placeholder="Email" autocomplete="email" required>
                        </div>
                    </div>

                    <div class="auth-row">
                        <div>
                            <label for="password" class="sr-only">Password</label>
                            <input type="password" id="password" name="password" placeholder="Password" autocomplete="new-password" required>
                        </div>
                        <div>
                            <label for="confirm_password" class="sr-only">Confirm password</label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" autocomplete="new-password" required>
                        </div>
                    </div>
                    <small class="auth-hint">Password needs at least 8 characters.</small>

                    <button type="submit" class="btn btn-primary auth-submit">Create account</button>
                </form>

                <p class="auth-alt">Already have an account?
                    <a href="<?php echo BASE_URL; ?>/login.php<?php echo $redirect !== '' ? '?redirect=' . urlencode($redirect) : ''; ?>">Log in</a>
                </p>
<?php require_once __DIR__ . '/includes/auth-bottom.php'; ?>
