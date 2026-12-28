<?php
// this page has the compose box and the list of announcements already sent.
// sending is done by app/actions/createnotification.php, which saves one
// notifications row. everyone can see it, and it stays unread for a user
// until that user opens it (a notification_reads row is added then).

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

// the action file leaves a message, an error and the typed text here. they
// are read once and cleared, so a refresh does not show them again
$msg      = $_SESSION['notify_msg'] ?? '';
$formError = $_SESSION['notify_error'] ?? '';
$oldText  = $_SESSION['notify_old'] ?? '';

unset($_SESSION['notify_msg'], $_SESSION['notify_error'], $_SESSION['notify_old']);

// every announcement ever sent, newest first
$announcements = mysqli_query($conn,
    "SELECT notification_id, content, date_sent
     FROM notifications
     ORDER BY date_sent DESC, notification_id DESC");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Announcements</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <?php // this page's own stylesheet and script, plus the icon font ?>
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/createnotifications.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/admin-polish.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/admin-polish.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/createnotifications.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/createnotifications.js') ?>" defer></script>
    <script src="/RWDD2507/public/assets/js/admin-polish.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/admin-polish.js') ?>" defer></script>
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
            // this form posts to the action file, which saves the text as one
            // announcement for every active account. $oldText puts the admin's
            // words back if the server rejected them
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

                                <tr class="data-row"
                                    data-title="<?= htmlspecialchars($row['content'], ENT_QUOTES) ?>">
                                    <td><?= (int) $row['notification_id'] ?></td>

                                    <td>
                                        <?= nl2br(htmlspecialchars($row['content'])) ?>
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
