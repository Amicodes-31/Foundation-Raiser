
<?php
session_start();

require_once "config/database.php";

// Create a security token for the form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$errors = [];
$success = "";
$old = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Check form security token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errors[] = "Invalid form submission. Please refresh and try again.";
    } else {

        // Collect form information
        $first_name = trim($_POST['first_name'] ?? "");
        $last_name = trim($_POST['last_name'] ?? "");
        $email = strtolower(trim($_POST['email'] ?? ""));
        $date_of_birth = $_POST['date_of_birth'] ?? "";
        $password = $_POST['password'] ?? "";
        $confirm_password = $_POST['confirm_password'] ?? "";

        $guardian_name = trim($_POST['guardian_name'] ?? "");
        $relationship = trim($_POST['relationship'] ?? "");
        $guardian_email = strtolower(trim($_POST['guardian_email'] ?? ""));
        $guardian_phone = trim($_POST['guardian_phone'] ?? "");

        // Keep entered details if validation fails
        $old = [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'date_of_birth' => $date_of_birth,
            'guardian_name' => $guardian_name,
            'relationship' => $relationship,
            'guardian_email' => $guardian_email,
            'guardian_phone' => $guardian_phone
        ];

        // Validate names
        if ($first_name === "" || $last_name === "") {
            $errors[] = "Please enter your first and last name.";
        }

        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        // Validate date of birth
        $dob = DateTime::createFromFormat('!Y-m-d', $date_of_birth);

        if (!$dob || $dob->format('Y-m-d') !== $date_of_birth) {
            $errors[] = "Please enter a valid date of birth.";
        } else {
            $today = new DateTime('today');

            if ($dob > $today) {
                $errors[] = "Date of birth cannot be in the future.";
            } else {
                $age = $dob->diff($today)->y;

                if ($age < 13 || $age > 19) {
                    $errors[] = "Foundation Raiser registration is currently for young people aged 13–19.";
                }
            }
        }

        // Validate password
        if (strlen($password) < 8) {
            $errors[] = "Your password must contain at least 8 characters.";
        }

        if ($password !== $confirm_password) {
            $errors[] = "Your passwords do not match.";
        }

        // Require guardian details for applicants under 18
        if (isset($age) && $age >= 13 && $age < 18) {

            if (
                $guardian_name === "" ||
                $relationship === "" ||
                $guardian_email === "" ||
                $guardian_phone === ""
            ) {
                $errors[] = "Please complete all four guardian details.";
            }

            if (
                $guardian_email !== "" &&
                !filter_var($guardian_email, FILTER_VALIDATE_EMAIL)
            ) {
                $errors[] = "Please enter a valid guardian email address.";
            }
        }

        // Save registration if there are no errors
        if (empty($errors)) {

            try {

                // Check whether email already exists
                $check = $conn->prepare(
                    "SELECT id FROM users WHERE email = ?"
                );

                $check->bind_param("s", $email);
                $check->execute();
                $check->store_result();

                if ($check->num_rows > 0) {

                    $errors[] = "This email address is already registered.";

                } else {

                    $conn->begin_transaction();

                    // Securely hash the password
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Create the member account as pending
                    $stmt = $conn->prepare(
                        "INSERT INTO users
                        (first_name, last_name, email, password_hash,
                         date_of_birth, role, account_status)
                        VALUES (?, ?, ?, ?, ?, 'member', 'pending')"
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

                    // Save guardian information for applicants under 18
                    if ($age < 18) {

                        $guardian = $conn->prepare(
                            "INSERT INTO guardian_consents
                            (user_id, guardian_name, relationship,
                             guardian_email, guardian_phone, consent_status)
                            VALUES (?, ?, ?, ?, ?, 'pending')"
                        );

                        $guardian->bind_param(
                            "issss",
                            $user_id,
                            $guardian_name,
                            $relationship,
                            $guardian_email,
                            $guardian_phone
                        );

                        $guardian->execute();
                    }

                    $conn->commit();

                    $success = "Your registration has been submitted successfully. Your account is pending review.";

                    // Clear the form after successful registration
                    $old = [];
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                }

            } catch (Throwable $e) {

                $conn->rollback();

                $errors[] = "Registration could not be completed. Please try again.";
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

    <title>Join Foundation Raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-md-8 col-lg-7">

            <div class="card shadow-sm border-0 p-4">

                <div class="text-center mb-4">
                    <h2>Join Foundation Raiser</h2>

                    <p>
                        A community built on faith, friendship,
                        growth and purpose.
                    </p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= clean($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?= clean($success) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">

                    <input type="hidden" name="csrf_token"
                           value="<?= clean($_SESSION['csrf_token']) ?>">

                    <h5 class="mb-3">Personal Information</h5>

                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name"
                               class="form-control" required
                               value="<?= clean($old['first_name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name"
                               class="form-control" required
                               value="<?= clean($old['last_name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email"
                               class="form-control" required
                               value="<?= clean($old['email'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="date_of_birth"
                               class="form-control" required
                               value="<?= clean($old['date_of_birth'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password"
                               class="form-control" required minlength="8">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password"
                               class="form-control" required minlength="8">
                    </div>

                    <hr>

                    <div id="guardianSection" style="display: none;">
                    <h5 class="mb-2">Parent / Guardian Information</h5>

                    <p class="text-muted small">
                        Applicants aged 13–17 must provide their
                        parent or guardian's contact information.
                        Consent will need to be verified separately.
                    </p>

                    <div class="mb-3">
                        <label class="form-label">Guardian's Full Name</label>
                        <input type="text" name="guardian_name"
                               class="form-control"
                               value="<?= clean($old['guardian_name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Relationship to Applicant</label>
                        <input type="text" name="relationship"
                               class="form-control"
                               placeholder="e.g. Mother, Father, Legal Guardian"
                               value="<?= clean($old['relationship'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Guardian's Email</label>
                        <input type="email" name="guardian_email"
                               class="form-control"
                               value="<?= clean($old['guardian_email'] ?? '') ?>">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Guardian's Phone Number</label>
                        <input type="tel" name="guardian_phone"
                               class="form-control"
                               value="<?= clean($old['guardian_phone'] ?? '') ?>">
                    </div>
                </div>

                    <button type="submit"
                            class="btn btn-brand w-100">
                        Submit Registration
                    </button>

                </form>

                <p class="text-center mt-4">
                    Already registered?
                    <a href="login.php">Log in</a>
                </p>

            </div>

        </div>

    </div>

</div>


<script>
const dobInput = document.querySelector('[name="date_of_birth"]');
const guardianSection = document.getElementById('guardianSection');

function checkApplicantAge() {
    if (!dobInput.value) {
        guardianSection.style.display = 'none';
        return;
    }

    const birthDate = new Date(dobInput.value + 'T00:00:00');
    const today = new Date();

    let age = today.getFullYear() - birthDate.getFullYear();

    if (
        today.getMonth() < birthDate.getMonth() ||
        (today.getMonth() === birthDate.getMonth() &&
         today.getDate() < birthDate.getDate())
    ) {
        age--;
    }

    guardianSection.style.display =
        (age >= 13 && age < 18) ? 'block' : 'none';
}

dobInput.addEventListener('change', checkApplicantAge);
checkApplicantAge();
</script>
</body>
</html>

</body>
</html>
