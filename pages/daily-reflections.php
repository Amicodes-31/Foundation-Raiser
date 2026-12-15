
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

date_default_timezone_set("Africa/Lagos");

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? '';

// Confirm the user's account and access permissions.
if ($userRole === 'member') {

    $accessStmt = $conn->prepare(
        "SELECT id
         FROM users
         WHERE id = ?
         AND role = 'member'
         AND account_status = 'active'
         LIMIT 1"
    );

} elseif ($userRole === 'mentor') {

    $accessStmt = $conn->prepare(
        "SELECT u.id
         FROM users u
         INNER JOIN mentor_profiles mp ON mp.user_id = u.id
         WHERE u.id = ?
         AND u.role = 'mentor'
         AND u.account_status = 'active'
         AND mp.screening_status = 'approved'
         LIMIT 1"
    );

} else {
    http_response_code(403);
    exit("Access denied. This page is available to active members and approved mentors.");
}

$accessStmt->bind_param("i", $userId);
$accessStmt->execute();
$authorizedUser = $accessStmt->get_result()->fetch_assoc();
$accessStmt->close();

if (!$authorizedUser) {
    http_response_code(403);
    exit("Your account does not currently have permission to access daily reflections.");
}

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Retrieve published reflections only.
// Draft and scheduled reflections remain private.
$reflectionStmt = $conn->prepare(
    "SELECT
        id,
        title,
        bible_reference,
        bible_verse,
        reflection_text,
        reflection_question,
        daily_action,
        prayer,
        published_at
     FROM daily_reflections
     WHERE status = 'published'
     ORDER BY published_at DESC, id DESC
     LIMIT 100"
);

$reflectionStmt->execute();
$reflections = $reflectionStmt->get_result();

$reflectionCount = $reflections->num_rows;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daily Reflections | Foundation Raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        :root {
            --forest: #203A31;
            --gold: #D7C69B;
            --cream: #F5F3ED;
        }

        body {
            background: var(--cream);
            color: var(--forest);
            font-family: Arial, sans-serif;
        }

        .hero {
            background: var(--forest);
            color: white;
            padding: 45px 0;
        }

        .hero p {
            color: #e5e9e5;
            max-width: 650px;
        }

        .reflection-card {
            background: white;
            border-radius: 14px;
            padding: 28px;
            margin-bottom: 25px;
            border: 1px solid #e7e0d2;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
        }

        .reflection-date {
            color: #8a713e;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .reflection-title {
            color: var(--forest);
            font-weight: 700;
        }

        .bible-box {
            background: #f5f3ed;
            border-left: 4px solid var(--gold);
            padding: 18px;
            margin: 18px 0 25px;
            border-radius: 5px;
        }

        .section-heading {
            color: var(--forest);
            font-size: 16px;
            font-weight: 700;
            margin-top: 22px;
            margin-bottom: 8px;
        }

        .reflection-content {
            line-height: 1.8;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .prayer-box {
            background: #203A31;
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-top: 22px;
        }

        .prayer-box h6 {
            color: var(--gold);
            font-weight: 700;
        }

        .empty-state {
            background: white;
            border-radius: 12px;
            padding: 45px 25px;
            text-align: center;
        }

        .footer {
            background: var(--forest);
            color: white;
            padding: 20px 0;
            margin-top: 40px;
            text-align: center;
        }

        .back-link {
            color: var(--forest);
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            color: #8a713e;
        }
    </style>
</head>

<body>

<header class="hero">
    <div class="container">
        <p class="text-uppercase small mb-2">
            Foundation Raiser
        </p>

        <h1 class="fw-bold">Daily Reflections</h1>

        <p class="mb-0">
            Take a moment each day to grow in faith, discover God's truth
            and become all He created you to be.
        </p>
    </div>
</header>

<main class="container py-4">

    <div class="mb-4">
        <a href="../index.php" class="back-link">
            &larr; Back to Home
        </a>
    </div>

    <div class="mb-4">
        <h4 class="fw-bold">Your Daily Time with God</h4>

        <p class="text-muted">
            Read, reflect, pray and put God's Word into practice.
        </p>

        <span class="badge text-bg-success">
            <?= (int) $reflectionCount ?> published reflection<?= $reflectionCount === 1 ? '' : 's' ?>
        </span>
    </div>

    <?php if ($reflectionCount > 0): ?>

        <?php while ($reflection = $reflections->fetch_assoc()): ?>

            <?php
                $publishedDate = 'Date not available';

                if (!empty($reflection['published_at'])) {
                    try {
                        $date = new DateTimeImmutable(
                            $reflection['published_at'],
                            new DateTimeZone('UTC')
                        );

                        $publishedDate = $date
                            ->setTimezone(new DateTimeZone('Africa/Lagos'))
                            ->format('l, d F Y');
                    } catch (Throwable $e) {
                        $publishedDate = 'Date not available';
                    }
                }
            ?>

            <article class="reflection-card">

                <div class="reflection-date">
                    <?= escape($publishedDate) ?>
                </div>

                <h3 class="reflection-title">
                    <?= escape($reflection['title']) ?>
                </h3>

                <div class="bible-box">

                    <strong>
                        <?= escape($reflection['bible_reference']) ?>
                    </strong>

                    <?php if (!empty($reflection['bible_verse'])): ?>
                        <div class="reflection-content mt-2">
                            <?= escape($reflection['bible_verse']) ?>
                        </div>
                    <?php endif; ?>

                </div>

                <h5 class="section-heading">
                    Reflection
                </h5>

                <div class="reflection-content">
                    <?= escape($reflection['reflection_text']) ?>
                </div>

                <h5 class="section-heading">
                    Take a Moment to Reflect
                </h5>

                <div class="reflection-content">
                    <?= escape($reflection['reflection_question']) ?>
                </div>

                <h5 class="section-heading">
                    Today's Action
                </h5>

                <div class="reflection-content">
                    <?= escape($reflection['daily_action']) ?>
                </div>

                <div class="prayer-box">

                    <h6>Let's Pray</h6>

                    <div class="reflection-content">
                        <?= escape($reflection['prayer']) ?>
                    </div>

                    <p class="mb-0 mt-3 fw-semibold">
                        Amen.
                    </p>

                </div>

            </article>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty-state">

            <h4 class="fw-bold mb-3">
                Your reflections are coming soon.
            </h4>

            <p class="text-muted mb-0">
                There are no published daily reflections yet.
                Please check back again.
            </p>

        </div>

    <?php endif; ?>

</main>

<footer class="footer">
    <div class="container">
        <p class="mb-1 fw-semibold">Foundation Raiser</p>

        <small>
            Faith. Friendship. Growth. Purpose.
        </small>
    </div>
</footer>

</body>
</html>

<?php
$reflectionStmt->close();
?>
