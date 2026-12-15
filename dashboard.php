
<?php
session_start();

require_once "config/database.php";

// Check whether administrator is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get administrator details
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT first_name, last_name, email, role
     FROM users
     WHERE id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Allow administrators only
if (!$user || $user['role'] !== 'admin') {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Generate security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// Get total members
$total_query = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'member'"
);

$total_members = $total_query->fetch_assoc()['total'];

// Get pending members
$pending_query = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'member'
     AND account_status = 'pending'"
);

$pending_members = $pending_query->fetch_assoc()['total'];

// Get approved members
$approved_query = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'member'
     AND account_status = 'active'"
);

$approved_members = $approved_query->fetch_assoc()['total'];

// Get pending applications
$pending_list = $conn->query(
    "SELECT id, first_name, last_name, email
     FROM users
     WHERE role = 'member'
     AND account_status = 'pending'
     ORDER BY id DESC"
);

// Display action messages
$message = '';
$message_class = '';

if (isset($_GET['updated'])) {
    if ($_GET['updated'] === '1') {
        $message = 'Application status updated successfully.';
        $message_class = 'alert-success';
    } else {
        $message = 'No application was updated. It may have already been processed.';
        $message_class = 'alert-warning';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Foundation Raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-success p-3">
    <div class="container">
        <span class="navbar-brand">Foundation Raiser</span>
        <a href="logout.php" class="btn btn-outline-light">Logout</a>
    </div>
</nav>

<div class="container py-5">

    <h2>
        Welcome, <?= htmlspecialchars($user['first_name']) ?>!
    </h2>

    <p class="text-muted">
        Welcome to your Foundation Raiser administration dashboard.
    </p>

    <?php if ($message !== ''): ?>
        <div class="alert <?= $message_class ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- Member Statistics -->
    <div class="row g-3 mt-4">

        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3">
                <h6 class="text-muted">Total Members</h6>
                <h2><?= (int) $total_members ?></h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3">
                <h6 class="text-muted">Pending Applications</h6>
                <h2><?= (int) $pending_members ?></h2>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 p-3">
                <h6 class="text-muted">Approved Members</h6>
                <h2><?= (int) $approved_members ?></h2>
            </div>
        </div>

    </div>

    <!-- Pending Applications -->
    <div class="card shadow-sm border-0 mt-4">
        <div class="card-body">

            <h5 class="mb-3">Pending Applications</h5>

            <?php if ($pending_list->num_rows > 0): ?>

                <div class="table-responsive">

                    <table class="table table-bordered table-hover">

                        <thead class="table-light">
                            <tr>
                                <th>Full Name</th>
                                <th>Email Address</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($member = $pending_list->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($member['email']) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            Pending
                                        </span>
                                    </td>

                                    <td>
                                        <div class="d-flex gap-2">

                                            <!-- Approve Application -->
                                            <form action="admin/update-member-status.php" method="POST">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($csrf_token) ?>">

                                                <input type="hidden" name="member_id"
                                                    value="<?= (int) $member['id'] ?>">

                                                <button
                                                    type="submit"
                                                    name="action"
                                                    value="approve"
                                                    class="btn btn-success btn-sm">
                                                    Approve
                                                </button>

                                            </form>

                                            <!-- Reject Application -->
                                            <form action="admin/update-member-status.php" method="POST"
                                                onsubmit="return confirm('Are you sure you want to reject this application?');">

                                                <input type="hidden" name="csrf_token"
                                                    value="<?= htmlspecialchars($csrf_token) ?>">

                                                <input type="hidden" name="member_id"
                                                    value="<?= (int) $member['id'] ?>">

                                                <button
                                                    type="submit"
                                                    name="action"
                                                    value="reject"
                                                    class="btn btn-danger btn-sm">
                                                    Reject
                                                </button>

                                            </form>

                                        </div>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="text-muted">
                    There are no pending applications.
                </p>

            <?php endif; ?>

        </div>
    </div>

    <!-- Administrator Details -->
    <div class="card shadow-sm border-0 mt-4">
        <div class="card-body">

            <h5>Your Account Details</h5>

            <p>
                <strong>Name:</strong>
                <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?= htmlspecialchars($user['email']) ?>
            </p>

            <p>
                <strong>Role:</strong>
                <?= htmlspecialchars($user['role']) ?>
            </p>

        </div>
    </div>

</div>

</body>
</html>
