<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';
require_once __DIR__ . '/../includes/covers.php'; // coverUrl()

$q = trim($_GET['q'] ?? '');
$editId = (int) ($_GET['edit'] ?? 0);

$books = [];
$categories = [];
$editBook = null;

try {
    // Every book, including hidden ones (the shop view only shows active books)
    $sql = 'SELECT b.book_id, b.title, b.author, b.isbn, b.price, b.quantity, b.minimum_stock,
                   b.cover_image, b.is_active, c.category_name
            FROM books b
            JOIN categories c ON c.category_id = b.category_id';
    $params = [];
    if ($q !== '') {
        $sql .= ' WHERE b.title ILIKE ? OR b.author ILIKE ? OR b.isbn ILIKE ?';
        $like = '%' . $q . '%';
        $params = [$like, $like, $like];
    }
    $sql .= ' ORDER BY b.title';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')
                      ->fetchAll(PDO::FETCH_ASSOC);

    if ($editId > 0) {
        $stmt = $pdo->prepare(
            'SELECT book_id, category_id, title, author, isbn, description, price, quantity,
                    minimum_stock, cover_image, is_active
             FROM books WHERE book_id = ?'
        );
        $stmt->execute([$editId]);
        $editBook = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

// Form values come back from book-action.php when something was wrong
$old = $_SESSION['book_old'] ?? null;
unset($_SESSION['book_old']);

$isEdit = ($editBook !== null);
$f = [
    'title'         => $old['title']         ?? ($isEdit ? $editBook['title'] : ''),
    'author'        => $old['author']        ?? ($isEdit ? $editBook['author'] : ''),
    'isbn'          => $old['isbn']          ?? ($isEdit ? $editBook['isbn'] : ''),
    'category_id'   => $old['category_id']   ?? ($isEdit ? $editBook['category_id'] : ''),
    'description'   => $old['description']   ?? ($isEdit ? ($editBook['description'] ?? '') : ''),
    'price'         => $old['price']         ?? ($isEdit ? $editBook['price'] : ''),
    'quantity'      => $old['quantity']      ?? '0',
    'minimum_stock' => $old['minimum_stock'] ?? ($isEdit ? $editBook['minimum_stock'] : '0'),
    // New books start visible in the shop
    'is_active'     => $old !== null ? !empty($old['is_active']) : ($isEdit ? (bool) $editBook['is_active'] : true),
];

$pageTitle = 'Books';
$activeAdmin = 'books';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="split">
    <div class="split-main">
        <div class="panel">
            <form method="get" action="<?php echo BASE_URL; ?>/admin/books.php" class="toolbar">
                <input type="text" name="q" value="<?php echo h($q); ?>" placeholder="Search title, author or ISBN">
                <button type="submit" class="btn btn-light btn-sm">Search</button>
                <?php if ($q !== ''): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/books.php" class="btn btn-light btn-sm">Clear</a>
                <?php endif; ?>
            </form>

            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Book</th>
                            <th>Category</th>
                            <th class="num">Price</th>
                            <th class="num">Stock</th>
                            <th>Shop</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$books): ?>
                        <tr><td colspan="7" class="empty"><?php echo $q !== '' ? 'No books match your search.' : 'No books yet. Add the first one.'; ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($books as $b): ?>
                        <?php $thumb = coverUrl($b); ?>
                        <tr>
                            <td>
                                <?php if ($thumb !== ''): ?>
                                    <img class="cover-thumb" src="<?php echo h($thumb); ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="cover-thumb cover-thumb-empty" aria-hidden="true"></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="cell-strong"><?php echo h($b['title']); ?></span><br>
                                <span class="cell-sub"><?php echo h($b['author']); ?></span><br>
                                <span class="cell-sub">ISBN <?php echo h($b['isbn']); ?></span>
                            </td>
                            <td><?php echo h($b['category_name']); ?></td>
                            <td class="num">₱<?php echo number_format((float) $b['price'], 2); ?></td>
                            <td class="num"><?php echo (int) $b['quantity']; ?></td>
                            <td>
                                <span class="badge <?php echo $b['is_active'] ? 'badge-green' : 'badge-gray'; ?>">
                                    <?php echo $b['is_active'] ? 'Visible' : 'Hidden'; ?>
                                </span>
                            </td>
                            <td class="cell-actions">
                                <a class="btn btn-soft btn-sm" href="<?php echo BASE_URL; ?>/admin/books.php?edit=<?php echo (int) $b['book_id']; ?>">Edit</a>
                                <form method="post" action="<?php echo BASE_URL; ?>/admin/book-action.php" class="inline-form"
                                      onsubmit="return confirm('Delete this book? This cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="book_id" value="<?php echo (int) $b['book_id']; ?>">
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
        <div class="panel <?php echo $isEdit ? 'panel-accent' : ''; ?>">
            <h2 class="panel-title"><?php echo $isEdit ? 'Edit book' : 'Add book'; ?></h2>

            <?php if (!$categories): ?>
                <p class="field-hint">Add a category first (Categories in the sidebar), then you can add books.</p>
            <?php else: ?>
            <form method="post" action="<?php echo BASE_URL; ?>/admin/book-action.php" enctype="multipart/form-data" class="form-stack">
                <input type="hidden" name="action" value="<?php echo $isEdit ? 'edit' : 'add'; ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="book_id" value="<?php echo (int) $editBook['book_id']; ?>">
                <?php endif; ?>

                <div class="field">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" value="<?php echo h($f['title']); ?>" maxlength="200" required>
                </div>

                <div class="field">
                    <label for="author">Author</label>
                    <input type="text" id="author" name="author" value="<?php echo h($f['author']); ?>" maxlength="150" required>
                </div>

                <div class="field">
                    <label for="isbn">ISBN</label>
                    <input type="text" id="isbn" name="isbn" value="<?php echo h($f['isbn']); ?>" maxlength="20" required>
                    <span class="field-hint">Must be unique, for example 9780525559474.</span>
                </div>

                <div class="field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Choose a category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?php echo (int) $c['category_id']; ?>" <?php echo (string) $f['category_id'] === (string) $c['category_id'] ? 'selected' : ''; ?>>
                                <?php echo h($c['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4"><?php echo h($f['description']); ?></textarea>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="price">Price (₱)</label>
                        <input type="number" id="price" name="price" value="<?php echo h($f['price']); ?>" min="0" step="0.01" required>
                    </div>

                    <div class="field">
                        <label for="minimum_stock">Minimum stock</label>
                        <input type="number" id="minimum_stock" name="minimum_stock" value="<?php echo h($f['minimum_stock']); ?>" min="0" step="1" required>
                    </div>

                    <?php if (!$isEdit): ?>
                        <div class="field field-full">
                            <label for="quantity">Starting stock</label>
                            <input type="number" id="quantity" name="quantity" value="<?php echo h($f['quantity']); ?>" min="0" step="1" required>
                            <span class="field-hint">Typed only when adding. Later changes go through Stock-In.</span>
                        </div>
                    <?php else: ?>
                        <div class="field field-full">
                            <label>Stock now</label>
                            <input type="text" value="<?php echo (int) $editBook['quantity']; ?>" disabled>
                            <span class="field-hint">Stock changes through orders and Stock-In, not here.</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="cover_image">Cover image</label>
                    <?php if ($isEdit): ?>
                        <?php $currentCover = coverUrl($editBook); ?>
                        <?php if ($currentCover !== ''): ?>
                            <img class="cover-current" src="<?php echo h($currentCover); ?>" alt="Current cover">
                        <?php endif; ?>
                    <?php endif; ?>
                    <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/webp">
                    <span class="field-hint">JPG, PNG or WEBP, 2 MB max. Best size: 2:3, about 600 × 900 px.<?php echo $isEdit ? ' Leave empty to keep the current cover.' : ''; ?></span>
                </div>

                <label class="check-row">
                    <input type="checkbox" name="is_active" value="1" <?php echo $f['is_active'] ? 'checked' : ''; ?>>
                    <span>Show in shop</span>
                </label>

                <button type="submit" class="btn btn-primary btn-block"><?php echo $isEdit ? 'Save' : 'Add book'; ?></button>
                <?php if ($isEdit): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/books.php" class="btn btn-light btn-block">Cancel</a>
                <?php endif; ?>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
