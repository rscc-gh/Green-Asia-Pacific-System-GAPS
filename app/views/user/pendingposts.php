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

// posts from members and business partners wait here before they reach the Community page
$postQuery = "SELECT p.post_id, p.content, p.image_path, p.date_created,
        u.full_name, u.user_role
    FROM posts p
    JOIN users u ON u.user_id = p.user_id
    WHERE p.status = 'Pending'
    ORDER BY p.post_id ASC";

$postResult = mysqli_query($conn, $postQuery);
$allPending = mysqli_fetch_all($postResult, MYSQLI_ASSOC);

// the three tabs on top, anything else goes back to All
$type = $_GET['type'] ?? 'all';

if (!in_array($type, ['all', 'member', 'business'], true)) {
    $type = 'all';
}

$memberCount = 0;
$partnerCount = 0;
$pendingRows = [];

foreach ($allPending as $postRow) {
    if ($postRow['user_role'] === 'member') {
        $memberCount++;
    }
    if ($postRow['user_role'] === 'business') {
        $partnerCount++;
    }

    // keep the ones for the tab they clicked
    if ($type === 'all' || $postRow['user_role'] === $type) {
        $pendingRows[] = $postRow;
    }
}

// clicking a card adds its id to the url, so the page doesnt need any javascript
$selectedId = (int) ($_GET['id'] ?? 0);
$selected = null;

foreach ($pendingRows as $rowCheck) {
    if ((int) $rowCheck['post_id'] === $selectedId) {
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
    'business' => 'Business Partner',
    'member' => 'Member'
];

$waitingCount = count($pendingRows);

// the picture only shows if the file is really there
$imageFile = '';
$hasImage = false;

if ($selected !== null && $selected['image_path'] !== '') {
    $imageFile = __DIR__ . '/../../../public/uploads/posts/' . $selected['image_path'];
    $hasImage = file_exists($imageFile);
}

$tabLinks = [
    'all' => 'All',
    'member' => 'Members',
    'business' => 'Partners'
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Posts</title>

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
                    <h2>Pending Posts</h2>
                    <p class="page-sub">Home &rsaquo; Pending Posts</p>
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
                    <h3>Posts waiting for approval</h3>
                    <p>Members and business partners send photos and captions in, and they only show on the Community page after you approve them.</p>
                </div>

                <div class="strip-stats">
                    <div class="strip-stat">
                        <strong><?= count($allPending) ?></strong>
                        <span>Waiting</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $memberCount ?></strong>
                        <span>Members</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $partnerCount ?></strong>
                        <span>Partners</span>
                    </div>
                </div>
            </section>

            <!-- All / Members / Partners -->
            <div class="review-tabs">
                <?php foreach ($tabLinks as $tabKey => $tabText): ?>
                    <a href="/RWDD2507/public/?page=pendingposts&amp;type=<?= $tabKey ?>"
                        class="review-tab <?= $type === $tabKey ? 'is-active' : '' ?>">
                        <?= $tabText ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($waitingCount > 0): ?>

                <div class="review-layout">

                    <!-- List on the left -->
                    <div class="review-list">

                        <?php foreach ($pendingRows as $row): ?>

                            <?php $isOpen = $selected !== null && (int) $row['post_id'] === (int) $selected['post_id']; ?>

                            <a href="/RWDD2507/public/?page=pendingposts&amp;type=<?= $type ?>&amp;id=<?= (int) $row['post_id'] ?>"
                                class="review-item <?= $isOpen ? 'is-active' : '' ?>">

                                <span class="review-avatar">
                                    <?= htmlspecialchars(strtoupper(substr($row['full_name'], 0, 1))) ?>
                                </span>

                                <div class="review-item-body">
                                    <h3><?= htmlspecialchars($row['full_name']) ?></h3>
                                    <span class="review-item-organiser">
                                        <?= $roleWords[$row['user_role']] ?? 'Member' ?>
                                    </span>
                                    <span class="review-item-caption">
                                        <?= $row['content'] !== '' ? htmlspecialchars($row['content']) : 'Photo with no caption.' ?>
                                    </span>
                                </div>

                                <span class="review-item-side">
                                    <span class="review-item-date"><?= date('j M', strtotime($row['date_created'])) ?></span>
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
                                    <?= $roleWords[$selected['user_role']] ?? 'Member' ?>
                                    &middot;
                                    <?= date('j M Y', strtotime($selected['date_created'])) ?>
                                </p>
                            </div>

                            <span class="state is-pending">Pending</span>
                        </div>

                        <?php if ($hasImage): ?>
                            <div class="review-panel-media has-photo">
                                <img src="/RWDD2507/public/uploads/posts/<?= htmlspecialchars($selected['image_path']) ?>"
                                    alt="Photo shared by <?= htmlspecialchars($selected['full_name']) ?>">
                            </div>
                        <?php else: ?>
                            <div class="review-panel-media">
                                <i class="fa-regular fa-image"></i>
                                <span>The photo file is missing</span>
                            </div>
                        <?php endif; ?>

                        <p class="review-panel-text">
                            <?= $selected['content'] !== '' ? htmlspecialchars($selected['content']) : 'This post has no caption, just the photo.' ?>
                        </p>

                        <div class="review-actions">

                            <form method="POST" action="/RWDD2507/public/?page=pendingpost"
                                onsubmit="return confirm('Reject this post? It will not appear on the Community page.');">
                                <input type="hidden" name="task" value="reject">
                                <input type="hidden" name="post_id" value="<?= (int) $selected['post_id'] ?>">
                                <button type="submit" class="btn btn-reject">Reject</button>
                            </form>

                            <form method="POST" action="/RWDD2507/public/?page=pendingpost">
                                <input type="hidden" name="task" value="approve">
                                <input type="hidden" name="post_id" value="<?= (int) $selected['post_id'] ?>">
                                <button type="submit" class="btn btn-primary">Approve</button>
                            </form>

                        </div>

                    </section>

                </div>

            <?php else: ?>

                <p class="review-empty">
                    <i class="fa-regular fa-circle-check"></i>
                    <?= count($allPending) > 0
                        ? 'Nothing waiting from this group right now.'
                        : 'Nothing is waiting right now. New posts will show up here.' ?>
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
