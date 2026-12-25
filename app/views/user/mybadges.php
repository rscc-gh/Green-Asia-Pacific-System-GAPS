<?php

include __DIR__ . '/../../config/conn.php';

include __DIR__ . '/../../actions/badges.php';

// Retrieve all my badges
$stmt = mysqli_prepare($conn, "SELECT * FROM badges INNER JOIN member_badges ON badges.badge_id = member_badges.badge_id WHERE user_id = ?");

mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// Group earned badges by category
while ($row = mysqli_fetch_assoc($result)) {

    if ($row['events_required'] != 0) {
        $row['category'] = 'Events';
    } else if ($row['goals_required'] != 0) {
        $row['category'] = 'Goals';
    } else if ($row['streak_required'] != 0) {
        $row['category'] = 'Streak';
    }

    $badges[] = $row;
}

mysqli_stmt_close($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Badges</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/mybadges.css">

    <script src="/RWDD2507/public/assets/js/mybadges.js" defer></script>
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
        <main>

            <div class="my-badges-page">

                <!-- Banner -->
                <div class="page-banner">

                    <div>
                        <span class="page-tag">MY BADGES</span>
                        <h1>My Badges</h1>
                        <p>Every badge you've earned so far.</p>
                    </div>

                    <div class="banner-stat">
                        <span>BADGES EARNED</span>
                        <strong><?php echo empty($badges) ? 0 : count($badges); ?></strong>
                    </div>

                </div>

                <!-- Filter -->
                <div class="badge-filter">

                    <label for="categoryFilter">Filter by category</label>

                    <select id="categoryFilter">
                        <option value="All">All</option>
                        <option value="Events">Events</option>
                        <option value="Goals">Goals</option>
                        <option value="Streak">Streak</option>
                    </select>

                </div>

                <!-- Badge Grid -->
                <?php if (empty($badges)): ?>

                    <p class="empty-badges">
                        You haven't earned any badges yet.
                    </p>

                <?php else: ?>

                    <div class="my-badge-grid" id="badgeGrid">

                        <?php foreach ($badges as $badge): ?>

                            <div class="my-badge-card"
                                data-category="<?php echo htmlspecialchars($badge['category']); ?>">

                                <div class="my-badge-image-wrapper">

                                    <img
                                        src="<?php echo htmlspecialchars($badge['image_path']); ?>"
                                        alt="<?php echo htmlspecialchars($badge['badge_name']); ?>"
                                        class="my-badge-image">

                                </div>

                                <p class="my-badge-name">
                                    <?php echo htmlspecialchars($badge['badge_name']); ?>
                                </p>

                                <a href="#"
                                    class="my-badge-details"
                                    onclick="showEarnedBadgeDetails(event, this)"
                                    data-name="<?php echo htmlspecialchars($badge['badge_name'], ENT_QUOTES); ?>"
                                    data-events="<?php echo (int)$badge['events_required']; ?>"
                                    data-goals="<?php echo (int)$badge['goals_required']; ?>"
                                    data-streak="<?php echo (int)$badge['streak_required']; ?>">

                                    Click to view details

                                </a>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

    <!-- Badge Details Modal -->
    <div id="earnedBadgeModal" class="earned-badge-modal">

        <div class="earned-badge-modal-content">

            <button type="button"
                class="close-modal"
                onclick="closeEarnedBadgeDetails()">
                &times;
            </button>

            <h2 id="earnedModalBadgeName"></h2>

            <p id="earnedModalRequirement"></p>

        </div>

    </div>

</body>

</html>