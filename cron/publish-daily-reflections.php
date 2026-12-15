
<?php

/**
 * Foundation Raiser
 * Daily Reflection Automatic Publisher
 *
 * Scheduled times are stored in UTC.
 * The admin enters publication times in Africa/Lagos.
 */

require_once __DIR__ . "/../config/database.php";

date_default_timezone_set("UTC");

$publishedCount = 0;
$errorCount = 0;

try {
    // Find reflections whose scheduled publication time has arrived.
    $result = $conn->query(
        "SELECT id
         FROM daily_reflections
         WHERE status = 'scheduled'
         AND scheduled_publish_at IS NOT NULL
         AND scheduled_publish_at <= UTC_TIMESTAMP()
         ORDER BY scheduled_publish_at ASC"
    );

    if (!$result) {
        throw new Exception("Could not retrieve scheduled reflections.");
    }

    $reflectionIds = [];

    while ($row = $result->fetch_assoc()) {
        $reflectionIds[] = (int) $row['id'];
    }

    foreach ($reflectionIds as $reflectionId) {

        try {
            $conn->begin_transaction();

            // Lock the reflection so two scheduled runs cannot publish it twice.
            $stmt = $conn->prepare(
                "SELECT id, title
                 FROM daily_reflections
                 WHERE id = ?
                 AND status = 'scheduled'
                 AND scheduled_publish_at IS NOT NULL
                 AND scheduled_publish_at <= UTC_TIMESTAMP()
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $reflectionId);
            $stmt->execute();

            $reflection = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // It may already have been published by another run.
            if (!$reflection) {
                $conn->commit();
                continue;
            }

            // Publish the reflection.
            $update = $conn->prepare(
                "UPDATE daily_reflections
                 SET status = 'published',
                     published_at = UTC_TIMESTAMP(),
                     updated_at = UTC_TIMESTAMP()
                 WHERE id = ?
                 AND status = 'scheduled'"
            );

            $update->bind_param("i", $reflectionId);
            $update->execute();

            $wasPublished = ($update->affected_rows === 1);
            $update->close();

            if (!$wasPublished) {
                $conn->commit();
                continue;
            }

            // Notify active members and approved mentors.
            $notificationTitle = "Daily Reflection";
            $notificationMessage =
                "A new daily reflection is available: " . $reflection['title'];

            $notificationLink = "../pages/daily-reflections.php";

            $notification = $conn->prepare(
                "INSERT INTO notifications
                    (user_id, notification_type, title, message, link, created_at)
                 SELECT
                    u.id,
                    'daily_reflection',
                    ?,
                    ?,
                    ?,
                    UTC_TIMESTAMP()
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

            $notification->bind_param(
                "sss",
                $notificationTitle,
                $notificationMessage,
                $notificationLink
            );

            $notification->execute();
            $notification->close();

            $conn->commit();

            $publishedCount++;

        } catch (Throwable $e) {

            $conn->rollback();
            $errorCount++;

            error_log(
                "Foundation Raiser reflection publishing error for ID "
                . $reflectionId . ": " . $e->getMessage()
            );
        }
    }

    echo "Daily reflection publishing completed. ";
    echo "Published: " . $publishedCount . ". ";
    echo "Errors: " . $errorCount . ".";

} catch (Throwable $e) {

    error_log(
        "Foundation Raiser scheduled publisher error: " . $e->getMessage()
    );

    echo "The publishing process encountered an error.";
}
