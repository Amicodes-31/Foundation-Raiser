
<?php
session_start();

require_once "../config/database.php";

date_default_timezone_set("Africa/Lagos");

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$adminId = (int) $_SESSION['user_id'];

// Confirm that the account is still an active administrator.
$adminStmt = $conn->prepare(
    "SELECT id FROM users
     WHERE id = ? AND role = 'admin' AND account_status = 'active'
     LIMIT 1"
);
$adminStmt->bind_param("i", $adminId);
$adminStmt->execute();
$admin = $adminStmt->get_result()->fetch_assoc();
$adminStmt->close();

if (!$admin) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function sendReflectionNotifications($conn, $title) {
    $message = "A new daily reflection is available: " . $title;
    $link = "../pages/daily-reflections.php";

    $stmt = $conn->prepare(
        "INSERT INTO notifications
            (user_id, notification_type, title, message, link, created_at)
         SELECT u.id, 'daily_reflection', ?, ?, ?, UTC_TIMESTAMP()
         FROM users u
         WHERE u.account_status = 'active'
         AND (
             u.role = 'member'
             OR (
                 u.role = 'mentor'
                 AND EXISTS (
                     SELECT 1
                     FROM mentor_profiles mp
                     WHERE mp.user_id = u.id
                     AND mp.screening_status = 'approved'
                 )
             )
         )"
    );

    $stmt->bind_param("sss", $title, $message, $link);
    $stmt->execute();
    $stmt->close();
}

$message = "";
$error = "";

// Handle form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Your session token is invalid. Please refresh the page and try again.";
    } else {

        $action = $_POST['action'] ?? '';

        if ($action === 'save') {

            $id = (int) ($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $bibleReference = trim($_POST['bible_reference'] ?? '');
            $bibleVerse = trim($_POST['bible_verse'] ?? '');
            $reflectionText = trim($_POST['reflection_text'] ?? '');
            $reflectionQuestion = trim($_POST['reflection_question'] ?? '');
            $dailyAction = trim($_POST['daily_action'] ?? '');
            $prayer = trim($_POST['prayer'] ?? '');
            $publishInput = trim($_POST['scheduled_publish_at'] ?? '');
            $status = $_POST['status'] ?? 'draft';

            if (!in_array($status, ['draft', 'scheduled'], true)) {
                $status = 'draft';
            }

            if (
                $title === '' ||
                $bibleReference === '' ||
                $reflectionText === '' ||
                $reflectionQuestion === '' ||
                $dailyAction === '' ||
                $prayer === ''
            ) {
                $error = "Please complete all required fields.";
            } else {

                // Convert the selected Nigerian local time to UTC for storage.
                $publishAtUtc = null;

                if ($status === 'scheduled') {
                    try {
                        if ($publishInput === '') {
                            throw new Exception();
                        }

                        $localDate = new DateTimeImmutable(
                            $publishInput,
                            new DateTimeZone('Africa/Lagos')
                        );

                        $utcDate = $localDate->setTimezone(
                            new DateTimeZone('UTC')
                        );

                        if ($utcDate <= new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
                            throw new Exception();
                        }

                        $publishAtUtc = $utcDate->format('Y-m-d H:i:s');

                    } catch (Throwable $e) {
                        $error = "Choose a valid future publication date and time.";
                    }
                }

                if ($error === '') {
                    try {
                        if ($id > 0) {

                            $checkStmt = $conn->prepare(
                                "SELECT status FROM daily_reflections WHERE id = ? LIMIT 1"
                            );
                            $checkStmt->bind_param("i", $id);
                            $checkStmt->execute();
                            $existing = $checkStmt->get_result()->fetch_assoc();
                            $checkStmt->close();

                            if (!$existing) {
                                throw new Exception("The reflection could not be found.");
                            }

                            if ($existing['status'] === 'published') {
                                throw new Exception(
                                    "Published reflections cannot be edited from this form."
                                );
                            }

                            $stmt = $conn->prepare(
                                "UPDATE daily_reflections
                                 SET title = ?,
                                     bible_reference = ?,
                                     bible_verse = ?,
                                     reflection_text = ?,
                                     reflection_question = ?,
                                     daily_action = ?,
                                     prayer = ?,
                                     scheduled_publish_at = ?,
                                     status = ?,
                                     updated_at = UTC_TIMESTAMP()
                                 WHERE id = ?"
                            );

                            $stmt->bind_param(
                                "sssssssssi",
                                $title,
                                $bibleReference,
                                $bibleVerse,
                                $reflectionText,
                                $reflectionQuestion,
                                $dailyAction,
                                $prayer,
                                $publishAtUtc,
                                $status,
                                $id
                            );

                            $stmt->execute();
                            $stmt->close();

                            $message = "Reflection updated successfully.";

                        } else {

                            $stmt = $conn->prepare(
                                "INSERT INTO daily_reflections
                                    (
                                        title,
                                        bible_reference,
                                        bible_verse,
                                        reflection_text,
                                        reflection_question,
                                        daily_action,
                                        prayer,
                                        scheduled_publish_at,
                                        status,
                                        created_by,
                                        created_at,
                                        updated_at
                                    )
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())"
                            );

                            $stmt->bind_param(
                                "sssssssssi",
                                $title,
                                $bibleReference,
                                $bibleVerse,
                                $reflectionText,
                                $reflectionQuestion,
                                $dailyAction,
                                $prayer,
                                $publishAtUtc,
                                $status,
                                $adminId
                            );

                            $stmt->execute();
                            $stmt->close();

                            $message = "Reflection saved successfully.";
                        }

                    } catch (Throwable $e) {
                        $error = $e->getMessage();
                    }
                }
            }
        }

        // Publish a saved reflection immediately.
        elseif ($action === 'publish') {

            $id = (int) ($_POST['id'] ?? 0);

            try {
                $conn->begin_transaction();

                $stmt = $conn->prepare(
                    "SELECT title, status
                     FROM daily_reflections
                     WHERE id = ?
                     FOR UPDATE"
                );
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $reflection = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$reflection) {
                    throw new Exception("Reflection not found.");
                }

                if ($reflection['status'] !== 'published') {

                    $updateStmt = $conn->prepare(
                        "UPDATE daily_reflections
                         SET status = 'published',
                             published_at = UTC_TIMESTAMP(),
                             scheduled_publish_at = NULL,
                             updated_at = UTC_TIMESTAMP()
                         WHERE id = ?"
                    );
                    $updateStmt->bind_param("i", $id);
                    $updateStmt->execute();
                    $updateStmt->close();

                    sendReflectionNotifications($conn, $reflection['title']);
                }

                $conn->commit();
                $message = "Reflection published successfully.";

            } catch (Throwable $e) {
                $conn->rollback();
                $error = "Could not publish the reflection: " . $e->getMessage();
            }
        }

        // Archive a reflection.
        elseif ($action === 'archive') {

            $id = (int) ($_POST['id'] ?? 0);

            $stmt = $conn->prepare(
                "UPDATE daily_reflections
                 SET status = 'archived',
                     updated_at = UTC_TIMESTAMP()
                 WHERE id = ?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($stmt->affected_rows >= 0) {
                $message = "Reflection archived.";
            }

            $stmt->close();
        }
    }
}

// Load reflection for editing.
$editReflection = null;
$editId = (int) ($_GET['edit'] ?? 0);

if ($editId > 0) {
    $stmt = $conn->prepare(
        "SELECT * FROM daily_reflections
         WHERE id = ? AND status != 'published'
         LIMIT 1"
    );
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $editReflection = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Load all reflections.
$reflections = $conn->query(
    "SELECT dr.*, u.first_name, u.last_name
     FROM daily_reflections dr
     LEFT JOIN users u ON dr.created_by = u.id
     ORDER BY dr.created_at DESC"
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Reflection Centre | Foundation Raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #F5F3ED;
            color: #203A31;
        }

        .header {
            background: #203A31;
            color: white;
            padding: 28px 0;
        }

        .main-card {
            background: white;
            border: 1px solid #e6e0d2;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 25px;
        }

        .btn-primary-custom {
            background: #203A31;
            color: white;
            border: none;
        }

        .btn-primary-custom:hover {
            background: #315849;
            color: white;
        }

        .gold-text {
            color: #9b7837;
        }

        .form-label {
            font-weight: 600;
        }

        .reflection-card {
            background: white;
            border: 1px solid #e6e0d2;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 16px;
        }

        .status {
            display: inline-block;
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #eee;
        }

        .status-published {
            background: #dceee2;
            color: #205b35;
        }

        .status-scheduled {
            background: #fff0cf;
            color: #795616;
        }

        .status-archived {
            background: #e5e5e5;
            color: #555;
        }

        .status-draft {
            background: #e5edf5;
            color: #31516d;
        }
    </style>
</head>

<body>

<header class="header">
    <div class="container">
        <h2 class="mb-1">Daily Reflection Centre</h2>
        <p class="mb-0">
            Prepare and manage daily Bible reflections for the Foundation Raiser community.
        </p>
    </div>
</header>

<main class="container py-4">

    <div class="mb-3">
        <a href="dashboard.php" class="text-decoration-none gold-text">
            &larr; Back to Admin Dashboard
        </a>
    </div>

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

    <section class="main-card">
        <h4 class="mb-3">
            <?= $editReflection ? 'Edit Reflection' : 'Create a Daily Reflection' ?>
        </h4>

        <p class="text-muted">
            Prepare reflections in advance. Scheduled publication times are entered
            in Nigerian time (Africa/Lagos).
        </p>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= escape($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="id"
                   value="<?= (int) ($editReflection['id'] ?? 0) ?>">

            <div class="mb-3">
                <label class="form-label">Reflection Title *</label>
                <input type="text" name="title" class="form-control"
                       required maxlength="255"
                       value="<?= escape($editReflection['title'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Bible Reference *</label>
                <input type="text" name="bible_reference" class="form-control"
                       required
                       placeholder="Example: Proverbs 3:5–6"
                       value="<?= escape($editReflection['bible_reference'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Bible Verse</label>
                <textarea name="bible_verse" class="form-control" rows="3"
                          placeholder="Enter the Bible verse here"><?= escape($editReflection['bible_verse'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Reflection Write-up *</label>
                <textarea name="reflection_text" class="form-control" rows="6"
                          required><?= escape($editReflection['reflection_text'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Personal Reflection Question *</label>
                <textarea name="reflection_question" class="form-control"
                          rows="2" required><?= escape($editReflection['reflection_question'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Daily Action *</label>
                <textarea name="daily_action" class="form-control"
                          rows="2" required><?= escape($editReflection['daily_action'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Short Prayer *</label>
                <textarea name="prayer" class="form-control"
                          rows="3" required><?= escape($editReflection['prayer'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Publication Schedule</label>

                <input type="datetime-local"
                       name="scheduled_publish_at"
                       class="form-control"
                       value="<?php
                           if (!empty($editReflection['scheduled_publish_at'])) {
                               $scheduledLocal = new DateTimeImmutable(
                                   $editReflection['scheduled_publish_at'],
                                   new DateTimeZone('UTC')
                               );

                               echo escape(
                                   $scheduledLocal
                                       ->setTimezone(new DateTimeZone('Africa/Lagos'))
                                       ->format('Y-m-d\TH:i')
                               );
                           }
                       ?>">

                <small class="text-muted">
                    The daily reflection schedule should be set for 5:00 AM.
                    Choose a future date and time when scheduling.
                </small>
            </div>

            <div class="mb-3">
                <label class="form-label">Save As</label>

                <select name="status" class="form-select">
                    <option value="draft"
                        <?= ($editReflection['status'] ?? '') === 'draft' ? 'selected' : '' ?>>
                        Draft
                    </option>

                    <option value="scheduled"
                        <?= ($editReflection['status'] ?? '') === 'scheduled' ? 'selected' : '' ?>>
                        Scheduled
                    </option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary-custom px-4">
                <?= $editReflection ? 'Update Reflection' : 'Save Reflection' ?>
            </button>

            <?php if ($editReflection): ?>
                <a href="daily-reflections.php"
                   class="btn btn-outline-secondary ms-2">
                    Cancel Editing
                </a>
            <?php endif; ?>
        </form>
    </section>

    <section class="main-card">
        <h4 class="mb-3">Reflection Records</h4>

        <?php if ($reflections && $reflections->num_rows > 0): ?>

            <?php while ($reflection = $reflections->fetch_assoc()): ?>

                <div class="reflection-card">

                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <h5><?= escape($reflection['title']) ?></h5>

                        <span class="status status-<?= escape($reflection['status']) ?>">
                            <?= ucfirst(escape($reflection['status'])) ?>
                        </span>
                    </div>

                    <p class="mb-1">
                        <strong>Bible reference:</strong>
                        <?= escape($reflection['bible_reference']) ?>
                    </p>

                    <p class="text-muted small mb-2">
                        Created by:
                        <?= escape(trim(($reflection['first_name'] ?? '') . ' ' . ($reflection['last_name'] ?? ''))) ?>
                    </p>

                    <?php if (!empty($reflection['scheduled_publish_at'])): ?>
                        <?php
                            $displayDate = new DateTimeImmutable(
                                $reflection['scheduled_publish_at'],
                                new DateTimeZone('UTC')
                            );
                            $displayDate = $displayDate->setTimezone(
                                new DateTimeZone('Africa/Lagos')
                            );
                        ?>
                        <p class="small">
                            <strong>Scheduled for:</strong>
                            <?= escape($displayDate->format('d M Y, h:i A')) ?>
                            (Nigeria time)
                        </p>
                    <?php endif; ?>

                    <?php if ($reflection['status'] !== 'published'): ?>
                        <a href="daily-reflections.php?edit=<?= (int) $reflection['id'] ?>"
                           class="btn btn-sm btn-outline-success">
                            Edit
                        </a>
                    <?php endif; ?>

                    <?php if ($reflection['status'] === 'draft' || $reflection['status'] === 'scheduled'): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token"
                                   value="<?= escape($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="publish">
                            <input type="hidden" name="id"
                                   value="<?= (int) $reflection['id'] ?>">

                            <button type="submit"
                                    class="btn btn-sm btn-primary-custom"
                                    onclick="return confirm('Publish this reflection now?');">
                                Publish Now
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($reflection['status'] !== 'archived'): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token"
                                   value="<?= escape($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="archive">
                            <input type="hidden" name="id"
                                   value="<?= (int) $reflection['id'] ?>">

                            <button type="submit"
                                    class="btn btn-sm btn-outline-danger"
                                    onclick="return confirm('Archive this reflection?');">
                                Archive
                            </button>
                        </form>
                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="text-muted mb-0">
                No reflections have been created yet.
            </p>

        <?php endif; ?>
    </section>

</main>

</body>
</html>
