<?php
include __DIR__ . '/../../config/conn.php';
include __DIR__ . '/../../actions/expiry.php';

// must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

// these numbers belong to a business partner
if ($userRole !== 'business') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// one number back, 0 if the query fails so the page still loads
function oneNumber($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_row($result);

    return (int) $row[0];
}

// posts
$totalPosts = oneNumber($conn, "SELECT COUNT(*) FROM posts WHERE user_id = $userId");
$livePosts = oneNumber($conn, "SELECT COUNT(*) FROM posts WHERE user_id = $userId AND status = 'Active'");
$waitingPosts = $totalPosts - $livePosts;
$postComments = oneNumber($conn, "SELECT COUNT(*) FROM comments c
    JOIN posts p ON c.post_id = p.post_id
    WHERE p.user_id = $userId AND c.status = 'Active'");

// this month, counted from the first day
$monthStart = "DATE_FORMAT(NOW(), '%Y-%m-01')";
$monthPosts = oneNumber($conn, "SELECT COUNT(*) FROM posts
    WHERE user_id = $userId AND date_created >= $monthStart");
$monthComments = oneNumber($conn, "SELECT COUNT(*) FROM comments c
    JOIN posts p ON c.post_id = p.post_id
    WHERE p.user_id = $userId AND c.status = 'Active'
    AND c.date_created >= $monthStart");

// all live posts, so my share can be compared
$communityPosts = oneNumber($conn, "SELECT COUNT(*) FROM posts WHERE status = 'Active'");

// activities
$totalActivities = oneNumber($conn, "SELECT COUNT(*) FROM activities WHERE user_id = $userId");
$activeActivities = oneNumber($conn, "SELECT COUNT(*) FROM activities WHERE user_id = $userId AND status = 'Active'");
$monthJoins = oneNumber($conn, "SELECT COUNT(*) FROM activity_completion ac
    JOIN activities a ON a.activity_id = ac.activity_id
    WHERE a.user_id = $userId AND ac.date_joined >= $monthStart");
$joins = oneNumber($conn, "SELECT COUNT(*) FROM activity_completion ac
    JOIN activities a ON a.activity_id = ac.activity_id
    WHERE a.user_id = $userId");
$completed = oneNumber($conn, "SELECT COUNT(*) FROM activity_completion ac
    JOIN activities a ON a.activity_id = ac.activity_id
    WHERE a.user_id = $userId AND ac.status = 'Complete'");
$pointsGiven = oneNumber($conn, "SELECT COALESCE(SUM(a.points), 0) FROM activity_completion ac
    JOIN activities a ON a.activity_id = ac.activity_id
    WHERE a.user_id = $userId AND ac.status = 'Complete'");

// rewards
$totalRewards = oneNumber($conn, "SELECT COUNT(*) FROM rewards WHERE user_id = $userId");
$activeRewards = oneNumber($conn, "SELECT COUNT(*) FROM rewards WHERE user_id = $userId AND status = 'Active'");
$claims = oneNumber($conn, "SELECT COUNT(*) FROM points_ledger l
    JOIN rewards r ON r.reward_id = l.reward_id
    WHERE r.user_id = $userId");
$pointsSpent = oneNumber($conn, "SELECT COALESCE(SUM(ABS(l.points)), 0) FROM points_ledger l
    JOIN rewards r ON r.reward_id = l.reward_id
    WHERE r.user_id = $userId");
$monthClaims = oneNumber($conn, "SELECT COUNT(*) FROM points_ledger l
    JOIN rewards r ON r.reward_id = l.reward_id
    WHERE r.user_id = $userId AND l.reward_id IS NOT NULL
    AND l.date_created >= $monthStart");
$stockLeft = oneNumber($conn, "SELECT COALESCE(SUM(quantity), 0) FROM rewards
    WHERE user_id = $userId AND status = 'Active'");

// stock of each active reward, for the bars
$rewardBars = [];
$rewardResult = mysqli_query($conn, "SELECT title, quantity FROM rewards
    WHERE user_id = $userId AND status = 'Active' ORDER BY quantity DESC LIMIT 4");

if ($rewardResult) {
    while ($rewardRow = mysqli_fetch_assoc($rewardResult)) {
        $rewardBars[] = $rewardRow;
    }
}

// the tallest bar in each widget fills the track
$activityTop = max($totalActivities, $joins, $completed, 1);
$stockTop = 1;

foreach ($rewardBars as $rewardRow) {
    if ((int) $rewardRow['quantity'] > $stockTop) {
        $stockTop = (int) $rewardRow['quantity'];
    }
}

// the ring is 2 x pi x 54 = 339.29 long
$ringLength = 339.29;
$liveShare = 0;

if ($totalPosts > 0) {
    $liveShare = round($ringLength * $livePosts / $totalPosts, 2);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Engagement Stats</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/mystatistics.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/mystatistics.css') ?>">
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>

    <div class="main-layout">

        <!-- Sidebar -->
        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>

        <!-- Main Body -->
        <main class="stats-page">

            <div class="stats-head">

                <div>
                    <h1>Engagement Stats</h1>
                    <p class="stats-sub">How your posts, activities and rewards are doing.</p>
                </div>

                <a href="/RWDD2507/public/?page=dashboard" class="stats-back">Back to dashboard</a>

            </div>

            <div class="stats-widgets">

                <!-- Posts -->
                <section class="stat-widget">

                    <div class="stat-widget-head">
                        <h2 class="stat-widget-title">My Posts</h2>
                        <a href="/RWDD2507/public/?page=myposts" class="stat-widget-link">Open</a>
                    </div>

                    <div class="stat-donut-row">

                        <svg class="stat-donut" width="130" height="130" viewBox="0 0 130 130"
                            role="img" aria-label="Your posts, live and waiting">

                            <circle cx="65" cy="65" r="54" fill="none"
                                stroke="#e6ece8" stroke-width="16"></circle>

                            <circle cx="65" cy="65" r="54" fill="none"
                                stroke="#23845b" stroke-width="16"
                                stroke-dasharray="<?= $liveShare ?> <?= $ringLength ?>"
                                transform="rotate(-90 65 65)"></circle>

                            <text x="65" y="72" text-anchor="middle"
                                font-size="22" font-weight="bold" fill="#0e3b25"><?= $totalPosts ?></text>

                        </svg>

                        <div class="stat-legend">

                            <p class="stat-legend-row">
                                <span class="stat-dot is-live"></span>
                                Live
                                <strong><?= $livePosts ?></strong>
                            </p>

                            <p class="stat-legend-row">
                                <span class="stat-dot is-waiting"></span>
                                Waiting
                                <strong><?= $waitingPosts ?></strong>
                            </p>

                            <p class="stat-legend-row">
                                Comments
                                <strong><?= $postComments ?></strong>
                            </p>

                        </div>

                    </div>

                    <p class="stat-widget-foot">
                        <?= $livePosts ?> of <?= $communityPosts ?> live community posts are yours.
                    </p>

                    <p class="stat-widget-foot">
                        <?= $monthPosts ?> posts and <?= $monthComments ?> comments this month.
                    </p>

                </section>

                <!-- Activities -->
                <section class="stat-widget">

                    <div class="stat-widget-head">
                        <h2 class="stat-widget-title">My Activities</h2>
                        <a href="/RWDD2507/public/?page=myactivitiescreated" class="stat-widget-link">Open</a>
                    </div>

                    <p class="stat-big"><?= $totalActivities ?><span> created, <?= $activeActivities ?> active</span></p>

                    <div class="stats-chart">

                        <div class="stats-bar-row">
                            <span class="stats-bar-label">Created</span>
                            <div class="stats-bar-track">
                                <div class="stats-bar-fill" style="width: <?= (int) round($totalActivities / $activityTop * 100) ?>%"></div>
                            </div>
                            <span class="stats-bar-value"><?= $totalActivities ?></span>
                        </div>

                        <div class="stats-bar-row">
                            <span class="stats-bar-label">Joined</span>
                            <div class="stats-bar-track">
                                <div class="stats-bar-fill" style="width: <?= (int) round($joins / $activityTop * 100) ?>%"></div>
                            </div>
                            <span class="stats-bar-value"><?= $joins ?></span>
                        </div>

                        <div class="stats-bar-row">
                            <span class="stats-bar-label">Finished</span>
                            <div class="stats-bar-track">
                                <div class="stats-bar-fill" style="width: <?= (int) round($completed / $activityTop * 100) ?>%"></div>
                            </div>
                            <span class="stats-bar-value"><?= $completed ?></span>
                        </div>

                    </div>

                    <p class="stat-widget-foot"><?= $pointsGiven ?> points given out for finished activities.</p>

                    <p class="stat-widget-foot"><?= $monthJoins ?> members joined this month.</p>

                </section>

                <!-- Rewards -->
                <section class="stat-widget">

                    <div class="stat-widget-head">
                        <h2 class="stat-widget-title">My Rewards</h2>
                        <a href="/RWDD2507/public/?page=myrewardscreated" class="stat-widget-link">Open</a>
                    </div>

                    <p class="stat-big"><?= $stockLeft ?><span> stock left, <?= $claims ?> claimed</span></p>

                    <div class="stats-chart">

                        <?php foreach ($rewardBars as $rewardRow): ?>

                            <div class="stats-bar-row">
                                <span class="stats-bar-label"><?= htmlspecialchars(substr($rewardRow['title'], 0, 12)) ?></span>
                                <div class="stats-bar-track">
                                    <div class="stats-bar-fill" style="width: <?= (int) round((int) $rewardRow['quantity'] / $stockTop * 100) ?>%"></div>
                                </div>
                                <span class="stats-bar-value"><?= (int) $rewardRow['quantity'] ?></span>
                            </div>

                        <?php endforeach; ?>

                        <?php if (count($rewardBars) === 0): ?>
                            <p class="stat-none">No active rewards yet.</p>
                        <?php endif; ?>

                    </div>

                    <p class="stat-widget-foot"><?= $pointsSpent ?> points spent by members on your rewards.</p>

                    <p class="stat-widget-foot"><?= $monthClaims ?> claims this month.</p>

                </section>

            </div>

            <p class="stats-note">
                <?= $totalRewards ?> rewards created in total, <?= $totalPosts ?> posts shared.
            </p>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
