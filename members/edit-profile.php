
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function postString($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

$user_id = (int) $_SESSION['user_id'];

// Check whether the user is logged in
if ($user_id <= 0) {
    header("Location: ../login.php");
    exit;
}

$error = "";
$success = "";

// Create a security token
if (
    !isset($_SESSION['member_csrf_token']) ||
    !is_string($_SESSION['member_csrf_token']) ||
    $_SESSION['member_csrf_token'] === ''
) {
    $_SESSION['member_csrf_token'] = bin2hex(random_bytes(32));
}

// Get member details
try {

    $stmt = $conn->prepare(
        "SELECT first_name, last_name, email,
                password_hash, role, account_status
         FROM users
         WHERE id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

} catch (Throwable $e) {

    error_log("Edit profile account error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load your profile. Please try again later.");
}

// Verify member account
if (
    !$user ||
    $user['role'] !== 'member' ||
    $user['account_status'] !== 'active'
) {
    $_SESSION = [];
    session_destroy();

    header("Location: ../login.php");
    exit;
}

// Use submitted values if validation fails
$display_first_name = $user['first_name'];
$display_last_name = $user['last_name'];

// Process profile update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $first_name = postString('first_name');
    $last_name = postString('last_name');
    $current_password = $_POST['current_password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    $display_first_name = $first_name;
    $display_last_name = $last_name;

    // Verify security token
    if (
        !is_string($csrf_token) ||
        !hash_equals(
            $_SESSION['member_csrf_token'],
            $csrf_token
        )
    ) {
        $error = "Invalid security request. Please refresh the page.";
    }

    // Validate names
    elseif (
        $first_name === "" ||
        $last_name === "" ||
        mb_strlen($first_name, 'UTF-8') > 100 ||
        mb_strlen($last_name, 'UTF-8') > 100 ||
        preg_match('/[\x00-\x1F\x7F]/', $first_name) ||
        preg_match('/[\x00-\x1F\x7F]/', $last_name)
    ) {
        $error = "Please enter valid first and last names.";
    }

    // Require current password
    elseif (
        !is_string($current_password) ||
        $current_password === ""
    ) {
        $error = "Please enter your current password to save changes.";
    }

    // Verify current password
    elseif (!password_verify(
        $current_password,
        $user['password_hash']
    )) {
        $error = "Your current password is incorrect.";
    }

    else {

        try {

            // Update member's name only
            $stmt = $conn->prepare(
                "UPDATE users
                 SET first_name = ?, last_name = ?
                 WHERE id = ?
                 AND role = 'member'
                 AND account_status = 'active'"
            );

            $stmt->bind_param(
                "ssi",
                $first_name,
                $last_name,
                $user_id
            );

            $stmt->execute();

            if ($stmt->affected_rows >= 0) {

                $stmt->close();

                // Update session information
                $_SESSION['first_name'] = $first_name;
                $_SESSION['last_name'] = $last_name;

                // Refresh security token
                $_SESSION['member_csrf_token'] =
                    bin2hex(random_bytes(32));

                header("Location: edit-profile.php?updated=1");
                exit;

            } else {

                $stmt->close();

                $error = "Unable to update your profile. Please try again.";
            }

        } catch (Throwable $e) {

            error_log("Member profile update error: " . $e->getMessage());

            $error = "Unable to update your profile. Please try again.";
        }
    }
}

// Show success message after redirect
if (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $success = "Your profile has been updated successfully.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Profile | Foundation Raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/styles.css">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark px-4 py-3"
     style="background-color: #203A31;">

    <span class="navbar-brand fw-bold">
        Foundation Raiser
    </span>

    <a href="dashboard.php"
       class="btn btn-outline-light btn-sm">
        Back to Dashboard
    </a>

</nav>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-7 col-lg-6">

            <div class="card shadow-sm border-0 p-4">

                <h3 class="mb-2">Edit Your Profile</h3>

                <p class="text-muted">
                    Keep your personal information up to date.
                </p>

                <?php if ($success !== ""): ?>

                    <div class="alert alert-success">
                        <?= escape($success) ?>
                    </div>

                <?php endif; ?>

                <?php if ($error !== ""): ?>

                    <div class="alert alert-danger">
                        <?= escape($error) ?>
                    </div>

                <?php endif; ?>

                <form method="POST" action="edit-profile.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= escape($_SESSION['member_csrf_token']) ?>">

                    <div class="mb-3">

                        <label for="first_name" class="form-label">
                            First Name
                        </label>

                        <input
                            type="text"
                            name="first_name"
                            id="first_name"
                            class="form-control"
                            maxlength="100"
                            value="<?= escape($display_first_name) ?>"
                            required>

                    </div>

                    <div class="mb-3">

                        <label for="last_name" class="form-label">
                            Last Name
                        </label>

                        <input
                            type="text"
                            name="last_name"
                            id="last_name"
                            class="form-control"
                            maxlength="100"
                            value="<?= escape($display_last_name) ?>"
                            required>

                    </div>

                    <div class="mb-3">

                        <label for="email" class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            class="form-control"
                            value="<?= escape($user['email']) ?>"
                            readonly>

                        <small class="text-muted">
                            Email changes require verification.
                        </small>

                    </div>

                    <hr>

                    <div class="mb-3">

                        <label for="current_password" class="form-label">
                            Current Password
                        </label>

                        <input
                            type="password"
                            name="current_password"
                            id="current_password"
                            class="form-control"
                            autocomplete="current-password"
                            required>

                        <small class="text-muted">
                            Confirm your current password to authorise this change.
                        </small>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-success w-100"
                        style="background-color: #203A31;
                               border-color: #203A31;">

                        Save Changes

                    </button>

                </form>

                <div class="text-center mt-3">

                    <a href="dashboard.php" class="text-decoration-none">
                        Cancel
                    </a>

                </div>

            </div>

        </div>

    </div>

</div>

</body>
</html>
