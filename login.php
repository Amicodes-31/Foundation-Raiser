
<?php
session_start();

require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = strtolower(trim($_POST['email'] ?? ""));
    $password = $_POST['password'] ?? "";

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {

        $error = "Please enter a valid email address and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, first_name, last_name, email,
                    password_hash, role, account_status
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user['password_hash'])) {

                if ($user['account_status'] !== 'active') {

                    if ($user['account_status'] === 'pending') {
                        $error = "Your account is awaiting administrator approval.";
                    } elseif ($user['account_status'] === 'rejected') {
                        $error = "Your application was not approved. Please contact Foundation Raiser.";
                    } else {
                        $error = "Your account is currently unavailable. Please contact Foundation Raiser.";
                    }

                } else {

                    // Regenerate session ID for security
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];

                    // Redirect according to account role
                    if ($user['role'] === 'admin') {

                        header("Location: admin/dashboard.php");
                        exit;

                    } elseif ($user['role'] === 'mentor') {

                        header("Location: mentors/dashboard.php");
                        exit;

                    } elseif ($user['role'] === 'member') {

                        header("Location: members/dashboard.php");
                        exit;

                    } else {

                        session_unset();
                        session_destroy();

                        http_response_code(403);
                        exit("Access denied. Unrecognised account role.");
                    }
                }

            } else {
                $error = "Incorrect email address or password.";
            }

        } else {
            $error = "Incorrect email address or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Foundation raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-7 col-lg-5">

            <div class="card shadow-sm border-0 p-4">

                <div class="text-center mb-4">

                    <h2>Welcome Back</h2>

                    <p>
                        Log in to your Foundation raiser account.
                    </p>

                </div>

                <?php if ($error !== ""): ?>

                    <div class="alert alert-warning">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>

                <form method="POST" action="">

                    <div class="mb-3">

                        <label class="form-label">Email Address</label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            required
                        >

                    </div>

                    <div class="mb-4">

                        <label class="form-label">Password</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            required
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
