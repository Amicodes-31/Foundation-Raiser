
<?php
session_start();

require_once "../config/database.php";

// Check administrator login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Verify administrator role
$user_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT role, first_name, last_name
     FROM users
     WHERE id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin || $admin['role'] !== 'admin') {
    http_response_code(403);
    exit("Access denied.");
}

// Generate CSRF security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// MEMBERSHIP STATISTICS

$total_members = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'member'"
)->fetch_assoc()['total'];

$pending_members = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'member'
     AND account_status = 'pending'"
)->fetch_assoc()['total'];

$approved_members = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'member'
     AND account_status = 'active'"
)->fetch_assoc()['total'];

$rejected_members = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'member'
     AND account_status = 'rejected'"
)->fetch_assoc()['total'];


// MENTOR STATISTICS

$total_mentors = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'mentor'"
)->fetch_assoc()['total'];

$pending_mentors = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users u
     INNER JOIN mentor_profiles mp ON mp.user_id = u.id
     WHERE u.role = 'mentor'
     AND mp.screening_status IN ('not_started', 'in_progress')"
)->fetch_assoc()['total'];

$approved_mentors = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users u
     INNER JOIN mentor_profiles mp ON mp.user_id = u.id
     WHERE u.role = 'mentor'
     AND mp.screening_status = 'approved'
     AND u.account_status = 'active'"
)->fetch_assoc()['total'];


// PROGRAMME STATISTICS

$total_groups = $conn->query(
    "SELECT COUNT(*) AS total
     FROM mentorship_groups"
)->fetch_assoc()['total'];

$active_groups = $conn->query(
    "SELECT COUNT(*) AS total
     FROM mentorship_groups
     WHERE group_status = 'active'"
)->fetch_assoc()['total'];

$assigned_members = $conn->query(
    "SELECT COUNT(DISTINCT gm.member_id) AS total
     FROM group_members gm
     INNER JOIN mentorship_groups mg ON mg.id = gm.group_id
     WHERE gm.membership_status = 'active'
     AND mg.group_status IN ('planned', 'active')"
)->fetch_assoc()['total'];

$unassigned_members = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users u
     WHERE u.role = 'member'
     AND u.account_status = 'active'
     AND NOT EXISTS (
         SELECT 1
         FROM group_members gm
         INNER JOIN mentorship_groups mg ON mg.id = gm.group_id
         WHERE gm.member_id = u.id
         AND gm.membership_status = 'active'
         AND mg.group_status IN ('planned', 'active')
     )"
)->fetch_assoc()['total'];


// FETCH PENDING MEMBER APPLICATIONS

$pending_list = $conn->query(
    "SELECT id, first_name, last_name, email
     FROM users
     WHERE role = 'member'
     AND account_status = 'pending'
     ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Foundation raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark px-4 py-3"
     style="background-color: #203A31;">

    <span class="navbar-brand fw-bold">
        Foundation raiser | Admin
    </span>

    <a href="../logout.php" class="btn btn-outline-light btn-sm">
        Logout
    </a>

</nav>

<div class="container py-5">

    <h2 class="mb-2">
        Welcome,
        <?= htmlspecialchars($admin['first_name'], ENT_QUOTES, 'UTF-8') ?>!
    </h2>

    <p class="text-muted mb-4">
        Administrator Dashboard
    </p>


    <?php if (isset($_GET['updated'])): ?>

        <?php if ($_GET['updated'] === '1'): ?>

            <div class="alert alert-success">
                Member application updated successfully.
            </div>

        <?php else: ?>

            <div class="alert alert-warning">
                No application was updated. Please check its status.
            </div>

        <?php endif; ?>

    <?php endif; ?>


    <!-- MEMBERSHIP STATISTICS -->

    <h4 class="mb-3">Membership Overview</h4>

    <div class="row g-3 mb-5">

        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3">
                <h6>Total Members</h6>
                <h2><?= (int) $total_members ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3">
                <h6>Pending Applications</h6>
                <h2 class="text-warning"><?= (int) $pending_members ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3">
                <h6>Approved Members</h6>
                <h2 class="text-success"><?= (int) $approved_members ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3">
                <h6>Rejected Applications</h6>
                <h2 class="text-danger"><?= (int) $rejected_members ?></h2>
            </div>
        </div>

    </div>


    <!-- MENTOR STATISTICS -->

    <h4 class="mb-3">Mentor Overview</h4>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3">
                <h6>Total Mentor Applicants</h6>
                <h2><?= (int) $total_mentors ?></h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3">
                <h6>Awaiting Screening Decision</h6>
                <h2 class="text-warning"><?= (int) $pending_mentors ?></h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3">
                <h6>Approved Mentors</h6>
                <h2 class="text-success"><?= (int) $approved_mentors ?></h2>
            </div>
        </div>

    </div>


    <!-- MENTOR MANAGEMENT -->

    <div class="card shadow-sm border-0 p-4 mb-5">

        <h5>Mentor Management</h5>

        <p class="text-muted">
            Review mentor applications, conduct screening
            and manage mentor approval.
        </p>

        <div>
            <a href="mentors.php" class="btn btn-brand">
                Manage Mentor Applications
            </a>
        </div>

    </div>


    <!-- PROGRAMME MANAGEMENT STATISTICS -->

    <h4 class="mb-3">Programme Management Overview</h4>

    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3">
                <h6>Total Mentorship Groups</h6>
                <h2><?= (int) $total_groups ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3">
                <h6>Active Groups</h6>
                <h2 class="text-success"><?= (int) $active_groups ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3">
                <h6>Assigned Young Members</h6>
                <h2><?= (int) $assigned_members ?></h2>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 p-3">
                <h6>Awaiting Group Assignment</h6>
                <h2 class="text-warning"><?= (int) $unassigned_members ?></h2>
            </div>
        </div>

    </div>


    <!-- GROUP MANAGEMENT LINK -->

    <div class="card shadow-sm border-0 p-4 mb-5">

        <h5>Mentorship Group Management</h5>

        <p class="text-muted">
            Create mentorship groups, assign approved mentors,
            manage group membership and monitor programme progress.
        </p>

        <div>
            <a href="groups.php" class="btn btn-brand">
                Manage Mentorship Groups
            </a>
        </div>

    </div>


    <!-- PENDING MEMBERSHIP APPLICATIONS -->

    <div class="card shadow-sm border-0">

        <div class="card-body">

            <h4 class="mb-4">
                Pending Membership Applications
            </h4>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($pending_list->num_rows > 0): ?>

                        <?php while ($member = $pending_list->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars(
                                        $member['first_name'] . " " . $member['last_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $member['email'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>

                                    <form
                                        action="update-member-status.php"
                                        method="POST"
                                        class="d-flex gap-2 flex-wrap"
                                    >

                                        <input
                                            type="hidden"
                                            name="member_id"
                                            value="<?= (int) $member['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(
                                                $_SESSION['csrf_token'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="action"
                                            value="approve"
                                            class="btn btn-success btn-sm"
                                        >
                                            Approve
                                        </button>

                                        <button
                                            type="submit"
                                            name="action"
                                            value="reject"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Are you sure you want to reject this application?')"
                                        >
                                            Reject
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                No pending applications at the moment.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>
