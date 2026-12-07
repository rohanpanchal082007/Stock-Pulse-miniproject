<?php
/**
 * Mandatory Page 2: Login Page (Sessions + Remember Me Cookie)
 */
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: items.php');
    exit;
}

$pageTitle = 'Login';
$errors = [];
$usernameInput = $_COOKIE['remember_user'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db_error) {
    $usernameInput = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($usernameInput === '' || $password === '') {
        $errors[] = 'Please enter both username/email and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, username, email, password_hash, role FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->bind_param('ss', $usernameInput, $usernameInput);
        $stmt->execute();
        $result = $stmt->get_result();
        $userRow = $result->fetch_assoc();
        $stmt->close();

        $authenticated = false;
        if ($userRow) {
            if ($userRow['password_hash'] === 'DEMO_PASSWORD_Admin@123' && $password === 'Admin@123') {
                // Upgrade seeded demo account to a real bcrypt password hash on first login
                $newHash = password_hash('Admin@123', PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $upd->bind_param('si', $newHash, $userRow['id']);
                $upd->execute();
                $upd->close();
                $authenticated = true;
            } elseif (password_verify($password, $userRow['password_hash'])) {
                $authenticated = true;
            }
        }

        if ($authenticated) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$userRow['id'];
            $_SESSION['username']  = $userRow['username'];
            $_SESSION['full_name'] = $userRow['full_name'];
            $_SESSION['role']      = $userRow['role'];

            // Cookie Feature: Remember username for 30 days
            if ($remember) {
                setcookie('remember_user', $userRow['username'], time() + (86400 * 30), '/');
            } else {
                setcookie('remember_user', '', time() - 3600, '/');
            }

            log_activity('LOGIN', 'User signed in successfully.');
            set_flash('success', 'Welcome back, ' . $userRow['full_name'] . '!');
            header('Location: items.php');
            exit;
        } else {
            $errors[] = 'Invalid username/email or password.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="card">
        <div class="page-header" style="margin-bottom: 1rem;">
            <div>
                <h1>Login</h1>
                <p>Sign in to manage inventory items, stock movements, suppliers, and reports.</p>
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

        <form method="POST" action="login.php" data-validate="login" novalidate>
            <div class="form-group">
                <label for="username">Username or Email <span class="req">*</span></label>
                <input type="text" id="username" name="username" value="<?php echo e($usernameInput); ?>" placeholder="e.g. admin" data-required="true">
            </div>

            <div class="form-group">
                <label for="password">Password <span class="req">*</span></label>
                <input type="password" id="password" name="password" placeholder="Enter your password" data-required="true">
            </div>

            <div class="form-group checkbox-row">
                <input type="checkbox" id="remember" name="remember" <?php echo !empty($_COOKIE['remember_user']) ? 'checked' : ''; ?>>
                <label for="remember" style="margin:0; font-weight:500;">Remember my username (Cookie)</label>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Login</button>
        </form>

        <div class="stock-preview-box" style="margin-top: 1.25rem; margin-bottom: 0;">
            <strong>Demo Credentials:</strong><br>
            Username: <code>admin</code> &nbsp;|&nbsp; Password: <code>Admin@123</code><br>
            <small class="text-muted">Don't have an account? <a href="register.php">Register here</a>.</small>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

