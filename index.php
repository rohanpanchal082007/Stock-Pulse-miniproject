<?php
/**
 * Mandatory Page 1: Home Page & Live Inventory Overview
 */
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Home';
$user = current_user();

$stats = [
    'total_items' => 0,
    'total_units' => 0,
    'total_value' => 0.0,
    'low_stock'   => 0,
    'suppliers'   => 0,
];
$recentTransactions = [];
$lowStockItems = [];

if (!$db_error) {
    $res = $conn->query("
        SELECT
            COUNT(*) AS total_items,
            COALESCE(SUM(quantity), 0) AS total_units,
            COALESCE(SUM(quantity * unit_price), 0) AS total_value,
            COALESCE(SUM(CASE WHEN quantity <= reorder_level THEN 1 ELSE 0 END), 0) AS low_stock
        FROM items
    ");
    if ($res && $row = $res->fetch_assoc()) {
        $stats['total_items'] = (int)$row['total_items'];
        $stats['total_units'] = (int)$row['total_units'];
        $stats['total_value'] = (float)$row['total_value'];
        $stats['low_stock']   = (int)$row['low_stock'];
    }

    $supRes = $conn->query("SELECT COUNT(*) AS cnt FROM suppliers");
    if ($supRes && $supRow = $supRes->fetch_assoc()) {
        $stats['suppliers'] = (int)$supRow['cnt'];
    }

    $txRes = $conn->query("
        SELECT t.id, t.transaction_type, t.quantity, t.reference_note, t.created_at,
               i.name AS item_name, i.sku
        FROM stock_transactions t
        INNER JOIN items i ON t.item_id = i.id
        ORDER BY t.created_at DESC, t.id DESC
        LIMIT 6
    ");
    if ($txRes) {
        while ($tx = $txRes->fetch_assoc()) {
            $recentTransactions[] = $tx;
        }
    }

    $lowRes = $conn->query("
        SELECT i.id, i.sku, i.name, i.quantity, i.reorder_level, s.name AS supplier_name
        FROM items i
        LEFT JOIN suppliers s ON i.supplier_id = s.id
        WHERE i.quantity <= i.reorder_level
        ORDER BY i.quantity ASC
        LIMIT 5
    ");
    if ($lowRes) {
        while ($item = $lowRes->fetch_assoc()) {
            $lowStockItems[] = $item;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Smart Inventory Management System</h1>
    <p>
        Track warehouse items, record incoming stock and outgoing dispatches, manage supplier directories,
        and generate real-time valuation and reorder reports &mdash; built with HTML5, CSS3, JavaScript, PHP, and MySQL.
    </p>
    <div class="hero-actions">
        <?php if ($user): ?>
            <a href="items.php" class="btn btn-light">Manage Items</a>
            <a href="add_stock.php" class="btn btn-success">+ Add Stock</a>
            <a href="stock_out.php" class="btn btn-warning">Stock Out</a>
            <a href="reports.php" class="btn btn-ghost">View Reports</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-light">Login to Manage Inventory</a>
            <a href="register.php" class="btn btn-success">Create Account</a>
            <a href="about.php" class="btn btn-ghost">About &amp; Contact Us</a>
        <?php endif; ?>
    </div>
</section>

<section class="grid-4" style="margin-bottom: 1.5rem;">
    <div class="stat-card">
        <div class="stat-label">Total Catalog Items</div>
        <div class="stat-value"><?php echo number_format($stats['total_items']); ?></div>
        <div class="stat-sub">Active SKUs tracked</div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-label">Total Stock Units</div>
        <div class="stat-value"><?php echo number_format($stats['total_units']); ?></div>
        <div class="stat-sub">Available across warehouse</div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-label">Inventory Valuation</div>
        <div class="stat-value">&#8377;<?php echo number_format($stats['total_value'], 2); ?></div>
        <div class="stat-sub">Based on current unit prices</div>
    </div>
    <div class="stat-card stat-danger">
        <div class="stat-label">Low / Out of Stock</div>
        <div class="stat-value"><?php echo number_format($stats['low_stock']); ?></div>
        <div class="stat-sub"><?php echo number_format($stats['suppliers']); ?> registered suppliers</div>
    </div>
</section>

<section class="grid-3" style="margin-bottom: 1.5rem;">
    <div class="card">
        <h2 class="card-title">Items &amp; Catalog</h2>
        <p class="text-muted">Create, search, update, and delete inventory SKUs with category grouping, pricing, and reorder thresholds.</p>
        <div style="margin-top: 1rem;">
            <a href="<?php echo $user ? 'items.php' : 'login.php'; ?>" class="btn btn-sm btn-primary">Open Items</a>
        </div>
    </div>
    <div class="card">
        <h2 class="card-title">Stock In &amp; Stock Out</h2>
        <p class="text-muted">Record supplier deliveries and outgoing dispatches with live stock projection and over-issue protection.</p>
        <div style="margin-top: 1rem; display:flex; gap:0.5rem;">
            <a href="<?php echo $user ? 'add_stock.php' : 'login.php'; ?>" class="btn btn-sm btn-success">Add Stock</a>
            <a href="<?php echo $user ? 'stock_out.php' : 'login.php'; ?>" class="btn btn-sm btn-warning">Stock Out</a>
        </div>
    </div>
    <div class="card">
        <h2 class="card-title">Suppliers &amp; Reports</h2>
        <p class="text-muted">Maintain vendor contacts, inspect low-stock alerts, review audit logs, and export CSV reports.</p>
        <div style="margin-top: 1rem; display:flex; gap:0.5rem;">
            <a href="<?php echo $user ? 'suppliers.php' : 'login.php'; ?>" class="btn btn-sm btn-ghost">Suppliers</a>
            <a href="<?php echo $user ? 'reports.php' : 'login.php'; ?>" class="btn btn-sm btn-primary">Reports</a>
        </div>
    </div>
</section>

<section class="grid-2">
    <div class="card">
        <div class="card-title">
            <span>Low Stock Alerts</span>
            <?php if ($user): ?>
                <a href="add_stock.php" class="btn btn-sm btn-ghost">Restock</a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Item</th>
                        <th>Qty / Min</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lowStockItems)): ?>
                        <tr><td colspan="4" class="text-muted">All items are sufficiently stocked.</td></tr>
                    <?php else: ?>
                        <?php foreach ($lowStockItems as $item): ?>
                            <tr>
                                <td><code><?php echo e($item['sku']); ?></code></td>
                                <td><?php echo e($item['name']); ?></td>
                                <td><?php echo (int)$item['quantity']; ?> / <?php echo (int)$item['reorder_level']; ?></td>
                                <td>
                                    <?php if ((int)$item['quantity'] === 0): ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Low Stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">
            <span>Recent Stock Movements</span>
            <?php if ($user): ?>
                <a href="reports.php" class="btn btn-sm btn-ghost">Full Ledger</a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentTransactions)): ?>
                        <tr><td colspan="4" class="text-muted">No stock transactions recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentTransactions as $tx): ?>
                            <tr>
                                <td>
                                    <?php if ($tx['transaction_type'] === 'IN'): ?>
                                        <span class="badge badge-success">STOCK IN</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">STOCK OUT</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo e($tx['item_name']); ?></td>
                                <td><?php echo (int)$tx['quantity']; ?></td>
                                <td><?php echo e(date('d M, H:i', strtotime($tx['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

