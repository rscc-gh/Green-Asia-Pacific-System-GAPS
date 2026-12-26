<?php
include __DIR__ . '/../../config/conn.php';

// same guard as the other pages, you must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// who are we looking at, the link passes it as ?id=
$viewId = (int)($_POST['user_id'] ?? 0);

// your own id belongs on the page that has the edit form
if ($viewId === $userId) {
    header('Location: /RWDD2507/public/?page=myprofile');
    exit;
}

$person = null;

if ($viewId > 0) {
    $personQuery = mysqli_prepare($conn,
        "SELECT username, full_name, user_role, status
         FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($personQuery, "i", $viewId);
    mysqli_stmt_execute($personQuery);
    $person = mysqli_fetch_assoc(mysqli_stmt_get_result($personQuery));
    mysqli_stmt_close($personQuery);
}

function oneNumber($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_row($result);

    return (int) $row[0];
}

$points = 0;
$badges = 0;
$posts = 0;
$joined = 0;
$postResult = null;

if ($person) {

    $points = oneNumber($conn, "SELECT COALESCE(SUM(points), 0) FROM points_ledger WHERE user_id = $viewId");
    $badges = oneNumber($conn, "SELECT COUNT(*) FROM member_badges WHERE user_id = $viewId");
    $posts = oneNumber($conn, "SELECT COUNT(*) FROM posts WHERE user_id = $viewId AND status = 'Active'");
    $joined = oneNumber($conn, "SELECT COUNT(*) FROM activity_completion WHERE user_id = $viewId");

    // only the posts everybody is allowed to see
    $postQuery = "SELECT content, date_created FROM posts
        WHERE user_id = $viewId AND status = 'Active'
        ORDER BY post_id DESC LIMIT 4";
    $postResult = mysqli_query($conn, $postQuery);
}

$roleNames = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business Partner',
    'member' => 'Member'
];

$roleName = $person ? ($roleNames[$person['user_role']] ?? 'Member') : '';
$initial = $person ? strtoupper(substr($person['full_name'], 0, 1)) : '?';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/profile.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/profile.css') ?>">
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
        <main class="profile-page">

            <?php if (!$person): ?>

                <div class="profile-head">

                    <div>
                        <h1>Profile</h1>
                        <p class="profile-sub">We could not find that account.</p>
                    </div>

                </div>

                <section class="profile-card">

                    <p class="profile-empty">
                        Open a post in the community to see who wrote it, then click their name.
                    </p>

                    <a href="/RWDD2507/public/?page=community" class="profile-save">Back to community</a>

                </section>

            <?php else: ?>

                <div class="profile-head">

                    <div>
                        <h1><?= htmlspecialchars($person['full_name']) ?></h1>
                        <p class="profile-sub">Member profile, read only.</p>
                    </div>

                    <a href="/RWDD2507/public/?page=community" class="profile-back">Back to community</a>

                </div>

                <div class="profile-layout">

                    <!-- Identity -->
                    <aside class="profile-card profile-identity">

                        <div class="profile-avatar"><?= htmlspecialchars($initial) ?></div>

                        <h2 class="profile-name"><?= htmlspecialchars($person['full_name']) ?></h2>

                        <p class="profile-pill"><?= htmlspecialchars($roleName) ?></p>

                        <div class="profile-facts">

                            <p class="profile-fact">
                                <span>Username</span>
                                <strong><?= htmlspecialchars($person['username']) ?></strong>
                            </p>

                            <p class="profile-fact">
                                <span>Account</span>
                                <strong><?= htmlspecialchars($person['status']) ?></strong>
                            </p>

                        </div>

                        <div class="profile-points">
                            <p class="profile-points-label">Green points</p>
                            <p class="profile-points-value"><?= $points ?></p>
                        </div>

                    </aside>

                    <div class="profile-main">

                        <!-- Numbers -->
                        <section class="profile-stats">

                            <div class="profile-stat">
                                <p class="profile-stat-value"><?= $badges ?></p>
                                <p class="profile-stat-label">Badges earned</p>
                            </div>

                            <div class="profile-stat">
                                <p class="profile-stat-value"><?= $posts ?></p>
                                <p class="profile-stat-label">Posts shared</p>
                            </div>

                            <div class="profile-stat">
                                <p class="profile-stat-value"><?= $joined ?></p>
                                <p class="profile-stat-label">Activities joined</p>
                            </div>

                        </section>

                        <!-- Posts -->
                        <section class="profile-card">

                            <h2 class="profile-title">Recent posts</h2>

                            <?php if ($postResult && mysqli_num_rows($postResult) > 0): ?>

                                <div class="profile-posts">

                                    <?php while ($post = mysqli_fetch_assoc($postResult)): ?>

                                        <div class="profile-post">

                                            <div>
                                                <p class="profile-post-text">
                                                    <?= $post['content'] !== '' ? htmlspecialchars($post['content']) : 'Shared a photo with the community.' ?>
                                                </p>

                                                <p class="profile-post-date">
                                                    <?= date('d M Y', strtotime($post['date_created'])) ?>
                                                </p>
                                            </div>

                                            <span class="profile-post-status is-live">Live</span>

                                        </div>

                                    <?php endwhile; ?>

                                </div>

                            <?php else: ?>

                                <p class="profile-empty">No posts from this account yet.</p>

                            <?php endif; ?>

                        </section>

                    </div>

                </div>

            <?php endif; ?>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
