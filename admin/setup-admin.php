
<?php
session_start();

require_once "../config/database.php";

$errors = [];
$success = "";

if (empty($_SESSION['admin_setup_token'])) {
    $_SESSION['admin_setup_token'] = bin2hex(random_bytes(32));
}

// Check whether an administrator already exists
$admin_check = $conn->query(
    "SELECT id FROM users WHERE role = 'admin' LIMIT 1"
);

$admin_exists = $admin_check->num_rows > 0;

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$admin_exists) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['admin_setup_token'], $_POST['csrf_token'])
    ) {
        $errors[] = "Invalid request. Please refresh the page.";
    } else {

        $first_name = trim($_POST['first_name'] ?? "");
        $last_name = trim($_POST['last_name'] ?? "");
        $email = strtolower(trim($_POST['email'] ?? ""));
        $password = $_POST['password'] ?? "";
        $confirm_password = $_POST['confirm_password'] ?? "";

        if ($first_name === "" || $last_name === "") {
            $errors[] = "Please enter your full name.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        if (strlen($password) < 12) {
            $errors[] = "Administrator password must contain at least 12 characters.";
        }

        if ($password !== $confirm_password) {
            $errors[] = "Your passwords do not match.";
        }

        // Check for an existing email
        if (empty($errors)) {

            $check = $conn->prepare(
                "SELECT id FROM users WHERE email = ?"
            );

            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $errors[] = "This email address is already registered.";
            }

            $check->close();
        }

        if (empty($errors)) {

            try {

                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare(
                    "INSERT INTO users
                    (first_name, last_name, email, password_hash,
                     role, account_status)
                    VALUES (?, ?, ?, ?, 'admin', 'active')"
                );

                $stmt->bind_param(
                    "ssss",
                    $first_name,
                    $last_name,
                    $email,
                    $password_hash
                );

                $stmt->execute();

                $success = "Administrator account created successfully.";

                $admin_exists = true;

                unset($_SESSION['admin_setup_token']);

            } catch (Throwable $e) {

                $errors[] = "Administrator account could not be created.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administrator Setup | Foundation Raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-7 col-lg-6">

            <div class="card shadow-sm border-0 p-4">

                <h2 class="text-center mb-3">
                    Foundation Raiser
                </h2>

                <h5 class="text-center mb-4">
                    Initial Administrator Setup
                </h5>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-1">
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <p class="text-center">
                        <a href="../login.php">Go to Login</a>
                    </p>

                <?php elseif ($admin_exists): ?>

                    <div class="alert alert-warning">
                        An administrator account already exists.
                        This setup page cannot create another one.
                    </div>

                <?php else: ?>

                    <form method="POST">

                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['admin_setup_token'], ENT_QUOTES, 'UTF-8') ?>">

                        <div class="mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name"
                                   class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name"
                                   class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email"
                                   class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password"
                                   class="form-control" minlength="12" required>
                            <small class="text-muted">
                                Use at least 12 characters.
                            </small>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password"
                                   class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-success w-100">
                            Create Administrator Account
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

</body>
</html>
