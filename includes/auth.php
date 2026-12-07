<?php
/**
 * Authentication, Session, Cookie, Flash Message & File Logging Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

/**
 * Check if a user is currently logged in.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current authenticated user info from session.
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id'        => (int)$_SESSION['user_id'],
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? 'staff',
    ];
}

/**
 * Require login for protected inventory pages.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to access the Inventory Management modules.');
        header('Location: login.php');
        exit;
    }
}

/**
 * Store a one-time flash notification in the session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success | error | warning | info
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash notification.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * File Handling Feature: Append an entry to storage/activity_log.txt
 */
function log_activity(string $action, string $details): void
{
    ensure_storage_dir();
    $logFile = STORAGE_DIR . DIRECTORY_SEPARATOR . 'activity_log.txt';
    $user = current_user();
    $actor = $user ? $user['username'] : 'guest';
    $timestamp = date('Y-m-d H:i:s');
    $line = sprintf("[%s] [%s] %s - %s%s", $timestamp, $actor, $action, $details, PHP_EOL);

    $handle = @fopen($logFile, 'a');
    if ($handle) {
        fwrite($handle, $line);
        fclose($handle);
    }
}

/**
 * File Handling Feature: Read recent lines from storage/activity_log.txt
 */
function read_activity_logs(int $limit = 25): array
{
    $logFile = STORAGE_DIR . DIRECTORY_SEPARATOR . 'activity_log.txt';
    if (!file_exists($logFile)) {
        return [];
    }

    $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) {
        return [];
    }

    $lines = array_reverse($lines);
    return array_slice($lines, 0, $limit);
}

/**
 * File Handling Feature: Save Contact Us submission to storage/contact_messages.txt
 */
function save_contact_to_file(string $name, string $email, string $subject, string $message): bool
{
    ensure_storage_dir();
    $file = STORAGE_DIR . DIRECTORY_SEPARATOR . 'contact_messages.txt';
    $entry = "----------------------------------------\n"
           . "Date: " . date('Y-m-d H:i:s') . "\n"
           . "Name: " . str_replace(["\r", "\n"], ' ', $name) . "\n"
           . "Email: " . str_replace(["\r", "\n"], ' ', $email) . "\n"
           . "Subject: " . str_replace(["\r", "\n"], ' ', $subject) . "\n"
           . "Message: " . trim($message) . "\n";

    $handle = @fopen($file, 'a');
    if (!$handle) {
        return false;
    }
    fwrite($handle, $entry);
    fclose($handle);
    return true;
}

