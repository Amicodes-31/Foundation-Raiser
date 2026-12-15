
<?php
session_start();

require_once "../config/database.php";

// Confirm administrator login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$admin_id = (int) $_SESSION['user_id'];

// Verify administrator role
$stmt = $conn->prepare(
    "SELECT role FROM users WHERE id = ? LIMIT 1"
);

$stmt->bind_param("i", $admin_id);
$stmt->execute();

$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$admin || $admin['role'] !== 'admin') {
    http_response_code(403);
    exit("Access denied.");
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Process screening actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? "";

    if (
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $error = "Invalid security token. Please refresh the page.";

    } else {

        $mentor_id = filter_input(
            INPUT_POST,
            'mentor_id',
            FILTER_VALIDATE_INT
        );

        $action = $_POST['action'] ?? "";

        if (
            !$mentor_id ||
            !in_array($action, ['start', 'approve', 'reject'], true)
        ) {
            $error = "Invalid screening request.";

        } else {

            try {

                $conn->begin_transaction();

                // Get the applicant's current status
                $check = $conn->prepare(
                    "SELECT u.account_status, mp.screening_status
                     FROM users u
                     INNER JOIN mentor_profiles mp ON mp.user_id = u.id
                     WHERE u.id = ?
                     AND u.role = 'mentor'
                     LIMIT 1
                     FOR UPDATE"
                );

                $check->bind_param("i", $mentor_id);
                $check->execute();

                $mentor_status = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$mentor_status) {
                    throw new Exception("Mentor application not found.");
                }

                $current_screening = $mentor_status['screening_status'];
                $current_account = $mentor_status['account_status'];

                if ($action === 'start') {

                    if (
                        $current_screening !== 'not_started' ||
                        $current_account !== 'pending'
                    ) {
                        throw new Exception(
                            "This application cannot be moved to screening."
                        );
                    }

                    $update = $conn->prepare(
                        "UPDATE mentor_profiles
                         SET screening_status = 'in_progress'
                         WHERE user_id = ?
                         AND screening_status = 'not_started'"
                    );

                    $update->bind_param("i", $mentor_id);
                    $update->execute();

                    if ($update->affected_rows !== 1) {
                        throw new Exception("Could not start screening.");
                    }

                    $update->close();

                    $message = "Screening has started.";

                } elseif ($action === 'approve') {

                    if (
                        $current_screening !== 'in_progress' ||
                        $current_account !== 'pending'
                    ) {
                        throw new Exception(
                            "Only applicants undergoing screening can be approved."
                        );
                    }

                    $update = $conn->prepare(
                        "UPDATE mentor_profiles
                         SET screening_status = 'approved',
                             screened_by = ?,
                             screened_at = NOW()
                         WHERE user_id = ?
                         AND screening_status = 'in_progress'"
                    );

                    $update->bind_param("ii", $admin_id, $mentor_id);
                    $update->execute();

                    if ($update->affected_rows !== 1) {
                        throw new Exception("Could not approve screening.");
                    }

                    $update->close();

                    // Activate the mentor's account after screening approval
                    $account = $conn->prepare(
                        "UPDATE users
                         SET account_status = 'active'
                         WHERE id = ?
                         AND role = 'mentor'
                         AND account_status = 'pending'"
                    );

                    $account->bind_param("i", $mentor_id);
                    $account->execute();

                    if ($account->affected_rows !== 1) {
                        throw new Exception("Could not activate mentor account.");
                    }

                    $account->close();

                    $message = "Mentor application approved successfully.";

                } elseif ($action === 'reject') {

                    if (
                        $current_screening !== 'in_progress' ||
                        $current_account !== 'pending'
                    ) {
                        throw new Exception(
                            "Only applicants undergoing screening can be rejected."
                        );
                    }

                    $update = $conn->prepare(
                        "UPDATE mentor_profiles
                         SET screening_status = 'rejected',
                             screened_by = ?,
                             screened_at = NOW()
                         WHERE user_id = ?
                         AND screening_status = 'in_progress'"
                    );

                    $update->bind_param("ii", $admin_id, $mentor_id);
                    $update->execute();

                    if ($update->affected_rows !== 1) {
                        throw new Exception("Could not reject screening.");
                    }

                    $update->close();

                    // Reject the mentor's account as well
                    $account = $conn->prepare(
                        "UPDATE users
                         SET account_status = 'rejected'
                         WHERE id = ?
                         AND role = 'mentor'
                         AND account_status = 'pending'"
                    );

                    $account->bind_param("i", $mentor_id);
                    $account->execute();

                    if ($account->affected_rows !== 1) {
                        throw new Exception("Could not update mentor account.");
                    }

                    $account->close();

                    $message = "Mentor application rejected.";
                }

                $conn->commit();

            } catch (Throwable $e) {

                $conn->rollback();
                $error = $e->getMessage();
            }
        }
    }
}

// Get all mentor applications
$stmt = $conn->prepare(
    "SELECT u.id, u.first_name, u.last_name, u.email,
            u.date_of_birth, u.account_status,
            mp.biography, mp.screening_status,
            mp.screened_at
     FROM users u
     INNER JOIN mentor_profiles mp ON mp.user_id = u.id
     WHERE u.role = 'mentor'
     ORDER BY u.id DESC"
);

$stmt->execute();
$mentors = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mentor Screening | Foundation raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark px-4 py-3"
     style="background-color: #203A31;">

    <span class="navbar-brand fw-bold">
        Foundation raiser | Mentor Screening
    </span>

    <a href="dashboard.php" class="btn btn-outline-light btn-sm">
        Back to Dashboard
    </a>

</nav>

<div class="container py-5">

    <h2 class="mb-2">Mentor Applications</h2>

    <p class="text-muted mb-4">
        Review applicants and manage their screening and approval.
    </p>

    <?php if ($message !== ""): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($mentors->num_rows === 0): ?>

        <div class="card shadow-sm border-0 p-4">
            <p class="mb-0">There are no mentor applications yet.</p>
        </div>

    <?php else: ?>

        <?php while ($mentor = $mentors->fetch_assoc()): ?>

            <div class="card shadow-sm border-0 p-4 mb-4">

                <div class="d-flex justify-content-between flex-wrap gap-2">

                    <h5>
                        <?= htmlspecialchars(
                            $mentor['first_name'] . " " . $mentor['last_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h5>

                    <span class="badge bg-secondary">
                        <?= htmlspecialchars(
                            ucfirst(str_replace('_', ' ', $mentor['screening_status'])),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </span>

                </div>

                <p class="mb-1">
                    <strong>Email:</strong>
                    <?= htmlspecialchars($mentor['email'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p class="mb-1">
                    <strong>Date of Birth:</strong>
                    <?= htmlspecialchars($mentor['date_of_birth'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p class="mb-3">
                    <strong>Account Status:</strong>
                    <?= htmlspecialchars($mentor['account_status'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <hr>

                <h6>Mentor Biography</h6>

                <p>
                    <?= nl2br(htmlspecialchars(
                        $mentor['biography'],
                        ENT_QUOTES,
                        'UTF-8'
                    )) ?>
                </p>

                <?php if ($mentor['screened_at']): ?>
                    <p class="text-muted small">
                        Screening decision recorded:
                        <?= htmlspecialchars($mentor['screened_at'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2">

                    <?php if (
                        $mentor['screening_status'] === 'not_started' &&
                        $mentor['account_status'] === 'pending'
                    ): ?>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="mentor_id"
                                   value="<?= (int) $mentor['id'] ?>">

                            <input type="hidden" name="action" value="start">

                            <button type="submit" class="btn btn-primary">
                                Start Screening
                            </button>

                        </form>

                    <?php elseif (
                        $mentor['screening_status'] === 'in_progress' &&
                        $mentor['account_status'] === 'pending'
                    ): ?>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="mentor_id"
                                   value="<?= (int) $mentor['id'] ?>">

                            <input type="hidden" name="action" value="approve">

                            <button type="submit" class="btn btn-success"
                                    onclick="return confirm('Have you completed the required screening checks and confirmed this applicant is suitable?');">
                                Approve Mentor
                            </button>

                        </form>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="mentor_id"
                                   value="<?= (int) $mentor['id'] ?>">

                            <input type="hidden" name="action" value="reject">

                            <button type="submit" class="btn btn-danger"
                                    onclick="return confirm('Are you sure you want to reject this mentor application?');">
                                Reject Application
                            </button>

                        </form>

                    <?php elseif ($mentor['screening_status'] === 'approved'): ?>

                        <span class="text-success fw-semibold">
                            Mentor approved
                        </span>

                    <?php elseif ($mentor['screening_status'] === 'rejected'): ?>

                        <span class="text-danger fw-semibold">
                            Application rejected
                        </span>

                    <?php endif; ?>

                </div>

            </div>

        <?php endwhile; ?>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
?>
