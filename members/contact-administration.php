
<?php
session_start();


require_once __DIR__ . "/../config/database.php";



// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Verify that the user is an active member
$stmt = $conn->prepare(
    "SELECT first_name, role, account_status
     FROM users
     WHERE id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (
    !$user ||
    $user['role'] !== 'member' ||
    $user['account_status'] !== 'active'
) {
    session_unset();
    session_destroy();

    header("Location: ../login.php");
    exit;
}

// Generate CSRF security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

$categories = [
    'general_enquiry' => 'General Enquiry',
    'personal_concern' => 'Personal Concern',
    'mentor_concern' => 'Concern About a Mentor',
    'member_concern' => 'Concern About Another Member',
    'safeguarding' => 'Safeguarding or Safety Concern',
    'technical_issue' => 'Technical Issue',
    'other' => 'Other'
];

$message = '';
$message_class = '';

// Handle submitted messages
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submitted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submitted_token) ||
        !hash_equals($csrf_token, $submitted_token)
    ) {
        $message = 'Your session could not be verified. Please refresh the page and try again.';
        $message_class = 'danger';

    } else {

        $action = $_POST['action'] ?? '';

        // Start a new conversation
        if ($action === 'new_conversation') {

            $subject = trim($_POST['subject'] ?? '');
            $category = $_POST['category'] ?? '';
            $message_body = trim($_POST['message'] ?? '');

            if (
                $subject === '' ||
                $message_body === '' ||
                !array_key_exists($category, $categories)
            ) {
                $message = 'Please complete all fields correctly.';
                $message_class = 'danger';

            } elseif (strlen($subject) > 255) {
                $message = 'Your subject must not exceed 255 characters.';
                $message_class = 'danger';

            } else {

                $conn->begin_transaction();

                try {

                    $conversation_stmt = $conn->prepare(
                        "INSERT INTO admin_conversations
                         (member_id, subject, category)
                         VALUES (?, ?, ?)"
                    );

                    $conversation_stmt->bind_param(
                        "iss",
                        $user_id,
                        $subject,
                        $category
                    );

                    $conversation_stmt->execute();

                    $conversation_id = $conn->insert_id;

                    $conversation_stmt->close();

                    $message_stmt = $conn->prepare(
                        "INSERT INTO admin_messages
                         (conversation_id, sender_id, sender_role, message)
                         VALUES (?, ?, 'member', ?)"
                    );

                    $message_stmt->bind_param(
                        "iis",
                        $conversation_id,
                        $user_id,
                        $message_body
                    );

                    $message_stmt->execute();
                    $message_stmt->close();

                    $conn->commit();

                    header(
                        "Location: contact-administration.php?conversation=" .
                        $conversation_id . "&sent=1"
                    );
                    exit;

                } catch (Throwable $e) {

                    $conn->rollback();

                    error_log(
                        "Contact administration error: " . $e->getMessage()
                    );

                    $message = 'Your message could not be sent. Please try again.';
                    $message_class = 'danger';
                }
            }
        }

        // Reply to an existing conversation
        elseif ($action === 'send_reply') {

            $conversation_id = filter_var(
                $_POST['conversation_id'] ?? '',
                FILTER_VALIDATE_INT
            );

            $reply = trim($_POST['message'] ?? '');

            if (!$conversation_id || $reply === '') {

                $message = 'Please enter a valid reply.';
                $message_class = 'danger';

            } else {

                // Confirm that this conversation belongs to this member
                $check_stmt = $conn->prepare(
                    "SELECT id, status
                     FROM admin_conversations
                     WHERE id = ? AND member_id = ?
                     LIMIT 1"
                );

                $check_stmt->bind_param(
                    "ii",
                    $conversation_id,
                    $user_id
                );

                $check_stmt->execute();

                $conversation = $check_stmt->get_result()->fetch_assoc();
                $check_stmt->close();

                if (!$conversation) {

                    $message = 'Conversation not found.';
                    $message_class = 'danger';

                } elseif ($conversation['status'] === 'resolved') {

                    $message = 'This conversation has been resolved and cannot receive further replies.';
                    $message_class = 'warning';

                } else {

                    $reply_stmt = $conn->prepare(
                        "INSERT INTO admin_messages
                         (conversation_id, sender_id, sender_role, message)
                         VALUES (?, ?, 'member', ?)"
                    );

                    $reply_stmt->bind_param(
                        "iis",
                        $conversation_id,
                        $user_id,
                        $reply
                    );

                    if ($reply_stmt->execute()) {

                        header(
                            "Location: contact-administration.php?conversation=" .
                            $conversation_id . "&replied=1"
                        );
                        exit;

                    } else {

                        $message = 'Your reply could not be sent. Please try again.';
                        $message_class = 'danger';
                    }

                    $reply_stmt->close();
                }
            }
        }
    }
}

// Display success messages
if (isset($_GET['sent'])) {
    $message = 'Your message has been sent successfully.';
    $message_class = 'success';
} elseif (isset($_GET['replied'])) {
    $message = 'Your reply has been sent successfully.';
    $message_class = 'success';
}

// Get this member's conversations only
$history_stmt = $conn->prepare(
    "SELECT id, subject, category, status, created_at, updated_at
     FROM admin_conversations
     WHERE member_id = ?
     ORDER BY updated_at DESC"
);

$history_stmt->bind_param("i", $user_id);
$history_stmt->execute();

$conversations = $history_stmt->get_result();

// Get selected conversation, if requested
$selected_conversation = null;
$conversation_messages = null;

if (isset($_GET['conversation'])) {

    $selected_id = filter_var(
        $_GET['conversation'],
        FILTER_VALIDATE_INT
    );

    if ($selected_id) {

        $selected_stmt = $conn->prepare(
            "SELECT id, subject, category, status, created_at
             FROM admin_conversations
             WHERE id = ? AND member_id = ?
             LIMIT 1"
        );

        $selected_stmt->bind_param(
            "ii",
            $selected_id,
            $user_id
        );

        $selected_stmt->execute();

        $selected_conversation = $selected_stmt->get_result()->fetch_assoc();
        $selected_stmt->close();

        if ($selected_conversation) {

            $messages_stmt = $conn->prepare(
                "SELECT m.message, m.sender_role, m.created_at,
                        u.first_name, u.last_name
                 FROM admin_messages m
                 INNER JOIN users u ON u.id = m.sender_id
                 WHERE m.conversation_id = ?
                 ORDER BY m.created_at ASC, m.id ASC"
            );

            $messages_stmt->bind_param("i", $selected_id);
            $messages_stmt->execute();

            $conversation_messages = $messages_stmt->get_result();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Contact Administration | Foundation Raiser</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .main-green {
            background-color: #203A31;
        }

        .message-member {
            background-color: #e8f1ec;
            border-radius: 12px;
            padding: 15px;
            margin-left: auto;
            max-width: 85%;
        }

        .message-admin {
            background-color: #f1f1f1;
            border-radius: 12px;
            padding: 15px;
            margin-right: auto;
            max-width: 85%;
        }

        .message-time {
            font-size: 12px;
            color: #6c757d;
        }
    </style>

</head>

<body class="bg-light">

<nav class="navbar navbar-dark main-green px-4 py-3">

    <span class="navbar-brand fw-bold">
        Foundation Raiser
    </span>

    <a href="dashboard.php" class="btn btn-outline-light btn-sm">
        Back to Dashboard
    </a>

</nav>

<div class="container py-5">

    <h2 class="mb-2">
        Contact Administration
    </h2>

    <p class="text-muted">
        You can speak directly with the Foundation Raiser administration
        about questions, concerns or matters that require attention.
    </p>

    <?php if ($message !== ''): ?>

        <div class="alert alert-<?= htmlspecialchars($message_class) ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <!-- SAFEGUARDING INFORMATION -->

    <div class="alert alert-warning">

        <h5>Important Safety Information</h5>

        <p class="mb-2">
            Your messages are intended for the member and authorised
            administration personnel. However, if someone's safety
            is at risk, information may need to be shared with
            appropriate safeguarding personnel.
        </p>

        <p class="mb-0">
            If you or someone else is in immediate danger, contact
            a trusted adult or the appropriate local emergency
            services immediately. This messaging system is not
            an emergency service.
        </p>

    </div>


    <!-- NEW CONVERSATION FORM -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body p-4">

            <h4 class="mb-3">
                Start a New Conversation
            </h4>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($csrf_token) ?>">

                <input type="hidden" name="action"
                    value="new_conversation">

                <div class="mb-3">

                    <label for="subject" class="form-label">
                        Subject
                    </label>

                    <input
                        type="text"
                        name="subject"
                        id="subject"
                        class="form-control"
                        maxlength="255"
                        required>

                </div>

                <div class="mb-3">

                    <label for="category" class="form-label">
                        Category
                    </label>

                    <select
                        name="category"
                        id="category"
                        class="form-select"
                        required>

                        <option value="">
                            Select a category
                        </option>

                        <?php foreach ($categories as $value => $label): ?>

                            <option value="<?= htmlspecialchars($value) ?>">
                                <?= htmlspecialchars($label) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="mb-3">

                    <label for="message" class="form-label">
                        Your Message
                    </label>

                    <textarea
                        name="message"
                        id="message"
                        class="form-control"
                        rows="5"
                        required></textarea>

                </div>

                <button type="submit" class="btn btn-success">
                    Send Message
                </button>

            </form>

        </div>

    </div>


    <!-- CONVERSATION HISTORY -->

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body p-4">

            <h4 class="mb-3">
                Your Previous Conversations
            </h4>

            <?php if ($conversations->num_rows > 0): ?>

                <div class="table-responsive">

                    <table class="table table-bordered align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>Subject</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php while ($conversation = $conversations->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($conversation['subject']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $categories[$conversation['category']]
                                            ?? 'Other'
                                        ) ?>
                                    </td>

                                    <td>

                                        <?php
                                        $status_class = 'bg-secondary';

                                        if ($conversation['status'] === 'open') {
                                            $status_class = 'bg-success';
                                        } elseif ($conversation['status'] === 'in_progress') {
                                            $status_class = 'bg-warning text-dark';
                                        } elseif ($conversation['status'] === 'resolved') {
                                            $status_class = 'bg-secondary';
                                        }
                                        ?>

                                        <span class="badge <?= $status_class ?>">
                                            <?= htmlspecialchars(
                                                ucwords(str_replace(
                                                    '_',
                                                    ' ',
                                                    $conversation['status']
                                                ))
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <a
                                            href="contact-administration.php?conversation=<?= (int) $conversation['id'] ?>"
                                            class="btn btn-outline-success btn-sm">

                                            View Conversation

                                        </a>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <p class="text-muted mb-0">
                    You have not started any conversations with administration yet.
                </p>

            <?php endif; ?>

        </div>

    </div>


    <!-- SELECTED CONVERSATION -->

    <?php if ($selected_conversation): ?>

        <div class="card shadow-sm border-0">

            <div class="card-body p-4">

                <h4>
                    <?= htmlspecialchars($selected_conversation['subject']) ?>
                </h4>

                <p class="text-muted">
                    Conversation #<?= (int) $selected_conversation['id'] ?>
                </p>

                <hr>

                <?php if ($conversation_messages->num_rows > 0): ?>

                    <?php while ($msg = $conversation_messages->fetch_assoc()): ?>

                        <div class="mb-3">

                            <div class="<?= $msg['sender_role'] === 'member'
                                ? 'message-member'
                                : 'message-admin' ?>">

                                <strong>
                                    <?= $msg['sender_role'] === 'member'
                                        ? 'You'
                                        : 'Foundation Raiser Administration' ?>
                                </strong>

                                <p class="mb-2 mt-2">
                                    <?= nl2br(htmlspecialchars(
                                        $msg['message'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    )) ?>
                                </p>

                                <span class="message-time">
                                    <?= htmlspecialchars(
                                        date(
                                            'd M Y, h:i A',
                                            strtotime($msg['created_at'])
                                        )
                                    ) ?>
                                </span>

                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php endif; ?>

                <?php if ($selected_conversation['status'] !== 'resolved'): ?>

                    <hr>

                    <h5>Send a Reply</h5>

                    <form method="POST">

                        <input type="hidden" name="csrf_token"
                            value="<?= htmlspecialchars($csrf_token) ?>">

                        <input type="hidden" name="action"
                            value="send_reply">

                        <input type="hidden" name="conversation_id"
                            value="<?= (int) $selected_conversation['id'] ?>">

                        <div class="mb-3">

                            <textarea
                                name="message"
                                class="form-control"
                                rows="4"
                                placeholder="Write your reply..."
                                required></textarea>

                        </div>

                        <button type="submit" class="btn btn-success">
                            Send Reply
                        </button>

                    </form>

                <?php else: ?>

                    <div class="alert alert-secondary mb-0">
                        This conversation has been marked as resolved.
                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php elseif (isset($_GET['conversation'])): ?>

        <div class="alert alert-warning">
            That conversation could not be found.
        </div>

    <?php endif; ?>

</div>

</body>
</html>
