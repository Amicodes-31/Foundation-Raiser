
<?php
session_start();

require_once "config/database.php";

// Create CSRF security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Safely display text
function clean($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$errors = [];
$success = "";
$old = [];
$age = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validate CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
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

        // Preserve entered information if validation fails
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

        if (
            !$dob ||
            $dob->format('Y-m-d') !== $date_of_birth
        ) {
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

        // Require guardian information for applicants aged 13–17
        if ($age !== null && $age >= 13 && $age < 18) {

            if (
                $guardian_name === "" ||
                $relationship === "" ||
                $guardian_email === "" ||
                $guardian_phone === ""
            ) {
                $errors[] = "Please complete all four parent or guardian details.";
            }

            if (
                $guardian_email !== "" &&
                !filter_var($guardian_email, FILTER_VALIDATE_EMAIL)
            ) {
                $errors[] = "Please enter a valid guardian email address.";
            }
        }

        // Save registration if validation succeeds
        if (empty($errors)) {

            $transactionStarted = false;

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

                    $check->close();

                } else {

                    $check->close();

                    // Start database transaction
                    $conn->begin_transaction();
                    $transactionStarted = true;

                    // Hash password securely
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Create member account with pending status
                    $stmt = $conn->prepare(
                        "INSERT INTO users
                        (
                            first_name,
                            last_name,
                            email,
                            password_hash,
                            date_of_birth,
                            role,
                            account_status
                        )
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

                    $stmt->close();

                    // Save guardian details for applicants under 18
                    if ($age < 18) {

                        $guardian = $conn->prepare(
                            "INSERT INTO guardian_consents
                            (
                                user_id,
                                guardian_name,
                                relationship,
                                guardian_email,
                                guardian_phone,
                                consent_status
                            )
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
                        $guardian->close();
                    }

                    // Commit registration
                    $conn->commit();
                    $transactionStarted = false;

                    $success = "Your registration has been submitted successfully. Your account is pending administrative review.";

                    // Clear old form information
                    $old = [];

                    // Generate a fresh CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                }

            } catch (Throwable $e) {

                if ($transactionStarted) {
                    $conn->rollback();
                }

                error_log("Foundation Raiser registration error: " . $e->getMessage());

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

    <meta name="description" content="Join Foundation Raiser, a community encouraging young people through faith, friendship, growth and purpose.">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="assets/css/styles.css">

    <style>
        :root {
            --fr-green: #203A31;
            --fr-green-light: #2e5144;
            --fr-gold: #D7C69B;
            --fr-cream: #F5F3ED;
            --fr-white: #ffffff;
            --fr-text: #34443d;
        }

        body {
            background: var(--fr-cream);
            color: var(--fr-text);
            font-family: Arial, sans-serif;
        }

        .registration-page {
            min-height: 100vh;
            padding: 55px 15px;
            background:
                radial-gradient(
                    circle at top right,
                    rgba(215, 198, 155, 0.22),
                    transparent 35%
                ),
                var(--fr-cream);
        }

        .registration-container {
            max-width: 850px;
            margin: auto;
        }

        .registration-header {
            background: var(--fr-green);
            color: var(--fr-white);
            padding: 42px 25px;
            border-radius: 20px 20px 0 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .registration-header::after {
            content: "";
            position: absolute;
            width: 180px;
            height: 180px;
            border: 1px solid rgba(215, 198, 155, 0.35);
            border-radius: 50%;
            right: -65px;
            top: -85px;
        }

        .registration-header::before {
            content: "";
            position: absolute;
            width: 120px;
            height: 120px;
            border: 1px solid rgba(215, 198, 155, 0.25);
            border-radius: 50%;
            left: -45px;
            bottom: -65px;
        }

        .registration-logo {
            width: 75px;
            height: 75px;
            object-fit: contain;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }

        .registration-header h1 {
            font-size: clamp(27px, 5vw, 38px);
            font-weight: 700;
            margin-bottom: 12px;
            position: relative;
            z-index: 1;
        }

        .registration-header p {
            max-width: 550px;
            margin: auto;
            line-height: 1.8;
            color: #f1eee5;
            position: relative;
            z-index: 1;
        }

        .registration-tagline {
            color: var(--fr-gold) !important;
            font-weight: 600;
            letter-spacing: 1.5px;
            font-size: 13px;
            margin-bottom: 10px !important;
        }

        .registration-card {
            background: var(--fr-white);
            padding: 40px;
            border-radius: 0 0 20px 20px;
            box-shadow: 0 12px 35px rgba(32, 58, 49, 0.10);
            border-bottom: 5px solid var(--fr-gold);
        }

        .registration-intro {
            text-align: center;
            margin-bottom: 32px;
        }

        .registration-intro h2 {
            color: var(--fr-green);
            font-weight: 700;
            font-size: 24px;
        }

        .registration-intro p {
            color: #68766f;
            line-height: 1.7;
        }

        .form-section-title {
            color: var(--fr-green);
            font-weight: 700;
            font-size: 19px;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--fr-gold);
        }

        .form-label {
            color: var(--fr-green);
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            min-height: 49px;
            border: 1px solid #dce2dc;
            border-radius: 9px;
            padding: 12px 14px;
            background: #fdfdfb;
        }

        .form-control:focus {
            border-color: var(--fr-green);
            box-shadow: 0 0 0 0.2rem rgba(32, 58, 49, 0.12);
            background: var(--fr-white);
        }

        .form-hint {
            color: #78847d;
            font-size: 13px;
            margin-top: 7px;
        }

        .guardian-box {
            background: var(--fr-cream);
            border: 1px solid var(--fr-gold);
            border-radius: 14px;
            padding: 25px;
            margin-top: 28px;
            margin-bottom: 28px;
        }

        .guardian-box h3 {
            color: var(--fr-green);
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .registration-submit {
            background: var(--fr-green);
            border: 2px solid var(--fr-green);
            color: var(--fr-white);
            padding: 14px 20px;
            border-radius: 9px;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.25s ease;
        }

        .registration-submit:hover {
            background: var(--fr-green-light);
            border-color: var(--fr-green-light);
            color: var(--fr-white);
            transform: translateY(-2px);
        }

        .registration-footer {
            text-align: center;
            margin-top: 28px;
            color: #69756e;
        }

        .registration-footer a {
            color: var(--fr-green);
            font-weight: 700;
            text-decoration: none;
        }

        .registration-footer a:hover {
            text-decoration: underline;
        }

        .registration-note {
            text-align: center;
            font-size: 13px;
            color: #7a857f;
            margin-top: 20px;
            line-height: 1.7;
        }

        .alert {
            border-radius: 10px;
            line-height: 1.7;
        }

        @media (max-width: 600px) {

            .registration-page {
                padding: 25px 12px;
            }

            .registration-header {
                padding: 35px 18px;
            }

            .registration-card {
                padding: 25px 18px;
            }

            .registration-intro h2 {
                font-size: 21px;
            }

            .guardian-box {
                padding: 20px 15px;
            }
        }
    </style>
</head>

<body>

<main class="registration-page">

    <div class="registration-container">

        <!-- WELCOME HEADER -->
        <header class="registration-header">

            <img
                src="assets/images/logo.png"
                alt="Foundation Raiser logo"
                class="registration-logo"
            >

            <p class="registration-tagline">
                FAITH. FRIENDSHIP. GROWTH. PURPOSE.
            </p>

            <h1>Your Journey Begins Here.</h1>

            <p>
                Welcome to Foundation Raiser, a community
                where young people are encouraged to discover
                purpose, develop their gifts and become all
                they were created to be.
            </p>

        </header>


        <!-- REGISTRATION FORM -->
        <section class="registration-card">

            <div class="registration-intro">

                <h2>Create Your Account</h2>

                <p>
                    Take your first step towards a community
                    of encouragement, learning and growth.
                    Complete the information below to join us.
                </p>

            </div>


            <!-- ERROR MESSAGES -->
            <?php if (!empty($errors)): ?>

                <div class="alert alert-danger" role="alert">

                    <strong>Please review the following:</strong>

                    <ul class="mb-0 mt-2">

                        <?php foreach ($errors as $error): ?>

                            <li><?= clean($error) ?></li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>


            <!-- SUCCESS MESSAGE -->
            <?php if ($success): ?>

                <div class="alert alert-success" role="alert">
                    <?= clean($success) ?>
                </div>

            <?php endif; ?>


            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= clean($_SESSION['csrf_token']) ?>"
                >


                <!-- PERSONAL INFORMATION -->
                <h3 class="form-section-title">
                    Personal Information
                </h3>

                <div class="row">

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            First Name
                        </label>

                        <input
                            type="text"
                            name="first_name"
                            class="form-control"
                            placeholder="Enter your first name"
                            autocomplete="given-name"
                            required
                            value="<?= clean($old['first_name'] ?? '') ?>"
                        >

                    </div>


                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Last Name
                        </label>

                        <input
                            type="text"
                            name="last_name"
                            class="form-control"
                            placeholder="Enter your last name"
                            autocomplete="family-name"
                            required
                            value="<?= clean($old['last_name'] ?? '') ?>"
                        >

                    </div>

                </div>


                <div class="mb-3">

                    <label class="form-label">
                        Email Address
                    </label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                        value="<?= clean($old['email'] ?? '') ?>"
                    >

                </div>


                <div class="mb-3">

                    <label class="form-label">
                        Date of Birth
                    </label>

                    <input
                        type="date"
                        name="date_of_birth"
                        id="date_of_birth"
                        class="form-control"
                        max="<?= date('Y-m-d') ?>"
                        required
                        value="<?= clean($old['date_of_birth'] ?? '') ?>"
                    >

                    <p class="form-hint">
                        Foundation Raiser currently welcomes
                        young people aged 13–19.
                    </p>

                </div>


                <div class="row">

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            placeholder="At least 8 characters"
                            required
                            minlength="8"
                            autocomplete="new-password"
                        >

                    </div>


                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Confirm Password
                        </label>

                        <input
                            type="password"
                            name="confirm_password"
                            class="form-control"
                            placeholder="Enter password again"
                            required
                            minlength="8"
                            autocomplete="new-password"
                        >

                    </div>

                </div>


                <!-- GUARDIAN INFORMATION -->
                <div id="guardianSection" class="guardian-box" style="display: none;">

                    <h3>Parent / Guardian Information</h3>

                    <p class="text-muted small">
                        Applicants aged 13–17 must provide their
                        parent or guardian's contact information.
                        These details will be reviewed separately.
                        Providing contact information does not
                        constitute verified parental consent.
                    </p>


                    <div class="mb-3">

                        <label class="form-label">
                            Guardian's Full Name
                        </label>

                        <input
                            type="text"
                            name="guardian_name"
                            id="guardian_name"
                            class="form-control"
                            placeholder="Enter guardian's full name"
                            value="<?= clean($old['guardian_name'] ?? '') ?>"
                        >

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Relationship to Applicant
                        </label>

                        <input
                            type="text"
                            name="relationship"
                            id="relationship"
                            class="form-control"
                            placeholder="e.g. Mother, Father, Legal Guardian"
                            value="<?= clean($old['relationship'] ?? '') ?>"
                        >

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Guardian's Email
                        </label>

                        <input
                            type="email"
                            name="guardian_email"
                            id="guardian_email"
                            class="form-control"
                            placeholder="Guardian's email address"
                            value="<?= clean($old['guardian_email'] ?? '') ?>"
                        >

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Guardian's Phone Number
                        </label>

                        <input
                            type="tel"
                            name="guardian_phone"
                            id="guardian_phone"
                            class="form-control"
                            placeholder="Enter phone number"
                            value="<?= clean($old['guardian_phone'] ?? '') ?>"
                        >

                    </div>

                </div>


                <!-- SUBMIT BUTTON -->
                <button
                    type="submit"
                    class="btn registration-submit w-100"
                >
                    Submit Registration
                </button>

            </form>


            <div class="registration-footer">

                <p>
                    Already registered?
                    <a href="login.php">Log in here</a>
                </p>

            </div>

            <p class="registration-note">
                Your registration will be reviewed by
                the Foundation Raiser administration.
                Your account will remain pending until reviewed.
            </p>

        </section>

    </div>

</main>


<script>

const dobInput = document.getElementById('date_of_birth');
const guardianSection = document.getElementById('guardianSection');

const guardianFields = [
    document.getElementById('guardian_name'),
    document.getElementById('relationship'),
    document.getElementById('guardian_email'),
    document.getElementById('guardian_phone')
];

function checkApplicantAge() {

    if (!dobInput.value) {

        guardianSection.style.display = 'none';

        guardianFields.forEach(field => {
            field.required = false;
        });

        return;
    }

    const birthDate = new Date(dobInput.value + 'T00:00:00');
    const today = new Date();

    let age = today.getFullYear() - birthDate.getFullYear();

    if (
        today.getMonth() < birthDate.getMonth() ||
        (
            today.getMonth() === birthDate.getMonth() &&
            today.getDate() < birthDate.getDate()
        )
    ) {
        age--;
    }

    const requiresGuardian = age >= 13 && age < 18;

    guardianSection.style.display =
        requiresGuardian ? 'block' : 'none';

    guardianFields.forEach(field => {
        field.required = requiresGuardian;
    });
}

dobInput.addEventListener('change', checkApplicantAge);

checkApplicantAge();

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
