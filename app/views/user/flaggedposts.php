<?php
// this page is the review queue for flagged posts and flagged comments.
// admins and moderators can both open it. keep clears the flag, and remove
// hides the item from Community without deleting the row.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

// admins and moderators only. everyone else goes back to their dashboard
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if ($role !== 'admin' && $role !== 'moderator') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// flagged posts that are waiting for review
$postQuery = "SELECT p.post_id, p.content, p.image_path, p.date_created,
        u.full_name, u.user_role
    FROM posts p
    JOIN users u ON u.user_id = p.user_id
    WHERE p.status = 'Flagged'";

$postResult = mysqli_query($conn, $postQuery);

// flagged comments waiting for review. also read the post id, so a
// comment can link back to its post on Community
$commentQuery = "SELECT c.comment_id, c.post_id, c.content, c.date_created,
        u.full_name, u.user_role
    FROM comments c
    JOIN users u ON u.user_id = c.user_id
    WHERE c.status = 'Flagged'";

$commentResult = mysqli_query($conn, $commentQuery);

$allItems = [];

while ($postRow = mysqli_fetch_assoc($postResult)) {
    $allItems[] = [
        'key' => 'post-' . $postRow['post_id'],
        'kind' => 'post',
        'kindWord' => 'Post',
        'id' => (int) $postRow['post_id'],
        'post_id' => (int) $postRow['post_id'],
        'content' => (string) $postRow['content'],
        'image_path' => (string) $postRow['image_path'],
        'date_created' => $postRow['date_created'],
        'full_name' => $postRow['full_name'],
        'user_role' => $postRow['user_role']
    ];
}

while ($commentRow = mysqli_fetch_assoc($commentResult)) {
    $allItems[] = [
        'key' => 'comment-' . $commentRow['comment_id'],
        'kind' => 'comment',
        'kindWord' => 'Comment',
        'id' => (int) $commentRow['comment_id'],
        'post_id' => (int) $commentRow['post_id'],
        'content' => (string) $commentRow['content'],
        'image_path' => '',
        'date_created' => $commentRow['date_created'],
        'full_name' => $commentRow['full_name'],
        'user_role' => $commentRow['user_role']
    ];
}

// newest flagged item first
usort($allItems, function ($a, $b) {
    return strtotime($b['date_created']) <=> strtotime($a['date_created']);
});

// the three tabs at the top. any other value falls back to All
$type = $_GET['type'] ?? 'all';

if (!in_array($type, ['all', 'post', 'comment'], true)) {
    $type = 'all';
}

$memberCount = 0;
$partnerCount = 0;
$postCount = 0;
$commentCount = 0;
$flaggedRows = [];

foreach ($allItems as $item) {
    if ($item['user_role'] === 'member') {
        $memberCount++;
    }
    if ($item['user_role'] === 'business') {
        $partnerCount++;
    }

    if ($item['kind'] === 'post') {
        $postCount++;
    } else {
        $commentCount++;
    }

    // keep only the items that belong to the chosen tab
    if ($type === 'all' || $item['kind'] === $type) {
        $flaggedRows[] = $item;
    }
}

// a clicked card puts its key in the url, like post-5 or comment-3
$selectedKey = trim((string) ($_GET['id'] ?? ''));
$selected = null;

foreach ($flaggedRows as $rowCheck) {
    if ($rowCheck['key'] === $selectedKey) {
        $selected = $rowCheck;
    }
}

// nothing picked yet, so open the first item in the list
if ($selected === null && count($flaggedRows) > 0) {
    $selected = $flaggedRows[0];
}

$roleWords = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business Partner',
    'member' => 'Member'
];

$tabLinks = [
    'all' => ['label' => 'All', 'count' => count($allItems)],
    'post' => ['label' => 'Posts', 'count' => $postCount],
    'comment' => ['label' => 'Comments', 'count' => $commentCount]
];

// only show the photo when the file exists on disk
$flaggedImage = '';
$selectedDate = '';
$communityLink = '';

if ($selected !== null) {
    $selectedDate = date('d M Y', strtotime($selected['date_created']));
    $communityLink = '/RWDD2507/public/?page=community#' . $selected['key'];

    if ($selected['kind'] === 'post' && trim($selected['image_path']) !== '') {
        $imageFile = __DIR__ . '/../../../public/uploads/posts/' . $selected['image_path'];

        if (file_exists($imageFile)) {
            $flaggedImage = '/RWDD2507/public/uploads/posts/' . $selected['image_path'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flagged Posts</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/pendingreview.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/admin-polish.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/admin-polish.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/admin-polish.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/admin-polish.js') ?>" defer></script>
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
                    <h2>Flagged Posts</h2>
                    <p class="page-sub">Home &rsaquo; Flagged Posts</p>
                </div>
            </div>

            <!-- message from the last keep or remove -->
            <?php if (isset($_SESSION['review_msg'])): ?>
                <div class="review-flash <?= ($_SESSION['review_msg_kind'] ?? 'ok') === 'bad' ? 'is-bad' : 'is-ok' ?>">
                    <i class="fa-solid <?= ($_SESSION['review_msg_kind'] ?? 'ok') === 'bad' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
                    <?= htmlspecialchars($_SESSION['review_msg']) ?>
                </div>
                <?php unset($_SESSION['review_msg'], $_SESSION['review_msg_kind']); ?>
            <?php endif; ?>

            <!-- intro strip with the counts -->
            <section class="review-strip">
                <div class="strip-text">
                    <span class="strip-tag">Admin &amp; moderator queue</span>
                    <h3>Posts and comments that got flagged</h3>
                    <p>Flagged items still show on Community. Keep clears the flag. Remove hides the item for everyone, but the row stays in the database.</p>
                </div>

                <div class="strip-stats">
                    <div class="strip-stat">
                        <strong><?= count($allItems) ?></strong>
                        <span>Flagged</span>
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

            <!-- tabs: All, Posts, Comments -->
            <div class="review-tabs">
                <?php foreach ($tabLinks as $tabKey => $tabInfo): ?>
                    <a href="/RWDD2507/public/?page=flaggedposts&amp;type=<?= $tabKey ?>"
                        class="review-tab <?= $type === $tabKey ? 'is-active' : '' ?>">
                        <?= $tabInfo['label'] ?>
                        <span class="review-tab-count"><?= $tabInfo['count'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (count($flaggedRows) > 0): ?>

                <div class="review-layout">

                    <!-- list of flagged items on the left -->
                    <div class="review-list">

                        <?php foreach ($flaggedRows as $item): ?>

                            <?php
                            $isOpen = $selected !== null && $item['key'] === $selected['key'];
                            $cardImage = '';
                            $cardIcon = 'fa-regular fa-comment';

                            if ($item['kind'] === 'post') {
                                $cardIcon = 'fa-regular fa-image';

                                if (trim($item['image_path']) !== '') {
                                    $cardFile = __DIR__ . '/../../../public/uploads/posts/' . $item['image_path'];

                                    if (file_exists($cardFile)) {
                                        $cardImage = '/RWDD2507/public/uploads/posts/' . $item['image_path'];
                                    }
                                }
                            }
                            ?>

                            <a href="/RWDD2507/public/?page=flaggedposts&amp;type=<?= $type ?>&amp;id=<?= $item['key'] ?>"
                                class="review-item <?= $isOpen ? 'is-active' : '' ?>">

                                <?php if ($cardImage !== ''): ?>
                                    <img class="review-item-thumb" src="<?= htmlspecialchars($cardImage) ?>" alt="">
                                <?php else: ?>
                                    <span class="review-item-icon">
                                        <i class="<?= $cardIcon ?>"></i>
                                    </span>
                                <?php endif; ?>

                                <div class="review-item-body">
                                    <h3><?= htmlspecialchars($item['full_name']) ?></h3>
                                    <span class="review-item-organiser">
                                        <?= $roleWords[$item['user_role']] ?? 'Member' ?> - <?= $item['kindWord'] ?>
                                    </span>
                                    <span class="review-item-caption">
                                        <?= $item['kind'] === 'comment'
                                            ? htmlspecialchars($item['content'])
                                            : ($item['content'] !== '' ? htmlspecialchars($item['content']) : 'Post with no caption.') ?>
                                    </span>
                                </div>

                                <span class="review-item-side">
                                    <span class="review-item-date"><?= date('j M', strtotime($item['date_created'])) ?></span>
                                </span>

                            </a>

                        <?php endforeach; ?>

                    </div>

                    <!-- details of the selected item on the right -->
                    <section class="review-panel">

                        <div class="review-panel-head">
                            <span class="review-avatar review-avatar-lg">
                                <?= htmlspecialchars(strtoupper(substr($selected['full_name'], 0, 1))) ?>
                            </span>

                            <div>
                                <h3><?= htmlspecialchars($selected['full_name']) ?></h3>
                                <p class="review-panel-organiser">
                                    <?= $roleWords[$selected['user_role']] ?? 'Member' ?> - <?= $selected['kindWord'] ?>
                                    &middot;
                                    <?= htmlspecialchars($selectedDate) ?>
                                </p>
                            </div>

                            <span class="state is-flagged">Flagged</span>
                        </div>

                        <?php if ($flaggedImage !== ''): ?>
                            <div class="review-panel-media has-photo">
                                <img src="<?= htmlspecialchars($flaggedImage) ?>"
                                    alt="Photo shared by <?= htmlspecialchars($selected['full_name']) ?>">
                            </div>
                        <?php elseif ($selected['kind'] === 'comment'): ?>
                            <div class="review-panel-media">
                                <i class="fa-regular fa-comment"></i>
                                <span>Comment on a community post</span>
                            </div>
                        <?php else: ?>
                            <div class="review-panel-media">
                                <i class="fa-regular fa-image"></i>
                                <span>The photo file is missing</span>
                            </div>
                        <?php endif; ?>

                        <p class="review-panel-text">
                            <?php if ($selected['kind'] === 'comment'): ?>
                                <?= htmlspecialchars($selected['content']) ?>
                            <?php else: ?>
                                <?= $selected['content'] !== '' ? htmlspecialchars($selected['content']) : 'This post has no caption, just the photo.' ?>
                            <?php endif; ?>
                        </p>

                        <ul class="review-facts">
                            <li><i class="fa-regular fa-calendar"></i><?= $selected['kindWord'] === 'Post' ? 'Posted' : 'Commented' ?> on <?= htmlspecialchars($selectedDate) ?></li>
                            <li><i class="fa-regular fa-flag"></i>Status: Flagged</li>
                        </ul>

                        <div class="review-actions">

                            <a class="btn btn-view" href="<?= htmlspecialchars($communityLink) ?>">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                View on Community
                            </a>

                            <form method="POST" action="/RWDD2507/public/?page=flaggedpost"
                                onsubmit="return confirm('Remove this <?= $selected['kind'] ?>? It will be hidden from the Community page.');">
                                <input type="hidden" name="task" value="remove">
                                <input type="hidden" name="kind" value="<?= $selected['kind'] ?>">
                                <input type="hidden" name="item_id" value="<?= (int) $selected['id'] ?>">
                                <button type="submit" class="btn btn-reject">Remove</button>
                            </form>

                            <form method="POST" action="/RWDD2507/public/?page=flaggedpost">
                                <input type="hidden" name="task" value="keep">
                                <input type="hidden" name="kind" value="<?= $selected['kind'] ?>">
                                <input type="hidden" name="item_id" value="<?= (int) $selected['id'] ?>">
                                <button type="submit" class="btn btn-primary">Keep</button>
                            </form>

                        </div>

                    </section>

                </div>

            <?php else: ?>

                <p class="review-empty">
                    <i class="fa-regular fa-circle-check"></i>
                    <?= count($allItems) > 0
                        ? 'Nothing flagged under this tab right now.'
                        : 'Nothing is flagged right now. Reported posts and comments will show up here.' ?>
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
