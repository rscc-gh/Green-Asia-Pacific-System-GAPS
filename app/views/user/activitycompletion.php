<?php
include __DIR__ . '/../../config/conn.php';
include __DIR__ . '/../../actions/expiry.php';

// mod only page, everyone else gets sent back
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if ($role !== 'moderator') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// members send in their finished activities and they wait here till a mod approves them
$completionQuery = "SELECT c.user_id, c.activity_id, c.content, c.image_path, c.date_joined,
        c.date_completed, c.status, u.full_name, u.user_role, a.title, a.points
    FROM activity_completion c
    JOIN users u ON u.user_id = c.user_id
    JOIN activities a ON a.activity_id = c.activity_id
    WHERE c.status = 'Pending'
    ORDER BY c.date_completed ASC, c.activity_id ASC";

$completionResult = mysqli_query($conn, $completionQuery);
$completionRows = mysqli_fetch_all($completionResult, MYSQLI_ASSOC);

// clicking a card adds userid-activityid to the url coz the table has a 2 part key
$selectedKey = trim((string) ($_GET['id'] ?? ''));
$selected = null;

foreach ($completionRows as $rowCheck) {
    if ($rowCheck['user_id'] . '-' . $rowCheck['activity_id'] === $selectedKey) {
        $selected = $rowCheck;
    }
}

// nothing picked yet so just open the first one for them
if ($selected === null && count($completionRows) > 0) {
    $selected = $completionRows[0];
}

$roleWords = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business partner',
    'member' => 'Member'
];

// numbers for the green strip
$waitingCount = count($completionRows);
$pointsReady = 0;
$memberNames = [];

foreach ($completionRows as $countRow) {
    $pointsReady += (int) $countRow['points'];
    $memberNames[$countRow['user_id']] = true;
}

$memberCount = count($memberNames);

// proof pics can be in public/uploads/activities or completions, so check both
$proofImageUrl = function ($imagePath) {
    $pathIn = ltrim(str_replace('\\', '/', trim((string) $imagePath)), '/');

    if ($pathIn === '') {
        return '';
    }

    if (file_exists(__DIR__ . '/../../../public/' . $pathIn)) {
        return '/RWDD2507/public/' . $pathIn;
    }

    $fileName = basename($pathIn);

    if (file_exists(__DIR__ . '/../../../public/uploads/activities/' . $fileName)) {
        return '/RWDD2507/public/uploads/activities/' . $fileName;
    }

    if (file_exists(__DIR__ . '/../../../public/uploads/completions/' . $fileName)) {
        return '/RWDD2507/public/uploads/completions/' . $fileName;
    }

    return '';
};

$proofImage = '';
$completedLine = 'Not recorded yet';
$joinedLine = 'Not recorded';

if ($selected !== null) {
    $proofImage = $proofImageUrl($selected['image_path']);

    if (!empty($selected['date_completed'])) {
        $completedLine = date('d M Y', strtotime($selected['date_completed']));
    }

    if (!empty($selected['date_joined'])) {
        $joinedLine = date('d M Y', strtotime($selected['date_joined']));
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Completions</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <!-- ?v=filemtime adds the file's last changed time to the link, so the browser loads the new css after a change and doesnt keep the old saved copy -->
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/pendingreview.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/pendingreview.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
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
                    <h2>Activity Completions</h2>
                    <p class="page-sub">Home &rsaquo; Activity Completions</p>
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
                    <h3>Completed activities waiting for a check</h3>
                    <p>Approve accepts the proof and gives the activity points right away. Reject gives no points.</p>
                </div>

                <div class="strip-stats">
                    <div class="strip-stat">
                        <strong><?= $waitingCount ?></strong>
                        <span>Waiting</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $pointsReady ?></strong>
                        <span>Points ready</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $memberCount ?></strong>
                        <span>Members</span>
                    </div>
                </div>
            </section>

            <?php if ($waitingCount > 0): ?>

                <div class="review-layout">

                    <!-- List on the left -->
                    <div class="review-list">

                        <?php foreach ($completionRows as $row): ?>

                            <?php
                            $rowKey = $row['user_id'] . '-' . $row['activity_id'];
                            $isOpen = $selected !== null && $selected['user_id'] . '-' . $selected['activity_id'] === $rowKey;
                            ?>

                            <a href="/RWDD2507/public/?page=activitycompletion&amp;id=<?= $rowKey ?>"
                                class="review-item <?= $isOpen ? 'is-active' : '' ?>">

                                <span class="review-avatar">
                                    <?= htmlspecialchars(strtoupper(substr($row['full_name'], 0, 1))) ?>
                                </span>

                                <div class="review-item-body">
                                    <h3><?= htmlspecialchars($row['full_name']) ?></h3>
                                    <span class="review-item-organiser"><?= htmlspecialchars($row['title']) ?></span>
                                </div>

                                <span class="review-item-side">
                                    <span class="review-item-points">+<?= (int) $row['points'] ?> pts</span>
                                    <span class="review-item-date">
                                        <?= !empty($row['date_completed'])
                                            ? date('j M', strtotime($row['date_completed']))
                                            : date('j M', strtotime($row['date_joined'])) ?>
                                    </span>
                                </span>

                            </a>

                        <?php endforeach; ?>

                    </div>

                    <!-- Details on the right -->
                    <section class="review-panel">

                        <div class="review-panel-head">
                            <span class="review-avatar review-avatar-lg">
                                <?= htmlspecialchars(strtoupper(substr($selected['full_name'], 0, 1))) ?>
                            </span>

                            <div>
                                <h3><?= htmlspecialchars($selected['full_name']) ?></h3>
                                <p class="review-panel-organiser">
                                    <?= htmlspecialchars($selected['title']) ?>
                                    &middot;
                                    +<?= (int) $selected['points'] ?> points
                                </p>
                            </div>

                            <span class="state is-pending">Pending</span>
                        </div>

                        <?php if ($proofImage !== ''): ?>
                            <div class="review-panel-media has-photo">
                                <!-- click the pic to open it full size -->
                                <button type="button" class="proof-open" id="proofOpen" title="Click to see the full pic">
                                    <img src="<?= htmlspecialchars($proofImage) ?>"
                                        alt="Proof sent by <?= htmlspecialchars($selected['full_name']) ?>">
                                    <span class="proof-open-tag">
                                        <i class="fa-solid fa-expand"></i>
                                        Click to enlarge
                                    </span>
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="review-panel-media">
                                <i class="fa-regular fa-image"></i>
                                <span>No proof photo for this completion</span>
                            </div>
                        <?php endif; ?>

                        <ul class="review-facts">
                            <li><i class="fa-regular fa-calendar-check"></i>Completed: <?= htmlspecialchars($completedLine) ?></li>
                            <li><i class="fa-regular fa-calendar"></i>Joined: <?= htmlspecialchars($joinedLine) ?></li>
                            <li><i class="fa-solid fa-user"></i><?= $roleWords[$selected['user_role']] ?? 'Member' ?></li>
                        </ul>

                        <div class="review-terms">
                            <span class="review-terms-label">Note from the member</span>
                            <p>
                                <?= trim((string) $selected['content']) !== ''
                                    ? htmlspecialchars($selected['content'])
                                    : 'No note was left with this completion.' ?>
                            </p>
                        </div>

                        <div class="review-actions">

                            <form method="POST" action="/RWDD2507/public/?page=activitycompletionaction"
                                onsubmit="return confirm('Reject this completion? No points will be given.');">
                                <input type="hidden" name="task" value="reject">
                                <input type="hidden" name="user_id" value="<?= (int) $selected['user_id'] ?>">
                                <input type="hidden" name="activity_id" value="<?= (int) $selected['activity_id'] ?>">
                                <button type="submit" class="btn btn-reject">Reject</button>
                            </form>

                            <form method="POST" action="/RWDD2507/public/?page=activitycompletionaction"
                                onsubmit="return confirm('Approve this completion and give the points?');">
                                <input type="hidden" name="task" value="approve">
                                <input type="hidden" name="user_id" value="<?= (int) $selected['user_id'] ?>">
                                <input type="hidden" name="activity_id" value="<?= (int) $selected['activity_id'] ?>">
                                <button type="submit" class="btn btn-primary">Approve</button>
                            </form>

                        </div>

                    </section>

                </div>

            <?php else: ?>

                <p class="review-empty">
                    <i class="fa-regular fa-circle-check"></i>
                    Nothing is waiting right now. New completions will show up here.
                </p>

            <?php endif; ?>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

    <?php if ($proofImage !== ''): ?>
        <!-- Full pic popup -->
        <div class="proof-lightbox" id="proofLightbox" hidden>
            <button type="button" class="proof-lightbox-close" id="proofClose" aria-label="Close">&times;</button>
            <img src="<?= htmlspecialchars($proofImage) ?>"
                alt="Proof sent by <?= htmlspecialchars($selected['full_name']) ?>">
        </div>

        <script>
            (function () {
                var openBtn = document.getElementById('proofOpen');
                var box = document.getElementById('proofLightbox');
                var closeBtn = document.getElementById('proofClose');

                if (!openBtn || !box) {
                    return;
                }

                // click the pic, popup opens with the full pic
                openBtn.addEventListener('click', function () {
                    box.hidden = false;
                    document.body.classList.add('is-proof-open');
                });

                function closeBox() {
                    box.hidden = true;
                    document.body.classList.remove('is-proof-open');
                }

                closeBtn.addEventListener('click', closeBox);

                // clicking the dark area around the pic also closes it
                box.addEventListener('click', function (e) {
                    if (e.target === box) {
                        closeBox();
                    }
                });

                // esc key closes it too
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        closeBox();
                    }
                });
            })();
        </script>
    <?php endif; ?>

</body>

</html>
