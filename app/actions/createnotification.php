<?php
/*
|--------------------------------------------------------------------------
| Send / delete an announcement
|--------------------------------------------------------------------------
| Every form on Create Announcements posts here (?page=createnotification):
|   action=create -> the "Send Announcement" button on the main page
|   action=delete -> the confirm form on the Delete Announcement page
|
| How an announcement is stored
| -----------------------------
| The notifications table holds ONE row per user, so an announcement is
| copied to every account with status = 'Active'. Each copy also gets a
| notification_reads row with status = 'Unread'. The header badge counts
| unread notification_reads rows for the logged-in user, so that is what
| makes the badge appear on every member's header straight after sending.
|
| Only an admin may run this, and only through a real form post.
*/

require_once __DIR__ . '/../config/conn.php';

// ---- Guard: form post only -------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=createnotifications');
    exit;
}

// ---- Guard: must be logged in ---------------------------------------------
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// ---- Guard: admins only (roles are stored lowercase in the DB) ------------
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

/*
|--------------------------------------------------------------------------
| Small redirect helper
|--------------------------------------------------------------------------
| Post/Redirect/Get: the browser always finishes back on the announcements
| page, so refreshing it does not send the same announcement twice.
|
| $msg   -> green "it worked" line
| $error -> red line (validation problem)
| $old   -> the text the admin typed, put back into the textarea
*/
function backToNotifications(string $msg = '', string $error = '', string $old = ''): void
{
    $_SESSION['notify_msg']   = $msg;
    $_SESSION['notify_error'] = $error;
    $_SESSION['notify_old']   = $old;
    header('Location: /RWDD2507/public/?page=createnotifications');
    exit;
}

$action = $_POST['action'] ?? '';

/*
|--------------------------------------------------------------------------
| CREATE -> copy the announcement to every active account
|--------------------------------------------------------------------------
*/
if ($action === 'create') {

    // Keep the typed text (trimmed) so a validation error does not erase it.
    $content = trim($_POST['content'] ?? '');

    // The field is required.
    if ($content === '') {
        backToNotifications('', 'Please write the announcement before sending it.', $content);
    }

    // notifications.content is varchar(255), so longer text would be cut off.
    if (strlen($content) > 255) {
        backToNotifications('', 'The announcement must be 255 characters or fewer.', $content);
    }

    /*
     * Who receives it: every account that can actually log in. Accounts that
     * were deleted (status = 'Inactive') or banned are skipped.
     */
    $usersStmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE status = 'Active'");
    mysqli_stmt_execute($usersStmt);
    $usersResult = mysqli_stmt_get_result($usersStmt);

    $recipients = [];
    while ($row = mysqli_fetch_assoc($usersResult)) {
        $recipients[] = (int) $row['user_id'];
    }
    mysqli_stmt_close($usersStmt);

    // Nothing to send to: tell the admin instead of saving a hidden row.
    if (!$recipients) {
        backToNotifications('', 'There are no active accounts to send this to.', $content);
    }

    // One timestamp for the whole batch, so the copies can be grouped later.
    $sentAt = date('Y-m-d H:i:s');

    // Prepared once, run once per user.
    $insertNotification = mysqli_prepare($conn,
        "INSERT INTO notifications (user_id, content, date_sent) VALUES (?, ?, ?)");
    $insertRead = mysqli_prepare($conn,
        "INSERT INTO notification_reads (notification_id, user_id, status) VALUES (?, ?, 'Unread')");

    // A transaction means a half-sent announcement is rolled back, not stored.
    mysqli_begin_transaction($conn);
    $saved = true;

    foreach ($recipients as $userId) {

        // The announcement itself for this user.
        mysqli_stmt_bind_param($insertNotification, "iss", $userId, $content, $sentAt);
        if (!mysqli_stmt_execute($insertNotification)) {
            $saved = false;
            break;
        }

        // The id just created, used by the matching read row.
        $notificationId = (int) mysqli_insert_id($conn);

        // "Unread" is what makes the bell badge show up for that user.
        mysqli_stmt_bind_param($insertRead, "ii", $notificationId, $userId);
        if (!mysqli_stmt_execute($insertRead)) {
            $saved = false;
            break;
        }
    }

    mysqli_stmt_close($insertNotification);
    mysqli_stmt_close($insertRead);

    if (!$saved) {
        mysqli_rollback($conn);
        backToNotifications('', 'The announcement could not be saved. Please try again.', $content);
    }

    mysqli_commit($conn);

    $count = count($recipients);
    backToNotifications('Announcement sent to ' . $count . ' active account' . ($count === 1 ? '' : 's') . '.');
}

/*
|--------------------------------------------------------------------------
| DELETE -> remove every copy of one announcement
|--------------------------------------------------------------------------
| Sent by the confirm form on the Delete Announcement page. All the copies
| share the same text and the same send time, so those two values identify
| the announcement; the id in the form is only used to look them up.
*/
if ($action === 'delete') {

    $notificationId = (int) ($_POST['notification_id'] ?? 0);

    // ---- Find the announcement behind that id -------------------------------
    $findStmt = mysqli_prepare($conn,
        "SELECT content, date_sent FROM notifications WHERE notification_id = ? LIMIT 1");
    mysqli_stmt_bind_param($findStmt, "i", $notificationId);
    mysqli_stmt_execute($findStmt);
    $announcement = mysqli_fetch_assoc(mysqli_stmt_get_result($findStmt));
    mysqli_stmt_close($findStmt);

    // Unknown / already deleted id: back to the list instead of an error page.
    if (!$announcement) {
        backToNotifications('That announcement no longer exists.');
    }

    $content = $announcement['content'];
    $sentAt  = $announcement['date_sent'];

    mysqli_begin_transaction($conn);

    /*
     * Read rows go first: notification_reads.notification_id has a foreign
     * key to notifications, so the parent rows cannot be removed while the
     * children still point at them.
     */
    $deleteReads = mysqli_prepare($conn,
        "DELETE nr FROM notification_reads nr
         JOIN notifications n ON n.notification_id = nr.notification_id
         WHERE n.content = ? AND n.date_sent = ?");
    mysqli_stmt_bind_param($deleteReads, "ss", $content, $sentAt);
    $readsOk = mysqli_stmt_execute($deleteReads);
    mysqli_stmt_close($deleteReads);

    // Then the announcement copies themselves, for every recipient.
    $deleteCopies = mysqli_prepare($conn,
        "DELETE FROM notifications WHERE content = ? AND date_sent = ?");
    mysqli_stmt_bind_param($deleteCopies, "ss", $content, $sentAt);
    $copiesOk = mysqli_stmt_execute($deleteCopies);
    mysqli_stmt_close($deleteCopies);

    if (!$readsOk || !$copiesOk) {
        mysqli_rollback($conn);
        backToNotifications('', 'The announcement could not be deleted. Please try again.');
    }

    mysqli_commit($conn);
    backToNotifications('Announcement deleted.');
}

// Any other action value: nothing to do.
backToNotifications();
