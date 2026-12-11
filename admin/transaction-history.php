<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$types = [
    'stock_in' => ['Stock-in', 'badge-green'],
    'sale'     => ['Sale',     'badge-processing'],
    'return'   => ['Return',   'badge-yellow'],
];

// Date from the URL, or '' when it isn't a real Y-m-d date
function validDate($value)
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : '';
}

$dateFrom = validDate(trim($_GET['date_from'] ?? ''));
$dateTo   = validDate(trim($_GET['date_to'] ?? ''));
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
}
$type = $_GET['type'] ?? '';
if (!isset($types[$type])) {
    $type = '';
}
$bookId = (int) ($_GET['book'] ?? 0);

$limit = 200;
$rows = [];
$books = [];

try {
    $books = $pdo->query('SELECT book_id, title FROM books ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);

    // Only fixed SQL text is added; the values are bound.
    // Dates are compared in Philippine time, the same time the page shows.
    $where = [];
    $params = [];
    if ($dateFrom !== '') {
        $where[] = "(v.transaction_date AT TIME ZONE 'Asia/Manila')::date >= CAST(? AS date)";
        $params[] = $dateFrom;
    }
    if ($dateTo !== '') {
        $where[] = "(v.transaction_date AT TIME ZONE 'Asia/Manila')::date <= CAST(? AS date)";
        $params[] = $dateTo;
    }
    if ($type !== '') {
        $where[] = 'v.transaction_type = ?';
        $params[] = $type;
    }
    if ($bookId > 0) {
        $where[] = 'st.book_id = ?';
        $params[] = $bookId;
    }

    $sql = 'SELECT v.transaction_id, v.book_title, v.performed_by, v.transaction_type,
                   v.quantity, v.unit_price, v.remarks, v.transaction_date
            FROM v_transaction_history v
            JOIN stock_transactions st ON st.transaction_id = v.transaction_id';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY v.transaction_date DESC, v.transaction_id DESC LIMIT ' . $limit;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

$filtered = ($dateFrom !== '' || $dateTo !== '' || $type !== '' || $bookId > 0);

function historyDate($value)
{
    try {
        return (new DateTime($value))->setTimezone(new DateTimeZone('Asia/Manila'))->format('M j, Y g:i A');
    } catch (Exception $e) {
        return (string) $value;
    }
}

$pageTitle = 'Transaction History';
$activeAdmin = 'history';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="panel">
    <form method="get" action="<?php echo BASE_URL; ?>/admin/transaction-history.php" class="toolbar">
        <label class="toolbar-field">
            <span>From</span>
            <input type="date" name="date_from" value="<?php echo h($dateFrom); ?>">
        </label>
        <label class="toolbar-field">
            <span>To</span>
            <input type="date" name="date_to" value="<?php echo h($dateTo); ?>">
        </label>

        <select name="type" aria-label="Filter by type">
            <option value="">All types</option>
            <?php foreach ($types as $key => $t): ?>
                <option value="<?php echo h($key); ?>" <?php echo $type === $key ? 'selected' : ''; ?>><?php echo h($t[0]); ?></option>
            <?php endforeach; ?>
        </select>

        <select name="book" aria-label="Filter by book">
            <option value="0">All books</option>
            <?php foreach ($books as $b): ?>
                <option value="<?php echo (int) $b['book_id']; ?>" <?php echo $bookId === (int) $b['book_id'] ? 'selected' : ''; ?>>
                    <?php echo h($b['title']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-light btn-sm">Filter</button>
        <?php if ($filtered): ?>
            <a href="<?php echo BASE_URL; ?>/admin/transaction-history.php" class="btn btn-light btn-sm">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Book</th>
                    <th>Type</th>
                    <th class="num">Qty</th>
                    <th class="num">Unit price</th>
                    <th>By</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="empty"><?php echo $filtered ? 'No transactions match these filters.' : 'No stock movements yet.'; ?></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <?php
                $t = $types[$r['transaction_type']] ?? [$r['transaction_type'], 'badge-gray'];
                $isOut = ($r['transaction_type'] === 'sale');   // a sale takes books out
                ?>
                <tr>
                    <td><?php echo h(historyDate($r['transaction_date'])); ?></td>
                    <td class="cell-strong"><?php echo h($r['book_title']); ?></td>
                    <td><span class="badge <?php echo h($t[1]); ?>"><?php echo h($t[0]); ?></span></td>
                    <td class="num <?php echo $isOut ? 'qty-minus' : 'qty-plus'; ?>"><?php echo $isOut ? '−' : '+'; ?><?php echo (int) $r['quantity']; ?></td>
                    <td class="num">₱<?php echo number_format((float) $r['unit_price'], 2); ?></td>
                    <td><?php echo h($r['performed_by']); ?></td>
                    <td><span class="cell-sub"><?php echo h($r['remarks']); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (count($rows) >= $limit): ?>
        <p class="field-hint">Showing the newest <?php echo $limit; ?> transactions. Use the filters to narrow it down.</p>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
