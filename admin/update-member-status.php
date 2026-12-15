
<?php
session_start();

require_once "../config/database.php";

// Check administrator login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Verify administrator account
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT role FROM users WHERE id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin || $admin['role'] !== 'admin') {
    http_response_code(403);
    exit("Access denied.");
}

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

// Verify security token
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    exit("Invalid security token. Please return to the dashboard.");
}

// Validate member ID
$member_id = filter_input(INPUT_POST, 'member_id', FILTER_VALIDATE_INT);

// Validate requested action
$action = $_POST['action'] ?? '';

if (!$member_id || !in_array($action, ['approve', 'reject'], true)) {
    exit("Invalid application request.");
}

// Set the new account status
$new_status = ($action === 'approve') ? 'active' : 'rejected';

// Update only pending member accounts
$stmt = $conn->prepare(
    "UPDATE users
     SET account_status = ?
     WHERE id = ?
     AND role = 'member'
     AND account_status = 'pending'"
);

$stmt->bind_param("si", $new_status, $member_id);
$stmt->execute();

$updated = $stmt->affected_rows;
$stmt->close();

// Return to dashboard
header("Location: dashboard.php?updated=" . ($updated > 0 ? "1" : "0"));
exit;
