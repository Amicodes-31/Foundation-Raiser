
<?php
session_start();

require_once "config/database.php";

if (empty($_SESSION['mentor_register_token'])) {
    $_SESSION['mentor_register_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = "";
$old = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST['csrf_token'] ?? "";

    if (!hash_equals($_SESSION['mentor_register_token'], $token)) {
        $errors[] = "Invalid form submission. Please refresh the page.";
    } else {

        $first_name = trim($_POST['first_name'] ?? "");
        $last_name = trim($_POST['last_name'] ?? "");
        $email = strtolower(trim($_POST['email'] ?? ""));
        $date_of_birth = $_POST['date_of_birth'] ?? "";
        $biography = trim($_POST['biography'] ?? "");
        $password = $_POST['password'] ?? "";
        $confirm_password = $_POST['confirm_password'] ?? "";

        $old = [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'date_of_birth' => $date_of_birth,
            'biography' => $biography
        ];

        if ($first_name === "" || $last_name === "") {
            $errors[] = "Please enter your first and last name.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        $dob = DateTime::createFromFormat('!Y-m-d', $date_of_birth);

        if (!$dob || $dob->format('Y-m-d') !== $date_of_birth) {
            $errors[] = "Please enter a valid date of birth.";
        } else {
            $today = new DateTime('today');

            if ($dob > $today) {
                $errors[] = "Date of birth cannot be in the future.";
            } elseif ($dob->diff($today)->y < 25) {
                $errors[] = "Mentor applicants must be at least 25 years old.";
            }
        }

        if ($biography === "" || strlen($biography) > 5000) {
            $errors[] = "Please provide a biography of no more than 5,000 characters.";
        }

        if (strlen($password) < 8) {
            $errors[] = "Your password must contain at least 8 characters.";
        }

        if ($password !== $confirm_password) {
            $errors[] = "Your passwords do not match.";
        }

        if (empty($errors)) {

            $transaction_started = false;

            try {

                $check = $conn->prepare(
                    "SELECT id FROM users WHERE email = ? LIMIT 1"
                );

                $check->bind_param("s", $email);
                $check->execute();
                $check->store_result();

                if ($check->num_rows > 0) {

                    $errors[] = "This email address is already registered.";
                    $check->close();

                } else {

                    $check->close();

                    $conn->begin_transaction();
                    $transaction_started = true;

                    $password_hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare(
                        "INSERT INTO users
                        (first_name, last_name, email, password_hash,
                         date_of_birth, role, account_status)
                        VALUES (?, ?, ?, ?, ?, 'mentor', 'pending')"
                    );

                    $stmt->bind_param(
                        "sssss",
                        $first_name,
                        $last_name,
                        $email,
                        $password_hash,
                        $date_of_birth
                    );

                    $stmt->execute();
                    $user_id = $conn->insert_id;
                    $stmt->close();

                    $profile = $conn->prepare(
                        "INSERT INTO mentor_profiles
                        (user_id, biography, screening_status)
                        VALUES (?, ?, 'not_started')"
                    );

                    $profile->bind_param("is", $user_id, $biography);
                    $profile->execute();
                    $profile->close();

                    $conn->commit();
                    $transaction_started = false;

                    $success = "Your mentor application has been submitted successfully. Your account is pending administrator review and screening.";

                    $old = [];

                    $_SESSION['mentor_register_token'] =
                        bin2hex(random_bytes(32));
                }

            } catch (Throwable $e) {

                if ($transaction_started) {
                    $conn->rollback();
                }

                $errors[] = "Your application could not be completed. Please try again.";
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

    <title>Mentor Application | Foundation raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-8 col-lg-7">

            <div class="card shadow-sm border-0 p-4">

                <div class="text-center mb-4">

                    <h2>Become a Mentor</h2>

                    <p>
                        Help young people discover purpose,
                        grow in faith and develop their potential.
                    </p>

                    <p class="text-muted small">
                        Applicants must be at least 25 years old.
                    </p>

                </div>

                <?php if (!empty($errors)): ?>

                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li>
                                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                <?php endif; ?>

                <?php if ($success !== ""): ?>

                    <div class="alert alert-success">
                        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>

                <form method="POST" action="">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['mentor_register_token']) ?>">

                    <h5 class="mb-3">Personal Information</h5>

                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input
                            type="text"
                            name="first_name"
                            class="form-control"
                            maxlength="100"
                            required
                            value="<?= htmlspecialchars($old['first_name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input
                            type="text"
                            name="last_name"
                            class="form-control"
                            maxlength="100"
                            required
                            value="<?= htmlspecialchars($old['last_name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars($old['email'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Date of Birth</label>
                        <input
                            type="date"
                            name="date_of_birth"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars($old['date_of_birth'] ?? '') ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Mentor Biography</label>
                        <textarea
                            name="biography"
                            class="form-control"
                            rows="5"
                            maxlength="5000"
                            required><?= htmlspecialchars($old['biography'] ?? '') ?></textarea>

                        <small class="text-muted">
                            Briefly describe your background, experience,
                            interests and motivation for mentoring young people.
                        </small>
                    </div>

                    <hr>

                    <h5 class="mb-3">Account Security</h5>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            minlength="8"
                            autocomplete="new-password"
                            required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Confirm Password</label>
                        <input
                            type="password"
                            name="confirm_password"
                            class="form-control"
                            minlength="8"
                            autocomplete="new-password"
                            required>
                    </div>

                    <div class="alert alert-info small">
                        Submitting this application does not automatically
                        grant mentor access. All applicants must undergo
                        administrator screening and approval.
                    </div>

                    <button type="submit" class="btn btn-brand w-100">
                        Submit Mentor Application
                    </button>

                </form>

                <p class="text-center mt-4">
                    Already registered?
                    <a href="login.php">Log in</a>
                </p>

                <p class="text-center">
                    Applying as a young participant?
                    <a href="register.php">Member registration</a>
                </p>

            </div>

        </div>

    </div>

</div>

</body>
</html>
