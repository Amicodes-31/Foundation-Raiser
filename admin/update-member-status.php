
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

/*
==========================================
VERIFY ADMINISTRATOR LOGIN
==========================================
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

try {

    $stmt = $conn->prepare(
        "SELECT role, account_status
         FROM users
         WHERE id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (
        !$admin ||
        $admin['role'] !== 'admin' ||
        $admin['account_status'] !== 'active'
    ) {
        http_response_code(403);
        exit("Access denied.");
    }

} catch (Throwable $e) {

    error_log(
        "Administrator verification error: " . $e->getMessage()
    );

    http_response_code(500);
    exit("Unable to verify administrator access.");
}

/*
==========================================
ACCEPT POST REQUESTS ONLY
==========================================
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

/*
==========================================
VERIFY CSRF TOKEN
==========================================
*/

$submitted_token = $_POST['csrf_token'] ?? '';
$session_token = $_SESSION['csrf_token'] ?? '';

if (
    !is_string($submitted_token) ||
    !is_string($session_token) ||
    $session_token === '' ||
    !hash_equals($session_token, $submitted_token)
) {
    http_response_code(403);
    exit("Invalid security token. Please return to the dashboard and try again.");
}

/*
==========================================
VALIDATE MEMBER ID
==========================================
*/

$member_id = filter_input(
    INPUT_POST,
    'member_id',
    FILTER_VALIDATE_INT
);

$action = $_POST['action'] ?? '';

if (
    $member_id === false ||
    $member_id === null ||
    $member_id < 1 ||
    !is_string($action) ||
    !in_array($action, ['approve', 'reject'], true)
) {
    http_response_code(400);
    exit("Invalid application request.");
}

/*
==========================================
UPDATE MEMBER APPLICATION
==========================================
*/

$new_status = ($action === 'approve') ? 'active' : 'rejected';

$transactionStarted = false;

try {

    $conn->begin_transaction();
    $transactionStarted = true;

    /*
    Lock the member's pending application.
    This prevents conflicting approval decisions.
    */

    $check = $conn->prepare(
        "SELECT id
         FROM users
         WHERE id = ?
         AND role = 'member'
         AND account_status = 'pending'
         FOR UPDATE"
    );

    $check->bind_param("i", $member_id);
    $check->execute();

    $pending_member = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$pending_member) {

        $conn->rollback();
        $transactionStarted = false;

        header("Location: dashboard.php?updated=0");
        exit;
    }

    /*
    Update only the pending member account.
    */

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

    $conn->commit();
    $transactionStarted = false;

    /*
    Return to administrator dashboard.
    */

    header(
        "Location: dashboard.php?updated=" .
        ($updated > 0 ? "1" : "0")
    );

    exit;

} catch (Throwable $e) {

    if ($transactionStarted) {
        $conn->rollback();
    }

    error_log(
        "Foundation Raiser member approval error: " .
        $e->getMessage()
    );

    http_response_code(500);

    exit("Unable to update the application status. Please try again.");
}
