<?php
/*
|--------------------------------------------------------------------------
| All Post Statistics (admin)
|--------------------------------------------------------------------------
| Four headline numbers, a bar chart and a table of posts - all read from
| gaps_db. The date filters live in the URL (?page=allstatistics&range=week
| &start=2026-01-01&end=2026-12-31) so a refresh or a shared link keeps them.
*/

// Database connection + timezone setup.
include __DIR__ . '/../../config/conn.php';

// Admins only. Same order as Manage Accounts: login first, then the role.
// The database stores roles in lowercase, so compare against 'admin'.
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

/*
|--------------------------------------------------------------------------
| 1. Read the filters from the URL
|--------------------------------------------------------------------------
| $postCond / $commentCond are SQL snippets added after "WHERE 1=1".
| Both are built the same way, only the table prefix differs (p. = posts,
| c. = comments), so one filter applies to every query on the page.
*/

$range = $_GET['range'] ?? 'all';
$start = trim($_GET['start'] ?? '');
$end   = trim($_GET['end'] ?? '');

// Only these four words are accepted; anything else falls back to "all time".
if (!in_array($range, ['all', 'week', 'month', 'year'], true)) {
    $range = 'all';
}

// A custom date range wins only if BOTH dates are valid Y-m-d strings.
// DateTime::createFromFormat() rejects loose input like "01/02/2026" or text,
// which is also why the values below are safe to put straight into the SQL.
$startDate = DateTime::createFromFormat('Y-m-d', $start);
$endDate   = DateTime::createFromFormat('Y-m-d', $end);

if ($startDate && $endDate && $startDate <= $endDate) {
    $start = $startDate->format('Y-m-d');
    $end   = $endDate->format('Y-m-d');
} else {
    $start = '';
    $end   = '';
}

// Turn the chosen filter into one SQL condition per table.
$postCond    = '';
$commentCond = '';

if ($start !== '') {
    // Fixed, validated dates: "2026-01-01 00:00:00" to "2026-12-31 23:59:59".
    $postCond    .= " AND p.date_created BETWEEN '{$start} 00:00:00' AND '{$end} 23:59:59'";
    $commentCond .= " AND c.date_created BETWEEN '{$start} 00:00:00' AND '{$end} 23:59:59'";
} elseif ($range === 'week') {
    $postCond    .= " AND p.date_created >= NOW() - INTERVAL 7 DAY";
    $commentCond .= " AND c.date_created >= NOW() - INTERVAL 7 DAY";
} elseif ($range === 'month') {
    $postCond    .= " AND p.date_created >= NOW() - INTERVAL 30 DAY";
    $commentCond .= " AND c.date_created >= NOW() - INTERVAL 30 DAY";
} elseif ($range === 'year') {
    // From 1 January of the current year.
    $postCond    .= " AND p.date_created >= DATE_FORMAT(NOW(), '%Y-01-01')";
    $commentCond .= " AND c.date_created >= DATE_FORMAT(NOW(), '%Y-01-01')";
}

/*
|--------------------------------------------------------------------------
| 2. The four summary numbers
|--------------------------------------------------------------------------
| Plain COUNT(*) queries. Each is read as row 0, column 0 of the result.
*/

// Every post in the chosen period.
$totalPosts = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM posts p WHERE 1=1 {$postCond}"))[0];

// Every comment in the chosen period.
$totalComments = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM comments c WHERE 1=1 {$commentCond}"))[0];

// Posts marked as reported. NOTE: the current schema only has Active /
// Inactive for posts and no reports table, so this stays 0 until the
// leader adds a 'Flagged' status or a reports table.
$reportedPosts = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*) FROM posts p WHERE p.status = 'Flagged' {$postCond}"))[0];

// Comments written by normal members (not admins / moderators / business).
$userComments = (int) mysqli_fetch_row(mysqli_query($conn,
    "SELECT COUNT(*)
     FROM comments c
     JOIN users u ON u.user_id = c.user_id
     WHERE u.user_role = 'member' {$commentCond}"))[0];

/*
|--------------------------------------------------------------------------
| 3. Chart data: posts per month for the last 6 months
|--------------------------------------------------------------------------
| The chart always shows recent months rather than following the filter,
| otherwise "Last 7 days" would usually draw one single bar.
*/
$monthRows = mysqli_query($conn,
    "SELECT DATE_FORMAT(date_created, '%Y-%m') AS ym, COUNT(*) AS total
     FROM posts
     WHERE date_created >= DATE_FORMAT(NOW() - INTERVAL 5 MONTH, '%Y-%m-01')
     GROUP BY ym");

// Put the counts in a lookup table: ['2026-11' => 4, ...].
$countsByMonth = [];
while ($row = mysqli_fetch_assoc($monthRows)) {
    $countsByMonth[$row['ym']] = (int) $row['total'];
}
mysqli_free_result($monthRows);

// Always produce six points, including months with zero posts, so the
// chart never looks like it is missing bars.
$chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $stamp = strtotime("first day of -{$i} month");
    $chartData[] = [
        'label' => date('M', $stamp),
        'value' => $countsByMonth[date('Y-m', $stamp)] ?? 0,
    ];
}

/*
|--------------------------------------------------------------------------
| 4. Table rows
|--------------------------------------------------------------------------
| Newest posts first. The comment count is a small sub-query per post, so
| the post query itself does not multiply rows the way a JOIN would.
*/
$posts = mysqli_query($conn,
    "SELECT p.post_id, p.content, p.date_created, p.status, u.username,
            (SELECT COUNT(*) FROM comments c2 WHERE c2.post_id = p.post_id) AS comment_count
     FROM posts p
     JOIN users u ON u.user_id = p.user_id
     WHERE 1=1 {$postCond}
     ORDER BY p.date_created DESC
     LIMIT 25");

// The four numbers the JavaScript prints into the cards.
$statCards = [
    'totalPosts'     => $totalPosts,
    'totalComments'  => $totalComments,
    'reportedPosts'  => $reportedPosts,
    'userComments'   => $userComments,
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Statistics</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/allstatistics.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/allstatistics.js" defer></script>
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
                    <h2>All Post Statistics</h2>
                    <p class="page-sub">Admin &rsaquo; Flagged Post Statistics &rsaquo; All Post Statistics</p>
                </div>

                <a href="/RWDD2507/public/?page=manageaccounts" class="btn btn-ghost">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back
                </a>
            </div>


            <?php
            /*
             * The filter row is now a GET form, so the browser reloads the page
             * with ?range=...&start=...&end=... and PHP applies them to the SQL.
             * The hidden "page" field keeps the router on this page.
             */
            ?>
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

                            <?php // Nothing matched the filters: say that, not "loading". ?>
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
                                        // Posts may have no text at all (photo-only posts).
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

        </main>

    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>


    <?php
    /*
     * Hand the PHP numbers to the JavaScript. A .js file cannot run PHP, so
     * the values are printed once here and allstatistics.js reads them from
     * window.gapsStats / window.gapsChart.
     */
    ?>
    <script>
        window.gapsStats = <?= json_encode($statCards) ?>;
        window.gapsChart = <?= json_encode($chartData) ?>;
    </script>

</body>

</html>
