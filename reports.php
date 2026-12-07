<?php
/**
 * Topic Module 5: Reports & Analytics + File Handling Audit Log + CSV Export
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Reports & Analytics';

$filterType = $_GET['type'] ?? '';
$fromDate   = $_GET['from'] ?? '';
$toDate     = $_GET['to'] ?? '';

$summary = [
    'total_items' => 0,
    'total_units' => 0,
    'total_value' => 0.0,
    'low_stock'   => 0,
    'total_in'    => 0,
    'total_out'   => 0,
];
$categorySummary = [];
$lowStockList = [];
$transactions = [];

if (!$db_error) {
    $res = $conn->query("
        SELECT COUNT(*) AS total_items,
               COALESCE(SUM(quantity), 0) AS total_units,
               COALESCE(SUM(quantity * unit_price), 0) AS total_value,
               COALESCE(SUM(CASE WHEN quantity <= reorder_level THEN 1 ELSE 0 END), 0) AS low_stock
        FROM items
    ");
    if ($res && $row = $res->fetch_assoc()) {
        $summary['total_items'] = (int)$row['total_items'];
        $summary['total_units'] = (int)$row['total_units'];
        $summary['total_value'] = (float)$row['total_value'];
        $summary['low_stock']   = (int)$row['low_stock'];
    }

    $txSum = $conn->query("
        SELECT
            COALESCE(SUM(CASE WHEN transaction_type = 'IN' THEN quantity ELSE 0 END), 0) AS total_in,
            COALESCE(SUM(CASE WHEN transaction_type = 'OUT' THEN quantity ELSE 0 END), 0) AS total_out
        FROM stock_transactions
    ");
    if ($txSum && $row = $txSum->fetch_assoc()) {
        $summary['total_in']  = (int)$row['total_in'];
        $summary['total_out'] = (int)$row['total_out'];
    }

    $catRes = $conn->query("
        SELECT category,
               COUNT(*) AS sku_count,
               COALESCE(SUM(quantity), 0) AS unit_sum,
               COALESCE(SUM(quantity * unit_price), 0) AS val_sum
        FROM items
        GROUP BY category
        ORDER BY val_sum DESC
    ");
    if ($catRes) {
        while ($row = $catRes->fetch_assoc()) {
            $categorySummary[] = $row;
        }
    }

    $lowRes = $conn->query("
        SELECT i.*, s.name AS supplier_name, s.phone AS supplier_phone
        FROM items i
        LEFT JOIN suppliers s ON i.supplier_id = s.id
        WHERE i.quantity <= i.reorder_level
        ORDER BY i.quantity ASC
    ");
    if ($lowRes) {
        while ($row = $lowRes->fetch_assoc()) {
            $lowStockList[] = $row;
        }
    }

    // Filtered Stock Movement Ledger
    $whereClauses = [];
    $params = [];
    $types = '';

    if ($filterType === 'IN' || $filterType === 'OUT') {
        $whereClauses[] = 't.transaction_type = ?';
        $params[] = $filterType;
        $types .= 's';
    }
    if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
        $whereClauses[] = 'DATE(t.created_at) >= ?';
        $params[] = $fromDate;
        $types .= 's';
    }
    if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
        $whereClauses[] = 'DATE(t.created_at) <= ?';
        $params[] = $toDate;
        $types .= 's';
    }

    $sql = "
        SELECT t.*, i.sku, i.name AS item_name, s.name AS supplier_name, u.username
        FROM stock_transactions t
        INNER JOIN items i ON t.item_id = i.id
        LEFT JOIN suppliers s ON t.supplier_id = s.id
        LEFT JOIN users u ON t.user_id = u.id
    ";
    if (!empty($whereClauses)) {
        $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
    }
    $sql .= ' ORDER BY t.created_at DESC, t.id DESC LIMIT 100';

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $txResult = $stmt->get_result();
        while ($row = $txResult->fetch_assoc()) {
            $transactions[] = $row;
        }
        $stmt->close();
    }
}

$activityLogs = read_activity_logs(25);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Inventory Reports</h1>
        <p>Real-time valuation, low-stock alerts, stock ledger, CSV exports, and file audit log.</p>
    </div>
    <div class="table-actions no-print">
        <a href="export_report.php?type=inventory" class="btn btn-primary btn-sm">Export Inventory CSV</a>
        <a href="export_report.php?type=transactions" class="btn btn-success btn-sm">Export Ledger CSV</a>
        <button type="button" onclick="window.print()" class="btn btn-ghost btn-sm">Print Report</button>
    </div>
</div>

<section class="grid-4" style="margin-bottom: 1.5rem;">
    <div class="stat-card">
        <div class="stat-label">Total Valuation</div>
        <div class="stat-value">&#8377;<?php echo number_format($summary['total_value'], 2); ?></div>
        <div class="stat-sub"><?php echo $summary['total_items']; ?> SKUs / <?php echo $summary['total_units']; ?> units</div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-label">Cumulative Stock In</div>
        <div class="stat-value">+<?php echo number_format($summary['total_in']); ?></div>
        <div class="stat-sub">Total units received</div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-label">Cumulative Stock Out</div>
        <div class="stat-value">-<?php echo number_format($summary['total_out']); ?></div>
        <div class="stat-sub">Total units dispatched</div>
    </div>
    <div class="stat-card stat-danger">
        <div class="stat-label">Reorder Alerts</div>
        <div class="stat-value"><?php echo number_format($summary['low_stock']); ?></div>
        <div class="stat-sub">Items at or below minimum</div>
    </div>
</section>

<div class="grid-2">
    <!-- Category Breakdown -->
    <div class="card">
        <h2 class="card-title">Category-Wise Valuation</h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>SKUs</th>
                        <th>Total Units</th>
                        <th class="text-right">Valuation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categorySummary)): ?>
                        <tr><td colspan="4" class="text-muted">No items available.</td></tr>
                    <?php else: ?>
                        <?php foreach ($categorySummary as $cat): ?>
                            <tr>
                                <td><strong><?php echo e($cat['category']); ?></strong></td>
                                <td><?php echo (int)$cat['sku_count']; ?></td>
                                <td><?php echo (int)$cat['unit_sum']; ?></td>
                                <td class="text-right">&#8377;<?php echo number_format((float)$cat['val_sum'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Low Stock / Reorder Report -->
    <div class="card">
        <h2 class="card-title">
            <span>Low Stock &amp; Reorder Report</span>
            <a href="add_stock.php" class="btn btn-sm btn-success no-print">Restock Items</a>
        </h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Current / Min</th>
                        <th>Supplier Contact</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lowStockList)): ?>
                        <tr><td colspan="4" class="text-muted">No low-stock items right now.</td></tr>
                    <?php else: ?>
                        <?php foreach ($lowStockList as $low): ?>
                            <tr>
                                <td>
                                    <strong><?php echo e($low['name']); ?></strong>
                                    <br><small class="text-muted"><code><?php echo e($low['sku']); ?></code></small>
                                </td>
                                <td><?php echo (int)$low['quantity']; ?> / <?php echo (int)$low['reorder_level']; ?></td>
                                <td>
                                    <?php echo e($low['supplier_name'] ?? 'Unassigned'); ?>
                                    <?php if (!empty($low['supplier_phone'])): ?>
                                        <br><small class="text-muted"><?php echo e($low['supplier_phone']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int)$low['quantity'] === 0): ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Reorder</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Stock Movement Ledger -->
<div class="card">
    <div class="card-title">
        <span>Stock Movement Ledger</span>
        <span class="text-muted" style="font-size:0.85rem;font-weight:500;">Showing up to 100 latest transactions</span>
    </div>

    <form method="GET" action="reports.php" class="table-toolbar no-print">
        <div class="search-box">
            <select name="type">
                <option value="">All Types (IN &amp; OUT)</option>
                <option value="IN" <?php echo $filterType === 'IN' ? 'selected' : ''; ?>>Stock In Only</option>
                <option value="OUT" <?php echo $filterType === 'OUT' ? 'selected' : ''; ?>>Stock Out Only</option>
            </select>
            <input type="date" name="from" value="<?php echo e($fromDate); ?>" title="From Date">
            <input type="date" name="to" value="<?php echo e($toDate); ?>" title="To Date">
            <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
            <a href="reports.php" class="btn btn-ghost btn-sm">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Timestamp</th>
                    <th>Type</th>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Supplier / Note</th>
                    <th>User</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="8" class="text-muted">No transactions match the selected filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td>#<?php echo (int)$tx['id']; ?></td>
                            <td><?php echo e(date('d M Y, H:i', strtotime($tx['created_at']))); ?></td>
                            <td>
                                <?php if ($tx['transaction_type'] === 'IN'): ?>
                                    <span class="badge badge-success">IN</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">OUT</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo e($tx['item_name']); ?></strong>
                                <small class="text-muted">(<code><?php echo e($tx['sku']); ?></code>)</small>
                            </td>
                            <td><?php echo (int)$tx['quantity']; ?></td>
                            <td>&#8377;<?php echo number_format((float)$tx['unit_price'], 2); ?></td>
                            <td>
                                <?php if (!empty($tx['supplier_name'])): ?>
                                    <strong><?php echo e($tx['supplier_name']); ?>:</strong>
                                <?php endif; ?>
                                <?php echo e($tx['reference_note'] ?: '—'); ?>
                            </td>
                            <td><?php echo e($tx['username'] ?? 'system'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- File Handling Feature: Live Activity Log Viewer -->
<div class="card">
    <div class="card-title">
        <span>System Audit Log (PHP File Handling: <code>storage/activity_log.txt</code>)</span>
    </div>
    <div class="log-viewer">
        <?php if (empty($activityLogs)): ?>
            <div class="text-muted">No activity logged yet. Perform login, item CRUD, or stock operations to generate log entries.</div>
        <?php else: ?>
            <?php foreach ($activityLogs as $line): ?>
                <div><?php echo e($line); ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

