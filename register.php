<?php
/**
 * Mandatory Page 3: Registration Page
 */
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: items.php');
    exit;
}

$pageTitle = 'Register';
$errors = [];
$fullName = '';
$username = '';
$email = '';
$role = 'staff';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db_error) {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role     = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || strlen($fullName) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3-30 characters (letters, numbers, underscore only).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        $checkStmt->bind_param('ss', $username, $email);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($exists) {
            $errors[] = 'Username or email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare("INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
            $ins->bind_param('sssss', $fullName, $username, $email, $hash, $role);

            if ($ins->execute()) {
                $ins->close();
                log_activity('REGISTER', "New user registered: {$username} ({$role})");
                set_flash('success', 'Registration successful! Please log in with your new account.');
                header('Location: login.php');
                exit;
            } else {
                $errors[] = 'Registration failed: ' . $conn->error;
                $ins->close();
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper" style="max-width: 540px;">
    <div class="card">
        <div class="page-header" style="margin-bottom: 1rem;">
            <div>
                <h1>Create Account</h1>
                <p>Register to access StockPulse Inventory Management System.</p>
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

        <form method="POST" action="register.php" data-validate="register" novalidate>
            <div class="form-group">
                <label for="full_name">Full Name <span class="req">*</span></label>
                <input type="text" id="full_name" name="full_name" value="<?php echo e($fullName); ?>" placeholder="e.g. Rohan Panchal" data-required="true">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="username">Username <span class="req">*</span></label>
                    <input type="text" id="username" name="username" value="<?php echo e($username); ?>" placeholder="3-30 chars (a-z, 0-9, _)" data-required="true">
                </div>
                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <option value="staff" <?php echo $role === 'staff' ? 'selected' : ''; ?>>Inventory Staff</option>
                        <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email Address <span class="req">*</span></label>
                <input type="email" id="email" name="email" value="<?php echo e($email); ?>" placeholder="you@example.com" data-required="true">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password <span class="req">*</span></label>
                    <input type="password" id="password" name="password" placeholder="Minimum 6 characters" data-required="true">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="req">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" data-required="true">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Register</button>
        </form>

        <p class="text-muted" style="margin-top: 1rem; font-size: 0.9rem; text-align: center;">
            Already have an account? <a href="login.php">Login here</a>.
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

