<?php
/**
 * Topic Module 2: Suppliers Management (Full CRUD - Create, Read, Update, Delete)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Suppliers';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db_error) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id            = (int)($_POST['id'] ?? 0);
        $name          = trim($_POST['name'] ?? '');
        $contactPerson = trim($_POST['contact_person'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $address       = trim($_POST['address'] ?? '');

        if ($name === '') $errors[] = 'Supplier name is required.';
        if ($contactPerson === '') $errors[] = 'Contact person is required.';
        if ($phone === '') $errors[] = 'Phone number is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid supplier email is required.';
        if ($address === '') $errors[] = 'Address is required.';

        if (empty($errors)) {
            if ($action === 'create') {
                $stmt = $conn->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('sssss', $name, $contactPerson, $phone, $email, $address);
                if ($stmt->execute()) {
                    $stmt->close();
                    log_activity('SUPPLIER_CREATE', "Added supplier: {$name}");
                    set_flash('success', "Supplier '{$name}' added successfully.");
                    header('Location: suppliers.php');
                    exit;
                } else {
                    $errors[] = 'Failed to add supplier: ' . $conn->error;
                    $stmt->close();
                }
            } else {
                $stmt = $conn->prepare("UPDATE suppliers SET name = ?, contact_person = ?, phone = ?, email = ?, address = ? WHERE id = ?");
                $stmt->bind_param('sssssi', $name, $contactPerson, $phone, $email, $address, $id);
                if ($stmt->execute()) {
                    $stmt->close();
                    log_activity('SUPPLIER_UPDATE', "Updated supplier #{$id}: {$name}");
                    set_flash('success', "Supplier '{$name}' updated successfully.");
                    header('Location: suppliers.php');
                    exit;
                } else {
                    $errors[] = 'Failed to update supplier: ' . $conn->error;
                    $stmt->close();
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM suppliers WHERE id = ?");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $stmt->close();
                log_activity('SUPPLIER_DELETE', "Deleted supplier #{$id}");
                set_flash('success', 'Supplier deleted. Associated items now show unassigned supplier.');
            } else {
                $errors[] = 'Failed to delete supplier: ' . $conn->error;
                $stmt->close();
            }
        }
        header('Location: suppliers.php');
        exit;
    }
}

$editSupplier = null;
if (isset($_GET['edit']) && !$db_error) {
    $editId = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editSupplier = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$suppliers = [];
if (!$db_error) {
    $res = $conn->query("
        SELECT s.*, COUNT(i.id) AS item_count
        FROM suppliers s
        LEFT JOIN items i ON s.id = i.supplier_id
        GROUP BY s.id
        ORDER BY s.name ASC
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $suppliers[] = $row;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Suppliers Directory</h1>
        <p>Manage vendor profiles, contact details, and supplied items count.</p>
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
        <h2 class="card-title">
            <span><?php echo $editSupplier ? 'Edit Supplier' : 'Add Supplier'; ?></span>
            <?php if ($editSupplier): ?>
                <a href="suppliers.php" class="btn btn-sm btn-ghost">Cancel Edit</a>
            <?php endif; ?>
        </h2>

        <form method="POST" action="suppliers.php" data-validate="supplier" novalidate>
            <input type="hidden" name="action" value="<?php echo $editSupplier ? 'update' : 'create'; ?>">
            <?php if ($editSupplier): ?>
                <input type="hidden" name="id" value="<?php echo (int)$editSupplier['id']; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="sup_name">Company / Supplier Name <span class="req">*</span></label>
                <input type="text" id="sup_name" name="name" value="<?php echo e($editSupplier['name'] ?? ''); ?>" placeholder="e.g. Apex Electronics Pvt. Ltd." data-required="true">
            </div>

            <div class="form-group">
                <label for="contact_person">Contact Person <span class="req">*</span></label>
                <input type="text" id="contact_person" name="contact_person" value="<?php echo e($editSupplier['contact_person'] ?? ''); ?>" placeholder="e.g. Rajesh Sharma" data-required="true">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone <span class="req">*</span></label>
                    <input type="text" id="phone" name="phone" value="<?php echo e($editSupplier['phone'] ?? ''); ?>" placeholder="+91-9876543210" data-required="true">
                </div>
                <div class="form-group">
                    <label for="sup_email">Email <span class="req">*</span></label>
                    <input type="email" id="sup_email" name="email" value="<?php echo e($editSupplier['email'] ?? ''); ?>" placeholder="vendor@company.com" data-required="true">
                </div>
            </div>

            <div class="form-group">
                <label for="address">Address <span class="req">*</span></label>
                <textarea id="address" name="address" rows="3" placeholder="Street, City, State" data-required="true"><?php echo e($editSupplier['address'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">
                <?php echo $editSupplier ? 'Update Supplier' : 'Save Supplier'; ?>
            </button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">
            <span>Registered Suppliers</span>
            <span id="visibleRowCount" class="text-muted" style="font-size:0.85rem;font-weight:500;">
                <?php echo count($suppliers); ?> record(s) shown
            </span>
        </div>

        <div class="table-toolbar">
            <div class="search-box">
                <input type="text" id="liveTableSearch" placeholder="Search suppliers, contact, city...">
            </div>
        </div>

        <div class="table-responsive">
            <table data-filterable="true">
                <thead>
                    <tr>
                        <th>Supplier Name</th>
                        <th>Contact Person</th>
                        <th>Phone &amp; Email</th>
                        <th>Address</th>
                        <th>Items</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($suppliers)): ?>
                        <tr><td colspan="6" class="text-muted">No suppliers registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($suppliers as $sup): ?>
                            <tr data-row="1">
                                <td><strong><?php echo e($sup['name']); ?></strong></td>
                                <td><?php echo e($sup['contact_person']); ?></td>
                                <td>
                                    <div><?php echo e($sup['phone']); ?></div>
                                    <small class="text-muted"><?php echo e($sup['email']); ?></small>
                                </td>
                                <td><?php echo e($sup['address']); ?></td>
                                <td><span class="badge badge-info"><?php echo (int)$sup['item_count']; ?> items</span></td>
                                <td>
                                    <div class="table-actions">
                                        <a href="suppliers.php?edit=<?php echo (int)$sup['id']; ?>" class="btn btn-sm btn-ghost">Edit</a>
                                        <form method="POST" action="suppliers.php" data-confirm="Delete supplier '<?php echo e($sup['name']); ?>'?">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$sup['id']; ?>">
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

