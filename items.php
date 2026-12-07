<?php
/**
 * Topic Module 1: Inventory Items (Full CRUD - Create, Read, Update, Delete)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Items Management';
$errors = [];

// Handle Create / Update / Delete POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db_error) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id           = (int)($_POST['id'] ?? 0);
        $sku          = strtoupper(trim($_POST['sku'] ?? ''));
        $name         = trim($_POST['name'] ?? '');
        $category     = trim($_POST['category'] ?? '');
        $supplierId   = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
        $quantity     = (int)($_POST['quantity'] ?? 0);
        $reorderLevel = (int)($_POST['reorder_level'] ?? 10);
        $unitPrice    = (float)($_POST['unit_price'] ?? 0);

        if ($sku === '') $errors[] = 'SKU is required.';
        if ($name === '') $errors[] = 'Item name is required.';
        if ($category === '') $errors[] = 'Category is required.';
        if ($quantity < 0) $errors[] = 'Quantity cannot be negative.';
        if ($reorderLevel < 0) $errors[] = 'Reorder level cannot be negative.';
        if ($unitPrice < 0) $errors[] = 'Unit price cannot be negative.';

        if (empty($errors)) {
            if ($action === 'create') {
                $stmt = $conn->prepare("INSERT INTO items (sku, name, category, supplier_id, quantity, reorder_level, unit_price) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('sssiiid', $sku, $name, $category, $supplierId, $quantity, $reorderLevel, $unitPrice);
                if ($stmt->execute()) {
                    $stmt->close();
                    log_activity('ITEM_CREATE', "Added item {$sku} - {$name} (Qty: {$quantity})");
                    set_flash('success', "Item '{$name}' added successfully.");
                    header('Location: items.php');
                    exit;
                } else {
                    $errors[] = $conn->errno === 1062
                        ? "An item with SKU '{$sku}' already exists."
                        : 'Failed to create item: ' . $conn->error;
                    $stmt->close();
                }
            } else {
                $stmt = $conn->prepare("UPDATE items SET sku = ?, name = ?, category = ?, supplier_id = ?, quantity = ?, reorder_level = ?, unit_price = ? WHERE id = ?");
                $stmt->bind_param('sssiiidi', $sku, $name, $category, $supplierId, $quantity, $reorderLevel, $unitPrice, $id);
                if ($stmt->execute()) {
                    $stmt->close();
                    log_activity('ITEM_UPDATE', "Updated item #{$id} ({$sku} - {$name})");
                    set_flash('success', "Item '{$name}' updated successfully.");
                    header('Location: items.php');
                    exit;
                } else {
                    $errors[] = $conn->errno === 1062
                        ? "Another item already uses SKU '{$sku}'."
                        : 'Failed to update item: ' . $conn->error;
                    $stmt->close();
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM items WHERE id = ?");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $stmt->close();
                log_activity('ITEM_DELETE', "Deleted item #{$id}");
                set_flash('success', 'Item deleted successfully.');
            } else {
                $errors[] = 'Failed to delete item: ' . $conn->error;
                $stmt->close();
            }
        }
        header('Location: items.php');
        exit;
    }
}

// Fetch item to edit if ?edit=ID
$editItem = null;
if (isset($_GET['edit']) && !$db_error) {
    $editId = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM items WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Fetch suppliers for dropdown
$suppliers = [];
$items = [];
$categories = [];

if (!$db_error) {
    $supRes = $conn->query("SELECT id, name FROM suppliers ORDER BY name ASC");
    if ($supRes) {
        while ($row = $supRes->fetch_assoc()) {
            $suppliers[] = $row;
        }
    }

    $itemRes = $conn->query("
        SELECT i.*, s.name AS supplier_name
        FROM items i
        LEFT JOIN suppliers s ON i.supplier_id = s.id
        ORDER BY i.updated_at DESC, i.id DESC
    ");
    if ($itemRes) {
        while ($row = $itemRes->fetch_assoc()) {
            $items[] = $row;
            if (!in_array($row['category'], $categories, true)) {
                $categories[] = $row['category'];
            }
        }
    }
    sort($categories);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Inventory Items</h1>
        <p>Create, inspect, update, and delete inventory catalog items.</p>
    </div>
    <div class="table-actions">
        <a href="add_stock.php" class="btn btn-success btn-sm">+ Add Stock</a>
        <a href="stock_out.php" class="btn btn-warning btn-sm">Stock Out</a>
        <a href="export_report.php?type=inventory" class="btn btn-ghost btn-sm">Export CSV</a>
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
    <!-- Create / Update Form -->
    <div class="card">
        <h2 class="card-title">
            <span><?php echo $editItem ? 'Edit Item' : 'Add New Item'; ?></span>
            <?php if ($editItem): ?>
                <a href="items.php" class="btn btn-sm btn-ghost">Cancel Edit</a>
            <?php endif; ?>
        </h2>

        <form method="POST" action="items.php" data-validate="item" novalidate>
            <input type="hidden" name="action" value="<?php echo $editItem ? 'update' : 'create'; ?>">
            <?php if ($editItem): ?>
                <input type="hidden" name="id" value="<?php echo (int)$editItem['id']; ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="sku">SKU Code <span class="req">*</span></label>
                    <input type="text" id="sku" name="sku" value="<?php echo e($editItem['sku'] ?? ''); ?>" placeholder="e.g. ELEC-105" data-required="true">
                </div>
                <div class="form-group">
                    <label for="category">Category <span class="req">*</span></label>
                    <input type="text" id="category" name="category" list="categorySuggestions" value="<?php echo e($editItem['category'] ?? ''); ?>" placeholder="e.g. Electronics" data-required="true">
                    <datalist id="categorySuggestions">
                        <option value="Electronics">
                        <option value="Stationery">
                        <option value="Packaging">
                        <option value="Networking">
                        <option value="Hardware">
                    </datalist>
                </div>
            </div>

            <div class="form-group">
                <label for="name">Item Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?php echo e($editItem['name'] ?? ''); ?>" placeholder="e.g. USB-C Hub 6-in-1" data-required="true">
            </div>

            <div class="form-group">
                <label for="supplier_id">Primary Supplier</label>
                <select id="supplier_id" name="supplier_id">
                    <option value="">-- Select Supplier (Optional) --</option>
                    <?php foreach ($suppliers as $sup): ?>
                        <option value="<?php echo (int)$sup['id']; ?>" <?php echo ($editItem && (int)$editItem['supplier_id'] === (int)$sup['id']) ? 'selected' : ''; ?>>
                            <?php echo e($sup['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="quantity">Quantity <span class="req">*</span></label>
                    <input type="number" id="quantity" name="quantity" min="0" data-min="0" value="<?php echo e($editItem['quantity'] ?? '0'); ?>" data-required="true">
                </div>
                <div class="form-group">
                    <label for="reorder_level">Reorder Level <span class="req">*</span></label>
                    <input type="number" id="reorder_level" name="reorder_level" min="0" data-min="0" value="<?php echo e($editItem['reorder_level'] ?? '10'); ?>" data-required="true">
                </div>
            </div>

            <div class="form-group">
                <label for="unit_price">Unit Price (&#8377;) <span class="req">*</span></label>
                <input type="number" id="unit_price" name="unit_price" step="0.01" min="0" data-min="0" value="<?php echo e($editItem['unit_price'] ?? '0.00'); ?>" data-required="true">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">
                <?php echo $editItem ? 'Update Item' : 'Save Item'; ?>
            </button>
        </form>
    </div>

    <!-- Read / Search / Delete Table -->
    <div class="card">
        <div class="card-title">
            <span>Catalog List</span>
            <span id="visibleRowCount" class="text-muted" style="font-size:0.85rem;font-weight:500;">
                <?php echo count($items); ?> record(s) shown
            </span>
        </div>

        <div class="table-toolbar">
            <div class="search-box">
                <input type="text" id="liveTableSearch" placeholder="Search by SKU, name, supplier...">
                <select id="liveCategoryFilter">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo e($cat); ?>"><?php echo e($cat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table data-filterable="true">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr><td colspan="8" class="text-muted">No inventory items found. Add your first item using the form.</td></tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $qty = (int)$item['quantity'];
                            $reorder = (int)$item['reorder_level'];
                            if ($qty === 0) {
                                $badgeClass = 'badge-danger';
                                $statusText = 'Out of Stock';
                            } elseif ($qty <= $reorder) {
                                $badgeClass = 'badge-warning';
                                $statusText = 'Low Stock';
                            } else {
                                $badgeClass = 'badge-success';
                                $statusText = 'In Stock';
                            }
                            ?>
                            <tr data-row="1" data-category="<?php echo e($item['category']); ?>">
                                <td><code><?php echo e($item['sku']); ?></code></td>
                                <td><strong><?php echo e($item['name']); ?></strong></td>
                                <td><?php echo e($item['category']); ?></td>
                                <td><?php echo e($item['supplier_name'] ?? '—'); ?></td>
                                <td><?php echo $qty; ?> <small class="text-muted">(min <?php echo $reorder; ?>)</small></td>
                                <td>&#8377;<?php echo number_format((float)$item['unit_price'], 2); ?></td>
                                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $statusText; ?></span></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="items.php?edit=<?php echo (int)$item['id']; ?>" class="btn btn-sm btn-ghost">Edit</a>
                                        <form method="POST" action="items.php" data-confirm="Delete item '<?php echo e($item['name']); ?>'? Its transaction history will also be removed.">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

