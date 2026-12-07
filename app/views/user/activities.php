<?php
include __DIR__ . '/../../config/conn.php';

$role = $_SESSION['user_role'] ?? '';
$myId = (int) ($_SESSION['user_id'] ?? 0);

// what power each role gets on this page, so only certain roles can access certain functions la
$canCreate = ($role === 'admin' || $role === 'business');
$canRemove = ($role === 'admin' || $role === 'moderator');
$canJoin = ($role === 'member');

// only approved activities show up here, the Pending business ones wait for a moderator
$listQuery = "SELECT a.*, u.full_name, u.user_role,
                (SELECT COUNT(*) FROM activity_completion c WHERE c.activity_id = a.activity_id) AS joined
              FROM activities a
              JOIN users u ON u.user_id = a.user_id
              WHERE a.status = 'Active'
              ORDER BY a.start_date ASC";

$listResult = mysqli_query($conn, $listQuery);
$activityRows = mysqli_fetch_all($listResult, MYSQLI_ASSOC);

// small set of ids this member already joined so the card can say so
$joinedIds = [];
if ($canJoin) {
    $joinResult = mysqli_query($conn, "SELECT activity_id FROM activity_completion WHERE user_id = $myId");
    while ($joinRow = mysqli_fetch_assoc($joinResult)) {
        $joinedIds[] = (int) $joinRow['activity_id'];
    }
}

// numbers for the green strip at the top
$openCount = count($activityRows);
$pointsOnOffer = 0;
$totalJoined = 0;

foreach ($activityRows as $countRow) {
    $pointsOnOffer += (int) $countRow['points'];
    $totalJoined += (int) $countRow['joined'];
}

$roleWords = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business partner',
    'member' => 'Member'
];

// the small tile icon on each card pic there, 2.6 cycle through 4 green ones so the list isnt all the same
$iconList = ['fa-seedling', 'fa-leaf', 'fa-recycle', 'fa-bicycle'];

$nowStamp = date('Y-m-d H:i:s');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activities</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/activities.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/activities.js" defer></script>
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
        <main class="page-main">

            <!-- Heading -->
            <div class="activities-head">
                <div>
                    <h2>Activities</h2>
                    <p class="page-sub">Home &rsaquo; Activities</p>
                </div>

                <?php if ($canCreate): ?>
                    <button type="button" class="btn btn-primary" id="openCreate">
                        <i class="fa-solid fa-plus"></i>
                        Create Activity
                    </button>
                <?php endif; ?>
            </div>

            <!-- Message after a form was sent -->
            <?php if (isset($_SESSION['activity_msg'])): ?>
                <div class="activity-flash <?= ($_SESSION['activity_msg_kind'] ?? 'ok') === 'bad' ? 'is-bad' : 'is-ok' ?>">
                    <i class="fa-solid <?= ($_SESSION['activity_msg_kind'] ?? 'ok') === 'bad' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
                    <?= htmlspecialchars($_SESSION['activity_msg']) ?>
                </div>
                <?php unset($_SESSION['activity_msg'], $_SESSION['activity_msg_kind']); ?>
            <?php endif; ?>

            <!-- Green intro strip -->
            <section class="activity-strip">
                <div class="strip-text">
                    <span class="strip-tag">Green activities</span>
                    <h3>Do something good, earn points</h3>
                    <p>Join a campus or community activity, send your proof and the points go into your rewards.</p>
                </div>

                <div class="strip-stats">
                    <div class="strip-stat">
                        <strong><?= $openCount ?></strong>
                        <span>Open now</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $pointsOnOffer ?></strong>
                        <span>Points on offer</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $totalJoined ?></strong>
                        <span>Total joins</span>
                    </div>
                </div>
            </section>

            <!-- Search + sort -->
            <div class="filter-row">
                <div class="filter-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="activitySearch" placeholder="Search activities..">
                </div>

                <select id="activitySort" aria-label="Sort by">
                    <option value="soonest">Sort by : Soonest</option>
                    <option value="latest">Sort by : Latest</option>
                    <option value="points">Sort by : Most points</option>
                    <option value="name">Sort by : Name</option>
                </select>
            </div>

            <!-- Activity list -->
            <div class="activity-list" id="activityList">

                <?php if ($openCount > 0): ?>

                    <?php foreach ($activityRows as $index => $row): ?>

                        <?php
                        $starts = new DateTimeImmutable($row['start_date']);
                        $ends = new DateTimeImmutable($row['end_date']);

                        $when = $starts->format('j M Y') === $ends->format('j M Y')
                            ? $starts->format('j M Y')
                            : $starts->format('j M Y') . ' - ' . $ends->format('j M Y');

                        if ($row['end_date'] < $nowStamp) {
                            $state = 'Closed';
                            $stateClass = 'is-closed';
                        } elseif ($row['start_date'] > $nowStamp) {
                            $state = 'Upcoming';
                            $stateClass = 'is-upcoming';
                        } else {
                            $state = 'Ongoing';
                            $stateClass = 'is-ongoing';
                        }

                        $organiser = $row['full_name'];
                        $organiserRole = $roleWords[$row['user_role']] ?? 'Member';
                        $hasJoined = in_array((int) $row['activity_id'], $joinedIds, true);
                        ?>

                        <article class="activity-card"
                            data-title="<?= htmlspecialchars(strtolower($row['title']), ENT_QUOTES) ?>"
                            data-organiser="<?= htmlspecialchars(strtolower($organiser), ENT_QUOTES) ?>"
                            data-text="<?= htmlspecialchars(strtolower($row['content']), ENT_QUOTES) ?>"
                            data-points="<?= (int) $row['points'] ?>"
                            data-start="<?= $starts->format('Y-m-d') ?>"
                            data-end="<?= $ends->format('Y-m-d') ?>">

                            <div class="activity-icon">
                                <i class="fa-solid <?= $iconList[$index % 4] ?>"></i>
                            </div>

                            <div class="activity-body">
                                <div class="activity-top">
                                    <h3><?= htmlspecialchars($row['title']) ?></h3>
                                    <span class="state <?= $stateClass ?>"><?= $state ?></span>
                                </div>

                                <p class="activity-organiser">
                                    Organiser : <?= htmlspecialchars($organiser) ?> <span>(<?= $organiserRole ?>)</span>
                                </p>

                                <p class="activity-desc"><?= htmlspecialchars($row['content']) ?></p>

                                <ul class="activity-meta">
                                    <li><i class="fa-regular fa-calendar"></i><?= $when ?></li>
                                    <li><i class="fa-solid fa-star"></i><?= (int) $row['points'] ?> points</li>
                                    <li><i class="fa-solid fa-user-group"></i><?= (int) $row['joined'] ?> joined</li>
                                </ul>
                            </div>

                            <div class="activity-actions">

                                <button type="button" class="btn btn-ghost btn-sm js-details"
                                    data-title="<?= htmlspecialchars($row['title'], ENT_QUOTES) ?>"
                                    data-organiser="<?= htmlspecialchars($organiser . ' (' . $organiserRole . ')', ENT_QUOTES) ?>"
                                    data-content="<?= htmlspecialchars($row['content'], ENT_QUOTES) ?>"
                                    data-when="<?= htmlspecialchars($when, ENT_QUOTES) ?>"
                                    data-points="<?= (int) $row['points'] ?>"
                                    data-joined="<?= (int) $row['joined'] ?>"
                                    data-state="<?= $state ?>">
                                    Details
                                </button>

                                <?php if ($canJoin && $hasJoined): ?>
                                    <button type="button" class="btn btn-sm is-done" disabled>
                                        <i class="fa-solid fa-check"></i>
                                        Joined
                                    </button>

                                    <form method="POST" action="/RWDD2507/public/?page=activity">
                                        <input type="hidden" name="task" value="cancel">
                                        <input type="hidden" name="activity_id" value="<?= (int) $row['activity_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-quiet">Leave</button>
                                    </form>

                                <?php elseif ($canJoin && $state !== 'Closed'): ?>
                                    <form method="POST" action="/RWDD2507/public/?page=activity">
                                        <input type="hidden" name="task" value="join">
                                        <input type="hidden" name="activity_id" value="<?= (int) $row['activity_id'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Join</button>
                                    </form>

                                <?php elseif ($canJoin): ?>
                                    <button type="button" class="btn btn-sm is-done" disabled>Closed</button>
                                <?php endif; ?>

                                <?php if ($canRemove): ?>
                                    <form method="POST" action="/RWDD2507/public/?page=activity"
                                        onsubmit="return confirm('Confirm remove activity? Members who completed this activity will still have their record.');">
                                        <input type="hidden" name="task" value="remove">
                                        <input type="hidden" name="activity_id" value="<?= (int) $row['activity_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Remove</button>
                                    </form>
                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <p class="activity-empty" id="activityEmpty" <?= $openCount > 0 ? 'hidden' : '' ?>>
                <i class="fa-regular fa-folder-open"></i>
                <?= $openCount > 0 ? 'No activity matches that search.' : 'No activities yet. Check back soon.' ?>
            </p>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

    <!-- Details Popup -->
    <div class="modal-overlay" id="detailsModal">
        <div class="modal activity-detail">
            <button type="button" class="modal-close" id="closeDetails">&times;</button>

            <span class="detail-tag" id="detailState"></span>
            <h3 id="detailTitle"></h3>
            <p class="detail-organiser" id="detailOrganiser"></p>
            <p class="detail-content" id="detailContent"></p>

            <ul class="detail-meta">
                <li><i class="fa-regular fa-calendar"></i><span id="detailWhen"></span></li>
                <li><i class="fa-solid fa-star"></i><span id="detailPoints"></span> points</li>
                <li><i class="fa-solid fa-user-group"></i><span id="detailJoined"></span> joined</li>
            </ul>
        </div>
    </div>

    <!-- Create Popup, only admin and business can open it -->
    <?php if ($canCreate): ?>
        <div class="modal-overlay" id="createModal">
            <div class="modal activity-create">
                <button type="button" class="modal-close" id="closeCreate">&times;</button>

                <span class="detail-tag">New activity</span>
                <h3>Create activity</h3>

                <p class="create-hint">
                    <?= $role === 'business'
                        ? 'Your activity is sent to a moderator first and shows up here after it gets approved.'
                        : 'Your activity goes live on this page right away.' ?>
                </p>

                <form method="POST" action="/RWDD2507/public/?page=activity" class="create-form">
                    <input type="hidden" name="task" value="create">

                    <label for="newTitle">Title</label>
                    <input type="text" id="newTitle" name="title" maxlength="32" required placeholder="Beach cleanup">

                    <label for="newContent">What will people do</label>
                    <textarea id="newContent" name="content" maxlength="255" rows="3" required
                        placeholder="Pick up litter along the shore from 9am to 12pm"></textarea>

                    <label for="newPoints">Points</label>
                    <input type="number" id="newPoints" name="points" min="0" max="9999" value="10" required>

                    <div class="create-pair">
                        <div>
                            <label for="newStart">Start date</label>
                            <input type="date" id="newStart" name="start_date" required>
                        </div>
                        <div>
                            <label for="newEnd">End date</label>
                            <input type="date" id="newEnd" name="end_date" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">
                        <?= $role === 'business' ? 'Send for approval' : 'Create activity' ?>
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

</body>

</html>
