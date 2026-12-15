
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    if (empty($date)) {
        return 'Not yet set';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date('d F Y', $timestamp)
        : 'Not available';
}

// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Get logged-in user details
try {
    $stmt = $conn->prepare(
        "SELECT first_name, last_name, email, role, account_status
         FROM users
         WHERE id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

} catch (Throwable $e) {
    error_log("Member dashboard account error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load your dashboard. Please try again later.");
}

// Verify active member account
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

// Fetch the member's active mentorship assignment
try {
    $group_stmt = $conn->prepare(
        "SELECT mg.group_name, mg.start_date, mg.end_date,
                mg.group_status,
                mentor.first_name AS mentor_first_name,
                mentor.last_name AS mentor_last_name,
                mentor.account_status AS mentor_account_status,
                mp.screening_status AS mentor_screening_status
         FROM group_members gm
         INNER JOIN mentorship_groups mg
            ON mg.id = gm.group_id
         INNER JOIN users mentor
            ON mentor.id = mg.mentor_id
         INNER JOIN mentor_profiles mp
            ON mp.user_id = mentor.id
         WHERE gm.member_id = ?
         AND gm.membership_status = 'active'
         ORDER BY mg.id DESC
         LIMIT 1"
    );

    $group_stmt->bind_param("i", $user_id);
    $group_stmt->execute();

    $mentorship = $group_stmt->get_result()->fetch_assoc();
    $group_stmt->close();

} catch (Throwable $e) {
    error_log("Member dashboard mentorship error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load your mentorship information. Please try again later.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Member Dashboard | Foundation Raiser</title>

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

    <div class="d-flex flex-wrap gap-2">

        <a href="../pages/daily-reflections.php"
           class="btn btn-outline-light btn-sm">
            Daily Reflections
        </a>

        <a href="../logout.php"
           class="btn btn-outline-light btn-sm">
            Logout
        </a>

    </div>

</nav>

<div class="container py-5">

    <!-- WELCOME SECTION -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <h2>
            Welcome, <?= escape($user['first_name']) ?>!
        </h2>

        <p class="text-muted mb-0">
            We're glad to have you as part of the Foundation Raiser community.
        </p>

    </div>

    <!-- ACCOUNT INFORMATION -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <div class="d-flex justify-content-between
                    align-items-center flex-wrap gap-3">

            <h4 class="mb-0">
                Your Account Information
            </h4>

            <a href="edit-profile.php" class="btn btn-outline-success btn-sm">
                Edit Profile
            </a>

        </div>

        <hr>

        <p>
            <strong>Full Name:</strong>
            <?= escape($user['first_name'] . " " . $user['last_name']) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= escape($user['email']) ?>
        </p>

        <p class="mb-0">
            <strong>Account Status:</strong>
            <span class="badge bg-success">Active</span>
        </p>

    </div>

    <!-- DAILY REFLECTION CENTRE -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <h4>Daily Reflection Centre</h4>

        <p>
            Grow in faith through daily Bible reflections,
            thoughtful questions, practical actions and prayer.
        </p>

        <a href="../pages/daily-reflections.php"
           class="btn btn-success align-self-start">
            Read Today's Reflection
        </a>

    </div>

    <!-- MENTORSHIP INFORMATION -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <h4 class="mb-3">Your Mentorship Programme</h4>

        <?php if ($mentorship): ?>

            <p>
                <strong>Group Name:</strong>
                <?= escape($mentorship['group_name']) ?>
            </p>

            <?php if (
                $mentorship['mentor_account_status'] === 'active' &&
                $mentorship['mentor_screening_status'] === 'approved'
            ): ?>

                <p>
                    <strong>Assigned Mentor:</strong>
                    <?= escape(
                        $mentorship['mentor_first_name'] . " " .
                        $mentorship['mentor_last_name']
                    ) ?>
                </p>

            <?php else: ?>

                <p>
                    <strong>Assigned Mentor:</strong>
                    <span class="text-muted">
                        Mentor information is temporarily unavailable.
                        Please contact administration if you need assistance.
                    </span>
                </p>

            <?php endif; ?>

            <p>
                <strong>Programme Start Date:</strong>
                <?= escape(formatDate($mentorship['start_date'])) ?>
            </p>

            <p>
                <strong>Programme End Date:</strong>
                <?= escape(formatDate($mentorship['end_date'])) ?>
            </p>

            <p class="mb-0">
                <strong>Group Status:</strong>

                <?php
                $status_class = 'bg-secondary';

                if ($mentorship['group_status'] === 'active') {
                    $status_class = 'bg-success';
                } elseif ($mentorship['group_status'] === 'planned') {
                    $status_class = 'bg-primary';
                }
                ?>

                <span class="badge <?= escape($status_class) ?>">
                    <?= escape(
                        ucwords(str_replace('_', ' ', $mentorship['group_status']))
                    ) ?>
                </span>
            </p>

        <?php else: ?>

            <p class="text-muted mb-0">
                You have not yet been assigned to a mentorship group.
                Your group and mentor information will appear here
                once your assignment is completed.
            </p>

        <?php endif; ?>

    </div>

    <!-- COMMUNITY WELCOME -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <h4>Welcome to the Community</h4>

        <p>
            Your life has meaning. You belong here.
            This is a place to grow, discover your purpose,
            build meaningful friendships and become all
            God created you to be.
        </p>

        <p class="mb-0">
            Faith. Friendship. Growth. Purpose.
        </p>

    </div>

    <!-- MEMBER SUPPORT -->

    <div class="card shadow-sm border-0 p-4">

        <h4>Need Help or Support?</h4>

        <p>
            If you have a question, personal concern, or something
            you would like the administration to address, you can
            contact the Foundation Raiser team.
        </p>

        <a href="contact-administration.php"
           class="btn btn-success">
            Contact Administration
        </a>

    </div>

</div>

</body>
</html>
