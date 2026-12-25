<?php
include __DIR__ . '/../../config/conn.php';

// nobody gets in here without logging in
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$message = '';
$problem = '';

// quick helper so the page still loads if a query fails
function oneNumber($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_row($result);

    return (int) $row[0];
}

// my own row, the form needs it anyway
$myQuery = mysqli_prepare($conn,
    "SELECT username, full_name, email, mob_num, user_role, status
     FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($myQuery, "i", $userId);
mysqli_stmt_execute($myQuery);
$me = mysqli_fetch_assoc(mysqli_stmt_get_result($myQuery));
mysqli_stmt_close($myQuery);

if (!$me) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// saving the form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['mob_num'] ?? '');

    if ($name === '' || strlen($name) > 64) {
        $problem = 'Your name needs to be between 1 and 64 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 32) {
        $problem = 'That email does not look right.';
    } elseif ($phone !== '' && strlen($phone) > 16) {
        $problem = 'The phone number is too long.';
    } else {

        // is another account already using this email
        $check = mysqli_prepare($conn,
            "SELECT user_id FROM users WHERE email = ? AND user_id <> ?");
        mysqli_stmt_bind_param($check, "si", $email, $userId);
        mysqli_stmt_execute($check);
        $taken = mysqli_fetch_row(mysqli_stmt_get_result($check));
        mysqli_stmt_close($check);

        if ($taken) {
            $problem = 'Another account is already using that email.';
        } else {

            // prepare it so a quote in the name cannot break the query
            $save = mysqli_prepare($conn,
                "UPDATE users SET full_name = ?, email = ?, mob_num = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($save, "sssi", $name, $email, $phone, $userId);

            if (mysqli_stmt_execute($save)) {
                mysqli_stmt_close($save);

                // refresh the copy on screen
                $me['full_name'] = $name;
                $me['email'] = $email;
                $me['mob_num'] = $phone;
                $_SESSION['full_name'] = $name;
                $message = 'Your details are saved.';
            } else {
                mysqli_stmt_close($save);
                $problem = 'Could not save just now, try again.';
            }
        }
    }
}

// numbers for the small cards
$myPoints = oneNumber($conn, "SELECT COALESCE(SUM(points), 0) FROM points_ledger WHERE user_id = $userId");
$myBadges = oneNumber($conn, "SELECT COUNT(*) FROM member_badges WHERE user_id = $userId");
$myPosts = oneNumber($conn, "SELECT COUNT(*) FROM posts WHERE user_id = $userId");
$myJoined = oneNumber($conn, "SELECT COUNT(*) FROM activity_completion WHERE user_id = $userId");
$myRewards = oneNumber($conn, "SELECT COUNT(*) FROM claimed_rewards c
    JOIN points_ledger l ON c.ledger_id = l.ledger_id WHERE l.user_id = $userId");

// my latest posts, newest first
$postQuery = "SELECT content, status, date_created FROM posts
    WHERE user_id = $userId ORDER BY post_id DESC LIMIT 4";
$postResult = mysqli_query($conn, $postQuery);

$roleNames = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business Partner',
    'member' => 'Member'
];

$roleName = $roleNames[$me['user_role']] ?? 'Member';
$initial = strtoupper(substr($me['full_name'], 0, 1));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/profile.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/profile.css') ?>">

    <script src="/RWDD2507/public/assets/js/profile.js" defer></script>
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

            <div class="profile-head">

                <div>
                    <h1>My Profile</h1>
                    <p class="profile-sub">Your account, your points and the posts you shared.</p>
                </div>

                <a href="/RWDD2507/public/?page=dashboard" class="profile-back">Back to dashboard</a>

            </div>

            <div class="profile-layout">

                <!-- Identity -->
                <aside class="profile-card profile-identity">

                    <div class="profile-avatar"><?= htmlspecialchars($initial) ?></div>

                    <h2 class="profile-name"><?= htmlspecialchars($me['full_name']) ?></h2>

                    <p class="profile-pill"><?= htmlspecialchars($roleName) ?></p>

                    <div class="profile-facts">

                        <p class="profile-fact">
                            <span>Username</span>
                            <strong><?= htmlspecialchars($me['username']) ?></strong>
                        </p>

                        <p class="profile-fact">
                            <span>Email</span>
                            <strong><?= htmlspecialchars($me['email']) ?></strong>
                        </p>

                        <p class="profile-fact">
                            <span>Phone</span>
                            <strong><?= $me['mob_num'] !== '' && $me['mob_num'] !== null ? htmlspecialchars($me['mob_num']) : 'Not added' ?></strong>
                        </p>

                        <p class="profile-fact">
                            <span>Account</span>
                            <strong><?= htmlspecialchars($me['status']) ?></strong>
                        </p>

                    </div>

                    <div class="profile-points">
                        <p class="profile-points-label">Green points</p>
                        <p class="profile-points-value"><?= $myPoints ?></p>
                    </div>

                </aside>

                <div class="profile-main">

                    <?php if ($message !== ''): ?>
                        <p class="profile-ok"><?= htmlspecialchars($message) ?></p>
                    <?php endif; ?>

                    <?php if ($problem !== ''): ?>
                        <p class="profile-error"><?= htmlspecialchars($problem) ?></p>
                    <?php endif; ?>

                    <!-- Numbers -->
                    <section class="profile-stats">

                        <div class="profile-stat">
                            <p class="profile-stat-value"><?= $myBadges ?></p>
                            <p class="profile-stat-label">Badges earned</p>
                        </div>

                        <div class="profile-stat">
                            <p class="profile-stat-value"><?= $myPosts ?></p>
                            <p class="profile-stat-label">Posts shared</p>
                        </div>

                        <div class="profile-stat">
                            <p class="profile-stat-value"><?= $myJoined ?></p>
                            <p class="profile-stat-label">Activities joined</p>
                        </div>

                        <div class="profile-stat">
                            <p class="profile-stat-value"><?= $myRewards ?></p>
                            <p class="profile-stat-label">Rewards claimed</p>
                        </div>

                    </section>

                    <!-- Edit -->
                    <section class="profile-card">

                        <h2 class="profile-title">Edit your details</h2>

                        <p class="profile-hint">
                            Your username cannot be changed. Your email is how you log in as well as your username.
                        </p>

                        <p class="profile-error" id="profileFormNote" hidden></p>

                        <form class="profile-form" method="POST"
                            action="/RWDD2507/public/?page=myprofile">

                            <div class="profile-field">
                                <label for="full_name">Full name</label>
                                <input type="text" id="full_name" name="full_name" maxlength="64"
                                    value="<?= htmlspecialchars($me['full_name']) ?>" required>
                            </div>

                            <div class="profile-field">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" maxlength="32"
                                    value="<?= htmlspecialchars($me['email']) ?>" required>
                            </div>

                            <div class="profile-field">
                                <label for="mob_num">Phone number</label>
                                <input type="text" id="mob_num" name="mob_num" maxlength="16"
                                    value="<?= htmlspecialchars($me['mob_num'] ?? '') ?>"
                                    placeholder="Optional">
                            </div>

                            <button type="submit" class="profile-save">Save changes</button>

                        </form>

                    </section>

                    <!-- Posts -->
                    <section class="profile-card">

                        <div class="profile-card-head">
                            <h2 class="profile-title">Your latest posts</h2>
                            <a href="/RWDD2507/public/?page=community" class="profile-link">Community</a>
                        </div>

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

                                        <span class="profile-post-status <?= $post['status'] === 'Active' ? 'is-live' : 'is-waiting' ?>">
                                            <?= $post['status'] === 'Active' ? 'Live' : 'Waiting' ?>
                                        </span>

                                    </div>

                                <?php endwhile; ?>

                            </div>

                        <?php else: ?>

                            <p class="profile-empty">You have not posted anything yet.</p>

                        <?php endif; ?>

                    </section>

                </div>

            </div>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
