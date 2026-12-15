
<?php
session_start();

require_once __DIR__ . "/config/database.php";

$error = "";

// Create a CSRF token for the login form
if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = strtolower(trim($_POST['email'] ?? ""));
    $password = $_POST['password'] ?? "";
    $csrfToken = $_POST['csrf_token'] ?? "";

    // Verify CSRF token
    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['login_csrf_token'], $csrfToken)
    ) {
        $error = "Your session has expired. Please refresh the page and try again.";

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !is_string($password) ||
        $password === ""
    ) {
        $error = "Please enter a valid email address and password.";

    } else {

        try {

            $stmt = $conn->prepare(
                "SELECT id, first_name, last_name, email,
                        password_hash, role, account_status
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            if (!$stmt) {
                throw new Exception("Login query could not be prepared.");
            }

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result && $result->num_rows === 1) {

                $user = $result->fetch_assoc();

                if (password_verify($password, $user['password_hash'])) {

                    // Accept only recognised account roles
                    $allowedRoles = ['admin', 'mentor', 'member'];

                    if (!in_array($user['role'], $allowedRoles, true)) {

                        $error = "Access denied. Please contact Foundation Raiser.";

                    } elseif ($user['account_status'] !== 'active') {

                        if ($user['account_status'] === 'pending') {
                            $error = "Your account is awaiting administrator approval.";

                        } elseif ($user['account_status'] === 'rejected') {
                            $error = "Your application was not approved. Please contact Foundation Raiser.";

                        } else {
                            $error = "Your account is currently unavailable. Please contact Foundation Raiser.";
                        }

                    } else {

                        // Regenerate session ID after successful authentication
                        session_regenerate_id(true);

                        // Store authenticated user information
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['first_name'] = $user['first_name'];
                        $_SESSION['last_name'] = $user['last_name'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['role'] = $user['role'];

                        // Remove the login CSRF token after successful login
                        unset($_SESSION['login_csrf_token']);

                        // Redirect according to account role
                        switch ($user['role']) {

                            case 'admin':
                                header("Location: admin/dashboard.php");
                                exit;

                            case 'mentor':
                                header("Location: mentors/dashboard.php");
                                exit;

                            case 'member':
                                header("Location: members/dashboard.php");
                                exit;
                        }
                    }

                } else {
                    $error = "Incorrect email address or password.";
                }

            } else {
                $error = "Incorrect email address or password.";
            }

            $stmt->close();

        } catch (Throwable $e) {

            error_log("Foundation Raiser login error: " . $e->getMessage());

            $error = "Unable to process your login right now. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Foundation Raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/styles.css">
</head>

<body>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-7 col-lg-5">

            <div class="card shadow-sm border-0 p-4">

                <div class="text-center mb-4">

                    <h2>Welcome Back</h2>

                    <p>
                        Log in to your Foundation Raiser account.
                    </p>

                </div>

                <?php if ($error !== ""): ?>

                    <div class="alert alert-warning" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>

                <form method="POST" action="">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['login_csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="mb-3">

                        <label for="email" class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="254"
                            required
                            autocomplete="email"
                        >

                    </div>

                    <div class="mb-4">

                        <label for="password" class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            required
                            autocomplete="current-password"
                        >

                    </div>

                    <button type="submit" class="btn btn-brand w-100">
                        Login
                    </button>

                </form>

                <p class="text-center mt-4">
                    Don't have an account?
                    <a href="register.php">Register here</a>
                </p>

            </div>

        </div>

    </div>

</div>

</body>
</html>
