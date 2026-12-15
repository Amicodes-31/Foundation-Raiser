
<?php
session_start();

require_once __DIR__ . "/../config/database.php";
// Check whether the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Get logged-in user details
$user_id = (int) $_SESSION['user_id'];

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

// Verify active member account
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

// Fetch the member's active mentorship assignment
$group_stmt = $conn->prepare(
    "SELECT mg.group_name, mg.start_date, mg.end_date,
            mg.group_status,
            mentor.first_name AS mentor_first_name,
            mentor.last_name AS mentor_last_name
     FROM group_members gm
     INNER JOIN mentorship_groups mg
        ON mg.id = gm.group_id
     INNER JOIN users mentor
        ON mentor.id = mg.mentor_id
     WHERE gm.member_id = ?
     AND gm.membership_status = 'active'
     ORDER BY mg.id DESC
     LIMIT 1"
);

$group_stmt->bind_param("i", $user_id);
$group_stmt->execute();

$mentorship = $group_stmt->get_result()->fetch_assoc();
$group_stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Member Dashboard | Foundation raiser</title>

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

    <a href="../logout.php"
       class="btn btn-outline-light btn-sm">
        Logout
    </a>

</nav>

<div class="container py-5">

    <!-- WELCOME SECTION -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <h2>
            Welcome,
            <?= htmlspecialchars(
                $user['first_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>!
        </h2>

        <p class="text-muted mb-0">
            We're glad to have you as part of
            the Foundation raiser community.
        </p>

    </div>


    <!-- ACCOUNT INFORMATION -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <div class="d-flex justify-content-between
                    align-items-center flex-wrap gap-3">

            <h4 class="mb-0">
                Your Account Information
            </h4>

            <a href="edit-profile.php"
               class="btn btn-outline-success btn-sm">

                Edit Profile

            </a>

        </div>

        <hr>

        <p>
            <strong>Full Name:</strong>
            <?= htmlspecialchars(
                $user['first_name'] . " " . $user['last_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= htmlspecialchars(
                $user['email'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <p class="mb-0">

            <strong>Account Status:</strong>

            <span class="badge bg-success">
                Active
            </span>

        </p>

    </div>


    <!-- MENTORSHIP INFORMATION -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <h4 class="mb-3">Your Mentorship Programme</h4>

        <?php if ($mentorship): ?>

            <p>
                <strong>Group Name:</strong>
                <?= htmlspecialchars(
                    $mentorship['group_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <p>
                <strong>Assigned Mentor:</strong>
                <?= htmlspecialchars(
                    $mentorship['mentor_first_name'] . " " .
                    $mentorship['mentor_last_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <p>
                <strong>Programme Start Date:</strong>
                <?= htmlspecialchars(
                    date('d F Y', strtotime($mentorship['start_date'])),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <p>
                <strong>Programme End Date:</strong>
                <?= htmlspecialchars(
                    date('d F Y', strtotime($mentorship['end_date'])),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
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

                <span class="badge <?= $status_class ?>">
                    <?= htmlspecialchars(
                        ucfirst($mentorship['group_status']),
                        ENT_QUOTES,
                        'UTF-8'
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

    <div class="card shadow-sm border-0 p-4">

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

</div>

</body>
</html>
