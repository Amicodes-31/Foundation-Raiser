
<?php
session_start();

require_once "../config/database.php";

// Check administrator access
if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Confirm that the admin account is active
$userId = (int) $_SESSION['user_id'];

$adminQuery = $conn->prepare(
    "SELECT account_status FROM users WHERE id = ? AND role = 'admin'"
);
$adminQuery->bind_param("i", $userId);
$adminQuery->execute();
$adminResult = $adminQuery->get_result();
$admin = $adminResult->fetch_assoc();
$adminQuery->close();

if (!$admin || $admin['account_status'] !== 'active') {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$message = "";
$error = "";

// Default form values
$guidance = [
    'id' => '',
    'title' => '',
    'learning_objectives' => '',
    'teaching_instructions' => '',
    'discussion_questions' => '',
    'bible_references' => '',
    'practical_activities' => '',
    'session_date' => '',
    'session_start_time' => '',
    'google_meet_link' => '',
    'announcements' => '',
    'status' => 'draft'
];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $error = "Security verification failed. Please refresh the page.";
    } else {

        $action = $_POST['action'] ?? '';

        // Archive existing guidance
        if ($action === 'archive') {

            $guidanceId = (int)($_POST['guidance_id'] ?? 0);

            $stmt = $conn->prepare(
                "UPDATE mentor_guidance
                 SET status = 'archived'
                 WHERE id = ?"
            );

            $stmt->bind_param("i", $guidanceId);

            if ($stmt->execute() && $stmt->affected_rows >= 0) {
                $message = "Mentorship guidance archived successfully.";
            } else {
                $error = "Unable to archive this guidance.";
            }

            $stmt->close();

        } else {

            // Collect guidance information
            $guidanceId = (int)($_POST['guidance_id'] ?? 0);

            $title = trim($_POST['title'] ?? '');
            $objectives = trim($_POST['learning_objectives'] ?? '');
            $instructions = trim($_POST['teaching_instructions'] ?? '');
            $questions = trim($_POST['discussion_questions'] ?? '');
            $bible = trim($_POST['bible_references'] ?? '');
            $activities = trim($_POST['practical_activities'] ?? '');
            $sessionDate = $_POST['session_date'] ?? '';
            $startTime = $_POST['session_start_time'] ?? '';
            $meetLink = trim($_POST['google_meet_link'] ?? '');
            $announcements = trim($_POST['announcements'] ?? '');

            $saveStatus = $_POST['save_status'] ?? 'draft';

            if (!in_array($saveStatus, ['draft', 'published'], true)) {
                $saveStatus = 'draft';
            }

            // Validate required fields
            if (
                $title === '' ||
                $objectives === '' ||
                $instructions === '' ||
                $sessionDate === '' ||
                $startTime === ''
            ) {
                $error = "Please complete the title, objectives, instructions, session date and start time.";
            } elseif (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sessionDate) ||
                !checkdate(
                    (int)substr($sessionDate, 5, 2),
                    (int)substr($sessionDate, 8, 2),
                    (int)substr($sessionDate, 0, 4)
                )
            ) {
                $error = "Please enter a valid session date.";
            } elseif (
                !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $startTime)
            ) {
                $error = "Please enter a valid session start time.";
            } elseif (
                $meetLink !== '' &&
                (
                    !filter_var($meetLink, FILTER_VALIDATE_URL) ||
                    !str_starts_with($meetLink, 'https://')
                )
            ) {
                $error = "Please enter a valid secure Google Meet link.";
            } else {

                // Every mentorship class lasts exactly 60 minutes.
                $startTimestamp = strtotime($startTime);
                $endTimestamp = $startTimestamp + 3600;
                $endTime = date('H:i:s', $endTimestamp);
                $startTimeForDatabase = date('H:i:s', $startTimestamp);

                $publishedAt = null;

                if ($saveStatus === 'published') {
                    $publishedAt = date('Y-m-d H:i:s');
                }

                if ($guidanceId > 0) {

                    // Update existing guidance
                    if ($saveStatus === 'published') {

                        $stmt = $conn->prepare(
                            "UPDATE mentor_guidance SET
                                title = ?,
                                learning_objectives = ?,
                                teaching_instructions = ?,
                                discussion_questions = ?,
                                bible_references = ?,
                                practical_activities = ?,
                                session_date = ?,
                                session_start_time = ?,
                                session_end_time = ?,
                                google_meet_link = ?,
                                announcements = ?,
                                status = 'published',
                                published_at = COALESCE(published_at, ?)
                             WHERE id = ?"
                        );

                        $stmt->bind_param(
                            "ssssssssssssi",
                            $title,
                            $objectives,
                            $instructions,
                            $questions,
                            $bible,
                            $activities,
                            $sessionDate,
                            $startTimeForDatabase,
                            $endTime,
                            $meetLink,
                            $announcements,
                            $publishedAt,
                            $guidanceId
                        );

                    } else {

                        $stmt = $conn->prepare(
                            "UPDATE mentor_guidance SET
                                title = ?,
                                learning_objectives = ?,
                                teaching_instructions = ?,
                                discussion_questions = ?,
                                bible_references = ?,
                                practical_activities = ?,
                                session_date = ?,
                                session_start_time = ?,
                                session_end_time = ?,
                                google_meet_link = ?,
                                announcements = ?,
                                status = 'draft'
                             WHERE id = ?"
                        );

                        $stmt->bind_param(
                            "sssssssssssi",
                            $title,
                            $objectives,
                            $instructions,
                            $questions,
                            $bible,
                            $activities,
                            $sessionDate,
                            $startTimeForDatabase,
                            $endTime,
                            $meetLink,
                            $announcements,
                            $guidanceId
                        );
                    }

                    if ($stmt->execute()) {
                        $message = $saveStatus === 'published'
                            ? "Mentorship guidance published successfully."
                            : "Mentorship guidance saved as a draft.";
                    } else {
                        $error = "Unable to update mentorship guidance.";
                    }

                    $stmt->close();

                } else {

                    // Create new guidance
                    $stmt = $conn->prepare(
                        "INSERT INTO mentor_guidance (
                            title,
                            learning_objectives,
                            teaching_instructions,
                            discussion_questions,
                            bible_references,
                            practical_activities,
                            session_date,
                            session_start_time,
                            session_end_time,
                            google_meet_link,
                            announcements,
                            status,
                            created_by,
                            published_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "ssssssssssssiss",
                        $title,
                        $objectives,
                        $instructions,
                        $questions,
                        $bible,
                        $activities,
                        $sessionDate,
                        $startTimeForDatabase,
                        $endTime,
                        $meetLink,
                        $announcements,
                        $saveStatus,
                        $userId,
                        $publishedAt
                    );

                    if ($stmt->execute()) {
                        $message = $saveStatus === 'published'
                            ? "Mentorship guidance published successfully."
                            : "Mentorship guidance saved as a draft.";
                    } else {
                        $error = "Unable to create mentorship guidance.";
                    }

                    $stmt->close();
                }
            }
        }
    }
}

// Load guidance for editing
if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM mentor_guidance WHERE id = ?"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $guidance = $result->fetch_assoc();
    }

    $stmt->close();
}

// Load all guidance records
$guidanceList = $conn->query(
    "SELECT g.*,
        u.first_name,
        u.last_name,
        (SELECT COUNT(*)
         FROM mentor_guidance_acknowledgements a
         WHERE a.guidance_id = g.id) AS acknowledgement_count,
        (SELECT COUNT(*)
         FROM mentor_session_reports r
         WHERE r.guidance_id = g.id) AS report_count
     FROM mentor_guidance g
     LEFT JOIN users u ON g.created_by = u.id
     ORDER BY g.session_date DESC, g.id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mentor Guidance Centre | Foundation Raiser</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #F5F3ED;
            color: #203A31;
            font-family: Arial, sans-serif;
        }

        .top-header {
            background: #203A31;
            color: #F5F3ED;
            padding: 25px 0;
        }

        .main-container {
            max-width: 1100px;
            margin: 35px auto;
        }

        .guidance-card {
            background: #fff;
            border: 1px solid #D7C69B;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .section-heading {
            color: #203A31;
            font-weight: bold;
            border-bottom: 1px solid #D7C69B;
            padding-bottom: 10px;
            margin: 25px 0 18px;
        }

        .form-control {
            border-radius: 8px;
            padding: 11px;
        }

        .form-label {
            font-weight: 600;
        }

        .btn-green {
            background: #203A31;
            color: white;
            border: none;
        }

        .btn-green:hover {
            background: #315747;
            color: white;
        }

        .gold-text {
            color: #9A7B36;
        }

        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-draft {
            background: #eee;
            color: #555;
        }

        .status-published {
            background: #dcefe2;
            color: #205b35;
        }

        .status-archived {
            background: #f2e5d8;
            color: #80532c;
        }

        .table th {
            color: #203A31;
            background: #F5F3ED;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #777;
        }
    </style>
</head>

<body>

<header class="top-header">
    <div class="container">
        <h2>Foundation Raiser</h2>
        <p class="mb-0">Mentor Guidance Centre</p>
    </div>
</header>

<div class="container main-container">

    <div class="mb-4">
        <a href="dashboard.php" class="btn btn-outline-success btn-sm">
            &larr; Back to Admin Dashboard
        </a>
    </div>

    <h3 class="mb-2">Weekly Mentorship Guidance</h3>

    <p class="text-muted">
        Create and publish consistent weekly teaching guidance
        for all approved mentors.
    </p>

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

    <div class="guidance-card">

        <h4 class="section-heading">
            <?= !empty($guidance['id'])
                ? 'Edit Mentorship Guidance'
                : 'Create New Weekly Guidance' ?>
        </h4>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= escape($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="guidance_id"
                   value="<?= escape($guidance['id']) ?>">

            <input type="hidden" name="action" value="save">

            <div class="mb-3">
                <label class="form-label">Weekly Class Topic *</label>
                <input type="text" name="title" class="form-control"
                       required maxlength="255"
                       value="<?= escape($guidance['title']) ?>"
                       placeholder="Enter the mentorship topic">
            </div>

            <h5 class="section-heading">Teaching Preparation</h5>

            <div class="mb-3">
                <label class="form-label">Learning Objectives *</label>
                <textarea name="learning_objectives"
                          class="form-control" rows="3" required><?= escape($guidance['learning_objectives']) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Teaching Instructions *</label>
                <textarea name="teaching_instructions"
                          class="form-control" rows="4" required><?= escape($guidance['teaching_instructions']) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Discussion Questions</label>
                <textarea name="discussion_questions"
                          class="form-control" rows="3"><?= escape($guidance['discussion_questions']) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Relevant Bible References</label>
                <textarea name="bible_references"
                          class="form-control" rows="2"
                          placeholder="Example: 1 Timothy 4:12"><?= escape($guidance['bible_references']) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Practical Activities and Reflection</label>
                <textarea name="practical_activities"
                          class="form-control" rows="3"><?= escape($guidance['practical_activities']) ?></textarea>
            </div>

            <h5 class="section-heading">Weekly Class Schedule</h5>

            <div class="mb-3">
                <label class="form-label">Session Date *</label>
                <input type="date" name="session_date"
                       class="form-control" required
                       value="<?= escape($guidance['session_date']) ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Session Start Time *</label>
                <input type="time" name="session_start_time"
                       class="form-control" required
                       value="<?= escape(substr($guidance['session_start_time'], 0, 5)) ?>">
                <small class="text-muted">
                    Each mentorship class is automatically set to 60 minutes.
                </small>
            </div>

            <div class="mb-3">
                <label class="form-label">Google Meet Link</label>
                <input type="url" name="google_meet_link"
                       class="form-control"
                       value="<?= escape($guidance['google_meet_link']) ?>"
                       placeholder="https://meet.google.com/...">
            </div>

            <div class="mb-3">
                <label class="form-label">Announcements and Special Instructions</label>
                <textarea name="announcements"
                          class="form-control" rows="3"><?= escape($guidance['announcements']) ?></textarea>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">

                <button type="submit" name="save_status"
                        value="draft" class="btn btn-outline-success">
                    Save as Draft
                </button>

                <button type="submit" name="save_status"
                        value="published" class="btn btn-green"
                        onclick="return confirm('Publish this guidance for approved mentors?')">
                    Publish Guidance
                </button>

                <?php if (!empty($guidance['id'])): ?>
                    <a href="mentor-guidance.php"
                       class="btn btn-outline-secondary">
                        Cancel Editing
                    </a>
                <?php endif; ?>

            </div>

        </form>
    </div>

    <div class="guidance-card">

        <h4 class="section-heading">Published and Previous Guidance</h4>

        <div class="table-responsive">

            <table class="table table-bordered align-middle">

                <thead>
                    <tr>
                        <th>Topic</th>
                        <th>Session Date</th>
                        <th>Status</th>
                        <th>Acknowledgements</th>
                        <th>Reports</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($guidanceList && $guidanceList->num_rows > 0): ?>

                    <?php while ($item = $guidanceList->fetch_assoc()): ?>

                        <tr>
                            <td>
                                <strong><?= escape($item['title']) ?></strong>
                            </td>

                            <td><?= escape($item['session_date']) ?></td>

                            <td>
                                <span class="status status-<?= escape($item['status']) ?>">
                                    <?= escape(ucfirst($item['status'])) ?>
                                </span>
                            </td>

                            <td><?= (int)$item['acknowledgement_count'] ?></td>

                            <td><?= (int)$item['report_count'] ?></td>

                            <td>
                                <a href="mentor-guidance.php?edit=<?= (int)$item['id'] ?>"
                                   class="btn btn-sm btn-outline-success mb-1">
                                    Edit
                                </a>

                                <?php if ($item['status'] !== 'archived'): ?>

                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('Archive this guidance?')">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= escape($_SESSION['csrf_token']) ?>">

                                        <input type="hidden" name="action"
                                               value="archive">

                                        <input type="hidden" name="guidance_id"
                                               value="<?= (int)$item['id'] ?>">

                                        <button type="submit"
                                                class="btn btn-sm btn-outline-danger mb-1">
                                            Archive
                                        </button>

                                    </form>

                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            No mentorship guidance has been created yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

</div>

<footer>
    Foundation Raiser &copy; <?= date('Y') ?>
    <br>
    Faith. Friendship. Growth. Purpose.
</footer>

</body>
</html>
