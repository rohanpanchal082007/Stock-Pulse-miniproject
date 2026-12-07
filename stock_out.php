<?php
/**
 * Topic Module 4: Stock Out (Dispatch / Issue Stock with Availability Validation)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Stock Out';
$errors = [];
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db_error) {
    $action = $_POST['action'] ?? 'stock_out';

    if ($action === 'stock_out') {
        $itemId   = (int)($_POST['item_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);
        $note     = trim($_POST['reference_note'] ?? '');

        if ($itemId <= 0) $errors[] = 'Please select an item.';
        if ($quantity <= 0) $errors[] = 'Quantity to issue must be greater than 0.';
        if ($note === '') $errors[] = 'Please enter a dispatch recipient or reason.';

        if (empty($errors)) {
            $conn->begin_transaction();
            try {
                // Lock row and verify stock availability
                $check = $conn->prepare("SELECT name, quantity, unit_price FROM items WHERE id = ? FOR UPDATE");
                $check->bind_param('i', $itemId);
                $check->execute();
                $itemRow = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$itemRow) {
                    throw new Exception('Selected item not found.');
                }

                $available = (int)$itemRow['quantity'];
                if ($quantity > $available) {
                    throw new Exception("Insufficient stock for '{$itemRow['name']}'. Available: {$available}, requested: {$quantity}.");
                }

                $upd = $conn->prepare("UPDATE items SET quantity = quantity - ? WHERE id = ?");
                $upd->bind_param('ii', $quantity, $itemId);
                $upd->execute();
                $upd->close();

                $txType = 'OUT';
                $unitPrice = (float)$itemRow['unit_price'];
                $nullSupplier = null;
                $ins = $conn->prepare("INSERT INTO stock_transactions (item_id, user_id, supplier_id, transaction_type, quantity, unit_price, reference_note) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ins->bind_param('iiisids', $itemId, $user['id'], $nullSupplier, $txType, $quantity, $unitPrice, $note);
                if (!$ins->execute()) {
                    throw new Exception('Failed to log stock-out transaction.');
                }
                $ins->close();

                $conn->commit();
                log_activity('STOCK_OUT', "Issued {$quantity} units of '{$itemRow['name']}' ({$note})");
                set_flash('success', "Dispatched {$quantity} unit(s) of '{$itemRow['name']}'.");
                header('Location: stock_out.php');
                exit;
            } catch (Exception $ex) {
                $conn->rollback();
                $errors[] = $ex->getMessage();
            }
        }
    }
}

$items = [];
$history = [];

if (!$db_error) {
    $itemRes = $conn->query("SELECT id, sku, name, quantity, unit_price FROM items ORDER BY name ASC");
    if ($itemRes) {
        while ($row = $itemRes->fetch_assoc()) {
            $items[] = $row;
        }
    }

    $histRes = $conn->query("
        SELECT t.*, i.sku, i.name AS item_name, u.username
        FROM stock_transactions t
        INNER JOIN items i ON t.item_id = i.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.transaction_type = 'OUT'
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
        <h1>Stock Out (Dispatch / Issue)</h1>
        <p>Deduct issued inventory for departments, orders, or usage with live stock checks.</p>
    </div>
    <div class="table-actions">
        <a href="items.php" class="btn btn-ghost btn-sm">View Items</a>
        <a href="add_stock.php" class="btn btn-success btn-sm">+ Add Stock</a>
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
        <h2 class="card-title">Record Stock Out</h2>

        <form method="POST" action="stock_out.php" data-validate="stock-out" novalidate>
            <input type="hidden" name="action" value="stock_out">

            <div class="form-group">
                <label for="stockItemSelect">Select Item <span class="req">*</span></label>
                <select id="stockItemSelect" name="item_id" data-required="true">
                    <option value="">-- Choose an Item --</option>
                    <?php foreach ($items as $item): ?>
                        <option value="<?php echo (int)$item['id']; ?>"
                                data-qty="<?php echo (int)$item['quantity']; ?>"
                                data-price="<?php echo e($item['unit_price']); ?>">
                            <?php echo e($item['sku'] . ' - ' . $item['name'] . ' (Available: ' . $item['quantity'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="stockPreview" class="stock-preview-box" data-mode="out">
                <span class="text-muted">Select an item to preview available quantity.</span>
            </div>

            <div class="form-group">
                <label for="stockQuantityInput">Quantity to Issue <span class="req">*</span></label>
                <input type="number" id="stockQuantityInput" name="quantity" min="1" data-min="1" placeholder="e.g. 5" data-required="true">
            </div>

            <div class="form-group">
                <label for="reference_note">Issued To / Reason <span class="req">*</span></label>
                <input type="text" id="reference_note" name="reference_note" placeholder="e.g. Issued to CS Lab 1 / Order #312" data-required="true">
            </div>

            <button type="submit" class="btn btn-warning" style="width:100%;">Confirm Stock Out</button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">
            <span>Recent Stock Out History</span>
            <span class="badge badge-warning"><?php echo count($history); ?> recent entries</span>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; Time</th>
                        <th>Item</th>
                        <th>Qty Issued</th>
                        <th>Value</th>
                        <th>Issued To / Reason</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr><td colspan="6" class="text-muted">No stock-out records found yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($history as $tx): ?>
                            <tr>
                                <td><?php echo e(date('d M Y, H:i', strtotime($tx['created_at']))); ?></td>
                                <td>
                                    <strong><?php echo e($tx['item_name']); ?></strong>
                                    <br><small class="text-muted"><code><?php echo e($tx['sku']); ?></code></small>
                                </td>
                                <td><span class="badge badge-warning">-<?php echo (int)$tx['quantity']; ?></span></td>
                                <td>&#8377;<?php echo number_format((int)$tx['quantity'] * (float)$tx['unit_price'], 2); ?></td>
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

