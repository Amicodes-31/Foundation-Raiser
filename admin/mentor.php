
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Verify administrator access
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$admin_id = (int) $_SESSION['user_id'];

try {
    $stmt = $conn->prepare(
        "SELECT role, account_status
         FROM users
         WHERE id = ?
         LIMIT 1"
    );

    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (
        !$admin ||
        $admin['role'] !== 'admin' ||
        $admin['account_status'] !== 'active'
    ) {
        $_SESSION = [];
        session_destroy();

        header("Location: ../login.php");
        exit;
    }

} catch (Throwable $e) {
    error_log("Mentor admin verification error: " . $e->getMessage());
    http_response_code(500);
    exit("Unable to verify administrator access.");
}

// Create CSRF token
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$message = "";
$error = "";

// Process mentor screening actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($csrf_token, $token)
    ) {
        $error = "Invalid security token. Please refresh the page and try again.";

    } else {

        $mentor_id = filter_input(
            INPUT_POST,
            'mentor_id',
            FILTER_VALIDATE_INT
        );

        $action = $_POST['action'] ?? '';

        if (
            $mentor_id === false ||
            $mentor_id === null ||
            $mentor_id < 1 ||
            !is_string($action) ||
            !in_array($action, ['start', 'approve', 'reject'], true)
        ) {
            $error = "Invalid screening request.";

        } else {

            $transaction_started = false;

            try {
                $conn->begin_transaction();
                $transaction_started = true;

                // Lock mentor account and profile
                $check = $conn->prepare(
                    "SELECT u.account_status,
                            u.date_of_birth,
                            mp.screening_status
                     FROM users u
                     INNER JOIN mentor_profiles mp
                         ON mp.user_id = u.id
                     WHERE u.id = ?
                     AND u.role = 'mentor'
                     LIMIT 1
                     FOR UPDATE"
                );

                $check->bind_param("i", $mentor_id);
                $check->execute();

                $mentor = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$mentor) {
                    throw new DomainException("Mentor application not found.");
                }

                if ($mentor['account_status'] !== 'pending') {
                    throw new DomainException(
                        "This mentor application has already been processed."
                    );
                }

                // Independently verify minimum age
                try {
                    $birth_date = new DateTimeImmutable($mentor['date_of_birth']);
                    $today = new DateTimeImmutable('today');

                    if ($birth_date > $today) {
                        throw new Exception("Invalid birth date.");
                    }

                    $age = $birth_date->diff($today)->y;

                } catch (Throwable $e) {
                    throw new DomainException(
                        "The applicant's date of birth is invalid. Please review the application."
                    );
                }

                if ($age < 25) {
                    throw new DomainException(
                        "This applicant does not meet the minimum mentor age requirement of 25."
                    );
                }

                $current_screening = $mentor['screening_status'];

                if ($action === 'start') {

                    if ($current_screening !== 'not_started') {
                        throw new DomainException(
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
                        throw new Exception("Unable to start screening.");
                    }

                    $update->close();

                    $message = "Screening has started.";

                } elseif ($action === 'approve') {

                    if ($current_screening !== 'in_progress') {
                        throw new DomainException(
                            "Only applicants undergoing screening can be approved."
                        );
                    }

                    // Record screening approval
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
                        throw new Exception("Unable to approve mentor screening.");
                    }

                    $update->close();

                    // Activate approved mentor account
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
                        throw new Exception("Unable to activate mentor account.");
                    }

                    $account->close();

                    $message = "Mentor application approved successfully.";

                } elseif ($action === 'reject') {

                    if ($current_screening !== 'in_progress') {
                        throw new DomainException(
                            "Only applicants undergoing screening can be rejected."
                        );
                    }

                    // Record screening rejection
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
                        throw new Exception("Unable to reject mentor screening.");
                    }

                    $update->close();

                    // Reject mentor account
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
                        throw new Exception("Unable to reject mentor account.");
                    }

                    $account->close();

                    $message = "Mentor application rejected.";
                }

                $conn->commit();
                $transaction_started = false;

            } catch (DomainException $e) {

                if ($transaction_started) {
                    $conn->rollback();
                    $transaction_started = false;
                }

                $error = $e->getMessage();

            } catch (Throwable $e) {

                if ($transaction_started) {
                    $conn->rollback();
                }

                error_log("Mentor screening error: " . $e->getMessage());

                $error = "Unable to process this screening request. Please try again.";
            }
        }
    }
}

// Retrieve mentor applications
try {
    $stmt = $conn->prepare(
        "SELECT u.id, u.first_name, u.last_name, u.email,
                u.date_of_birth, u.account_status,
                mp.biography, mp.screening_status,
                mp.screened_at
         FROM users u
         INNER JOIN mentor_profiles mp
             ON mp.user_id = u.id
         WHERE u.role = 'mentor'
         ORDER BY u.id DESC"
    );

    $stmt->execute();
    $mentors = $stmt->get_result();

} catch (Throwable $e) {
    error_log("Mentor list error: " . $e->getMessage());

    $mentors = false;
    $error = "Unable to load mentor applications right now.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mentor Screening | Foundation Raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/styles.css">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark px-4 py-3"
     style="background-color: #203A31;">

    <span class="navbar-brand fw-bold">
        Foundation Raiser | Mentor Screening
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

    <?php if ($message !== ''): ?>
        <div class="alert alert-success" role="alert">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!$mentors): ?>

        <div class="card shadow-sm border-0 p-4">
            <p class="mb-0">
                Mentor applications could not be loaded.
            </p>
        </div>

    <?php elseif ($mentors->num_rows === 0): ?>

        <div class="card shadow-sm border-0 p-4">
            <p class="mb-0">
                There are no mentor applications yet.
            </p>
        </div>

    <?php else: ?>

        <?php while ($mentor = $mentors->fetch_assoc()): ?>

            <?php
            $mentor_age = null;

            try {
                $dob = new DateTimeImmutable($mentor['date_of_birth']);
                $today = new DateTimeImmutable('today');

                if ($dob <= $today) {
                    $mentor_age = $dob->diff($today)->y;
                }
            } catch (Throwable $e) {
                $mentor_age = null;
            }
            ?>

            <div class="card shadow-sm border-0 p-4 mb-4">

                <div class="d-flex justify-content-between flex-wrap gap-2">

                    <h5>
                        <?= escape($mentor['first_name'] . " " . $mentor['last_name']) ?>
                    </h5>

                    <span class="badge bg-secondary">
                        <?= escape(
                            ucfirst(str_replace('_', ' ', $mentor['screening_status']))
                        ) ?>
                    </span>

                </div>

                <p class="mb-1">
                    <strong>Email:</strong>
                    <?= escape($mentor['email']) ?>
                </p>

                <p class="mb-1">
                    <strong>Date of Birth:</strong>
                    <?= escape($mentor['date_of_birth']) ?>
                </p>

                <p class="mb-1">
                    <strong>Age:</strong>

                    <?php if ($mentor_age !== null): ?>
                        <?= (int) $mentor_age ?> years
                    <?php else: ?>
                        <span class="text-danger">Invalid date of birth</span>
                    <?php endif; ?>
                </p>

                <p class="mb-3">
                    <strong>Account Status:</strong>
                    <?= escape($mentor['account_status']) ?>
                </p>

                <hr>

                <h6>Mentor Biography</h6>

                <p>
                    <?= nl2br(escape($mentor['biography'])) ?>
                </p>

                <?php if ($mentor['screened_at']): ?>
                    <p class="text-muted small">
                        Screening decision recorded:
                        <?= escape($mentor['screened_at']) ?>
                    </p>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2">

                    <?php if (
                        $mentor['screening_status'] === 'not_started' &&
                        $mentor['account_status'] === 'pending'
                    ): ?>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= escape($csrf_token) ?>">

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
                                   value="<?= escape($csrf_token) ?>">

                            <input type="hidden" name="mentor_id"
                                   value="<?= (int) $mentor['id'] ?>">

                            <input type="hidden" name="action" value="approve">

                            <button
                                type="submit"
                                class="btn btn-success"
                                onclick="return confirm('Have you completed the required screening checks and confirmed this applicant is personally known, trustworthy and suitable?');">
                                Approve Mentor
                            </button>

                        </form>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= escape($csrf_token) ?>">

                            <input type="hidden" name="mentor_id"
                                   value="<?= (int) $mentor['id'] ?>">

                            <input type="hidden" name="action" value="reject">

                            <button
                                type="submit"
                                class="btn btn-danger"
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
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}
?>
