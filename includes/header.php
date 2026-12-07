<?php
/**
 * Shared Page Header & Responsive Navigation Bar
 */
if (!isset($pageTitle)) {
    $pageTitle = APP_NAME;
}
$currentPage = basename($_SERVER['PHP_SELF']);
$user = current_user();
$flash = get_flash();
$compactMode = isset($_COOKIE['compact_mode']) && $_COOKIE['compact_mode'] === '1';
$lastVisitCookie = $_COOKIE['last_visit'] ?? null;

// Update last_visit cookie (Cookie feature)
if (!headers_sent()) {
    setcookie('last_visit', date('d M Y, h:i A'), time() + (86400 * 30), '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | <?php echo e(APP_NAME); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?php echo $compactMode ? 'compact-mode' : ''; ?>">
    <header class="site-header">
        <div class="container nav-container">
            <a href="index.php" class="brand">
                <span class="brand-icon" aria-hidden="true">SP</span>
                <span class="brand-text">
                    <strong>StockPulse</strong>
                    <small>Inventory Management</small>
                </span>
            </a>

            <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle Navigation" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="main-nav" id="mainNav" aria-label="Primary Navigation">
                <ul class="nav-links">
                    <li><a href="index.php" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">Home</a></li>
                    <?php if ($user): ?>
                        <li><a href="items.php" class="<?php echo $currentPage === 'items.php' ? 'active' : ''; ?>">Items</a></li>
                        <li><a href="add_stock.php" class="<?php echo $currentPage === 'add_stock.php' ? 'active' : ''; ?>">Add Stock</a></li>
                        <li><a href="stock_out.php" class="<?php echo $currentPage === 'stock_out.php' ? 'active' : ''; ?>">Stock Out</a></li>
                        <li><a href="suppliers.php" class="<?php echo $currentPage === 'suppliers.php' ? 'active' : ''; ?>">Suppliers</a></li>
                        <li><a href="reports.php" class="<?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>">Reports</a></li>
                    <?php endif; ?>
                    <li><a href="about.php" class="<?php echo $currentPage === 'about.php' ? 'active' : ''; ?>">About / Contact</a></li>
                </ul>

                <div class="nav-actions">
                    <button type="button" id="compactToggleBtn" class="btn btn-sm btn-ghost" title="Toggle Compact Table View (Saved via Cookie)">
                        <?php echo $compactMode ? 'Standard View' : 'Compact View'; ?>
                    </button>
                    <?php if ($user): ?>
                        <span class="user-pill" title="Logged in as <?php echo e($user['username']); ?>">
                            <?php echo e($user['full_name']); ?>
                        </span>
                        <a href="logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-sm btn-ghost <?php echo $currentPage === 'login.php' ? 'active-btn' : ''; ?>">Login</a>
                        <a href="register.php" class="btn btn-sm btn-primary">Register</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?php if (!empty($db_error)): ?>
                <div class="alert alert-error" role="alert">
                    <strong>Database Connection Notice:</strong> <?php echo e($db_error); ?>
                    <br><small>Make sure MySQL is running and you have imported <code>database.sql</code> into <code>inventory_db</code>.</small>
                </div>
            <?php endif; ?>

            <?php if ($flash): ?>
                <div class="alert alert-<?php echo e($flash['type']); ?> auto-dismiss" role="alert">
                    <span><?php echo e($flash['message']); ?></span>
                    <button type="button" class="alert-close" aria-label="Close alert">&times;</button>
                </div>
            <?php endif; ?>

