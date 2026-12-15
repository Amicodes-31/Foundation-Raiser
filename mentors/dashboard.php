
<?php
session_start();

require_once "../config/database.php";

// Confirm that a user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Get mentor account and profile information
$stmt = $conn->prepare(
    "SELECT u.first_name, u.last_name, u.email,
            u.role, u.account_status,
            mp.biography, mp.screening_status
     FROM users u
     INNER JOIN mentor_profiles mp ON mp.user_id = u.id
     WHERE u.id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$mentor = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Only active mentors who passed screening can access this dashboard
if (
    !$mentor ||
    $mentor['role'] !== 'mentor' ||
    $mentor['account_status'] !== 'active' ||
    $mentor['screening_status'] !== 'approved'
) {
    http_response_code(403);
    exit("Access denied. Your mentor account has not been approved.");
}

// Fetch mentorship groups assigned to this mentor
$group_stmt = $conn->prepare(
    "SELECT id, group_name, start_date, end_date, group_status
     FROM mentorship_groups
     WHERE mentor_id = ?
     ORDER BY start_date ASC"
);

$group_stmt->bind_param("i", $user_id);
$group_stmt->execute();

$groups = $group_stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mentor Dashboard | Foundation raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark px-4 py-3"
     style="background-color: #203A31;">

    <span class="navbar-brand fw-bold">
        Foundation raiser | Mentor
    </span>

    <a href="../logout.php" class="btn btn-outline-light btn-sm">
        Logout
    </a>

</nav>

<div class="container py-5">

    <!-- WELCOME SECTION -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <h2>
            Welcome, <?= htmlspecialchars(
                $mentor['first_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>!
        </h2>

        <p class="text-muted mb-0">
            Thank you for your willingness to invest in the lives
            and growth of young people.
        </p>

    </div>


    <!-- MENTOR PROFILE -->

    <div class="card shadow-sm border-0 p-4 mb-4">

        <h4 class="mb-3">Your Mentor Profile</h4>

        <p>
            <strong>Full Name:</strong>
            <?= htmlspecialchars(
                $mentor['first_name'] . " " . $mentor['last_name'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= htmlspecialchars(
                $mentor['email'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <p>
            <strong>Screening Status:</strong>
            <span class="badge bg-success">Approved</span>
        </p>

        <hr>

        <h5>Biography</h5>

        <p class="mb-0">
            <?= nl2br(htmlspecialchars(
                $mentor['biography'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            )) ?>
        </p>

    </div>


    <!-- MENTORSHIP GROUPS -->

    <h3 class="mb-3">Your Mentorship Groups</h3>

    <?php if ($groups->num_rows > 0): ?>

        <?php while ($group = $groups->fetch_assoc()): ?>

            <div class="card shadow-sm border-0 p-4 mb-4">

                <h4 class="mb-3">
                    <?= htmlspecialchars(
                        $group['group_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </h4>

                <p>
                    <strong>Start Date:</strong>
                    <?= htmlspecialchars(
                        date('d F Y', strtotime($group['start_date'])),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

                <p>
                    <strong>End Date:</strong>
                    <?= htmlspecialchars(
                        date('d F Y', strtotime($group['end_date'])),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

                <p>
                    <strong>Group Status:</strong>

                    <?php
                    $status_class = 'bg-secondary';

                    if ($group['group_status'] === 'active') {
                        $status_class = 'bg-success';
                    } elseif ($group['group_status'] === 'planned') {
                        $status_class = 'bg-primary';
                    }
                    ?>

                    <span class="badge <?= $status_class ?>">
                        <?= htmlspecialchars(
                            ucfirst($group['group_status']),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </span>
                </p>

                <hr>

                <h5 class="mb-3">Young Members in Your Group</h5>

                <?php

                $group_id = (int) $group['id'];

                $member_stmt = $conn->prepare(
                    "SELECT u.first_name, u.last_name,
                            gm.membership_status
                     FROM group_members gm
                     INNER JOIN users u ON u.id = gm.member_id
                     WHERE gm.group_id = ?
                     ORDER BY u.first_name ASC"
                );

                $member_stmt->bind_param("i", $group_id);
                $member_stmt->execute();

                $group_members = $member_stmt->get_result();

                ?>

                <?php if ($group_members->num_rows > 0): ?>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>Member Name</th>
                                    <th>Membership Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php while ($member = $group_members->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars(
                                                $member['first_name'] . " " .
                                                $member['last_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-success">
                                                <?= htmlspecialchars(
                                                    ucfirst($member['membership_status']),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <p class="text-muted mb-0">
                        No young members have been assigned to this group yet.
                    </p>

                <?php endif; ?>

                <?php $member_stmt->close(); ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="card shadow-sm border-0 p-4">

            <p class="text-muted mb-0">
                You have not yet been assigned to a mentorship group.
                Your group information will appear here when the
                administrator assigns you.
            </p>

        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$group_stmt->close();
?>
