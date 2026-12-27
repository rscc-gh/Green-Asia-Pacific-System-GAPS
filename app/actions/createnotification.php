<?php
// every form on create announcements posts here:
//   action=create -> the send announcement button on the main page
//   action=delete -> the confirm form on the delete announcement page
//
// how an announcement is stored: the notifications table keeps one row for
// the whole announcement. every active account can see it, and it stays
// unread for a user until that user opens it (a notification_reads row is
// added then). the header bell shows a dot while the user has unread rows.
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

// create: saves one announcement that every active account can see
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
    // banned ones are skipped. this is only counted for the message below
    $usersStmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM users WHERE status = 'Active'");
    mysqli_stmt_execute($usersStmt);
    $count = (int) mysqli_fetch_row(mysqli_stmt_get_result($usersStmt))[0];
    mysqli_stmt_close($usersStmt);

    // nobody to send to, so do not save an announcement nobody sees
    if ($count === 0) {
        backToNotifications('', 'There are no active accounts to send this to.', $content);
    }

    // the title column is required, and admin announcements have no title box
    $title = 'Announcement';
    $senderId = (int) $_SESSION['user_id'];
    $sentAt = date('Y-m-d H:i:s');

    // user_id is the admin who sent it. no read rows are added, so the
    // announcement starts as unread for every account
    $insert = mysqli_prepare($conn,
        "INSERT INTO notifications (user_id, title, content, date_sent) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($insert, "isss", $senderId, $title, $content, $sentAt);
    $saved = mysqli_stmt_execute($insert);
    mysqli_stmt_close($insert);

    if (!$saved) {
        backToNotifications('', 'The announcement could not be saved. Please try again.', $content);
    }

    backToNotifications('Announcement sent to ' . $count . ' active account' . ($count === 1 ? '' : 's') . '.');
}

// delete: removes one announcement and its read rows. this is what the
// confirm form on the delete page sends
if ($action === 'delete') {

    $notificationId = (int) ($_POST['notification_id'] ?? 0);

    // finds the announcement behind that id
    $findStmt = mysqli_prepare($conn,
        "SELECT notification_id FROM notifications WHERE notification_id = ? LIMIT 1");
    mysqli_stmt_bind_param($findStmt, "i", $notificationId);
    mysqli_stmt_execute($findStmt);
    $announcement = mysqli_fetch_assoc(mysqli_stmt_get_result($findStmt));
    mysqli_stmt_close($findStmt);

    // unknown or already deleted id, so back to the list instead of an error page
    if (!$announcement) {
        backToNotifications('That announcement no longer exists.');
    }

    mysqli_begin_transaction($conn);

    // the read rows go first: notification_reads points at notifications with
    // a foreign key, so the announcement cannot go while a child still points at it
    $deleteReads = mysqli_prepare($conn,
        "DELETE FROM notification_reads WHERE notification_id = ?");
    mysqli_stmt_bind_param($deleteReads, "i", $notificationId);
    $readsOk = mysqli_stmt_execute($deleteReads);
    mysqli_stmt_close($deleteReads);

    // then the announcement itself
    $deleteOne = mysqli_prepare($conn,
        "DELETE FROM notifications WHERE notification_id = ?");
    mysqli_stmt_bind_param($deleteOne, "i", $notificationId);
    $oneOk = mysqli_stmt_execute($deleteOne);
    mysqli_stmt_close($deleteOne);

    if (!$readsOk || !$oneOk) {
        mysqli_rollback($conn);
        backToNotifications('', 'The announcement could not be deleted. Please try again.');
    }

    mysqli_commit($conn);
    backToNotifications('Announcement deleted.');
}

// any other action value has nothing to do
backToNotifications();
