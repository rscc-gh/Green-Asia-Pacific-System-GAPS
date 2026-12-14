<?php
include __DIR__ . '/../../config/conn.php';

// must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

// only members and business partners share posts
if ($userRole !== 'member' && $userRole !== 'business') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// newest or oldest first, only these two are allowed
$sort = $_GET['sort'] ?? 'newest';

if ($sort === 'oldest') {
    $orderBy = 'ASC';
} else {
    $sort = 'newest';
    $orderBy = 'DESC';
}

// my own posts, plus how many comments each one has
$postQuery = mysqli_prepare($conn,
    "SELECT p.post_id, p.image_path, p.content, p.date_created, p.status,
        (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id AND c.status = 'Active') AS comment_count
     FROM posts p WHERE p.user_id = ? ORDER BY p.post_id $orderBy");
mysqli_stmt_bind_param($postQuery, "i", $userId);
mysqli_stmt_execute($postQuery);
$postResult = mysqli_stmt_get_result($postQuery);

$posts = [];

while ($row = mysqli_fetch_assoc($postResult)) {
    $posts[] = $row;
}

mysqli_stmt_close($postQuery);

// small numbers for the top cards
$totalPosts = count($posts);
$livePosts = 0;

foreach ($posts as $post) {
    if ($post['status'] === 'Active') {
        $livePosts = $livePosts + 1;
    }
}

$waitingPosts = $totalPosts - $livePosts;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Posts</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/myposts.css">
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
        <main class="myposts-page">

            <div class="myposts-head">

                <div>
                    <h1>My Posts</h1>
                    <p class="myposts-sub">Everything you shared, and where it is right now.</p>
                </div>

                <div class="myposts-actions">

                    <form method="GET" action="/RWDD2507/public/" class="myposts-sort">

                        <input type="hidden" name="page" value="myposts">

                        <label for="sort">Sort by</label>

                        <select name="sort" id="sort">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
                            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                        </select>

                        <button type="submit">Apply</button>

                    </form>

                    <a href="/RWDD2507/public/?page=createpost" class="myposts-create">Create new post</a>

                </div>

            </div>

            <?php if (($_GET['created'] ?? '') === '1'): ?>
                <p class="myposts-ok">Your post was sent to a moderator for approval.</p>
            <?php endif; ?>

            <!-- Numbers -->
            <section class="myposts-counts">

                <div class="myposts-count">
                    <p class="myposts-count-value"><?= $totalPosts ?></p>
                    <p class="myposts-count-label">Posts shared</p>
                </div>

                <div class="myposts-count">
                    <p class="myposts-count-value"><?= $livePosts ?></p>
                    <p class="myposts-count-label">Live for everyone</p>
                </div>

                <div class="myposts-count">
                    <p class="myposts-count-value"><?= $waitingPosts ?></p>
                    <p class="myposts-count-label">Waiting for approval</p>
                </div>

            </section>

            <!-- Posts -->
            <?php if ($totalPosts > 0): ?>

                <div class="myposts-list">

                    <?php foreach ($posts as $post): ?>

                        <?php
                        $isLive = $post['status'] === 'Active';
                        $photoFile = __DIR__ . '/../../../public/uploads/posts/' . $post['image_path'];

                        // a post can also be flagged, show that word as it is
                        if ($post['status'] === 'Active') {
                            $statusText = 'Live';
                        } elseif ($post['status'] === 'Pending') {
                            $statusText = 'Waiting for approval';
                        } else {
                            $statusText = htmlspecialchars($post['status']);
                        }
                        ?>

                        <article class="my-post">

                            <?php if ($post['image_path'] !== '' && file_exists($photoFile)): ?>
                                <img class="my-post-photo"
                                    src="/RWDD2507/public/uploads/posts/<?= htmlspecialchars($post['image_path']) ?>"
                                    alt="Photo from one of your posts">
                            <?php else: ?>
                                <div class="my-post-photo my-post-photo-empty"><span>Photo</span></div>
                            <?php endif; ?>

                            <div class="my-post-body">

                                <p class="my-post-text">
                                    <?= $post['content'] !== '' ? htmlspecialchars($post['content']) : 'Shared a photo with the community.' ?>
                                </p>

                                <p class="my-post-date">
                                    Posted on <?= date('d M Y', strtotime($post['date_created'])) ?>
                                </p>

                                <p class="my-post-comments">
                                    <?= (int) $post['comment_count'] ?> comment<?= (int) $post['comment_count'] === 1 ? '' : 's' ?>
                                </p>

                            </div>

                            <span class="my-post-status <?= $isLive ? 'is-live' : 'is-waiting' ?>">
                                <?= $statusText ?>
                            </span>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="myposts-empty">
                    You have not posted anything yet. A photo and a caption are enough to start.
                    <a href="/RWDD2507/public/?page=community" class="myposts-empty-link">Share your first post</a>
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
