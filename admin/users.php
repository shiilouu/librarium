<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$q = trim($_GET['q'] ?? '');
$editId = (int) ($_GET['edit'] ?? 0);
$myId = (int) $_SESSION['user_id'];

$users = [];
$editUser = null;

try {
    $sql = 'SELECT u.user_id, u.full_name, u.username, u.email, u.role,
                   (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.user_id) AS order_count
            FROM users u';
    $params = [];
    if ($q !== '') {
        $sql .= ' WHERE u.full_name ILIKE ? OR u.username ILIKE ? OR u.email ILIKE ?';
        $like = '%' . $q . '%';
        $params = [$like, $like, $like];
    }
    $sql .= ' ORDER BY u.user_id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT user_id, full_name, username, email, role FROM users WHERE user_id = ?');
        $stmt->execute([$editId]);
        $editUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

$pageTitle = 'Users';
$activeAdmin = 'users';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="split">
    <div class="split-main">
        <div class="panel">
            <form method="get" action="<?php echo BASE_URL; ?>/admin/users.php" class="toolbar">
                <input type="text" name="q" value="<?php echo h($q); ?>" placeholder="Search name, username or email">
                <button type="submit" class="btn btn-light btn-sm">Search</button>
                <?php if ($q !== ''): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/users.php" class="btn btn-light btn-sm">Clear</a>
                <?php endif; ?>
            </form>

            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th class="num">Orders</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$users): ?>
                        <tr><td colspan="6" class="empty">No users found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($users as $u): ?>
                        <?php $isMe = ((int) $u['user_id'] === $myId); ?>
                        <tr>
                            <td><?php echo h($u['full_name']); ?><?php echo $isMe ? ' (you)' : ''; ?></td>
                            <td><?php echo h($u['username']); ?></td>
                            <td><?php echo h($u['email']); ?></td>
                            <td>
                                <span class="badge <?php echo $u['role'] === 'admin' ? 'badge-red' : 'badge-gray'; ?>">
                                    <?php echo h($u['role']); ?>
                                </span>
                            </td>
                            <td class="num"><?php echo (int) $u['order_count']; ?></td>
                            <td>
                                <a class="btn btn-soft btn-sm" href="<?php echo BASE_URL; ?>/admin/users.php?edit=<?php echo (int) $u['user_id']; ?>">Edit</a>
                                <?php if (!$isMe): ?>
                                    <form method="post" action="<?php echo BASE_URL; ?>/admin/user-action.php" class="inline-form"
                                          onsubmit="return confirm('Delete this user? This cannot be undone.');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $u['user_id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($editUser): ?>
        <?php $editingSelf = ((int) $editUser['user_id'] === $myId); ?>
        <div class="split-side">
            <div class="panel panel-accent">
                <h2>Edit user</h2>
                <form method="post" action="<?php echo BASE_URL; ?>/admin/user-action.php" class="form-stack">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="user_id" value="<?php echo (int) $editUser['user_id']; ?>">

                    <div class="field">
                        <label for="username">Username</label>
                        <input type="text" id="username" value="<?php echo h($editUser['username']); ?>" disabled>
                    </div>

                    <div class="field">
                        <label for="full_name">Full name</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo h($editUser['full_name']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo h($editUser['email']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="role">Role</label>
                        <?php if ($editingSelf): ?>
                            <input type="hidden" name="role" value="admin">
                            <select id="role" disabled>
                                <option>admin</option>
                            </select>
                            <span class="field-hint">You can't change your own role.</span>
                        <?php else: ?>
                            <select id="role" name="role">
                                <option value="customer" <?php echo $editUser['role'] === 'customer' ? 'selected' : ''; ?>>customer</option>
                                <option value="admin" <?php echo $editUser['role'] === 'admin' ? 'selected' : ''; ?>>admin</option>
                            </select>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Save</button>
                    <a href="<?php echo BASE_URL; ?>/admin/users.php" class="btn btn-light btn-block">Cancel</a>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
