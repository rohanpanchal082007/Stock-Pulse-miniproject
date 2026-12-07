<?php
/**
 * CSV Report Exporter (PHP File Handling with fputcsv)
 */
require_once __DIR__ . '/includes/auth.php';
require_login();

$type = $_GET['type'] ?? 'inventory';

if ($db_error) {
    set_flash('error', 'Cannot export report: database is not connected.');
    header('Location: reports.php');
    exit;
}

if ($type === 'transactions') {
    $filename = 'stock_transactions_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Timestamp', 'Type', 'SKU', 'Item Name', 'Quantity', 'Unit Price', 'Supplier', 'Reference Note', 'Recorded By']);

    $res = $conn->query("
        SELECT t.id, t.created_at, t.transaction_type, i.sku, i.name AS item_name,
               t.quantity, t.unit_price, COALESCE(s.name, '') AS supplier_name,
               t.reference_note, COALESCE(u.username, 'system') AS username
        FROM stock_transactions t
        INNER JOIN items i ON t.item_id = i.id
        LEFT JOIN suppliers s ON t.supplier_id = s.id
        LEFT JOIN users u ON t.user_id = u.id
        ORDER BY t.created_at DESC
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            fputcsv($out, $row);
        }
    }
    fclose($out);
    log_activity('EXPORT_CSV', 'Exported stock transactions CSV.');
    exit;
}

// Default: inventory summary CSV
$filename = 'inventory_report_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fputcsv($out, ['ID', 'SKU', 'Item Name', 'Category', 'Supplier', 'Quantity', 'Reorder Level', 'Unit Price', 'Total Value']);

$res = $conn->query("
    SELECT i.id, i.sku, i.name, i.category, COALESCE(s.name, 'Unassigned') AS supplier_name,
           i.quantity, i.reorder_level, i.unit_price,
           ROUND(i.quantity * i.unit_price, 2) AS total_value
    FROM items i
    LEFT JOIN suppliers s ON i.supplier_id = s.id
    ORDER BY i.id ASC
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        fputcsv($out, $row);
    }
}
fclose($out);
log_activity('EXPORT_CSV', 'Exported inventory valuation CSV.');
exit;

