<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$q = trim($_GET['q'] ?? '');
$categoryId = (int) ($_GET['category'] ?? 0);
$status = $_GET['status'] ?? '';
if (!in_array($status, ['in', 'low', 'out'], true)) {
    $status = '';
}

$items = [];
$categories = [];
$counts = ['total' => 0, 'in' => 0, 'low' => 0, 'out' => 0];

try {
    $categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')
                      ->fetchAll(PDO::FETCH_ASSOC);

    // Numbers for the cards at the top (all books, ignoring the filters)
    $row = $pdo->query(
        'SELECT COUNT(*) AS total,
                COUNT(*) FILTER (WHERE quantity <= 0) AS out_count,
                COUNT(*) FILTER (WHERE quantity > 0 AND quantity <= minimum_stock) AS low_count,
                COUNT(*) FILTER (WHERE quantity > minimum_stock) AS in_count
         FROM v_inventory_status'
    )->fetch(PDO::FETCH_ASSOC);
    $counts = [
        'total' => (int) $row['total'],
        'in'    => (int) $row['in_count'],
        'low'   => (int) $row['low_count'],
        'out'   => (int) $row['out_count'],
    ];

    // The table, with the chosen filters. Only fixed SQL text is added; the values are bound.
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(v.title ILIKE ? OR v.isbn ILIKE ? OR v.category_name ILIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    if ($categoryId > 0) {
        $where[] = 'c.category_id = ?';
        $params[] = $categoryId;
    }
    if ($status === 'out') {
        $where[] = 'v.quantity <= 0';
    } elseif ($status === 'low') {
        $where[] = '(v.quantity > 0 AND v.quantity <= v.minimum_stock)';
    } elseif ($status === 'in') {
        $where[] = 'v.quantity > v.minimum_stock';
    }

    $sql = 'SELECT v.book_id, v.category_name, v.title, v.isbn, v.price, v.quantity, v.minimum_stock, v.is_active
            FROM v_inventory_status v
            JOIN books b ON b.book_id = v.book_id
            JOIN categories c ON c.category_id = b.category_id';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    // Out of stock first, then low, then the rest
    $sql .= ' ORDER BY CASE WHEN v.quantity <= 0 THEN 0 WHEN v.quantity <= v.minimum_stock THEN 1 ELSE 2 END, v.title';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

$filtered = ($q !== '' || $categoryId > 0 || $status !== '');

$pageTitle = 'Inventory';
$activeAdmin = 'inventory';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-label">Book titles</span>
        <span class="stat-value"><?php echo $counts['total']; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">In stock</span>
        <span class="stat-value"><?php echo $counts['in']; ?></span>
    </div>
    <div class="stat-card <?php echo $counts['low'] > 0 ? 'is-alert' : ''; ?>">
        <span class="stat-label">Low stock</span>
        <span class="stat-value"><?php echo $counts['low']; ?></span>
    </div>
    <div class="stat-card <?php echo $counts['out'] > 0 ? 'is-alert' : ''; ?>">
        <span class="stat-label">Out of stock</span>
        <span class="stat-value"><?php echo $counts['out']; ?></span>
    </div>
</div>

<div class="panel">
    <form method="get" action="<?php echo BASE_URL; ?>/admin/inventory.php" class="toolbar">
        <input type="text" name="q" value="<?php echo h($q); ?>" placeholder="Search title, ISBN or category">

        <select name="category" aria-label="Filter by category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?php echo (int) $c['category_id']; ?>" <?php echo $categoryId === (int) $c['category_id'] ? 'selected' : ''; ?>>
                    <?php echo h($c['category_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status" aria-label="Filter by stock status">
            <option value="" <?php echo $status === '' ? 'selected' : ''; ?>>All stock levels</option>
            <option value="in" <?php echo $status === 'in' ? 'selected' : ''; ?>>In stock</option>
            <option value="low" <?php echo $status === 'low' ? 'selected' : ''; ?>>Low</option>
            <option value="out" <?php echo $status === 'out' ? 'selected' : ''; ?>>Out</option>
        </select>

        <button type="submit" class="btn btn-light btn-sm">Filter</button>
        <?php if ($filtered): ?>
            <a href="<?php echo BASE_URL; ?>/admin/inventory.php" class="btn btn-light btn-sm">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>ISBN</th>
                    <th>Category</th>
                    <th class="num">Price</th>
                    <th class="num">Stock</th>
                    <th class="num">Minimum</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$items): ?>
                <tr><td colspan="7" class="empty"><?php echo $filtered ? 'No books match these filters.' : 'No books yet.'; ?></td></tr>
            <?php endif; ?>
            <?php foreach ($items as $it): ?>
                <?php
                $qty = (int) $it['quantity'];
                $min = (int) $it['minimum_stock'];
                if ($qty <= 0) {
                    $rowClass = 'row-out';
                    $badgeClass = 'badge-red';
                    $label = 'Out';
                } elseif ($qty <= $min) {
                    $rowClass = 'row-low';
                    $badgeClass = 'badge-yellow';
                    $label = 'Low';
                } else {
                    $rowClass = '';
                    $badgeClass = 'badge-green';
                    $label = 'In stock';
                }
                ?>
                <tr class="<?php echo $rowClass; ?>">
                    <td>
                        <span class="cell-strong"><?php echo h($it['title']); ?></span>
                        <?php if (!$it['is_active']): ?>
                            <span class="badge badge-gray">Hidden</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo h($it['isbn']); ?></td>
                    <td><?php echo h($it['category_name']); ?></td>
                    <td class="num">₱<?php echo number_format((float) $it['price'], 2); ?></td>
                    <td class="num cell-strong"><?php echo $qty; ?></td>
                    <td class="num"><?php echo $min; ?></td>
                    <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $label; ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
