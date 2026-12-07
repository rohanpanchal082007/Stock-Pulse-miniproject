<?php
/**
 * Database Configuration & Connection Helper
 * BT504(A) IWT Mini Project - Inventory Management System
 *
 * Automatically uses local XAMPP settings on localhost, and InfinityFree
 * settings when deployed to a live domain.
 */

date_default_timezone_set('Asia/Kolkata');

$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal  = in_array(explode(':', $httpHost)[0], ['localhost', '127.0.0.1'], true);

if ($isLocal) {
    // Local XAMPP / WAMP / Laragon Configuration
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'inventory_db');
} else {
    // InfinityFree Live Hosting Configuration
    // Replace these 4 values with the details from your InfinityFree Control Panel -> MySQL Databases
    define('DB_HOST', 'sqlXXX.infinityfree.com');
    define('DB_USER', 'if0_XXXXXXXX');
    define('DB_PASS', 'YOUR_HOSTING_PASSWORD');
    define('DB_NAME', 'if0_XXXXXXXX_inventory');
}

define('APP_NAME', 'StockPulse IMS');
define('STORAGE_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage');

mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$db_error = null;

if ($conn->connect_errno) {
    $db_error = 'Database connection failed (' . $conn->connect_errno . '): ' . $conn->connect_error;
} else {
    $conn->set_charset('utf8mb4');
}

/**
 * Safely escape output for HTML rendering.
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Ensure the storage directory exists for file-handling features.
 */
function ensure_storage_dir(): void
{
    if (!is_dir(STORAGE_DIR)) {
        @mkdir(STORAGE_DIR, 0775, true);
    }
}
