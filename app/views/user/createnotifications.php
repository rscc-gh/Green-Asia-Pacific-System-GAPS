<?php
// this page has the compose box and the list of announcements already sent.
<<<<<<< HEAD
// sending is done by app/actions/createnotification.php, which saves one
// notifications row per active user plus an unread notification_reads row,
// and that unread row is what the bell in the header counts.
=======
// sending is handled here too. it saves one notifications row per active
// user plus an unread notification_reads row, and that unread row is what
// the bell in the header counts.
>>>>>>> origin/rwdd2507tj11

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

// no user id in the session means nobody is logged in, so go to login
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

<<<<<<< HEAD
// the action file leaves a message, an error and the typed text here. they
=======
// ---- the forms on this page post back to here ----
// sending an announcement and deleting one both post to this same page, so the
// code below runs first and then redirects, and a refresh never sends it twice.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

        // the content column holds 255 characters, so longer text gets cut off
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

        // prepared once and run once per user.
        // php 8 throws an error instead of returning false, so the calls sit in a
        // try: a database problem becomes a red notice here, not a broken page.
        try {
            $insertNotification = mysqli_prepare($conn,
                "INSERT INTO notifications (user_id, content, date_sent) VALUES (?, ?, ?)");
            $insertRead = mysqli_prepare($conn,
                "INSERT INTO notification_reads (notification_id, user_id, status) VALUES (?, ?, 'Unread')");

            // a transaction means a half sent announcement is rolled back, not stored
            mysqli_begin_transaction($conn);

            foreach ($recipients as $userId) {

                // the announcement itself for this user
                mysqli_stmt_bind_param($insertNotification, "iss", $userId, $content, $sentAt);
                mysqli_stmt_execute($insertNotification);

                // the id just created, used by the matching read row
                $notificationId = (int) mysqli_insert_id($conn);

                // unread is what makes the bell badge show up for that user
                mysqli_stmt_bind_param($insertRead, "ii", $notificationId, $userId);
                mysqli_stmt_execute($insertRead);
            }

            mysqli_stmt_close($insertNotification);
            mysqli_stmt_close($insertRead);

            mysqli_commit($conn);
        } catch (mysqli_sql_exception $e) {
            // undo whatever was saved before the error, then show the notice
            mysqli_rollback($conn);
            backToNotifications('', 'The announcement could not be saved. Please try again.', $content);
        }

        $count = count($recipients);
        backToNotifications('Announcement sent to ' . $count . ' active account' . ($count === 1 ? '' : 's') . '.');
    }

    // delete: removes every copy of one announcement. this is what the confirm
    // form on the delete page sends. all the copies share the same text and send
    // time, so those two values identify the announcement
    if ($action === 'delete') {

        $notificationId = (int) ($_POST['notification_id'] ?? 0);

        // php 8 throws an error instead of returning false, so the whole delete
        // sits in a try and a failure turns into a red notice
        try {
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
            mysqli_stmt_execute($deleteReads);
            mysqli_stmt_close($deleteReads);

            // then the announcement copies themselves, one per recipient
            $deleteCopies = mysqli_prepare($conn,
                "DELETE FROM notifications WHERE content = ? AND date_sent = ?");
            mysqli_stmt_bind_param($deleteCopies, "ss", $content, $sentAt);
            mysqli_stmt_execute($deleteCopies);
            mysqli_stmt_close($deleteCopies);

            mysqli_commit($conn);
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            backToNotifications('', 'The announcement could not be deleted. Please try again.');
        }
        backToNotifications('Announcement deleted.');
    }

    // any other action value has nothing to do
    backToNotifications();
}

// this page leaves a message, an error and the typed text here. they
>>>>>>> origin/rwdd2507tj11
// are read once and cleared, so a refresh does not show them again
$msg      = $_SESSION['notify_msg'] ?? '';
$formError = $_SESSION['notify_error'] ?? '';
$oldText  = $_SESSION['notify_old'] ?? '';

unset($_SESSION['notify_msg'], $_SESSION['notify_error'], $_SESSION['notify_old']);

// every announcement ever sent. one announcement is saved as one row per
// recipient, so the copies are grouped back by their text and send time,
// and min(notification_id) gives the group an id the delete link can use
$announcements = mysqli_query($conn,
    "SELECT MIN(notification_id) AS notification_id,
            content,
            date_sent,
            COUNT(*) AS recipients
     FROM notifications
     GROUP BY content, date_sent
     ORDER BY date_sent DESC, notification_id DESC");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Announcements</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <?php // this page's own stylesheet and script, plus the icon font ?>
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/createnotifications.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/createnotifications.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/createnotifications.js') ?>" defer></script>
</head>

<body>

    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>


    <div class="main-layout">


        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>


        <main class="page-main">

            <div class="page-head">
                <div>
                    <h2>Create Announcements</h2>
                    <p class="page-sub">Admin &rsaquo; Announcements</p>
                </div>
            </div>


            <?php // message from the last send or delete ?>
            <?php if ($msg): ?>
                <p class="notice notice-ok"><?= htmlspecialchars($msg) ?></p>
            <?php endif; ?>

            <?php if ($formError): ?>
                <p class="notice notice-error"><?= htmlspecialchars($formError) ?></p>
            <?php endif; ?>


            <?php
<<<<<<< HEAD
            // this form posts to the action file, which copies the text to every
=======
            // this form posts back to this page, which copies the text to every
>>>>>>> origin/rwdd2507tj11
            // active account. $oldText puts the admin's words back if the server
            // rejected them
            ?>
            <form class="compose-card" id="notifyForm" method="post"
<<<<<<< HEAD
                action="/RWDD2507/public/?page=createnotification">
=======
                action="/RWDD2507/public/?page=createnotifications">
>>>>>>> origin/rwdd2507tj11

                <input type="hidden" name="action" value="create">

                <textarea id="notifyMessage" name="content" rows="6" maxlength="255"
                    placeholder="Write the announcement here..."><?= htmlspecialchars($oldText) ?></textarea>

                <div class="compose-foot">
                    <span class="compose-count" id="notifyCount">0 / 255</span>

                    <div class="compose-actions">
                        <button type="submit" class="btn btn-primary" id="notifySend">
                            Send Announcement
                        </button>
                        <button type="button" class="btn btn-ghost" id="notifyCancel">Cancel</button>
                    </div>
                </div>

            </form>


            <div class="filter-row">
                <div class="filter-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="announcementSearch" placeholder="Search announcements">
                </div>
            </div>


            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Announcements</th>
                            <th>Date Sent</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody id="announcementsBody">

                        <?php if (mysqli_num_rows($announcements) === 0): ?>

                            <?php // nothing sent yet, so the table says so ?>
                            <tr class="table-placeholder">
                                <td colspan="4">No announcements sent yet.</td>
                            </tr>

                        <?php else: ?>

                            <?php while ($row = mysqli_fetch_assoc($announcements)): ?>

                                <?php
                                // the date is reformatted so it reads like the other pages
                                $sentOn = date('d M Y, g:i A', strtotime($row['date_sent']));
                                ?>

                                <tr class="data-row">
                                    <td><?= (int) $row['notification_id'] ?></td>

                                    <td>
                                        <?= nl2br(htmlspecialchars($row['content'])) ?>
                                        <?php // how many accounts got this copy ?>
                                        <span class="muted-note">
                                            <?= (int) $row['recipients'] ?> recipient<?= (int) $row['recipients'] === 1 ? '' : 's' ?>
                                        </span>
                                    </td>

                                    <td><?= htmlspecialchars($sentOn) ?></td>

                                    <td>
                                        <?php
                                        // delete opens its own confirmation page, the same
                                        // rule as accounts, so this is a plain link and not a
                                        // direct delete
                                        ?>
                                        <a class="row-btn"
                                            href="/RWDD2507/public/?page=deletenotification&amp;id=<?= (int) $row['notification_id'] ?>">
                                            Delete
                                        </a>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </main>

    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
