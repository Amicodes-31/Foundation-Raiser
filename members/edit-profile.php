<?php
session_start();

require_once "../config/database.php";

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$error = "";
$success = "";

// Create a security token
if (!isset($_SESSION['member_csrf_token'])) {
    $_SESSION['member_csrf_token'] = bin2hex(random_bytes(32));
}

// Get member details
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

// Verify member account
if (
    !$user ||
    $user['role'] !== 'member' ||
    $user['account_status'] !== 'active'
) {
    session_unset();
    session_destroy();

    header("Location: ../login.php");
    exit;
}

// Process profile update
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $first_name = trim($_POST['first_name'] ?? "");
    $last_name = trim($_POST['last_name'] ?? "");
    $current_password = $_POST['current_password'] ?? "";
    $csrf_token = $_POST['csrf_token'] ?? "";

    // Verify security token
    if (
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
        strlen($first_name) > 100 ||
        strlen($last_name) > 100
    ) {
        $error = "Please enter valid first and last names.";
    }

    // Require current password
    elseif ($current_password === "") {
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

        if ($stmt->execute()) {

            // Update session information
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;

            // Refresh security token
            $_SESSION['member_csrf_token'] =
                bin2hex(random_bytes(32));

            header("Location: edit-profile.php?updated=1");
            exit;

        } else {
            $error = "Unable to update your profile. Please try again.";
        }

        $stmt->close();
    }
}

// Show success message after redirect
if (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $success = "Your profile has been updated successfully.";
}

// Use submitted values if validation failed
$display_first_name = $_POST['first_name'] ?? $user['first_name'];
$display_last_name = $_POST['last_name'] ?? $user['last_name'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Profile | Foundation raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark px-4 py-3"
     style="background-color: #203A31;">

    <span class="navbar-brand fw-bold">
        Foundation raiser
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
                        <?= htmlspecialchars($success) ?>
                    </div>

                <?php endif; ?>

                <?php if ($error !== ""): ?>

                    <div class="alert alert-danger">
                        <?= htmlspecialchars($error) ?>
                    </div>

                <?php endif; ?>

                <form method="POST"
                      action="edit-profile.php">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['member_csrf_token']
                        ) ?>">

                    <div class="mb-3">

                        <label class="form-label">
                            First Name
                        </label>

                        <input
                            type="text"
                            name="first_name"
                            class="form-control"
                            maxlength="100"
                            value="<?= htmlspecialchars(
                                $display_first_name
                            ) ?>"
                            required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Last Name
                        </label>

                        <input
                            type="text"
                            name="last_name"
                            class="form-control"
                            maxlength="100"
                            value="<?= htmlspecialchars(
                                $display_last_name
                            ) ?>"
                            required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                $user['email']
                            ) ?>"
                            readonly>

                        <small class="text-muted">
                            Email changes require verification.
                        </small>

                    </div>

                    <hr>

                    <div class="mb-3">

                        <label class="form-label">
                            Current Password
                        </label>

                        <input
                            type="password"
                            name="current_password"
                            class="form-control"
                            autocomplete="current-password"
                            required>

                        <small class="text-muted">
                            Confirm your current password
                            to authorise this change.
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

                    <a href="dashboard.php"
                       class="text-decoration-none">

                        Cancel

                    </a>

                </div>

            </div>

        </div>

    </div>

</div>

</body>
</html>