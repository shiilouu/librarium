<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$editId = (int) ($_GET['edit'] ?? 0);

$categories = [];
$editCategory = null;

try {
    $stmt = $pdo->query(
        'SELECT c.category_id, c.category_name, c.description,
                (SELECT COUNT(*) FROM books b WHERE b.category_id = c.category_id) AS book_count
         FROM categories c
         ORDER BY c.category_name'
    );
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT category_id, category_name, description FROM categories WHERE category_id = ?');
        $stmt->execute([$editId]);
        $editCategory = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

// Form values come back from category-action.php when something was wrong
$old = $_SESSION['category_old'] ?? null;
unset($_SESSION['category_old']);

$pageTitle = 'Categories';
$activeAdmin = 'categories';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="split">
    <div class="split-main">
        <div class="panel">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Description</th>
                            <th class="num">Books</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$categories): ?>
                        <tr><td colspan="4" class="empty">No categories yet. Add the first one.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td class="cell-strong"><?php echo h($c['category_name']); ?></td>
                            <td><?php echo h($c['description'] ?? ''); ?></td>
                            <td class="num"><?php echo (int) $c['book_count']; ?></td>
                            <td class="cell-actions">
                                <a class="btn btn-soft btn-sm" href="<?php echo BASE_URL; ?>/admin/categories.php?edit=<?php echo (int) $c['category_id']; ?>">Edit</a>
                                <form method="post" action="<?php echo BASE_URL; ?>/admin/category-action.php" class="inline-form"
                                      onsubmit="return confirm('Delete this category? This cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="category_id" value="<?php echo (int) $c['category_id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="split-side">
        <?php
        // Edit form when ?edit=ID, otherwise the Add form
        $isEdit = ($editCategory !== null);
        $formName = $old['category_name'] ?? ($isEdit ? $editCategory['category_name'] : '');
        $formDesc = $old['description'] ?? ($isEdit ? ($editCategory['description'] ?? '') : '');
        ?>
        <div class="panel <?php echo $isEdit ? 'panel-accent' : ''; ?>">
            <h2 class="panel-title"><?php echo $isEdit ? 'Edit category' : 'Add category'; ?></h2>
            <form method="post" action="<?php echo BASE_URL; ?>/admin/category-action.php" class="form-stack">
                <input type="hidden" name="action" value="<?php echo $isEdit ? 'edit' : 'add'; ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="category_id" value="<?php echo (int) $editCategory['category_id']; ?>">
                <?php endif; ?>

                <div class="field">
                    <label for="category_name">Name</label>
                    <input type="text" id="category_name" name="category_name" value="<?php echo h($formName); ?>" maxlength="100" required>
                </div>

                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" maxlength="500"><?php echo h($formDesc); ?></textarea>
                    <span class="field-hint">Optional. Up to 500 characters.</span>
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?php echo $isEdit ? 'Save' : 'Add category'; ?></button>
                <?php if ($isEdit): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/categories.php" class="btn btn-light btn-block">Cancel</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
