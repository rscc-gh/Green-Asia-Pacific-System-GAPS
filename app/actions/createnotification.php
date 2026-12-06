<?php
// every form on create announcements posts here:
//   action=create -> the send announcement button on the main page
//   action=delete -> the confirm form on the delete announcement page
//
// how an announcement is stored: the notifications table keeps one row per
// user, so an announcement is copied to every active account, and each copy
// gets a notification_reads row marked unread. the header badge counts those
// unread rows, which is why the bell lights up straight after sending.
//
// only an admin may run this, and only through a real form post.

require_once __DIR__ . '/../config/conn.php';

// only a real form post is allowed here, so a plain link does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=createnotifications');
    exit;
}

// nobody is logged in, so send them to the login page
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// admins only. roles are saved in lowercase, so everyone else goes back to
// their dashboard
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// sends the browser back to the announcements page, so a refresh does not
// send the same announcement twice.
// $msg is the green line, $error the red one, and $old puts the typed text
// back into the box
function backToNotifications(string $msg = '', string $error = '', string $old = ''): void
{
    $_SESSION['notify_msg']   = $msg;
    $_SESSION['notify_error'] = $error;
    $_SESSION['notify_old']   = $old;
    header('Location: /RWDD2507/public/?page=createnotifications');
    exit;
}

$action = $_POST['action'] ?? '';

// create: copies the announcement to every active account
if ($action === 'create') {

    // keeps the typed text so a validation error does not erase it
    $content = trim($_POST['content'] ?? '');

    // the box cannot be empty
    if ($content === '') {
        backToNotifications('', 'Please write the announcement before sending it.', $content);
    }

    // the content column holds 255 characters, so longer text would be cut off
    if (strlen($content) > 255) {
        backToNotifications('', 'The announcement must be 255 characters or fewer.', $content);
    }

    // who gets it: every account that can still log in, so inactive and
    // banned ones are skipped
    $usersStmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE status = 'Active'");
    mysqli_stmt_execute($usersStmt);
    $usersResult = mysqli_stmt_get_result($usersStmt);

    $recipients = [];
    while ($row = mysqli_fetch_assoc($usersResult)) {
        $recipients[] = (int) $row['user_id'];
    }
    mysqli_stmt_close($usersStmt);

    // nobody to send to, so say so instead of saving hidden rows
    if (!$recipients) {
        backToNotifications('', 'There are no active accounts to send this to.', $content);
    }

    // one timestamp for the whole batch, so the copies can be grouped later
    $sentAt = date('Y-m-d H:i:s');

    // prepared once and run once per user
    $insertNotification = mysqli_prepare($conn,
        "INSERT INTO notifications (user_id, content, date_sent) VALUES (?, ?, ?)");
    $insertRead = mysqli_prepare($conn,
        "INSERT INTO notification_reads (notification_id, user_id, status) VALUES (?, ?, 'Unread')");

    // a transaction means a half sent announcement is rolled back, not stored
    mysqli_begin_transaction($conn);
    $saved = true;

    foreach ($recipients as $userId) {

        // the announcement itself for this user
        mysqli_stmt_bind_param($insertNotification, "iss", $userId, $content, $sentAt);
        if (!mysqli_stmt_execute($insertNotification)) {
            $saved = false;
            break;
        }

        // the id just created, used by the matching read row
        $notificationId = (int) mysqli_insert_id($conn);

        // unread is what makes the bell badge show up for that user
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

// delete: removes every copy of one announcement. this is what the confirm
// form on the delete page sends. all the copies share the same text and send
// time, so those two values identify the announcement
if ($action === 'delete') {

    $notificationId = (int) ($_POST['notification_id'] ?? 0);

    // finds the announcement behind that id
    $findStmt = mysqli_prepare($conn,
        "SELECT content, date_sent FROM notifications WHERE notification_id = ? LIMIT 1");
    mysqli_stmt_bind_param($findStmt, "i", $notificationId);
    mysqli_stmt_execute($findStmt);
    $announcement = mysqli_fetch_assoc(mysqli_stmt_get_result($findStmt));
    mysqli_stmt_close($findStmt);

    // unknown or already deleted id, so back to the list instead of an error page
    if (!$announcement) {
        backToNotifications('That announcement no longer exists.');
    }

    $content = $announcement['content'];
    $sentAt  = $announcement['date_sent'];

    mysqli_begin_transaction($conn);

    // the read rows go first: notification_reads points at notifications with
    // a foreign key, so a parent row cannot go while a child still points at it
    $deleteReads = mysqli_prepare($conn,
        "DELETE nr FROM notification_reads nr
         JOIN notifications n ON n.notification_id = nr.notification_id
         WHERE n.content = ? AND n.date_sent = ?");
    mysqli_stmt_bind_param($deleteReads, "ss", $content, $sentAt);
    $readsOk = mysqli_stmt_execute($deleteReads);
    mysqli_stmt_close($deleteReads);

    // then the announcement copies themselves, one per recipient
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

// any other action value has nothing to do
backToNotifications();
