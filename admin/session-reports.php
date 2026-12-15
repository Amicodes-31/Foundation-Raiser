
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

date_default_timezone_set('Africa/Lagos');

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatDateTime($value) {
    if (empty($value)) {
        return "Not available";
    }

    try {
        return (new DateTimeImmutable($value))->format('d M Y, g:i A');
    } catch (Throwable $e) {
        return "Not available";
    }
}

// Admin access control
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

try {
    $adminStmt = $conn->prepare(
        "SELECT account_status
         FROM users
         WHERE id = ? AND role = 'admin'
         LIMIT 1"
    );

    $adminStmt->bind_param("i", $userId);
    $adminStmt->execute();
    $admin = $adminStmt->get_result()->fetch_assoc();
    $adminStmt->close();

    if (!$admin || $admin['account_status'] !== 'active') {
        session_destroy();
        header("Location: ../login.php");
        exit;
    }

    // Count approved mentors
    $mentorResult = $conn->query(
        "SELECT COUNT(*) AS total
         FROM users u
         INNER JOIN mentor_profiles mp ON mp.user_id = u.id
         WHERE u.role = 'mentor'
         AND u.account_status = 'active'
         AND mp.screening_status = 'approved'"
    );

    $approvedMentors = (int)$mentorResult->fetch_assoc()['total'];

    // Count published and archived guidance
    $guidanceResult = $conn->query(
        "SELECT COUNT(*) AS total
         FROM mentor_guidance
         WHERE status IN ('published', 'archived')"
    );

    $totalGuidance = (int)$guidanceResult->fetch_assoc()['total'];

    // Count reports
    $reportResult = $conn->query(
        "SELECT COUNT(*) AS total
         FROM mentor_session_reports"
    );

    $totalReports = (int)$reportResult->fetch_assoc()['total'];

    // Count guidance acknowledgements
    $ackResult = $conn->query(
        "SELECT COUNT(*) AS total
         FROM mentor_guidance_acknowledgements"
    );

    $totalAcknowledgements = (int)$ackResult->fetch_assoc()['total'];

    // Retrieve guidance acknowledgement summary
    $guidanceStmt = $conn->prepare(
        "SELECT
            g.id,
            g.title,
            g.session_date,
            g.status,
            COUNT(DISTINCT a.mentor_id) AS acknowledged_count
         FROM mentor_guidance g
         LEFT JOIN mentor_guidance_acknowledgements a
            ON a.guidance_id = g.id
         WHERE g.status IN ('published', 'archived')
         GROUP BY g.id, g.title, g.session_date, g.status
         ORDER BY g.session_date DESC, g.id DESC"
    );

    $guidanceStmt->execute();
    $guidanceRecords = $guidanceStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $guidanceStmt->close();

    // Retrieve individual acknowledgement records
    $ackDetailStmt = $conn->prepare(
        "SELECT
            a.acknowledged_at,
            g.title,
            g.session_date,
            u.first_name,
            u.last_name
         FROM mentor_guidance_acknowledgements a
         INNER JOIN mentor_guidance g ON g.id = a.guidance_id
         INNER JOIN users u ON u.id = a.mentor_id
         INNER JOIN mentor_profiles mp ON mp.user_id = u.id
         WHERE u.role = 'mentor'
         AND u.account_status = 'active'
         AND mp.screening_status = 'approved'
         ORDER BY a.acknowledged_at DESC"
    );

    $ackDetailStmt->execute();
    $acknowledgementRecords = $ackDetailStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $ackDetailStmt->close();

    // Retrieve session reports
    $reportStmt = $conn->prepare(
        "SELECT
            r.id,
            r.session_summary,
            r.attendance_count,
            r.discussion_feedback,
            r.follow_up_actions,
            r.safeguarding_concern,
            r.submitted_at,
            u.first_name,
            u.last_name,
            g.title AS guidance_title,
            g.session_date,
            mg.group_name
         FROM mentor_session_reports r
         INNER JOIN users u ON u.id = r.mentor_id
         INNER JOIN mentor_guidance g ON g.id = r.guidance_id
         INNER JOIN mentorship_groups mg ON mg.id = r.group_id
         ORDER BY r.submitted_at DESC"
    );

    $reportStmt->execute();
    $reports = $reportStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $reportStmt->close();

} catch (Throwable $e) {
    error_log("Foundation Raiser session reports error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to load the session reports centre. Please try again later.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Session Reports | Foundation Raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/styles.css">

    <style>
        body {
            background: #F5F3ED;
            color: #203A31;
        }

        .top-header {
            background: #203A31;
            color: #fff;
            padding: 25px 0;
        }

        .main-container {
            max-width: 1200px;
            margin: 35px auto;
        }

        .dashboard-card {
            background: #fff;
            border: 1px solid #e8e1d0;
            border-radius: 12px;
            padding: 22px;
            height: 100%;
        }

        .stat-number {
            font-size: 30px;
            font-weight: bold;
            color: #203A31;
        }

        .section-heading {
            font-weight: bold;
            color: #203A31;
            border-bottom: 1px solid #D7C69B;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .report-card {
            background: #fff;
            border: 1px solid #e8e1d0;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 20px;
        }

        .detail-box {
            background: #faf9f5;
            padding: 14px;
            border-radius: 8px;
            margin-top: 12px;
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

        .table th {
            background: #203A31;
            color: #fff;
        }

        .concern-box {
            background: #fff0e8;
            border: 1px solid #d69b79;
            padding: 14px;
            border-radius: 8px;
        }
    </style>

</head>

<body>

<header class="top-header">
    <div class="container">
        <h2 class="fw-bold">Foundation Raiser</h2>
        <p class="mb-0">Mentor Session Reports Centre</p>
    </div>
</header>

<div class="container main-container">

    <a href="dashboard.php" class="btn btn-outline-success btn-sm mb-4">
        &larr; Back to Admin Dashboard
    </a>

    <h3 class="fw-bold mb-2">Mentor Reports and Acknowledgements</h3>

    <p class="text-muted mb-4">
        Monitor weekly guidance acknowledgements and review reports
        submitted by approved mentors.
    </p>

    <!-- SUMMARY CARDS -->

    <div class="row g-3 mb-5">

        <div class="col-md-3 col-6">
            <div class="dashboard-card">
                <p class="text-muted mb-1">Approved Mentors</p>
                <div class="stat-number"><?= $approvedMentors ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="dashboard-card">
                <p class="text-muted mb-1">Guidance Records</p>
                <div class="stat-number"><?= $totalGuidance ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="dashboard-card">
                <p class="text-muted mb-1">Acknowledgements</p>
                <div class="stat-number"><?= $totalAcknowledgements ?></div>
            </div>
        </div>

        <div class="col-md-3 col-6">
            <div class="dashboard-card">
                <p class="text-muted mb-1">Session Reports</p>
                <div class="stat-number"><?= $totalReports ?></div>
            </div>
        </div>

    </div>

    <!-- ACKNOWLEDGEMENT SUMMARY -->

    <section class="mb-5">

        <h4 class="section-heading">
            Weekly Guidance Acknowledgement Summary
        </h4>

        <?php if (!empty($guidanceRecords)): ?>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle bg-white">

                    <thead>
                        <tr>
                            <th>Weekly Topic</th>
                            <th>Session Date</th>
                            <th>Status</th>
                            <th>Mentors Acknowledged</th>
                            <th>Mentors Yet to Acknowledge</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($guidanceRecords as $record): ?>

                            <?php
                            $acknowledged = (int)$record['acknowledged_count'];
                            $remaining = max(0, $approvedMentors - $acknowledged);
                            ?>

                            <tr>

                                <td>
                                    <strong><?= escape($record['title']) ?></strong>
                                </td>

                                <td>
                                    <?= escape($record['session_date']) ?>
                                </td>

                                <td>
                                    <span class="badge <?= $record['status'] === 'published'
                                        ? 'bg-success'
                                        : 'bg-secondary' ?>">
                                        <?= escape(ucfirst($record['status'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="text-success fw-bold">
                                        <?= $acknowledged ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="text-danger fw-bold">
                                        <?= $remaining ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="dashboard-card">
                <p class="text-muted mb-0">
                    No published or archived mentorship guidance is available yet.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <!-- INDIVIDUAL ACKNOWLEDGEMENTS -->

    <section class="mb-5">

        <h4 class="section-heading">
            Individual Mentor Acknowledgements
        </h4>

        <?php if (!empty($acknowledgementRecords)): ?>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle bg-white">

                    <thead>
                        <tr>
                            <th>Mentor</th>
                            <th>Weekly Topic</th>
                            <th>Session Date</th>
                            <th>Acknowledged On</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($acknowledgementRecords as $ack): ?>

                            <tr>

                                <td>
                                    <?= escape($ack['first_name'] . ' ' . $ack['last_name']) ?>
                                </td>

                                <td><?= escape($ack['title']) ?></td>

                                <td><?= escape($ack['session_date']) ?></td>

                                <td>
                                    <?= escape(formatDateTime($ack['acknowledged_at'])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="dashboard-card">
                <p class="text-muted mb-0">
                    No mentor acknowledgements have been recorded yet.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <!-- SESSION REPORTS -->

    <section>

        <h4 class="section-heading">
            Submitted Mentorship Session Reports
        </h4>

        <?php if (!empty($reports)): ?>

            <?php foreach ($reports as $report): ?>

                <div class="report-card">

                    <div class="d-flex flex-wrap justify-content-between gap-2">

                        <h5 class="fw-bold">
                            <?= escape($report['guidance_title']) ?>
                        </h5>

                        <span class="badge bg-success align-self-start">
                            Submitted
                        </span>

                    </div>

                    <p class="mb-1">
                        <strong>Mentor:</strong>
                        <?= escape($report['first_name'] . ' ' . $report['last_name']) ?>
                    </p>

                    <p class="mb-1">
                        <strong>Group:</strong>
                        <?= escape($report['group_name']) ?>
                    </p>

                    <p class="mb-1">
                        <strong>Class Date:</strong>
                        <?= escape($report['session_date']) ?>
                    </p>

                    <p class="mb-3">
                        <strong>Report Submitted:</strong>
                        <?= escape(formatDateTime($report['submitted_at'])) ?>
                    </p>

                    <div class="detail-box">
                        <strong>Session Summary</strong>
                        <p class="mb-0 mt-2">
                            <?= nl2br(escape($report['session_summary'])) ?>
                        </p>
                    </div>

                    <div class="detail-box">
                        <strong>Attendance</strong>
                        <p class="mb-0 mt-2">
                            <?= (int)$report['attendance_count'] ?> young people
                        </p>
                    </div>

                    <?php if (!empty($report['discussion_feedback'])): ?>

                        <div class="detail-box">
                            <strong>Discussion Feedback</strong>
                            <p class="mb-0 mt-2">
                                <?= nl2br(escape($report['discussion_feedback'])) ?>
                            </p>
                        </div>

                    <?php endif; ?>

                    <?php if (!empty($report['follow_up_actions'])): ?>

                        <div class="detail-box">
                            <strong>Follow-up Actions</strong>
                            <p class="mb-0 mt-2">
                                <?= nl2br(escape($report['follow_up_actions'])) ?>
                            </p>
                        </div>

                    <?php endif; ?>

                    <?php if (!empty($report['safeguarding_concern'])): ?>

                        <div class="concern-box mt-3">

                            <strong class="text-danger">
                                Safeguarding Follow-up Flag
                            </strong>

                            <p class="mb-0 mt-2">
                                <?= nl2br(escape($report['safeguarding_concern'])) ?>
                            </p>

                            <small class="text-muted">
                                Handle this information confidentially and
                                follow the organisation's safeguarding procedure.
                            </small>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="dashboard-card">
                <p class="text-muted mb-0">
                    No mentorship session reports have been submitted yet.
                </p>
            </div>

        <?php endif; ?>

    </section>

</div>

<footer class="text-center py-4 text-muted">
    Foundation Raiser &copy; <?= date('Y') ?>
    <br>
    Faith. Friendship. Growth. Purpose.
</footer>

</body>
</html>
