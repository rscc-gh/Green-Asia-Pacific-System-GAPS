<?php
include __DIR__ . '/../../config/conn.php';

// this page belongs to the moderator only, so everyone else gets sent away
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if ($role !== 'moderator') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// activities sent in by business partners sit here until someone checks them
$pendingQuery = "SELECT a.activity_id, a.title, a.content, a.points, a.start_date, a.end_date,
        u.full_name, u.user_role
    FROM activities a
    JOIN users u ON u.user_id = a.user_id
    WHERE a.status = 'Pending'
    ORDER BY a.activity_id ASC";

$pendingResult = mysqli_query($conn, $pendingQuery);
$pendingRows = mysqli_fetch_all($pendingResult, MYSQLI_ASSOC);

// clicking a card adds its id to the url, so the page doesnt need any javascript
$selectedId = (int) ($_GET['id'] ?? 0);
$selected = null;

foreach ($pendingRows as $rowCheck) {
    if ((int) $rowCheck['activity_id'] === $selectedId) {
        $selected = $rowCheck;
    }
}

// nothing picked yet, so open the first one for them
if ($selected === null && count($pendingRows) > 0) {
    $selected = $pendingRows[0];
}

$roleWords = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business partner',
    'member' => 'Member'
];

// numbers for the green strip
$waitingCount = count($pendingRows);
$partnerNames = [];
$pointsWaiting = 0;

foreach ($pendingRows as $countRow) {
    $partnerNames[$countRow['full_name']] = true;
    $pointsWaiting += (int) $countRow['points'];
}

$partnerCount = count($partnerNames);

// small green icon on every card, 2.6 cycle so the list isnt all the same
$iconList = ['fa-seedling', 'fa-leaf', 'fa-recycle', 'fa-bicycle'];

// dates for the panel on the right
$starts = null;
$ends = null;
$when = '';

if ($selected !== null) {
    $starts = new DateTimeImmutable($selected['start_date']);
    $ends = new DateTimeImmutable($selected['end_date']);

    $when = $starts->format('j M Y') === $ends->format('j M Y')
        ? $starts->format('j M Y')
        : $starts->format('j M Y') . ' - ' . $ends->format('j M Y');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Activities</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/pendingreview.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
            <div class="review-head">
                <div>
                    <h2>Pending Activities</h2>
                    <p class="page-sub">Home &rsaquo; Pending Activities</p>
                </div>
            </div>

            <!-- Message after approve or reject -->
            <?php if (isset($_SESSION['review_msg'])): ?>
                <div class="review-flash <?= ($_SESSION['review_msg_kind'] ?? 'ok') === 'bad' ? 'is-bad' : 'is-ok' ?>">
                    <i class="fa-solid <?= ($_SESSION['review_msg_kind'] ?? 'ok') === 'bad' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
                    <?= htmlspecialchars($_SESSION['review_msg']) ?>
                </div>
                <?php unset($_SESSION['review_msg'], $_SESSION['review_msg_kind']); ?>
            <?php endif; ?>

            <!-- Green intro strip -->
            <section class="review-strip">
                <div class="strip-text">
                    <span class="strip-tag">Moderator queue</span>
                    <h3>Activities waiting for a look</h3>
                    <p>Business partners send activities in, and they only show on the Activities page after you approve them.</p>
                </div>

                <div class="strip-stats">
                    <div class="strip-stat">
                        <strong><?= $waitingCount ?></strong>
                        <span>Waiting</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $partnerCount ?></strong>
                        <span>Partners</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $pointsWaiting ?></strong>
                        <span>Points on offer</span>
                    </div>
                </div>
            </section>

            <?php if ($waitingCount > 0): ?>

                <div class="review-layout">

                    <!-- List on the left -->
                    <div class="review-list">

                        <?php foreach ($pendingRows as $index => $row): ?>

                            <?php
                            $rowStarts = new DateTimeImmutable($row['start_date']);
                            $isOpen = $selected !== null && (int) $row['activity_id'] === (int) $selected['activity_id'];
                            ?>

                            <a href="/RWDD2507/public/?page=pendingactivities&amp;id=<?= (int) $row['activity_id'] ?>"
                                class="review-item <?= $isOpen ? 'is-active' : '' ?>">

                                <span class="review-item-icon">
                                    <i class="fa-solid <?= $iconList[$index % 4] ?>"></i>
                                </span>

                                <div class="review-item-body">
                                    <h3><?= htmlspecialchars($row['title']) ?></h3>
                                    <span class="review-item-organiser"><?= htmlspecialchars($row['full_name']) ?></span>
                                </div>

                                <span class="review-item-side">
                                    <span class="review-item-date">Starts <?= $rowStarts->format('j M') ?></span>
                                    <span class="review-item-points"><?= (int) $row['points'] ?> pts</span>
                                </span>

                            </a>

                        <?php endforeach; ?>

                    </div>

                    <!-- Details on the right -->
                    <section class="review-panel">

                        <div class="review-panel-media">
                            <i class="fa-solid fa-seedling"></i>
                            <span>No photo for activities</span>
                        </div>

                        <div class="review-panel-top">
                            <h3><?= htmlspecialchars($selected['title']) ?></h3>
                            <span class="state is-pending">Pending</span>
                        </div>

                        <p class="review-panel-organiser">
                            By <?= htmlspecialchars($selected['full_name']) ?>
                            <span>(<?= $roleWords[$selected['user_role']] ?? 'Member' ?>)</span>
                        </p>

                        <p class="review-panel-text"><?= htmlspecialchars($selected['content']) ?></p>

                        <ul class="review-facts">
                            <li><i class="fa-regular fa-calendar"></i><?= htmlspecialchars($when) ?></li>
                            <li><i class="fa-solid fa-star"></i><?= (int) $selected['points'] ?> points</li>
                        </ul>

                        <div class="review-actions">

                            <form method="POST" action="/RWDD2507/public/?page=pendingactivity"
                                onsubmit="return confirm('Reject this activity? It will stay hidden from the Activities page.');">
                                <input type="hidden" name="task" value="reject">
                                <input type="hidden" name="activity_id" value="<?= (int) $selected['activity_id'] ?>">
                                <button type="submit" class="btn btn-reject">Reject</button>
                            </form>

                            <form method="POST" action="/RWDD2507/public/?page=pendingactivity">
                                <input type="hidden" name="task" value="approve">
                                <input type="hidden" name="activity_id" value="<?= (int) $selected['activity_id'] ?>">
                                <button type="submit" class="btn btn-primary">Approve</button>
                            </form>

                        </div>

                    </section>

                </div>

            <?php else: ?>

                <p class="review-empty">
                    <i class="fa-regular fa-circle-check"></i>
                    Nothing is waiting right now. New business activities will show up here.
                </p>

            <?php endif; ?>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
