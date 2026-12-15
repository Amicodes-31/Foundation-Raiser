
<?php
session_start();

require_once "../config/database.php";

/*
==========================================
HELPER FUNCTIONS
==========================================
*/

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function isAtLeast25($dateOfBirth)
{
    if (empty($dateOfBirth)) {
        return false;
    }

    try {
        $dob = new DateTime($dateOfBirth);
        $today = new DateTime('today');

        return $dob <= $today && $dob->diff($today)->y >= 25;

    } catch (Throwable $e) {
        return false;
    }
}

/*
==========================================
VERIFY ADMINISTRATOR ACCESS
==========================================
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$admin_id = (int) $_SESSION['user_id'];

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
    http_response_code(403);
    exit("Access denied.");
}

/*
==========================================
CREATE CSRF TOKEN
==========================================
*/

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token'])
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

/*
==========================================
PROCESS FORM SUBMISSIONS
==========================================
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? "";
    $sessionToken = $_SESSION['csrf_token'] ?? "";

    if (
        !is_string($token) ||
        !is_string($sessionToken) ||
        !hash_equals($sessionToken, $token)
    ) {
        $error = "Invalid security token. Please refresh the page.";

    } else {

        $action = $_POST['action'] ?? "";

        /*
        ==========================================
        CREATE MENTORSHIP GROUP
        ==========================================
        */

        if ($action === "create_group") {

            $group_name = trim($_POST['group_name'] ?? "");

            $mentor_id = filter_input(
                INPUT_POST,
                'mentor_id',
                FILTER_VALIDATE_INT
            );

            $start_date = $_POST['start_date'] ?? "";
            $end_date = $_POST['end_date'] ?? "";

            $start = DateTime::createFromFormat('!Y-m-d', $start_date);
            $end = DateTime::createFromFormat('!Y-m-d', $end_date);

            if ($group_name === "" || strlen($group_name) > 150) {

                $error = "Please enter a valid group name.";

            } elseif (!$mentor_id || $mentor_id < 1) {

                $error = "Please select an approved mentor.";

            } elseif (
                !$start ||
                $start->format('Y-m-d') !== $start_date ||
                !$end ||
                $end->format('Y-m-d') !== $end_date
            ) {

                $error = "Please enter valid programme dates.";

            } elseif ($end < $start) {

                $error = "The end date cannot be earlier than the start date.";

            } else {

                $transactionStarted = false;

                try {

                    $conn->begin_transaction();
                    $transactionStarted = true;

                    // Lock and verify the selected mentor.
                    $check = $conn->prepare(
                        "SELECT u.id, u.date_of_birth
                         FROM users u
                         INNER JOIN mentor_profiles mp
                         ON mp.user_id = u.id
                         WHERE u.id = ?
                         AND u.role = 'mentor'
                         AND u.account_status = 'active'
                         AND mp.screening_status = 'approved'
                         LIMIT 1
                         FOR UPDATE"
                    );

                    $check->bind_param("i", $mentor_id);
                    $check->execute();

                    $approved_mentor = $check->get_result()->fetch_assoc();
                    $check->close();

                    if (!$approved_mentor) {

                        throw new Exception(
                            "The selected mentor is not approved or active."
                        );

                    }

                    if (!isAtLeast25($approved_mentor['date_of_birth'])) {

                        throw new Exception(
                            "The selected mentor must be at least 25 years old."
                        );

                    }

                    // Create the group.
                    $stmt = $conn->prepare(
                        "INSERT INTO mentorship_groups
                        (group_name, mentor_id, start_date, end_date, group_status)
                        VALUES (?, ?, ?, ?, 'planned')"
                    );

                    $stmt->bind_param(
                        "siss",
                        $group_name,
                        $mentor_id,
                        $start_date,
                        $end_date
                    );

                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();
                    $transactionStarted = false;

                    $message = "Mentorship group created successfully.";

                } catch (Exception $e) {

                    if ($transactionStarted) {
                        $conn->rollback();
                    }

                    $error = $e->getMessage();

                } catch (Throwable $e) {

                    if ($transactionStarted) {
                        $conn->rollback();
                    }

                    error_log("Group creation error: " . $e->getMessage());

                    $error = "The group could not be created. Please try again.";
                }
            }

        /*
        ==========================================
        ASSIGN MEMBER TO A GROUP
        ==========================================
        */

        } elseif ($action === "assign_member") {

            $group_id = filter_input(
                INPUT_POST,
                'group_id',
                FILTER_VALIDATE_INT
            );

            $member_id = filter_input(
                INPUT_POST,
                'member_id',
                FILTER_VALIDATE_INT
            );

            if (
                !$group_id || $group_id < 1 ||
                !$member_id || $member_id < 1
            ) {

                $error = "Please select a group and a member.";

            } else {

                $transactionStarted = false;

                try {

                    $conn->begin_transaction();
                    $transactionStarted = true;

                    /*
                    Lock and verify the selected group.
                    */

                    $group_check = $conn->prepare(
                        "SELECT id, mentor_id, group_status
                         FROM mentorship_groups
                         WHERE id = ?
                         FOR UPDATE"
                    );

                    $group_check->bind_param("i", $group_id);
                    $group_check->execute();

                    $selected_group = $group_check->get_result()->fetch_assoc();
                    $group_check->close();

                    if (
                        !$selected_group ||
                        !in_array(
                            $selected_group['group_status'],
                            ['planned', 'active'],
                            true
                        )
                    ) {

                        throw new Exception(
                            "This group is unavailable for member assignment."
                        );

                    }

                    /*
                    Verify that the group's mentor is still approved,
                    active and at least 25 years old.
                    */

                    $mentor_check = $conn->prepare(
                        "SELECT u.id, u.date_of_birth
                         FROM users u
                         INNER JOIN mentor_profiles mp
                         ON mp.user_id = u.id
                         WHERE u.id = ?
                         AND u.role = 'mentor'
                         AND u.account_status = 'active'
                         AND mp.screening_status = 'approved'
                         LIMIT 1
                         FOR UPDATE"
                    );

                    $mentor_check->bind_param(
                        "i",
                        $selected_group['mentor_id']
                    );

                    $mentor_check->execute();

                    $group_mentor = $mentor_check->get_result()->fetch_assoc();
                    $mentor_check->close();

                    if (!$group_mentor) {

                        throw new Exception(
                            "This group does not currently have an active, approved mentor."
                        );

                    }

                    if (!isAtLeast25($group_mentor['date_of_birth'])) {

                        throw new Exception(
                            "The group's mentor must be at least 25 years old."
                        );

                    }

                    /*
                    Lock and verify the member's account.
                    */

                    $member_check = $conn->prepare(
                        "SELECT id, date_of_birth
                         FROM users
                         WHERE id = ?
                         AND role = 'member'
                         AND account_status = 'active'
                         FOR UPDATE"
                    );

                    $member_check->bind_param("i", $member_id);
                    $member_check->execute();

                    $selected_member = $member_check->get_result()->fetch_assoc();
                    $member_check->close();

                    if (!$selected_member) {

                        throw new Exception(
                            "This member does not have an active account."
                        );

                    }

                    /*
                    Verify member's age.
                    */

                    if (empty($selected_member['date_of_birth'])) {

                        throw new Exception(
                            "This member's date of birth is missing."
                        );

                    }

                    $dob = new DateTime($selected_member['date_of_birth']);
                    $today = new DateTime('today');

                    $age = $dob->diff($today)->y;

                    if ($dob > $today || $age < 13 || $age > 19) {

                        throw new Exception(
                            "Only members aged 13 to 19 can be assigned."
                        );

                    }

                    /*
                    Under-18 members must have verified guardian consent.
                    */

                    if ($age < 18) {

                        $consent_check = $conn->prepare(
                            "SELECT consent_status
                             FROM guardian_consents
                             WHERE user_id = ?
                             LIMIT 1"
                        );

                        $consent_check->bind_param("i", $member_id);
                        $consent_check->execute();

                        $consent = $consent_check->get_result()->fetch_assoc();
                        $consent_check->close();

                        if (
                            !$consent ||
                            $consent['consent_status'] !== 'verified'
                        ) {

                            throw new Exception(
                                "This member cannot be assigned until guardian consent has been verified."
                            );

                        }
                    }

                    /*
                    Prevent assignment to another unfinished group.
                    */

                    $existing_check = $conn->prepare(
                        "SELECT gm.id
                         FROM group_members gm
                         INNER JOIN mentorship_groups mg
                         ON mg.id = gm.group_id
                         WHERE gm.member_id = ?
                         AND gm.membership_status = 'active'
                         AND mg.group_status IN ('planned', 'active')
                         LIMIT 1"
                    );

                    $existing_check->bind_param("i", $member_id);
                    $existing_check->execute();

                    $existing_assignment = $existing_check->get_result()->fetch_assoc();
                    $existing_check->close();

                    if ($existing_assignment) {

                        throw new Exception(
                            "This member is already assigned to an unfinished mentorship group."
                        );

                    }

                    /*
                    NO FIXED GROUP CAPACITY.

                    Groups can have 2, 5, 10 or more members.
                    There is no maximum number of members.
                    */

                    /*
                    Add the member to the group.
                    */

                    $insert = $conn->prepare(
                        "INSERT INTO group_members
                        (group_id, member_id, membership_status)
                        VALUES (?, ?, 'active')"
                    );

                    $insert->bind_param("ii", $group_id, $member_id);
                    $insert->execute();
                    $insert->close();

                    $conn->commit();
                    $transactionStarted = false;

                    $message = "Member successfully assigned to the mentorship group.";

                } catch (Exception $e) {

                    if ($transactionStarted) {
                        $conn->rollback();
                    }

                    $error = $e->getMessage();

                } catch (Throwable $e) {

                    if ($transactionStarted) {
                        $conn->rollback();
                    }

                    error_log("Member assignment error: " . $e->getMessage());

                    $error = "Member assignment failed. Please try again.";
                }
            }

        } else {

            $error = "Invalid form submission.";

        }
    }
}

/*
==========================================
FETCH APPROVED MENTORS
==========================================
*/

$mentors = $conn->query(
    "SELECT u.id, u.first_name, u.last_name
     FROM users u
     INNER JOIN mentor_profiles mp ON mp.user_id = u.id
     WHERE u.role = 'mentor'
     AND u.account_status = 'active'
     AND mp.screening_status = 'approved'
     ORDER BY u.first_name ASC"
);

/*
==========================================
FETCH AVAILABLE GROUPS
==========================================
*/

$available_groups = $conn->query(
    "SELECT id, group_name
     FROM mentorship_groups
     WHERE group_status IN ('planned', 'active')
     ORDER BY group_name ASC"
);

/*
==========================================
FETCH ACTIVE MEMBERS
==========================================
*/

$members = $conn->query(
    "SELECT id, first_name, last_name, date_of_birth
     FROM users
     WHERE role = 'member'
     AND account_status = 'active'
     ORDER BY first_name ASC"
);

/*
==========================================
FETCH ALL GROUPS
==========================================
*/

$groups = $conn->query(
    "SELECT mg.id, mg.group_name, mg.start_date,
            mg.end_date, mg.group_status,
            u.first_name, u.last_name
     FROM mentorship_groups mg
     INNER JOIN users u ON mg.mentor_id = u.id
     ORDER BY mg.id DESC"
);

/*
Check whether the page queries succeeded.
*/

if (!$mentors || !$available_groups || !$members || !$groups) {

    error_log("Group management page query failed: " . $conn->error);

    http_response_code(500);
    exit("Unable to load group management information. Please try again.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mentorship Groups | Foundation Raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/styles.css">

</head>

<body class="bg-light">

<nav class="navbar navbar-dark px-4 py-3"
     style="background-color: #203A31;">

    <span class="navbar-brand fw-bold">
        Foundation Raiser | Groups
    </span>

    <a href="dashboard.php" class="btn btn-outline-light btn-sm">
        Admin Dashboard
    </a>

</nav>

<div class="container py-5">

    <h2 class="mb-2">Mentorship Group Management</h2>

    <p class="text-muted mb-4">
        Create groups, assign approved mentors and add eligible young members.
    </p>

    <?php if ($message !== ""): ?>

        <div class="alert alert-success">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ""): ?>

        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>

    <?php endif; ?>


    <!-- CREATE GROUP -->

    <div class="card shadow-sm border-0 p-4 mb-5">

        <h4 class="mb-4">Create a Mentorship Group</h4>

        <?php if ($mentors->num_rows > 0): ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="create_group">

                <div class="mb-3">

                    <label class="form-label">Group Name</label>

                    <input type="text"
                           name="group_name"
                           class="form-control"
                           maxlength="150"
                           required>

                </div>

                <div class="mb-3">

                    <label class="form-label">Select Approved Mentor</label>

                    <select name="mentor_id" class="form-select" required>

                        <option value="">Choose a mentor</option>

                        <?php while ($mentor = $mentors->fetch_assoc()): ?>

                            <option value="<?= (int) $mentor['id'] ?>">

                                <?= e(
                                    $mentor['first_name'] . " " . $mentor['last_name']
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="row">

                    <div class="col-md-6 mb-3">

                        <label class="form-label">Start Date</label>

                        <input type="date"
                               name="start_date"
                               class="form-control"
                               required>

                    </div>

                    <div class="col-md-6 mb-3">

                        <label class="form-label">End Date</label>

                        <input type="date"
                               name="end_date"
                               class="form-control"
                               required>

                    </div>

                </div>

                <div class="alert alert-info small">
                    Newly created groups will have a planned status.
                    There is no fixed minimum or maximum group size.
                </div>

                <button type="submit" class="btn btn-brand">
                    Create Group
                </button>

            </form>

        <?php else: ?>

            <div class="alert alert-warning mb-0">
                No approved mentors are available.
            </div>

        <?php endif; ?>

    </div>


    <!-- ASSIGN MEMBER -->

    <div class="card shadow-sm border-0 p-4 mb-5">

        <h4 class="mb-3">Assign a Young Member</h4>

        <p class="text-muted">
            Select an eligible member and the mentorship group they should join.
        </p>

        <?php if ($available_groups->num_rows > 0 && $members->num_rows > 0): ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="assign_member">

                <div class="mb-3">

                    <label class="form-label">Select Mentorship Group</label>

                    <select name="group_id" class="form-select" required>

                        <option value="">Choose a group</option>

                        <?php while ($group_option = $available_groups->fetch_assoc()): ?>

                            <option value="<?= (int) $group_option['id'] ?>">

                                <?= e($group_option['group_name']) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label class="form-label">Select Young Member</label>

                    <select name="member_id" class="form-select" required>

                        <option value="">Choose a member</option>

                        <?php while ($member = $members->fetch_assoc()): ?>

                            <option value="<?= (int) $member['id'] ?>">

                                <?= e(
                                    $member['first_name'] . " " . $member['last_name']
                                ) ?>

                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>

                <div class="alert alert-info small">

                    Groups can have any number of members. There is no fixed
                    group capacity limit. Members under 18 must have verified
                    guardian consent before assignment.

                </div>

                <button type="submit" class="btn btn-brand">
                    Assign Member
                </button>

            </form>

        <?php else: ?>

            <div class="alert alert-warning mb-0">
                You need at least one available group and one active member.
            </div>

        <?php endif; ?>

    </div>


    <!-- EXISTING GROUPS AND ASSIGNED MEMBERS -->

    <div class="card shadow-sm border-0 p-4">

        <h4 class="mb-4">Existing Mentorship Groups</h4>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead class="table-light">

                    <tr>

                        <th>Group Name</th>
                        <th>Assigned Mentor</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>

                    </tr>

                </thead>

                <tbody>

                    <?php if ($groups->num_rows > 0): ?>

                        <?php while ($group = $groups->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= e($group['group_name']) ?>
                                </td>

                                <td>
                                    <?= e(
                                        $group['first_name'] . " " . $group['last_name']
                                    ) ?>
                                </td>

                                <td>
                                    <?= e($group['start_date']) ?>
                                </td>

                                <td>
                                    <?= e($group['end_date']) ?>
                                </td>

                                <td>

                                    <span class="badge bg-secondary">

                                        <?= e(ucfirst($group['group_status'])) ?>

                                    </span>

                                </td>

                            </tr>

                            <?php
                            // Fetch members belonging to this group.

                            $group_id_for_members = (int) $group['id'];

                            $assigned = $conn->prepare(
                                "SELECT u.first_name, u.last_name,
                                        gm.membership_status
                                 FROM group_members gm
                                 INNER JOIN users u
                                 ON u.id = gm.member_id
                                 WHERE gm.group_id = ?
                                 ORDER BY u.first_name ASC"
                            );

                            $assigned->bind_param(
                                "i",
                                $group_id_for_members
                            );

                            $assigned->execute();

                            $assigned_members = $assigned->get_result();
                            ?>

                            <tr>

                                <td colspan="5" class="bg-light">

                                    <strong>Assigned Young Members</strong>

                                    <?php if ($assigned_members->num_rows > 0): ?>

                                        <ul class="mb-0 mt-2">

                                            <?php while (
                                                $assigned_member = $assigned_members->fetch_assoc()
                                            ): ?>

                                                <li>

                                                    <?= e(
                                                        $assigned_member['first_name'] . " " .
                                                        $assigned_member['last_name']
                                                    ) ?>

                                                    <small class="text-muted">

                                                        (<?= e(
                                                            $assigned_member['membership_status']
                                                        ) ?>)

                                                    </small>

                                                </li>

                                            <?php endwhile; ?>

                                        </ul>

                                    <?php else: ?>

                                        <p class="text-muted mb-0 mt-2">
                                            No young members assigned yet.
                                        </p>

                                    <?php endif; ?>

                                </td>

                            </tr>

                            <?php $assigned->close(); ?>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="5" class="text-center text-muted py-4">

                                No mentorship groups have been created yet.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
