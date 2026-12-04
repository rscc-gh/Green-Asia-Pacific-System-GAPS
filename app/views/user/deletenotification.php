<?php
/*
|--------------------------------------------------------------------------
| Delete Announcement (confirmation page)
|--------------------------------------------------------------------------
| Reached from the Delete button on Create Announcements:
|   ?page=deletenotification&id=N
|
| Unlike an account, an announcement really is removed from the database,
| but it is copied to every recipient, so this page shows what is about to
| go before deleting all of those copies.
*/

// Database connection + timezone setup.
include __DIR__ . '/../../config/conn.php';

// ---- Guard: must be logged in ---------------------------------------------
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// ---- Guard: admins only ----------------------------------------------------
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// The id comes from the URL; (int) turns anything odd into 0.
$id = (int) ($_GET['id'] ?? 0);

// ---- Load the announcement behind that id ---------------------------------
$stmt = mysqli_prepare($conn,
    "SELECT content, date_sent FROM notifications WHERE notification_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$announcement = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Unknown id: back to the list instead of showing a broken page.
if (!$announcement) {
    $_SESSION['notify_msg'] = 'That announcement no longer exists.';
    header('Location: /RWDD2507/public/?page=createnotifications');
    exit;
}

/*
 * How many copies exist for this announcement. Copies share the same text and
 * send time, which is how the list groups them.
 */
$countStmt = mysqli_prepare($conn,
    "SELECT COUNT(*) FROM notifications WHERE content = ? AND date_sent = ?");
mysqli_stmt_bind_param($countStmt, "ss", $announcement['content'], $announcement['date_sent']);
mysqli_stmt_execute($countStmt);
$recipients = (int) mysqli_fetch_row(mysqli_stmt_get_result($countStmt))[0];
mysqli_stmt_close($countStmt);

$sentOn = date('d M Y, g:i A', strtotime($announcement['date_sent']));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Announcement</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/createnotifications.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/createnotifications.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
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
                    <h2>Delete Announcement</h2>
                    <p class="page-sub">Admin &rsaquo; Announcements &rsaquo; Delete</p>
                </div>
            </div>

            <div class="delete-card">

                <h3>Are you sure you want to delete this announcement?</h3>

                <?php // The announcement itself, so the admin deletes the right one. ?>
                <dl class="delete-list">
                    <div>
                        <dt>ID</dt>
                        <dd><?= (int) $id ?></dd>
                    </div>
                    <div>
                        <dt>Date sent</dt>
                        <dd><?= htmlspecialchars($sentOn) ?></dd>
                    </div>
                    <div>
                        <dt>Message</dt>
                        <dd><?= nl2br(htmlspecialchars($announcement['content'])) ?></dd>
                    </div>
                    <div>
                        <dt>Recipients</dt>
                        <dd><?= $recipients ?> account<?= $recipients === 1 ? '' : 's' ?></dd>
                    </div>
                </dl>

                <?php
                /*
                 * The button posts to the announcements action file. action=delete
                 * removes every copy of the announcement and its read rows.
                 */
                ?>
                <div class="delete-actions">
                    <form method="post" action="/RWDD2507/public/?page=createnotification">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="notification_id" value="<?= (int) $id ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="fa-solid fa-trash"></i>
                            Delete announcement
                        </button>
                    </form>
                </div>

            </div>

        </main>

    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
