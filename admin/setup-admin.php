
<?php
session_start();

require_once __DIR__ . "/../../config/database.php";

$errors = [];
$success = "";

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Check whether an administrator already exists
function adminExists($conn) {
    $stmt = $conn->prepare(
        "SELECT id FROM users WHERE role = 'admin' LIMIT 1"
    );

    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();

    return $exists;
}

// Create CSRF token
if (
    !isset($_SESSION['admin_setup_token']) ||
    !is_string($_SESSION['admin_setup_token'])
) {
    $_SESSION['admin_setup_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['admin_setup_token'];

try {
    $admin_exists = adminExists($conn);
} catch (Throwable $e) {
    error_log("Foundation Raiser admin setup check error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to check administrator setup.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$admin_exists) {

    $submitted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submitted_token) ||
        !hash_equals($csrf_token, $submitted_token)
    ) {
        $errors[] = "Invalid request. Please refresh the page and try again.";

    } else {

        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validate administrator details
        if (
            $first_name === '' ||
            $last_name === '' ||
            strlen($first_name) > 100 ||
            strlen($last_name) > 100
        ) {
            $errors[] = "Please enter valid first and last names (maximum 100 characters each).";
        }

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 254
        ) {
            $errors[] = "Please enter a valid email address.";
        }

        if (
            !is_string($password) ||
            strlen($password) < 12
        ) {
            $errors[] = "Administrator password must contain at least 12 characters.";
        }

        if (
            !is_string($confirm_password) ||
            $password !== $confirm_password
        ) {
            $errors[] = "Your passwords do not match.";
        }

        if (empty($errors)) {

            $lock_acquired = false;

            try {
                // Prevent simultaneous initial administrator creation
                $lock_result = $conn->query(
                    "SELECT GET_LOCK('foundation_raiser_admin_setup', 10) AS lock_acquired"
                );

                $lock_data = $lock_result->fetch_assoc();

                if ((int) $lock_data['lock_acquired'] !== 1) {
                    throw new Exception("Could not obtain administrator setup lock.");
                }

                $lock_acquired = true;

                // Check again after obtaining the lock
                if (adminExists($conn)) {

                    $admin_exists = true;
                    $errors[] = "An administrator account already exists. Setup is no longer available.";

                } else {

                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    if ($password_hash === false) {
                        throw new Exception("Password hashing failed.");
                    }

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
                    $stmt->close();

                    $success = "Administrator account created successfully.";
                    $admin_exists = true;

                    unset($_SESSION['admin_setup_token']);
                }

            } catch (Throwable $e) {

                error_log("Foundation Raiser admin creation error: " . $e->getMessage());

                $errors[] = "Administrator account could not be created. Please try again.";

            } finally {

                if ($lock_acquired) {
                    $conn->query(
                        "SELECT RELEASE_LOCK('foundation_raiser_admin_setup')"
                    );
                }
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

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">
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

                    <div class="alert alert-danger" role="alert">

                        <?php foreach ($errors as $error): ?>

                            <p class="mb-1">
                                <?= escape($error) ?>
                            </p>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <?php if ($success !== ''): ?>

                    <div class="alert alert-success" role="alert">
                        <?= escape($success) ?>
                    </div>

                    <p class="text-center">
                        <a href="../../login.php">Go to Login</a>
                    </p>

                <?php elseif ($admin_exists): ?>

                    <div class="alert alert-warning" role="alert">
                        An administrator account already exists.
                        This setup page cannot create another one.
                    </div>

                    <p class="text-center">
                        <a href="../../login.php">Go to Login</a>
                    </p>

                <?php else: ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escape($csrf_token) ?>">

                        <div class="mb-3">

                            <label for="first_name" class="form-label">
                                First Name
                            </label>

                            <input
                                type="text"
                                id="first_name"
                                name="first_name"
                                class="form-control"
                                maxlength="100"
                                required>

                        </div>

                        <div class="mb-3">

                            <label for="last_name" class="form-label">
                                Last Name
                            </label>

                            <input
                                type="text"
                                id="last_name"
                                name="last_name"
                                class="form-control"
                                maxlength="100"
                                required>

                        </div>

                        <div class="mb-3">

                            <label for="email" class="form-label">
                                Email Address
                            </label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                maxlength="254"
                                required>

                        </div>

                        <div class="mb-3">

                            <label for="password" class="form-label">
                                Password
                            </label>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                minlength="12"
                                required
                                autocomplete="new-password">

                            <small class="text-muted">
                                Use at least 12 characters.
                            </small>

                        </div>

                        <div class="mb-4">

                            <label for="confirm_password" class="form-label">
                                Confirm Password
                            </label>

                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                class="form-control"
                                minlength="12"
                                required
                                autocomplete="new-password">

                        </div>

                        <button
                            type="submit"
                            class="btn btn-success w-100">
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
