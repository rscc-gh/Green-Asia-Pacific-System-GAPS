<?php
include __DIR__ . '/../../config/conn.php';
include __DIR__ . '/../../actions/expiry.php';

// must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$fullName = $_SESSION['full_name'];
$userRole = $_SESSION['user_role'];

// the status buttons ride beside the search box, members only
$statusSwitch = '';

if ($userRole === 'member') {
    $statusSwitch = '
                <div class="dash-status-switch">
                    <button type="button" class="dash-status-btn"
                        data-status="Complete">Complete</button>
                    <button type="button" class="dash-status-btn"
                        data-status="Pending">Pending</button>
                </div>';
} elseif ($userRole === 'business') {
    $statusSwitch = '
                <div class="dash-status-switch">
                    <button type="button" class="dash-status-btn"
                        data-status="Active">Active</button>
                    <button type="button" class="dash-status-btn"
                        data-status="Pending">Pending</button>
                </div>';
} elseif ($userRole === 'admin') {
    $statusSwitch = '
                <div class="dash-status-switch">
                    <button type="button" class="dash-status-btn"
                        data-status="Active">Active</button>
                    <button type="button" class="dash-status-btn"
                        data-status="Inactive">Inactive</button>
                </div>';
} elseif ($userRole === 'moderator') {
    $statusSwitch = '
                <div class="dash-status-switch">
                    <button type="button" class="dash-status-btn"
                        data-status="Complete">Complete</button>
                    <button type="button" class="dash-status-btn"
                        data-status="Pending">Pending</button>
                </div>';
}

// search box, printed above the tables of each role
$filterBox = '
            <div class="dash-filter">
                <label class="dash-filter-label" for="rowFilter"><i class="fa-solid fa-magnifying-glass"></i> Filter the tables</label>
                <input type="text" id="rowFilter" class="dash-filter-input"
                    placeholder="Search by name">' . $statusSwitch . '
                <p class="dash-filter-note" id="rowFilterEmpty" hidden>No rows match that search.</p>
            </div>

';

// return 0 if the query fails so the page still loads
function countRows($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_row($result);

    return (int) $row[0];
}

// role labels
$roleNames = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business Partner',
    'member' => 'Member'
];

$roleName = $roleNames[$userRole] ?? 'Member';

// my own numbers
$myPoints = countRows($conn, "SELECT COALESCE(SUM(points), 0) FROM points_ledger WHERE user_id = $userId");
$myBadges = countRows($conn, "SELECT COUNT(*) FROM member_badges WHERE user_id = $userId");
$myJoined = countRows($conn, "SELECT COUNT(*) FROM activity_completion WHERE user_id = $userId");
$myRewards = countRows($conn, "SELECT COUNT(*) FROM points_ledger WHERE user_id = $userId AND reward_id IS NOT NULL");
$myStreak = countRows($conn, "SELECT COALESCE(MAX(current_streak), 0) FROM login_streak WHERE user_id = $userId");

// leaderboard
$boardQuery = "SELECT u.full_name, COALESCE(SUM(l.points), 0) AS total
    FROM users u
    LEFT JOIN points_ledger l ON u.user_id = l.user_id
    WHERE l.points > 0
    GROUP BY u.user_id, u.full_name
    ORDER BY total DESC LIMIT 5";

$boardResult = mysqli_query($conn, $boardQuery);

$stats = [];
$heroTagline = '';
$heroLink = '';
$heroLinkText = '';
$heroCardLabel = '';
$heroCardValue = 0;
$heroNote = '';

if ($userRole === 'member') {

    $heroTagline = 'Every action counts. Keep going and make a positive impact.';
    $heroLink = '?page=activities';
    $heroLinkText = 'Find an activity';
    $heroCardLabel = 'Green points';
    $heroCardValue = $myPoints;
    if ($myStreak > 0) {
        $heroNote = $myStreak . ' day login streak';
    } else {
        $heroNote = 'Log in daily to build a streak';
    }

    $stats = [
        ['Green points', $myPoints, 'fa-coins'],
        ['Badges earned', $myBadges, 'fa-award'],
        ['Activities joined', $myJoined, 'fa-people-group'],
        ['Rewards redeemed', $myRewards, 'fa-gift']
    ];

    // open activities, same rule as the activities page
    $tileQuery = "SELECT title, points, start_date, end_date FROM activities
        WHERE status = 'Active'
        ORDER BY start_date ASC LIMIT 3";

    $tileResult = mysqli_query($conn, $tileQuery);

    // joined activities
    $joinQuery = "SELECT a.title, a.points, c.date_joined, c.status
        FROM activity_completion c
        JOIN activities a ON c.activity_id = a.activity_id
        WHERE c.user_id = $userId
        ORDER BY c.date_joined DESC LIMIT 5";

    $joinResult = mysqli_query($conn, $joinQuery);

} elseif ($userRole === 'business') {

    $businessActivities = countRows($conn, "SELECT COUNT(*) FROM activities WHERE user_id = $userId");
    $businessRewards = countRows($conn, "SELECT COUNT(*) FROM rewards WHERE user_id = $userId");
    $businessPosts = countRows($conn, "SELECT COUNT(*) FROM posts WHERE user_id = $userId");
    $pointsOffered = countRows($conn, "SELECT COALESCE(SUM(points), 0) FROM activities WHERE user_id = $userId");
    $joinsOnMine = countRows($conn, "SELECT COUNT(*) FROM activity_completion c
        JOIN activities a ON c.activity_id = a.activity_id WHERE a.user_id = $userId");

    $heroTagline = 'Partner with us for a greener tomorrow. Create, engage and make an impact.';
    $heroLink = '?page=myrewardscreated';
    $heroLinkText = 'Manage rewards';
    $heroCardLabel = 'Points offered';
    $heroCardValue = $pointsOffered;
    $heroNote = $joinsOnMine . ' joins on your activities';

    $stats = [
        ['Activities created', $businessActivities, 'fa-calendar-plus'],
        ['Rewards created', $businessRewards, 'fa-gift'],
        ['Points offered', $pointsOffered, 'fa-star'],
        ['Posts shared', $businessPosts, 'fa-camera']
    ];

    $activityQuery = "SELECT title, points, status, end_date FROM activities
        WHERE user_id = $userId ORDER BY activity_id DESC LIMIT 6";
    $activityResult = mysqli_query($conn, $activityQuery);

    $postQuery = "SELECT content, status, date_created FROM posts
        WHERE user_id = $userId ORDER BY post_id DESC LIMIT 4";
    $postResult = mysqli_query($conn, $postQuery);

    $rewardQuery = "SELECT title, point_cost FROM rewards
        WHERE user_id = $userId ORDER BY reward_id DESC LIMIT 4";
    $rewardResult = mysqli_query($conn, $rewardQuery);

} elseif ($userRole === 'admin') {

    $totalMembers = countRows($conn, "SELECT COUNT(*) FROM users WHERE user_role = 'member'");
    $totalBusiness = countRows($conn, "SELECT COUNT(*) FROM users WHERE user_role = 'business'");
    $totalMods = countRows($conn, "SELECT COUNT(*) FROM users WHERE user_role = 'moderator'");
    $totalAdmins = countRows($conn, "SELECT COUNT(*) FROM users WHERE user_role = 'admin'");
    $totalUsers = $totalMembers + $totalBusiness + $totalMods + $totalAdmins;
    $pointsIssued = countRows($conn, "SELECT COALESCE(SUM(points), 0) FROM points_ledger");
    $activeActivities = countRows($conn, "SELECT COUNT(*) FROM activities WHERE status = 'Active'");
    $pendingPosts = countRows($conn, "SELECT COUNT(*) FROM posts WHERE status = 'Pending'");
    $pendingActivities = countRows($conn, "SELECT COUNT(*) FROM activities WHERE status = 'Pending'");

    $heroTagline = 'Together we build a greener, cleaner and more sustainable future for the Asia Pacific.';
    $heroLink = '?page=allstatistics';
    $heroLinkText = 'View all statistics';
    $heroCardLabel = 'Accounts on GAPS';
    $heroCardValue = $totalUsers;
    $heroNote = $activeActivities . ' activities running';

    $stats = [
        ['Members', $totalMembers, 'fa-users'],
        ['Business partners', $totalBusiness, 'fa-store'],
        ['Points issued', $pointsIssued, 'fa-star'],
        ['Active activities', $activeActivities, 'fa-calendar-check']
    ];

    $userQuery = "SELECT full_name, user_role, status FROM users ORDER BY user_id DESC LIMIT 5";
    $userResult = mysqli_query($conn, $userQuery);

    // count per role for the bars
    $roles = ['member', 'business', 'moderator', 'admin'];
    $roleCounts = [];

    for ($i = 0; $i < count($roles); $i++) {
        $roleCounts[$roles[$i]] = countRows($conn, "SELECT COUNT(*) FROM users WHERE user_role = '{$roles[$i]}'");
    }

} else {

    $pendingPosts = countRows($conn, "SELECT COUNT(*) FROM posts WHERE status = 'Pending'");
    $pendingActivities = countRows($conn, "SELECT COUNT(*) FROM activities WHERE status = 'Pending'");
    $completionCount = countRows($conn, "SELECT COUNT(*) FROM activity_completion WHERE status = 'Pending'");
    $commentCount = countRows($conn, "SELECT COUNT(*) FROM comments WHERE status = 'Active'");

    $heroTagline = 'Review, approve and keep our community safe and green.';
    $heroLink = '?page=community';
    $heroLinkText = 'Open community';
    $heroCardLabel = 'Waiting for review';
    $heroCardValue = $pendingPosts;
    $heroNote = 'posts from members and partners';

    $stats = [
        ['Pending posts', $pendingPosts, 'fa-clock'],
        ['Pending activities', $pendingActivities, 'fa-clipboard-list'],
        ['Pending completions', $completionCount, 'fa-circle-check'],
        ['Comments', $commentCount, 'fa-comment']
    ];

    $reviewQuery = "SELECT p.content, p.status, p.date_created, u.full_name, u.user_role
        FROM posts p
        JOIN users u ON p.user_id = u.user_id
        WHERE p.status = 'Pending'
        ORDER BY p.post_id ASC LIMIT 5";
    $reviewResult = mysqli_query($conn, $reviewQuery);

    $completionQuery = "SELECT c.date_joined, c.status, u.full_name, a.title
        FROM activity_completion c
        JOIN users u ON c.user_id = u.user_id
        JOIN activities a ON c.activity_id = a.activity_id
        WHERE c.status IN ('Complete', 'Pending')
        ORDER BY c.date_joined DESC LIMIT 5";
    $completionResult = mysqli_query($conn, $completionQuery);
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/dashboard.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/dashboard.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <script src="/RWDD2507/public/assets/js/dashboard.js" defer></script>
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>

    <!-- Main Layout and Sidebar -->
    <div class="main-layout">

        <!-- Sidebar -->
        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>

        <!-- Main Body -->
        <main class="dashboard-page">

            <section class="dash-hero">

                <div class="dash-hero-text">

                    <p class="dash-hero-tag"><?= $roleName ?></p>

                    <h1>Welcome back, <?= htmlspecialchars($fullName) ?>!</h1>

                    <p class="dash-hero-line"><?= $heroTagline ?></p>

                    <a class="dash-btn" href="/RWDD2507/public/<?= $heroLink ?>"><?= $heroLinkText ?></a>

                </div>

                <div class="dash-hero-card">

                    <p class="dash-hero-label"><?= $heroCardLabel ?></p>
                    <p class="dash-hero-value"><?= $heroCardValue ?></p>
                    <p class="dash-hero-note"><?= $heroNote ?></p>

                </div>

            </section>

            <section class="dash-stats">

                <?php for ($i = 0; $i < count($stats); $i++): ?>

                    <div class="dash-stat">
                        <div class="dash-stat-top">
                            <p class="dash-stat-label"><?= $stats[$i][0] ?></p>
                            <span class="dash-stat-icon"><i class="fa-solid <?= $stats[$i][2] ?>"></i></span>
                        </div>
                        <p class="dash-stat-value"><?= $stats[$i][1] ?></p>
                    </div>

                <?php endfor; ?>

            </section>

            <div class="dash-columns">

                <div class="dash-main">

                    <?php if ($userRole === 'member'): ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Activities you can join</h3>
                                <a href="/RWDD2507/public/?page=activities" class="dash-card-link">See all</a>
                            </div>

                            <?php if (mysqli_num_rows($tileResult) > 0): ?>

                                <div class="dash-tiles">

                                    <?php
                                    $tileIcons = ['fa-seedling', 'fa-leaf', 'fa-recycle', 'fa-bicycle'];
                                    $tileNo = 0;
                                    ?>

                                    <?php while ($tile = mysqli_fetch_assoc($tileResult)): ?>

                                        <div class="dash-tile">

                                            <div class="dash-tile-head">
                                                <span class="dash-tile-icon"><i class="fa-solid <?= $tileIcons[$tileNo % 4] ?>"></i></span>
                                                <p class="dash-tile-points"><?= (int) $tile['points'] ?> pts</p>
                                            </div>

                                            <p class="dash-tile-title"><?= htmlspecialchars($tile['title']) ?></p>
                                            <p class="dash-tile-meta">
                                                <?php
                                                $startsOn = strtotime($tile['start_date']);
                                                $endsOn = strtotime($tile['end_date']);
                                                ?>
                                                <?php if ($startsOn > time()): ?>
                                                    Starts <?= date('d M Y', $startsOn) ?>
                                                <?php elseif ($endsOn && $endsOn < time()): ?>
                                                    Closed
                                                <?php else: ?>
                                                    Closes <?= date('d M Y', $endsOn) ?>
                                                <?php endif; ?>
                                            </p>

                                        </div>

                                        <?php $tileNo++; ?>

                                    <?php endwhile; ?>

                                </div>

                            <?php else: ?>

                                <p class="dash-empty">No activities are open right now.</p>

                            <?php endif; ?>

                        </section>

                        <?= $filterBox ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Your recent activity</h3>
                            </div>

                            <?php if (mysqli_num_rows($joinResult) > 0): ?>

                                <table class="dash-table" id="joinTable">

                                    <thead>
                                        <tr>
                                            <th>Activity</th>
                                            <th>Points</th>
                                            <th>Joined</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php while ($join = mysqli_fetch_assoc($joinResult)): ?>

                                            <tr data-status="<?= htmlspecialchars($join['status']) ?>">
                                                <td><?= htmlspecialchars($join['title']) ?></td>
                                                <td>+<?= (int) $join['points'] ?></td>
                                                <td><?= date('d M Y', strtotime($join['date_joined'])) ?></td>
                                                <td>
                                                    <span class="dash-pill dash-pill-ok"><?= $join['status'] ?></span>
                                                </td>
                                            </tr>

                                        <?php endwhile; ?>

                                    </tbody>

                                </table>

                            <?php else: ?>

                                <p class="dash-empty">You have not joined an activity yet.</p>

                            <?php endif; ?>

                        </section>

                    <?php elseif ($userRole === 'business'): ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Your activities</h3>
                                <a href="/RWDD2507/public/?page=myactivitiescreated" class="dash-card-link">Manage</a>
                            </div>

                            <?php if (mysqli_num_rows($activityResult) > 0): ?>

                                <div class="dash-tiles">

                                    <?php
                                    $tileIcons = ['fa-seedling', 'fa-leaf', 'fa-recycle', 'fa-bicycle'];
                                    $tileNo = 0;
                                    ?>

                                    <?php while ($mine = mysqli_fetch_assoc($activityResult)): ?>

                                        <div class="dash-tile">

                                            <div class="dash-tile-head">
                                                <span class="dash-tile-icon"><i class="fa-solid <?= $tileIcons[$tileNo % 4] ?>"></i></span>
                                                <p class="dash-tile-points"><?= (int) $mine['points'] ?> pts</p>
                                            </div>

                                            <p class="dash-tile-title"><?= htmlspecialchars($mine['title']) ?></p>
                                            <p class="dash-tile-meta">
                                                ends <?= date('d M Y', strtotime($mine['end_date'])) ?>
                                            </p>

                                            <?php if ($mine['status'] === 'Active'): ?>
                                                <span class="dash-pill dash-pill-ok">Active</span>
                                            <?php else: ?>
                                                <span class="dash-pill dash-pill-wait"><?= $mine['status'] ?></span>
                                            <?php endif; ?>

                                        </div>

                                        <?php $tileNo++; ?>

                                    <?php endwhile; ?>

                                </div>

                            <?php else: ?>

                                <p class="dash-empty">You have not created an activity yet.</p>

                            <?php endif; ?>

                        </section>

                        <?= $filterBox ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Your recent posts</h3>
                                <a href="/RWDD2507/public/?page=community" class="dash-card-link">Community</a>
                            </div>

                            <?php if (mysqli_num_rows($postResult) > 0): ?>

                                <table class="dash-table dash-table-posts">

                                    <thead>
                                        <tr>
                                            <th>Post</th>
                                            <th>Posted</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php while ($mine = mysqli_fetch_assoc($postResult)): ?>

                                            <?php
                                            if (trim($mine['content']) === '') {
                                                $excerpt = 'Photo post';
                                            } else {
                                                $excerpt = $mine['content'];
                                            }
                                            ?>

                                            <tr data-status="<?= htmlspecialchars($mine['status']) ?>">
                                                <td><?= htmlspecialchars($excerpt) ?></td>
                                                <td><?= date('d M Y', strtotime($mine['date_created'])) ?></td>
                                                <td>
                                                    <?php if ($mine['status'] === 'Active'): ?>
                                                        <span class="dash-pill dash-pill-ok">Active</span>
                                                    <?php else: ?>
                                                        <span class="dash-pill dash-pill-wait"><?= $mine['status'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>

                                        <?php endwhile; ?>

                                    </tbody>

                                </table>

                            <?php else: ?>

                                <p class="dash-empty">You have not shared a post yet.</p>

                            <?php endif; ?>

                        </section>

                    <?php elseif ($userRole === 'admin'): ?>

                        <?= $filterBox ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Recent accounts</h3>
                                <a href="/RWDD2507/public/?page=manageaccounts" class="dash-card-link">Manage</a>
                            </div>

                            <table class="dash-table dash-table-accounts">

                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    <?php while ($account = mysqli_fetch_assoc($userResult)): ?>

                                        <tr data-status="<?= htmlspecialchars($account['status']) ?>">
                                            <td><?= htmlspecialchars($account['full_name']) ?></td>
                                            <td><?= $roleNames[$account['user_role']] ?? $account['user_role'] ?></td>
                                            <td>
                                                <span class="dash-pill dash-pill-ok"><?= $account['status'] ?></span>
                                            </td>
                                        </tr>

                                    <?php endwhile; ?>

                                </tbody>

                            </table>

                        </section>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Accounts by role</h3>
                            </div>

                            <?php
                            $largest = max($roleCounts);
                            ?>

                            <?php for ($i = 0; $i < count($roles); $i++): ?>

                                <?php
                                $key = $roles[$i];
                                $width = 0;

                                if ($largest > 0) {
                                    $width = round($roleCounts[$key] / $largest * 100);
                                }
                                ?>

                                <div class="dash-bar">

                                    <p class="dash-bar-label"><?= $roleNames[$key] ?></p>

                                    <div class="dash-bar-track">
                                        <div class="dash-bar-fill" style="width: <?= $width ?>%;"></div>
                                    </div>

                                    <span class="dash-bar-value"><?= $roleCounts[$key] ?></span>

                                </div>

                            <?php endfor; ?>

                        </section>

                    <?php else: ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Posts waiting for review</h3>
                                <a href="/RWDD2507/public/?page=community" class="dash-card-link">Community</a>
                            </div>

                            <?php if (mysqli_num_rows($reviewResult) > 0): ?>

                                <table class="dash-table dash-table-flagged">

                                    <thead>
                                        <tr>
                                            <th>Author</th>
                                            <th>Post</th>
                                            <th>Sent</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php while ($waiting = mysqli_fetch_assoc($reviewResult)): ?>

                                            <?php
                                            if (trim($waiting['content']) === '') {
                                                $excerpt = 'Photo post';
                                            } else {
                                                $excerpt = $waiting['content'];
                                            }
                                            ?>

                                            <tr>
                                                <td>
                                                    <?= htmlspecialchars($waiting['full_name']) ?>
                                                    <span class="dash-small">
                                                        <?= $roleNames[$waiting['user_role']] ?? $waiting['user_role'] ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($excerpt) ?></td>
                                                <td><?= date('d M Y', strtotime($waiting['date_created'])) ?></td>
                                                <td>
                                                    <span class="dash-pill dash-pill-wait"><?= $waiting['status'] ?></span>
                                                </td>
                                            </tr>

                                        <?php endwhile; ?>

                                    </tbody>

                                </table>

                            <?php else: ?>

                                <p class="dash-empty">Nothing is waiting for review. Good work.</p>

                            <?php endif; ?>

                        </section>

                        <?= $filterBox ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Recent activity completions</h3>
                            </div>

                            <?php if (mysqli_num_rows($completionResult) > 0): ?>

                                <table class="dash-table dash-table-pending">

                                    <thead>
                                        <tr>
                                            <th>Member</th>
                                            <th>Activity</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php while ($done = mysqli_fetch_assoc($completionResult)): ?>

                                            <tr data-status="<?= htmlspecialchars($done['status']) ?>">
                                                <td><?= htmlspecialchars($done['full_name']) ?></td>
                                                <td><?= htmlspecialchars($done['title']) ?></td>
                                                <td><?= date('d M Y', strtotime($done['date_joined'])) ?></td>
                                                <td>
                                                    <span class="dash-pill dash-pill-ok"><?= $done['status'] ?></span>
                                                </td>
                                            </tr>

                                        <?php endwhile; ?>

                                    </tbody>

                                </table>

                            <?php else: ?>

                                <p class="dash-empty">No completions have come in yet.</p>

                            <?php endif; ?>

                        </section>

                    <?php endif; ?>

                </div>

                <div class="dash-side">

                    <?php if ($userRole === 'member'): ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Top point earners</h3>
                                <a href="/RWDD2507/public/?page=badges" class="dash-card-link">Badges</a>
                            </div>

                            <?php $place = 0; ?>

                            <?php while ($earner = mysqli_fetch_assoc($boardResult)): ?>

                                <?php $place = $place + 1; ?>

                                <div class="dash-row">

                                    <div class="dash-rank"><?= $place ?></div>

                                    <div class="dash-row-text">
                                        <p class="dash-row-title"><?= htmlspecialchars($earner['full_name']) ?></p>
                                    </div>

                                    <span class="dash-row-points"><?= (int) $earner['total'] ?></span>

                                </div>

                            <?php endwhile; ?>

                        </section>

                        <section class="dash-card dash-streak">

                            <h3>Keep it going</h3>

                            <p class="dash-streak-days"><?= $myStreak ?></p>
                            <p class="dash-streak-label">day login streak</p>

                            <p class="dash-text">
                                Log in every day to grow your streak and earn badges along the way.
                            </p>

                        </section>

                    <?php elseif ($userRole === 'business'): ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Your rewards</h3>
                            </div>

                            <?php if (mysqli_num_rows($rewardResult) > 0): ?>

                                <?php while ($voucher = mysqli_fetch_assoc($rewardResult)): ?>

                                    <div class="dash-row">

                                        <div class="dash-row-text">
                                            <p class="dash-row-title"><?= htmlspecialchars($voucher['title']) ?></p>
                                            <p class="dash-row-meta"><?= (int) $voucher['point_cost'] ?> points</p>
                                        </div>

                                    </div>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <p class="dash-empty">You have not added a reward yet.</p>

                            <?php endif; ?>

                        </section>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Your engagement</h3>
                            </div>

                            <p class="dash-stat-label">Joins on your activities</p>
                            <p class="dash-side-big"><?= $joinsOnMine ?></p>

                            <p class="dash-stat-label">Points you offered</p>
                            <p class="dash-side-big"><?= $pointsOffered ?></p>

                            <p class="dash-stat-label">Posts you shared</p>
                            <p class="dash-side-big"><?= $businessPosts ?></p>

                        </section>

                    <?php elseif ($userRole === 'admin'): ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Top point earners</h3>
                            </div>

                            <?php $place = 0; ?>

                            <?php while ($earner = mysqli_fetch_assoc($boardResult)): ?>

                                <?php $place = $place + 1; ?>

                                <div class="dash-row">

                                    <div class="dash-rank"><?= $place ?></div>

                                    <div class="dash-row-text">
                                        <p class="dash-row-title"><?= htmlspecialchars($earner['full_name']) ?></p>
                                    </div>

                                    <span class="dash-row-points"><?= (int) $earner['total'] ?></span>

                                </div>

                            <?php endwhile; ?>

                        </section>

                        <section class="dash-card dash-attention">

                            <h3>Needs attention</h3>

                            <p class="dash-stat-label">Posts waiting for review</p>
                            <p class="dash-side-big"><?= $pendingPosts ?></p>

                            <p class="dash-stat-label">Pending activities</p>
                            <p class="dash-side-big"><?= $pendingActivities ?></p>

                            <p class="dash-text">
                                Moderation is handled by moderators from their own dashboard.
                            </p>

                        </section>

                    <?php else: ?>

                        <section class="dash-card">

                            <div class="dash-card-head">
                                <h3>Quick numbers</h3>
                            </div>

                            <p class="dash-stat-label">Posts waiting for review</p>
                            <p class="dash-side-big"><?= $pendingPosts ?></p>

                            <p class="dash-stat-label">Pending activities</p>
                            <p class="dash-side-big"><?= $pendingActivities ?></p>

                            <p class="dash-stat-label">Completions to check</p>
                            <p class="dash-side-big"><?= $completionCount ?></p>

                        </section>

                        <section class="dash-card dash-streak">

                            <h3>Before you approve</h3>

                            <p class="dash-text">
                                Check that the photo matches the caption and that the post is safe for
                                the rest of the community.
                            </p>

                        </section>

                    <?php endif; ?>

                </div>

            </div>

            <section class="dash-quote">

                <div>
                    <h3>Small actions, big impact.</h3>
                    <p>Every activity, post and reward adds up for a greener APU.</p>
                </div>

                <a class="dash-btn dash-btn-light" href="/RWDD2507/public/?page=activities">Explore activities</a>

            </section>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
