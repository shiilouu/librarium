<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/check_admin.php';

$alerts = [];
try {
    // Unread alerts only, newest first
    $alerts = $pdo->query(
        'SELECT a.alert_id, a.quantity_at_alert, a.minimum_stock, a.created_at,
                b.book_id, b.title, b.author, b.quantity AS current_quantity
         FROM low_stock_alerts a
         JOIN books b ON b.book_id = a.book_id
         WHERE a.is_read = FALSE
         ORDER BY a.created_at DESC, a.alert_id DESC'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_msg'] = dbErrorMessage($e);
}

// Same count for the sidebar badge
$unreadAlerts = count($alerts);

$pageTitle = 'Low-Stock Alerts';
$activeAdmin = 'alerts';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Unread alerts (<?php echo $unreadAlerts; ?>)</h2>
    </div>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Book</th>
                    <th class="num">Stock at alert</th>
                    <th class="num">Minimum</th>
                    <th class="num">Stock now</th>
                    <th>Alert date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$alerts): ?>
                <tr><td colspan="6" class="empty">No unread alerts. All good!</td></tr>
            <?php endif; ?>
            <?php foreach ($alerts as $a): ?>
                <tr class="<?php echo (int) $a['current_quantity'] <= 0 ? 'row-out' : 'row-low'; ?>">
                    <td>
                        <span class="cell-strong"><?php echo h($a['title']); ?></span><br>
                        <span class="cell-sub"><?php echo h($a['author']); ?></span>
                    </td>
                    <td class="num"><?php echo (int) $a['quantity_at_alert']; ?></td>
                    <td class="num"><?php echo (int) $a['minimum_stock']; ?></td>
                    <td class="num cell-strong"><?php echo (int) $a['current_quantity']; ?></td>
                    <td><?php echo h(formatManilaDate($a['created_at'])); ?></td>
                    <td class="cell-actions">
                        <a class="btn btn-soft btn-sm" href="<?php echo BASE_URL; ?>/admin/stock-in.php?book_id=<?php echo (int) $a['book_id']; ?>">Stock-In</a>
                        <form method="post" action="<?php echo BASE_URL; ?>/admin/alert-action.php" class="inline-form">
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="alert_id" value="<?php echo (int) $a['alert_id']; ?>">
                            <button type="submit" class="btn btn-light btn-sm">Mark as read</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
