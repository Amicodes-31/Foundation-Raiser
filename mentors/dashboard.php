
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

date_default_timezone_set('Africa/Lagos');

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    if (empty($date)) {
        return "Not specified";
    }

    try {
        return (new DateTimeImmutable($date))->format('d F Y');
    } catch (Throwable $e) {
        return "Not available";
    }
}

function formatTime($time) {
    if (empty($time)) {
        return "Not specified";
    }

    try {
        return (new DateTimeImmutable($time))->format('g:i A');
    } catch (Throwable $e) {
        return "Not available";
    }
}

// Confirm login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Retrieve mentor account and profile
try {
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

} catch (Throwable $e) {
    error_log("Foundation Raiser mentor profile error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load your mentor profile. Please try again later.");
}

// Only approved and active mentors can access this dashboard
if (
    !$mentor ||
    $mentor['role'] !== 'mentor' ||
    $mentor['account_status'] !== 'active' ||
    $mentor['screening_status'] !== 'approved'
) {
    http_response_code(403);
    exit("Access denied. Your mentor account has not been approved.");
}

// Handle mentor actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $error = "Security verification failed. Please refresh the page.";

    } else {

        $action = $_POST['action'] ?? '';

        // Acknowledge published guidance
        if ($action === 'acknowledge') {

            $guidanceId = (int)($_POST['guidance_id'] ?? 0);

            try {
                $check = $conn->prepare(
                    "SELECT id
                     FROM mentor_guidance
                     WHERE id = ?
                     AND status = 'published'
                     LIMIT 1"
                );

                $check->bind_param("i", $guidanceId);
                $check->execute();

                $guidanceExists = $check->get_result()->num_rows > 0;
                $check->close();

                if (!$guidanceExists) {
                    $error = "This guidance is no longer available for acknowledgement.";
                } else {

                    $ack = $conn->prepare(
                        "INSERT IGNORE INTO mentor_guidance_acknowledgements
                         (guidance_id, mentor_id)
                         VALUES (?, ?)"
                    );

                    $ack->bind_param("ii", $guidanceId, $user_id);
                    $ack->execute();
                    $ack->close();

                    $message = "Thank you. Your acknowledgement has been recorded.";
                }

            } catch (Throwable $e) {
                error_log("Mentor guidance acknowledgement error: " . $e->getMessage());
                $error = "Unable to record your acknowledgement. Please try again.";
            }

        }

        // Submit session report
        elseif ($action === 'submit_report') {

            $guidanceId = (int)($_POST['guidance_id'] ?? 0);
            $groupId = (int)($_POST['group_id'] ?? 0);

            $summary = trim($_POST['session_summary'] ?? '');
            $attendance = filter_var(
                $_POST['attendance_count'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            );

            $feedback = trim($_POST['discussion_feedback'] ?? '');
            $followUp = trim($_POST['follow_up_actions'] ?? '');
            $safeguardingConcern = trim($_POST['safeguarding_concern'] ?? '');

            if ($summary === '') {
                $error = "Please provide a session summary.";

            } elseif ($attendance === false) {
                $error = "Please enter a valid attendance number.";

            } else {

                try {
                    // Confirm this guidance exists and is published or archived.
                    $guidanceCheck = $conn->prepare(
                        "SELECT id
                         FROM mentor_guidance
                         WHERE id = ?
                         AND status IN ('published', 'archived')
                         LIMIT 1"
                    );

                    $guidanceCheck->bind_param("i", $guidanceId);
                    $guidanceCheck->execute();

                    $validGuidance =
                        $guidanceCheck->get_result()->num_rows > 0;

                    $guidanceCheck->close();

                    // Confirm this group belongs to this mentor.
                    $groupCheck = $conn->prepare(
                        "SELECT id
                         FROM mentorship_groups
                         WHERE id = ?
                         AND mentor_id = ?
                         LIMIT 1"
                    );

                    $groupCheck->bind_param("ii", $groupId, $user_id);
                    $groupCheck->execute();

                    $validGroup =
                        $groupCheck->get_result()->num_rows > 0;

                    $groupCheck->close();

                    if (!$validGuidance || !$validGroup) {
                        $error = "The selected guidance or group is invalid.";

                    } else {

                        $report = $conn->prepare(
                            "INSERT INTO mentor_session_reports (
                                guidance_id,
                                mentor_id,
                                group_id,
                                session_summary,
                                attendance_count,
                                discussion_feedback,
                                follow_up_actions,
                                safeguarding_concern
                             )
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE
                                session_summary = VALUES(session_summary),
                                attendance_count = VALUES(attendance_count),
                                discussion_feedback = VALUES(discussion_feedback),
                                follow_up_actions = VALUES(follow_up_actions),
                                safeguarding_concern = VALUES(safeguarding_concern),
                                submitted_at = CURRENT_TIMESTAMP"
                        );

                        $report->bind_param(
                            "iiisisss",
                            $guidanceId,
                            $user_id,
                            $groupId,
                            $summary,
                            $attendance,
                            $feedback,
                            $followUp,
                            $safeguardingConcern
                        );

                        $report->execute();
                        $report->close();

                        $message = "Your mentorship session report has been submitted successfully.";
                    }

                } catch (Throwable $e) {
                    error_log("Mentor session report error: " . $e->getMessage());
                    $error = "Unable to submit your report. Please try again.";
                }
            }
        }
    }
}

// Retrieve mentorship groups assigned to this mentor
try {
    $group_stmt = $conn->prepare(
        "SELECT id, group_name, start_date, end_date, group_status
         FROM mentorship_groups
         WHERE mentor_id = ?
         ORDER BY start_date ASC"
    );

    $group_stmt->bind_param("i", $user_id);
    $group_stmt->execute();

    $groupsResult = $group_stmt->get_result();
    $groups = $groupsResult->fetch_all(MYSQLI_ASSOC);
    $group_stmt->close();

} catch (Throwable $e) {
    error_log("Foundation Raiser mentor groups error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load your mentorship groups. Please try again later.");
}

// Retrieve published and archived guidance
try {
    $guidance_stmt = $conn->prepare(
        "SELECT g.*,
            EXISTS (
                SELECT 1
                FROM mentor_guidance_acknowledgements a
                WHERE a.guidance_id = g.id
                AND a.mentor_id = ?
            ) AS acknowledged
         FROM mentor_guidance g
         WHERE g.status IN ('published', 'archived')
         ORDER BY
            CASE WHEN g.status = 'published' THEN 0 ELSE 1 END,
            g.session_date DESC,
            g.id DESC"
    );

    $guidance_stmt->bind_param("i", $user_id);
    $guidance_stmt->execute();

    $guidanceList = $guidance_stmt->get_result()
        ->fetch_all(MYSQLI_ASSOC);

    $guidance_stmt->close();

} catch (Throwable $e) {
    error_log("Foundation Raiser guidance retrieval error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load mentorship guidance. Please try again later.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mentor Dashboard | Foundation Raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/styles.css">

    <style>
        body {
            background: #F5F3ED;
            color: #203A31;
        }

        .dashboard-card {
            border: 1px solid #e8e1d0;
            border-radius: 12px;
        }

        .section-heading {
            color: #203A31;
            font-weight: 700;
        }

        .guidance-card {
            border-left: 5px solid #D7C69B;
        }

        .guidance-section {
            background: #faf9f5;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .btn-foundation {
            background: #203A31;
            color: #fff;
            border: none;
        }

        .btn-foundation:hover {
            background: #315747;
            color: #fff;
        }

        .gold-text {
            color: #987b3f;
        }

        .report-form {
            background: #f8f7f2;
            border: 1px solid #e8e1d0;
            border-radius: 10px;
            padding: 18px;
        }
    </style>

</head>

<body>

<nav class="navbar navbar-dark px-4 py-3"
     style="background-color: #203A31;">

    <span class="navbar-brand fw-bold">
        Foundation Raiser | Mentor
    </span>

    <a href="../logout.php" class="btn btn-outline-light btn-sm">
        Logout
    </a>

</nav>

<div class="container py-5">

    <?php if ($message): ?>
        <div class="alert alert-success">
            <?= escape($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= escape($error) ?>
        </div>
    <?php endif; ?>

    <!-- WELCOME SECTION -->

    <div class="card dashboard-card shadow-sm p-4 mb-4">

        <h2>
            Welcome, <?= escape($mentor['first_name']) ?>!
        </h2>

        <p class="text-muted mb-0">
            Thank you for your willingness to invest in the lives
            and growth of young people.
        </p>

    </div>

    <!-- MENTOR PROFILE -->

    <div class="card dashboard-card shadow-sm p-4 mb-4">

        <h4 class="section-heading mb-3">Your Mentor Profile</h4>

        <p>
            <strong>Full Name:</strong>
            <?= escape($mentor['first_name'] . " " . $mentor['last_name']) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= escape($mentor['email']) ?>
        </p>

        <p>
            <strong>Screening Status:</strong>
            <span class="badge bg-success">Approved</span>
        </p>

        <hr>

        <h5>Biography</h5>

        <p class="mb-0">
            <?= nl2br(escape($mentor['biography'] ?? '')) ?>
        </p>

    </div>

    <!-- MENTOR GUIDANCE CENTRE -->

    <div class="mb-4">

        <h3 class="section-heading mb-2">
            Mentor Guidance Centre
        </h3>

        <p class="text-muted">
            Your weekly teaching instructions, Bible references,
            activities and class information are provided here.
        </p>

        <?php if (!empty($guidanceList)): ?>

            <?php foreach ($guidanceList as $guidance): ?>

                <div class="card dashboard-card guidance-card shadow-sm p-4 mb-4">

                    <div class="d-flex flex-wrap justify-content-between gap-2">

                        <h4>
                            <?= escape($guidance['title']) ?>
                        </h4>

                        <?php if ($guidance['status'] === 'published'): ?>

                            <span class="badge bg-success align-self-start">
                                Current Guidance
                            </span>

                        <?php else: ?>

                            <span class="badge bg-secondary align-self-start">
                                Archived
                            </span>

                        <?php endif; ?>

                    </div>

                    <p>
                        <strong>Session Date:</strong>
                        <?= escape(formatDate($guidance['session_date'])) ?>
                    </p>

                    <p>
                        <strong>Session Time:</strong>
                        <?= escape(formatTime($guidance['session_start_time'])) ?>
                        –
                        <?= escape(formatTime($guidance['session_end_time'])) ?>
                        <span class="text-muted">(60 minutes)</span>
                    </p>

                    <?php if (!empty($guidance['google_meet_link'])): ?>

                        <p>
                            <strong>Google Meet:</strong>
                            <a href="<?= escape($guidance['google_meet_link']) ?>"
                               target="_blank"
                               rel="noopener noreferrer">
                                Join mentorship class
                            </a>
                        </p>

                    <?php endif; ?>

                    <hr>

                    <div class="guidance-section">

                        <h5>Learning Objectives</h5>

                        <p class="mb-0">
                            <?= nl2br(escape($guidance['learning_objectives'])) ?>
                        </p>

                    </div>

                    <div class="guidance-section">

                        <h5>Teaching Instructions</h5>

                        <p class="mb-0">
                            <?= nl2br(escape($guidance['teaching_instructions'])) ?>
                        </p>

                    </div>

                    <?php if (!empty($guidance['discussion_questions'])): ?>

                        <div class="guidance-section">

                            <h5>Discussion Questions</h5>

                            <p class="mb-0">
                                <?= nl2br(escape($guidance['discussion_questions'])) ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <?php if (!empty($guidance['bible_references'])): ?>

                        <div class="guidance-section">

                            <h5>Bible References</h5>

                            <p class="mb-0">
                                <?= nl2br(escape($guidance['bible_references'])) ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <?php if (!empty($guidance['practical_activities'])): ?>

                        <div class="guidance-section">

                            <h5>Practical Activities and Reflection</h5>

                            <p class="mb-0">
                                <?= nl2br(escape($guidance['practical_activities'])) ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <?php if (!empty($guidance['announcements'])): ?>

                        <div class="guidance-section">

                            <h5>Announcements and Special Instructions</h5>

                            <p class="mb-0">
                                <?= nl2br(escape($guidance['announcements'])) ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <hr>

                    <!-- GUIDANCE ACKNOWLEDGEMENT -->

                    <?php if ($guidance['acknowledged']): ?>

                        <p class="text-success mb-0">
                            <strong>
                                &#10003; You have acknowledged reading this guidance.
                            </strong>
                        </p>

                    <?php elseif ($guidance['status'] === 'published'): ?>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= escape($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action"
                                   value="acknowledge">

                            <input type="hidden" name="guidance_id"
                                   value="<?= (int)$guidance['id'] ?>">

                            <button type="submit"
                                    class="btn btn-foundation">
                                Acknowledge Guidance
                            </button>

                        </form>

                    <?php endif; ?>

                    <!-- SESSION REPORTS -->

                    <?php if (
                        in_array($guidance['status'], ['published', 'archived'], true)
                        && !empty($groups)
                    ): ?>

                        <hr>

                        <h5 class="section-heading">
                            Submit Your Mentorship Session Report
                        </h5>

                        <p class="text-muted">
                            Submit a separate report for each group you mentor.
                        </p>

                        <?php foreach ($groups as $group): ?>

                            <?php
                            $reportGroupId = (int)$group['id'];

                            $existingReport = null;

                            try {
                                $existingStmt = $conn->prepare(
                                    "SELECT session_summary, attendance_count,
                                            discussion_feedback, follow_up_actions
                                     FROM mentor_session_reports
                                     WHERE guidance_id = ?
                                     AND mentor_id = ?
                                     AND group_id = ?
                                     LIMIT 1"
                                );

                                $existingStmt->bind_param(
                                    "iii",
                                    $guidance['id'],
                                    $user_id,
                                    $reportGroupId
                                );

                                $existingStmt->execute();

                                $existingReport = $existingStmt
                                    ->get_result()
                                    ->fetch_assoc();

                                $existingStmt->close();

                            } catch (Throwable $e) {
                                error_log("Mentor report lookup error: " . $e->getMessage());
                            }
                            ?>

                            <div class="report-form mb-3">

                                <h6>
                                    <?= escape($group['group_name']) ?>
                                </h6>

                                <form method="POST">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= escape($_SESSION['csrf_token']) ?>">

                                    <input type="hidden" name="action"
                                           value="submit_report">

                                    <input type="hidden" name="guidance_id"
                                           value="<?= (int)$guidance['id'] ?>">

                                    <input type="hidden" name="group_id"
                                           value="<?= $reportGroupId ?>">

                                    <div class="mb-3">

                                        <label class="form-label">
                                            Session Summary *
                                        </label>

                                        <textarea name="session_summary"
                                                  class="form-control"
                                                  rows="3"
                                                  required><?= escape($existingReport['session_summary'] ?? '') ?></textarea>

                                    </div>

                                    <div class="mb-3">

                                        <label class="form-label">
                                            Number of Young People Present
                                        </label>

                                        <input type="number"
                                               name="attendance_count"
                                               min="0"
                                               class="form-control"
                                               value="<?= escape($existingReport['attendance_count'] ?? '0') ?>">

                                    </div>

                                    <div class="mb-3">

                                        <label class="form-label">
                                            Discussion Feedback
                                        </label>

                                        <textarea name="discussion_feedback"
                                                  class="form-control"
                                                  rows="2"><?= escape($existingReport['discussion_feedback'] ?? '') ?></textarea>

                                    </div>

                                    <div class="mb-3">

                                        <label class="form-label">
                                            Follow-up Actions
                                        </label>

                                        <textarea name="follow_up_actions"
                                                  class="form-control"
                                                  rows="2"><?= escape($existingReport['follow_up_actions'] ?? '') ?></textarea>

                                    </div>

                                    <div class="mb-3">

                                        <label class="form-label">
                                            Safeguarding Concern
                                        </label>

                                        <textarea name="safeguarding_concern"
                                                  class="form-control"
                                                  rows="2"
                                                  placeholder="If there is a concern, indicate that a private follow-up is required. Do not include sensitive personal details here."></textarea>

                                        <small class="text-danger">
                                            Urgent safeguarding concerns must be reported
                                            promptly through the designated safeguarding
                                            channel. Do not rely on this form alone.
                                        </small>

                                    </div>

                                    <button type="submit"
                                            class="btn btn-foundation">
                                        <?= $existingReport
                                            ? 'Update Session Report'
                                            : 'Submit Session Report' ?>
                                    </button>

                                </form>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="card dashboard-card shadow-sm p-4">

                <p class="text-muted mb-0">
                    No mentorship guidance has been published yet.
                    Your weekly teaching instructions will appear here
                    when the administrator publishes them.
                </p>

            </div>

        <?php endif; ?>

    </div>

    <!-- MENTORSHIP GROUPS -->

    <h3 class="section-heading mb-3">Your Mentorship Groups</h3>

    <?php if (!empty($groups)): ?>

        <?php foreach ($groups as $group): ?>

            <div class="card dashboard-card shadow-sm p-4 mb-4">

                <h4 class="mb-3">
                    <?= escape($group['group_name']) ?>
                </h4>

                <p>
                    <strong>Start Date:</strong>
                    <?= escape(formatDate($group['start_date'])) ?>
                </p>

                <p>
                    <strong>End Date:</strong>
                    <?= escape(formatDate($group['end_date'])) ?>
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
                        <?= escape(ucfirst($group['group_status'])) ?>
                    </span>
                </p>

                <hr>

                <h5 class="mb-3">Young Members in Your Group</h5>

                <?php
                $group_id = (int)$group['id'];
                $member_stmt = null;

                try {
                    $member_stmt = $conn->prepare(
                        "SELECT u.first_name, u.last_name,
                                gm.membership_status
                         FROM group_members gm
                         INNER JOIN users u ON u.id = gm.member_id
                         WHERE gm.group_id = ?
                         AND gm.membership_status = 'active'
                         ORDER BY u.first_name ASC"
                    );

                    $member_stmt->bind_param("i", $group_id);
                    $member_stmt->execute();

                    $group_members = $member_stmt->get_result();

                } catch (Throwable $e) {
                    error_log("Foundation Raiser group members error: " . $e->getMessage());
                    $group_members = false;
                }
                ?>

                <?php if ($group_members === false): ?>

                    <p class="text-danger mb-0">
                        Unable to load the members of this group.
                    </p>

                <?php elseif ($group_members->num_rows > 0): ?>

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
                                            <?= escape(
                                                $member['first_name'] . " " .
                                                $member['last_name']
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-success">
                                                <?= escape(
                                                    ucfirst($member['membership_status'])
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

                <?php
                if ($member_stmt instanceof mysqli_stmt) {
                    $member_stmt->close();
                }
                ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="card dashboard-card shadow-sm p-4">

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
