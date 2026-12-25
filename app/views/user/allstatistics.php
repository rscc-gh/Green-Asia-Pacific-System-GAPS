<?php
// this page shows four numbers, a bar chart and a table of posts, all read
// from the database. the date filters sit in the url, so a refresh or a
// shared link keeps them.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

include __DIR__ . '/../../actions/expiry.php';

// admins only, and login is checked before the role. roles are saved in
// lowercase, so this compares against 'admin'
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// reads the filters from the url. $postCond and $commentCond are sql
// snippets added after "where 1=1", built the same way apart from the table
// prefix (p. for posts, c. for comments), so one filter covers every query

$range = $_GET['range'] ?? 'all';
$start = trim($_GET['start'] ?? '');
$end   = trim($_GET['end'] ?? '');

// only these four words are accepted, anything else means all time
if (!in_array($range, ['all', 'week', 'month', 'year'], true)) {
    $range = 'all';
}

// a custom range only counts when both dates are real y-m-d dates.
// createFromFormat() throws away loose input like 01/02/2026 or plain text,
// so the values below are safe to use in the sql
$startDate = DateTime::createFromFormat('Y-m-d', $start);
$endDate   = DateTime::createFromFormat('Y-m-d', $end);

if ($startDate && $endDate && $startDate <= $endDate) {
    $start = $startDate->format('Y-m-d');
    $end   = $endDate->format('Y-m-d');
} else {
    $start = '';
    $end   = '';
}

// turns the chosen filter into one sql condition per table
$postCond    = '';
$commentCond = '';

// the same date filter again for activities, activity completions and reward
// claims. rewards have no created date column, so reward totals are all time
$activityCond   = '';
$completionCond = '';
$claimCond      = '';

if ($start !== '') {
    $activityCond   .= " AND a.start_date BETWEEN '{$start} 00:00:00' AND '{$end} 23:59:59'";
    $completionCond .= " AND ac.date_joined BETWEEN '{$start} 00:00:00' AND '{$end} 23:59:59'";
    $claimCond      .= " AND l.date_created BETWEEN '{$start} 00:00:00' AND '{$end} 23:59:59'";
} elseif ($range === 'week') {
    $activityCond   .= " AND a.start_date >= NOW() - INTERVAL 7 DAY";
    $completionCond .= " AND ac.date_joined >= NOW() - INTERVAL 7 DAY";
    $claimCond      .= " AND l.date_created >= NOW() - INTERVAL 7 DAY";
} elseif ($range === 'month') {
    $activityCond   .= " AND a.start_date >= NOW() - INTERVAL 30 DAY";
    $completionCond .= " AND ac.date_joined >= NOW() - INTERVAL 30 DAY";
    $claimCond      .= " AND l.date_created >= NOW() - INTERVAL 30 DAY";
} elseif ($range === 'year') {
    $activityCond   .= " AND a.start_date >= DATE_FORMAT(NOW(), '%Y-01-01')";
    $completionCond .= " AND ac.date_joined >= DATE_FORMAT(NOW(), '%Y-01-01')";
    $claimCond      .= " AND l.date_created >= DATE_FORMAT(NOW(), '%Y-01-01')";
}

if ($start !== '') {
    // checked dates, so this becomes 2026-01-01 00:00:00 to 2026-12-31 23:59:59
    $postCond    .= " AND p.date_created BETWEEN '{$start} 00:00:00' AND '{$end} 23:59:59'";
    $commentCond .= " AND c.date_created BETWEEN '{$start} 00:00:00' AND '{$end} 23:59:59'";
} elseif ($range === 'week') {
    $postCond    .= " AND p.date_created >= NOW() - INTERVAL 7 DAY";
    $commentCond .= " AND c.date_created >= NOW() - INTERVAL 7 DAY";
} elseif ($range === 'month') {
    $postCond    .= " AND p.date_created >= NOW() - INTERVAL 30 DAY";
    $commentCond .= " AND c.date_created >= NOW() - INTERVAL 30 DAY";
} elseif ($range === 'year') {
    // from the first day of this year
    $postCond    .= " AND p.date_created >= DATE_FORMAT(NOW(), '%Y-01-01')";
    $commentCond .= " AND c.date_created >= DATE_FORMAT(NOW(), '%Y-01-01')";
}

// the four numbers at the top. each one is a simple count(*) read as the
// first row and first column of its result

// every post in the chosen period
$totalPosts = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM posts p WHERE 1=1 {$postCond}"))[0];

// every comment in the chosen period
$totalComments = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM comments c WHERE 1=1 {$commentCond}"))[0];

// posts with status 'Flagged', which is the queue on the flagged posts page,
// so this number always matches that page
$reportedPosts = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM posts p WHERE p.status = 'Flagged' {$postCond}"))[0];

// comments written by normal members, not admins, moderators or businesses
$userComments = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*)
     FROM comments c
     JOIN users u ON u.user_id = c.user_id
     WHERE u.user_role = 'member' {$commentCond}"))[0];

// activity numbers: every activity in the chosen period, then the two statuses
$totalActivities = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM activities a WHERE 1=1 {$activityCond}"))[0];

$activeActivities = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM activities a WHERE a.status = 'Active' {$activityCond}"))[0];

$pendingActivities = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM activities a WHERE a.status = 'Pending' {$activityCond}"))[0];

// joins sent in by members, the same rows the activity completion page shows
$totalCompletions = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM activity_completion ac WHERE 1=1 {$completionCond}"))[0];

// reward numbers. rewards have no created date, so these count every reward
$totalRewards = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM rewards"))[0];

$activeRewards = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM rewards WHERE status = 'Active'"))[0];

// reward claims are written when a member redeems a reward
$totalClaims = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*)
     FROM claimed_rewards cr
     JOIN points_ledger l ON l.ledger_id = cr.ledger_id
     WHERE 1=1 {$claimCond}"))[0];

// stock still left in the active rewards
$totalStock = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COALESCE(SUM(quantity), 0) FROM rewards WHERE status = 'Active'"))[0];

// builds six chart points from rows with ym and total. months with no rows
// get 0, so every chart always has six bars. the charts always show the last
// six months instead of following the filter, because "last 7 days" would
// usually draw a single bar
function buildSixMonthChart($rows) {
    // puts the counts in a lookup like ['2026-11' => 4] so a month is easy to find
    $countsByMonth = [];
    while ($row = mysqli_fetch_assoc($rows)) {
        $countsByMonth[$row['ym']] = (int) $row['total'];
    }
    mysqli_free_result($rows);

    $chart = [];
    for ($i = 5; $i >= 0; $i--) {
        $stamp = strtotime("first day of -{$i} month");
        $chart[] = [
            'label' => date('M', $stamp),
            'value' => $countsByMonth[date('Y-m', $stamp)] ?? 0,
        ];
    }

    return $chart;
}

// posts per month, from the date each post was created
$chartData = buildSixMonthChart(mysqli_query($conn,
    "SELECT DATE_FORMAT(date_created, '%Y-%m') AS ym, COUNT(*) AS total
     FROM posts
     WHERE date_created >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY ym"));

// activities per month, from the date each activity starts
$activityChartData = buildSixMonthChart(mysqli_query($conn,
    "SELECT DATE_FORMAT(start_date, '%Y-%m') AS ym, COUNT(*) AS total
     FROM activities
     WHERE start_date >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY ym"));

// reward claims per month, from the date the claim was written
$rewardChartData = buildSixMonthChart(mysqli_query($conn,
    "SELECT DATE_FORMAT(l.date_created, '%Y-%m') AS ym, COUNT(*) AS total
     FROM claimed_rewards cr
     JOIN points_ledger l ON l.ledger_id = cr.ledger_id
     WHERE l.date_created >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY ym"));

// the table rows, newest first. the comment count is a small sub query per
// post, so the main query does not repeat rows the way a join would
$posts = mysqli_query($conn,
    "SELECT p.post_id, p.content, p.date_created, p.status, u.username,
            (SELECT COUNT(*) FROM comments c2 WHERE c2.post_id = p.post_id) AS comment_count
     FROM posts p
     JOIN users u ON u.user_id = p.user_id
     WHERE 1=1 {$postCond}
     ORDER BY p.date_created DESC
     LIMIT 25");

// the activity rows, newest start date first
$activities = mysqli_query($conn,
    "SELECT a.activity_id, a.title, a.points, a.start_date, a.status, u.username
     FROM activities a
     JOIN users u ON u.user_id = a.user_id
     WHERE 1=1 {$activityCond}
     ORDER BY a.start_date DESC, a.activity_id DESC
     LIMIT 25");

// the reward rows, newest id first
$rewards = mysqli_query($conn,
    "SELECT r.reward_id, r.title, r.point_cost, r.quantity, r.status, u.username
     FROM rewards r
     JOIN users u ON u.user_id = r.user_id
     ORDER BY r.reward_id DESC
     LIMIT 25");

// the numbers the script prints into the cards
$statCards = [
    'totalPosts'        => $totalPosts,
    'totalComments'     => $totalComments,
    'reportedPosts'     => $reportedPosts,
    'userComments'      => $userComments,
    'totalActivities'   => $totalActivities,
    'activeActivities'  => $activeActivities,
    'pendingActivities' => $pendingActivities,
    'totalCompletions'  => $totalCompletions,
    'totalRewards'      => $totalRewards,
    'activeRewards'     => $activeRewards,
    'totalClaims'       => $totalClaims,
    'totalStock'        => $totalStock,
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Statistics</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/allstatistics.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/admin-polish.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/admin-polish.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/allstatistics.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/allstatistics.js') ?>" defer></script>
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
                    <h2>All Statistics</h2>
                    <p class="page-sub">Admin &rsaquo; All Statistics</p>
                </div>

                <a href="/RWDD2507/public/?page=manageaccounts" class="btn btn-ghost">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back
                </a>
            </div>


            <?php // this form reloads the page with the dates and filter in the url, and the hidden page field keeps the router here ?>
            <form class="filter-row" method="get" action="/RWDD2507/public/">

                <input type="hidden" name="page" value="allstatistics">

                <div class="filter-field">
                    <label for="start">From</label>
                    <input type="date" id="start" name="start" value="<?= htmlspecialchars($start) ?>">
                </div>

                <div class="filter-field">
                    <label for="end">To</label>
                    <input type="date" id="end" name="end" value="<?= htmlspecialchars($end) ?>">
                </div>

                <div class="filter-field">
                    <label for="statFilter">Filter</label>
                    <select id="statFilter" name="range">
                        <option value="all" <?= $range === 'all' ? 'selected' : '' ?>>All time</option>
                        <option value="week" <?= $range === 'week' ? 'selected' : '' ?>>Last 7 days</option>
                        <option value="month" <?= $range === 'month' ? 'selected' : '' ?>>Last 30 days</option>
                        <option value="year" <?= $range === 'year' ? 'selected' : '' ?>>This year</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-ghost">
                    <i class="fa-solid fa-filter"></i>
                    Apply
                </button>

            </form>


            <h3 class="section-title">Post Statistics</h3>

            <section class="stat-cards">

                <article class="stat-card">
                    <p class="stat-label">Total Posts</p>
                    <p class="stat-value" id="totalPosts">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Total Comments</p>
                    <p class="stat-value" id="totalComments">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Reported Posts</p>
                    <p class="stat-value" id="reportedPosts">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Users' Comments</p>
                    <p class="stat-value" id="userComments">&mdash;</p>
                </article>

            </section>


            <section class="chart-card">
                <div class="chart" id="postChart"></div>
                <p class="chart-caption" id="chartCaption">Posts per month (last 6 months)</p>
            </section>


            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Content</th>
                            <th>Comments</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody id="postRows">
                        <?php if (mysqli_num_rows($posts) === 0): ?>

                            <?php // nothing matched the filters, so say that instead of loading ?>
                            <tr class="table-placeholder">
                                <td colspan="6">No posts found for this filter.</td>
                            </tr>

                        <?php else: ?>

                            <?php while ($post = mysqli_fetch_assoc($posts)): ?>
                                <tr class="data-row" data-status="<?= htmlspecialchars($post['status']) ?>">
                                    <td><?= (int) $post['post_id'] ?></td>
                                    <td><?= htmlspecialchars($post['username']) ?></td>

                                    <td>
                                        <?php
                                        // a post can be a photo with no text at all
                                        $content = trim((string) $post['content']);
                                        echo $content === ''
                                            ? '<em>No text</em>'
                                            : htmlspecialchars($content);
                                        ?>
                                    </td>

                                    <td><?= (int) $post['comment_count'] ?></td>
                                    <td><?= date('d M Y', strtotime($post['date_created'])) ?></td>
                                    <td><?= htmlspecialchars($post['status']) ?></td>
                                </tr>
                            <?php endwhile; ?>

                        <?php endif; ?>

                        <?php mysqli_free_result($posts); ?>
                    </tbody>
                </table>
            </div>

            <h3 class="section-title">Activity Statistics</h3>

            <section class="stat-cards">

                <article class="stat-card">
                    <p class="stat-label">Total Activities</p>
                    <p class="stat-value" id="totalActivities">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Active Activities</p>
                    <p class="stat-value" id="activeActivities">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Pending Activities</p>
                    <p class="stat-value" id="pendingActivities">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Activity Completions</p>
                    <p class="stat-value" id="totalCompletions">&mdash;</p>
                </article>

            </section>


            <section class="chart-card">
                <div class="chart" id="activityChart"></div>
                <p class="chart-caption">Activities per month (last 6 months)</p>
            </section>


            <div class="table-card table-gap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Business</th>
                            <th>Title</th>
                            <th>Points</th>
                            <th>Start Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody id="activityRows">
                        <?php if (mysqli_num_rows($activities) === 0): ?>

                            <?php // nothing matched the filters, so say that instead of loading ?>
                            <tr class="table-placeholder">
                                <td colspan="6">No activities found for this filter.</td>
                            </tr>

                        <?php else: ?>

                            <?php while ($activity = mysqli_fetch_assoc($activities)): ?>
                                <tr class="data-row" data-status="<?= htmlspecialchars($activity['status']) ?>">
                                    <td><?= (int) $activity['activity_id'] ?></td>
                                    <td><?= htmlspecialchars($activity['username']) ?></td>
                                    <td><?= htmlspecialchars($activity['title']) ?></td>
                                    <td><?= (int) $activity['points'] ?></td>
                                    <td><?= date('d M Y', strtotime($activity['start_date'])) ?></td>
                                    <td><?= htmlspecialchars($activity['status']) ?></td>
                                </tr>
                            <?php endwhile; ?>

                        <?php endif; ?>

                        <?php mysqli_free_result($activities); ?>
                    </tbody>
                </table>
            </div>


            <h3 class="section-title">Reward Statistics</h3>

            <section class="stat-cards">

                <article class="stat-card">
                    <p class="stat-label">Total Rewards</p>
                    <p class="stat-value" id="totalRewards">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Active Rewards</p>
                    <p class="stat-value" id="activeRewards">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Rewards Claimed</p>
                    <p class="stat-value" id="totalClaims">&mdash;</p>
                </article>

                <article class="stat-card">
                    <p class="stat-label">Reward Stock Left</p>
                    <p class="stat-value" id="totalStock">&mdash;</p>
                </article>

            </section>


            <section class="chart-card">
                <div class="chart" id="rewardChart"></div>
                <p class="chart-caption">Reward claims per month (last 6 months)</p>
            </section>


            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Business</th>
                            <th>Title</th>
                            <th>Points Cost</th>
                            <th>Stock</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody id="rewardRows">
                        <?php if (mysqli_num_rows($rewards) === 0): ?>

                            <?php // nothing matched the filters, so say that instead of loading ?>
                            <tr class="table-placeholder">
                                <td colspan="6">No rewards found.</td>
                            </tr>

                        <?php else: ?>

                            <?php while ($reward = mysqli_fetch_assoc($rewards)): ?>
                                <tr class="data-row" data-status="<?= htmlspecialchars($reward['status']) ?>">
                                    <td><?= (int) $reward['reward_id'] ?></td>
                                    <td><?= htmlspecialchars($reward['username']) ?></td>
                                    <td><?= htmlspecialchars($reward['title']) ?></td>
                                    <td><?= (int) $reward['point_cost'] ?></td>
                                    <td><?= (int) $reward['quantity'] ?></td>
                                    <td><?= htmlspecialchars($reward['status']) ?></td>
                                </tr>
                            <?php endwhile; ?>

                        <?php endif; ?>

                        <?php mysqli_free_result($rewards); ?>
                    </tbody>
                </table>
            </div>

        </main>

    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>


    <?php // a .js file cannot run php, so the numbers are printed once here and the script reads them from window.gapsStats and window.gapsChart ?>
    <script>
        window.gapsStats = <?= json_encode($statCards) ?>;
        window.gapsCharts = <?= json_encode([
            'posts'      => $chartData,
            'activities' => $activityChartData,
            'rewards'    => $rewardChartData,
        ]) ?>;
    </script>

</body>

</html>
