<?php
/**
 * Mandatory Page 4: About Us & Contact Us Page
 * Demonstrates MySQL persistence + PHP File Handling (storage/contact_messages.txt)
 */
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About Us & Contact Us';
$errors = [];
$name = $_SESSION['full_name'] ?? '';
$email = '';
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($subject === '') {
        $errors[] = 'Please enter a subject.';
    }
    if (strlen($message) < 10) {
        $errors[] = 'Message must be at least 10 characters.';
    }

    if (empty($errors)) {
        $savedToDb = false;
        if (!$db_error) {
            $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $name, $email, $subject, $message);
            $savedToDb = $stmt->execute();
            $stmt->close();
        }

        // File Handling: Also append inquiry to storage/contact_messages.txt
        $savedToFile = save_contact_to_file($name, $email, $subject, $message);
        log_activity('CONTACT', "Inquiry submitted by {$email} (Subject: {$subject})");

        if ($savedToDb || $savedToFile) {
            set_flash('success', 'Thank you! Your message has been recorded in the database and archived to contact_messages.txt.');
            header('Location: about.php');
            exit;
        } else {
            $errors[] = 'Unable to save your message right now.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>About Us &amp; Contact Us</h1>
        <p>Learn about the StockPulse Inventory Management System or send us a message.</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h2 class="card-title">About StockPulse IMS</h2>
        <p style="margin-bottom: 0.9rem;">
            <strong>StockPulse IMS</strong> is a full-stack web application developed for the
            <strong>BT504(A) &ndash; Internet &amp; Web Technology (IWT)</strong> mini project (CS-4, III Year).
            It streamlines warehouse and institutional inventory control with clean workflows and real-time data integrity.
        </p>

        <h3 style="font-size: 1rem; margin: 1rem 0 0.5rem;">Core Modules</h3>
        <ul style="padding-left: 1.25rem; color: var(--text-muted); margin-bottom: 1rem;">
            <li><strong>Items Management:</strong> Full CRUD operations, SKU tracking, categories, and reorder alerts.</li>
            <li><strong>Add Stock (Stock In):</strong> Record supplier deliveries and automatically increment stock quantities.</li>
            <li><strong>Stock Out:</strong> Issue stock to departments/orders with live availability validation.</li>
            <li><strong>Suppliers Directory:</strong> Manage vendor contacts, addresses, and item linkages.</li>
            <li><strong>Reports &amp; Exports:</strong> Valuation summaries, low-stock alerts, CSV export, and audit log viewer.</li>
        </ul>

        <h3 style="font-size: 1rem; margin: 1rem 0 0.5rem;">Project Details</h3>
        <div class="stock-preview-box" style="margin-bottom: 0;">
            <div><strong>Class:</strong> CS-4 (III Year)</div>
            <div><strong>Subject:</strong> BT504(A) &ndash; Internet &amp; Web Technology</div>
            <div><strong>Tech Stack:</strong> HTML5, CSS3, JavaScript (DOM &amp; Validation), PHP (Sessions, Cookies, File Handling), MySQL</div>
            <div><strong>Support Email:</strong> support@stockpulse.local</div>
            <div><strong>Office:</strong> Department of Computer Science &amp; Engineering Lab</div>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title">Contact Us</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div><?php echo e($err); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="about.php" data-validate="contact" novalidate>
            <div class="form-group">
                <label for="contact_name">Your Name <span class="req">*</span></label>
                <input type="text" id="contact_name" name="name" value="<?php echo e($name); ?>" placeholder="Enter your full name" data-required="true">
            </div>

            <div class="form-group">
                <label for="contact_email">Email Address <span class="req">*</span></label>
                <input type="email" id="contact_email" name="email" value="<?php echo e($email); ?>" placeholder="you@example.com" data-required="true">
            </div>

            <div class="form-group">
                <label for="contact_subject">Subject <span class="req">*</span></label>
                <input type="text" id="contact_subject" name="subject" value="<?php echo e($subject); ?>" placeholder="Inquiry or feedback topic" data-required="true">
            </div>

            <div class="form-group">
                <label for="contact_message">Message <span class="req">*</span></label>
                <textarea id="contact_message" name="message" rows="5" placeholder="Write your message here (minimum 10 characters)..." data-required="true"><?php echo e($message); ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Send Message</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

