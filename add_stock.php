<?php
/**
 * Topic Module 3: Add Stock (Stock In Processing + History)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Add Stock';
$errors = [];
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db_error) {
    $action = $_POST['action'] ?? 'stock_in';

    if ($action === 'stock_in') {
        $itemId     = (int)($_POST['item_id'] ?? 0);
        $supplierId = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
        $quantity   = (int)($_POST['quantity'] ?? 0);
        $unitPrice  = (float)($_POST['unit_price'] ?? 0);
        $note       = trim($_POST['reference_note'] ?? '');

        if ($itemId <= 0) $errors[] = 'Please select an item.';
        if ($quantity <= 0) $errors[] = 'Quantity to add must be greater than 0.';
        if ($unitPrice < 0) $errors[] = 'Unit price cannot be negative.';

        if (empty($errors)) {
            $conn->begin_transaction();
            try {
                $upd = $conn->prepare("UPDATE items SET quantity = quantity + ?, unit_price = ? WHERE id = ?");
                $upd->bind_param('idi', $quantity, $unitPrice, $itemId);
                if (!$upd->execute() || $upd->affected_rows === 0) {
                    throw new Exception('Selected item not found.');
                }
                $upd->close();

                $txType = 'IN';
                $ins = $conn->prepare("INSERT INTO stock_transactions (item_id, user_id, supplier_id, transaction_type, quantity, unit_price, reference_note) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ins->bind_param('iiisids', $itemId, $user['id'], $supplierId, $txType, $quantity, $unitPrice, $note);
                if (!$ins->execute()) {
                    throw new Exception('Failed to record transaction.');
                }
                $ins->close();

                $conn->commit();
                log_activity('STOCK_IN', "Added {$quantity} units to item #{$itemId} ({$note})");
                set_flash('success', "Successfully added {$quantity} unit(s) to stock.");
                header('Location: add_stock.php');
                exit;
            } catch (Exception $ex) {
                $conn->rollback();
                $errors[] = $ex->getMessage();
            }
        }
    }
}

$items = [];
$suppliers = [];
$history = [];

if (!$db_error) {
    $itemRes = $conn->query("SELECT id, sku, name, quantity, unit_price, supplier_id FROM items ORDER BY name ASC");
    if ($itemRes) {
        while ($row = $itemRes->fetch_assoc()) {
            $items[] = $row;
        }
    }

    $supRes = $conn->query("SELECT id, name FROM suppliers ORDER BY name ASC");
    if ($supRes) {
        while ($row = $supRes->fetch_assoc()) {
            $suppliers[] = $row;
        }
    }

    $histRes = $conn->query("
        SELECT t.*, i.sku, i.name AS item_name, s.name AS supplier_name, u.username
        FROM stock_transactions t
        INNER JOIN items i ON t.item_id = i.id
        LEFT JOIN suppliers s ON t.supplier_id = s.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.transaction_type = 'IN'
        ORDER BY t.created_at DESC, t.id DESC
        LIMIT 25
    ");
    if ($histRes) {
        while ($row = $histRes->fetch_assoc()) {
            $history[] = $row;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Add Stock (Stock In)</h1>
        <p>Receive incoming inventory deliveries from suppliers and update stock balances.</p>
    </div>
    <div class="table-actions">
        <a href="items.php" class="btn btn-ghost btn-sm">View Items</a>
        <a href="stock_out.php" class="btn btn-warning btn-sm">Go to Stock Out</a>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <div>
            <?php foreach ($errors as $err): ?>
                <div><?php echo e($err); ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="split-layout">
    <div class="card">
        <h2 class="card-title">Record Stock In</h2>

        <form method="POST" action="add_stock.php" data-validate="stock-in" novalidate>
            <input type="hidden" name="action" value="stock_in">

            <div class="form-group">
                <label for="stockItemSelect">Select Item <span class="req">*</span></label>
                <select id="stockItemSelect" name="item_id" data-required="true">
                    <option value="">-- Choose an Item --</option>
                    <?php foreach ($items as $item): ?>
                        <option value="<?php echo (int)$item['id']; ?>"
                                data-qty="<?php echo (int)$item['quantity']; ?>"
                                data-price="<?php echo e($item['unit_price']); ?>">
                            <?php echo e($item['sku'] . ' - ' . $item['name'] . ' (Current: ' . $item['quantity'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="stockPreview" class="stock-preview-box" data-mode="in">
                <span class="text-muted">Select an item to preview current stock level.</span>
            </div>

            <div class="form-group">
                <label for="supplier_id">Supplier</label>
                <select id="supplier_id" name="supplier_id">
                    <option value="">-- Optional / Direct Purchase --</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?php echo (int)$sup['id']; ?>"><?php echo e($sup['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="stockQuantityInput">Quantity to Add <span class="req">*</span></label>
                    <input type="number" id="stockQuantityInput" name="quantity" min="1" data-min="1" placeholder="e.g. 25" data-required="true">
                </div>
                <div class="form-group">
                    <label for="stockUnitPrice">Unit Cost (&#8377;) <span class="req">*</span></label>
                    <input type="number" id="stockUnitPrice" name="unit_price" step="0.01" min="0" data-min="0" value="0.00" data-required="true">
                </div>
            </div>

            <div class="form-group">
                <label for="reference_note">Reference / Invoice / PO Note</label>
                <input type="text" id="reference_note" name="reference_note" placeholder="e.g. PO #2045 - Monthly Restock">
            </div>

            <button type="submit" class="btn btn-success" style="width:100%;">+ Confirm Add Stock</button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">
            <span>Recent Stock In History</span>
            <span class="badge badge-success"><?php echo count($history); ?> recent entries</span>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Item</th>
                        <th>Supplier</th>
                        <th>Qty Added</th>
                        <th>Unit Cost</th>
                        <th>Reference</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr><td colspan="7" class="text-muted">No stock-in records found yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($history as $tx): ?>
                            <tr>
                                <td><?php echo e(date('d M Y, H:i', strtotime($tx['created_at']))); ?></td>
                                <td>
                                    <strong><?php echo e($tx['item_name']); ?></strong>
                                    <br><small class="text-muted"><code><?php echo e($tx['sku']); ?></code></small>
                                </td>
                                <td><?php echo e($tx['supplier_name'] ?? 'Direct'); ?></td>
                                <td><span class="badge badge-success">+<?php echo (int)$tx['quantity']; ?></span></td>
                                <td>&#8377;<?php echo number_format((float)$tx['unit_price'], 2); ?></td>
                                <td><?php echo e($tx['reference_note'] ?: '—'); ?></td>
                                <td><?php echo e($tx['username'] ?? 'system'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

