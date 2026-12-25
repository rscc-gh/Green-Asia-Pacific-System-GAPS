<?php

include __DIR__ . '/../../config/conn.php';

// Retrieve notifications and their read status
$query = "SELECT n.notification_id, n.title, n.content, n.date_sent, nr.notification_id AS read_id FROM notifications n
        LEFT JOIN notification_reads nr ON n.notification_id = nr.notification_id AND nr.user_id = ?
        ORDER BY n.date_sent DESC";

$stmt = mysqli_prepare($conn, $query);

mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// Fetch all notifications into array
$notifications = mysqli_fetch_all($result, MYSQLI_ASSOC);

mysqli_stmt_close($stmt);

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/notifications.css">

    <script src="/RWDD2507/public/assets/js/notifications.js" defer></script>
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>

    <!-- Main Layout + Sidebar -->
    <div class="main-layout">

        <!-- Sidebar -->
        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>

        <!-- Main Body -->
        <main class="notifications-page">

            <!-- Page Header -->
            <div class="notifications-header">

                <h2>Notifications</h2>

                <button type="button" class="mark-all-btn" id="markAllRead">
                    Mark all as read
                </button>

            </div>

            <!-- Filters -->
            <div class="notification-filters">

                <button type="button" class="filter-btn active" data-filter="all">
                    All
                </button>

                <button type="button" class="filter-btn" data-filter="unread">
                    Unread
                </button>

            </div>

            <!-- Notifications List -->
            <div class="notifications-container" id="notificationsContainer">

                <?php if (!empty($notifications)) { ?>

                    <?php foreach ($notifications as $row) {

                        // Determine read status
                        $isUnread = ($row['read_id'] === null);

                        // Generate content snippet (64 characters)
                        $content = $row['content'];
                        $snippet = mb_substr($content, 0, 64);

                        if (mb_strlen($content) > 64) {
                            $snippet .= '...';
                        }
                    ?>

                        <button
                            type="button"
                            class="notification-card <?= $isUnread ? 'unread' : '' ?>"
                            data-id="<?= (int)$row['notification_id'] ?>"
                            data-title="<?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?>"
                            data-date="<?= date('j M Y', strtotime($row['date_sent'])) ?>"
                            data-content="<?= htmlspecialchars($row['content'], ENT_QUOTES, 'UTF-8') ?>">

                            <div class="notification-content">

                                <h3>
                                    <?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <div class="notification-preview">
                                    <?= htmlspecialchars($snippet, ENT_QUOTES, 'UTF-8') ?>
                                </div>

                            </div>

                            <span class="notification-date">
                                <?= date('j M Y', strtotime($row['date_sent'])) ?>
                            </span>

                            <span class="unread-dot"></span>

                        </button>

                    <?php } ?>

                <?php } else { ?>

                    <p class="no-notifications">
                        You have no notifications.
                    </p>

                <?php } ?>

            </div>


            <!-- Announcement Popup -->
            <div class="announcement-overlay" id="announcementOverlay">

                <div class="announcement-popup">

                    <button
                        type="button"
                        class="popup-close"
                        id="closePopup"
                        aria-label="Close">
                        &times;
                    </button>

                    <h2 id="popupTitle"></h2>

                    <p class="popup-date" id="popupDate"></p>

                    <div class="popup-divider"></div>

                    <p class="popup-content" id="popupContent"></p>

                    <button
                        type="button"
                        class="popup-close-btn"
                        id="closePopupBtn">
                        Close
                    </button>

                </div>

            </div>

        </main>


    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>