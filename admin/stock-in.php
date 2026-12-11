<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$preselect = (int) ($_GET['book_id'] ?? 0);   // e.g. stock-in.php?book_id=5

$books = [];
$recent = [];

try {
    $books = $pdo->query('SELECT book_id, title, quantity, minimum_stock FROM books ORDER BY title')
                 ->fetchAll(PDO::FETCH_ASSOC);

    $recent = $pdo->query(
        "SELECT book_title, performed_by, quantity, unit_price, remarks, transaction_date
         FROM v_transaction_history
         WHERE transaction_type = 'stock_in'
         ORDER BY transaction_date DESC, transaction_id DESC
         LIMIT 10"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

// Form values come back from stock-action.php when something was wrong
$old = $_SESSION['stock_old'] ?? null;
unset($_SESSION['stock_old']);

$f = [
    'book_id'    => $old['book_id']    ?? ($preselect > 0 ? (string) $preselect : ''),
    'quantity'   => $old['quantity']   ?? '',
    'unit_price' => $old['unit_price'] ?? '',
    'remarks'    => $old['remarks']    ?? '',
];

function stockDate($value)
{
    try {
        return (new DateTime($value))->setTimezone(new DateTimeZone('Asia/Manila'))->format('M j, Y g:i A');
    } catch (Exception $e) {
        return (string) $value;
    }
}

$pageTitle = 'Stock-In';
$activeAdmin = 'stock-in';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="split">
    <div class="split-main">
        <div class="panel">
            <h2 class="panel-title">Recent stock-ins</h2>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Book</th>
                            <th class="num">Qty</th>
                            <th class="num">Unit price</th>
                            <th>By</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$recent): ?>
                        <tr><td colspan="6" class="empty">No stock-ins yet. Use the form to add the first one.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?php echo h(stockDate($r['transaction_date'])); ?></td>
                            <td class="cell-strong"><?php echo h($r['book_title']); ?></td>
                            <td class="num qty-plus">+<?php echo (int) $r['quantity']; ?></td>
                            <td class="num">₱<?php echo number_format((float) $r['unit_price'], 2); ?></td>
                            <td><?php echo h($r['performed_by']); ?></td>
                            <td><span class="cell-sub"><?php echo h($r['remarks']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="field-hint">
                <a href="<?php echo BASE_URL; ?>/admin/transaction-history.php">See the full transaction history</a>
            </p>
        </div>
    </div>

    <div class="split-side">
        <div class="panel panel-accent">
            <h2 class="panel-title">Stock in</h2>

            <?php if (!$books): ?>
                <p class="field-hint">There are no books yet. Add a book first (Books in the sidebar).</p>
            <?php else: ?>
            <form method="post" action="<?php echo BASE_URL; ?>/admin/stock-action.php" class="form-stack">
                <div class="field">
                    <label for="book_id">Book</label>
                    <select id="book_id" name="book_id" required>
                        <option value="">Choose a book</option>
                        <?php foreach ($books as $b): ?>
                            <option value="<?php echo (int) $b['book_id']; ?>" <?php echo (string) $f['book_id'] === (string) $b['book_id'] ? 'selected' : ''; ?>>
                                <?php echo h($b['title']); ?> (stock: <?php echo (int) $b['quantity']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="quantity">Quantity</label>
                        <input type="number" id="quantity" name="quantity" value="<?php echo h($f['quantity']); ?>" min="1" step="1" required>
                    </div>
                    <div class="field">
                        <label for="unit_price">Unit price (₱)</label>
                        <input type="number" id="unit_price" name="unit_price" value="<?php echo h($f['unit_price']); ?>" min="0" step="0.01" required>
                    </div>
                </div>
                <span class="field-hint">Unit price is what the shop paid for each copy.</span>

                <div class="field">
                    <label for="remarks">Remarks</label>
                    <input type="text" id="remarks" name="remarks" value="<?php echo h($f['remarks']); ?>" maxlength="255" placeholder="Optional, e.g. supplier delivery">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Add stock</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
