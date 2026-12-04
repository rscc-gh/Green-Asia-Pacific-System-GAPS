<?php
/*
|--------------------------------------------------------------------------
| Create Announcements (admin)
|--------------------------------------------------------------------------
| The compose box + a list of the announcements already sent.
|
| Sending is handled by app/actions/createnotification.php (?page=createnotification),
| which stores one notifications row per Active user plus a matching
| notification_reads row ('Unread') that the header bell counts.
*/

// Database connection + timezone setup.
include __DIR__ . '/../../config/conn.php';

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
| Messages left behind by the action file
|--------------------------------------------------------------------------
| Read once and then removed, so they do not show again after a refresh.
*/
$msg      = $_SESSION['notify_msg'] ?? '';
$formError = $_SESSION['notify_error'] ?? '';
$oldText  = $_SESSION['notify_old'] ?? '';

unset($_SESSION['notify_msg'], $_SESSION['notify_error'], $_SESSION['notify_old']);

/*
|--------------------------------------------------------------------------
| The announcements already sent
|--------------------------------------------------------------------------
| There is one notifications row per recipient, so the copies of a single
| announcement are grouped back together by their text and send time.
| MIN(notification_id) gives the group an id that can be linked to.
*/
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

    <?php // ?v=<modified time> forces the browser to fetch a changed style / script. ?>
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/createnotifications.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/createnotifications.css') ?>">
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


            <?php // Result of the last send / delete. ?>
            <?php if ($msg): ?>
                <p class="notice notice-ok"><?= htmlspecialchars($msg) ?></p>
            <?php endif; ?>

            <?php if ($formError): ?>
                <p class="notice notice-error"><?= htmlspecialchars($formError) ?></p>
            <?php endif; ?>


            <?php
            /*
             * The form posts to the action file, which copies the announcement
             * to every Active account. $oldText puts the admin's text back if
             * the server rejected it.
             */
            ?>
            <form class="compose-card" id="notifyForm" method="post"
                action="/RWDD2507/public/?page=createnotification">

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

                            <?php // Nothing sent yet: keep the table readable. ?>
                            <tr class="table-placeholder">
                                <td colspan="4">No announcements sent yet.</td>
                            </tr>

                        <?php else: ?>

                            <?php while ($row = mysqli_fetch_assoc($announcements)): ?>

                                <?php
                                // The date goes through strtotime so it is shown
                                // in the same friendly format as the other pages.
                                $sentOn = date('d M Y, g:i A', strtotime($row['date_sent']));
                                ?>

                                <tr class="data-row">
                                    <td><?= (int) $row['notification_id'] ?></td>

                                    <td>
                                        <?= nl2br(htmlspecialchars($row['content'])) ?>
                                        <?php // How many accounts received this copy. ?>
                                        <span class="muted-note">
                                            <?= (int) $row['recipients'] ?> recipient<?= (int) $row['recipients'] === 1 ? '' : 's' ?>
                                        </span>
                                    </td>

                                    <td><?= htmlspecialchars($sentOn) ?></td>

                                    <td>
                                        <?php
                                        /*
                                         * Deleting goes through its own confirmation
                                         * page (same rule as Manage Accounts), so the
                                         * button is a link, not a direct delete.
                                         */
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
