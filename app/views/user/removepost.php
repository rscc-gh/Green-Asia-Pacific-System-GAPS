<?php
<<<<<<< HEAD
// the confirmation page for removing a flagged post, opened from flagged
// posts.
//
// same idea as the delete account page: the destructive action gets its own
=======
// the confirmation page for removing a flagged post. it opens from flagged
// posts.
//
// same idea as the delete account page: a destructive action gets its own
>>>>>>> origin/rwdd2507tj11
// page showing what is about to go, and only the button on that page changes
// anything.
//
// removing does not delete the row. it sets the status to 'Removed', so the
// post and its comments stay in the database.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

// nobody is logged in, so send them to the login page
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// admins and moderators only. roles are saved in lowercase, so everyone else
// goes back to their dashboard
if (!in_array($_SESSION['user_role'] ?? '', ['admin', 'moderator'], true)) {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// the post to look at, taken from the url
$postId = (int) ($_GET['id'] ?? 0);

// loads the post. only a post that is still 'Flagged' can be removed here,
// because if someone else already approved it this page would be out of date
$stmt = mysqli_prepare($conn,
    "SELECT p.post_id, p.content, p.image_path, p.date_created, p.status,
            u.username, u.full_name
     FROM posts p
     JOIN users u ON u.user_id = p.user_id
     WHERE p.post_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $postId);
mysqli_stmt_execute($stmt);
$post = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// unknown id, or the post is not in the queue any more, so back to the list
if (!$post || $post['status'] !== 'Flagged') {
    $_SESSION['flagged_msg'] = 'That post is no longer waiting for review.';
    header('Location: /RWDD2507/public/?page=flaggedposts');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remove Post</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/flaggedposts.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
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
                    <h2>Remove Post</h2>
                    <p class="page-sub">Admin &rsaquo; Flagged Posts &rsaquo; Remove Post</p>
                </div>
            </div>


            <div class="delete-card">

                <h3>Remove post #<?= (int) $post['post_id'] ?>?</h3>

                <p class="delete-note">
                    The post stops showing up in the community feed. It is not
                    erased - its status becomes &ldquo;Removed&rdquo;, so the row and
                    its comments stay in the database.
                </p>

                <?php // the details, so the admin can see exactly what is going ?>
                <dl class="delete-list">
                    <div>
                        <dt>Author</dt>
                        <dd>
                            <?= htmlspecialchars($post['username']) ?>
                            <?php if (trim((string) $post['full_name']) !== ''): ?>
                                (<?= htmlspecialchars($post['full_name']) ?>)
                            <?php endif; ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Posted</dt>
                        <dd><?= date('d M Y', strtotime($post['date_created'])) ?></dd>
                    </div>

                    <div>
                        <dt>Text</dt>
                        <dd>
                            <?php
                            $content = trim((string) $post['content']);
                            echo $content === ''
                                ? '<em>No text (image post)</em>'
                                : htmlspecialchars($content);
                            ?>
                        </dd>
                    </div>

                    <div>
                        <dt>Image path</dt>
                        <dd><?= htmlspecialchars($post['image_path']) ?></dd>
                    </div>
                </dl>

<<<<<<< HEAD
                <?php // the confirm form. action=remove is what the action file looks for ?>
                <form method="post" action="/RWDD2507/public/?page=flaggedpost" class="delete-actions">
=======
                <?php // the confirm form. action=remove is what the flagged posts page looks for ?>
                <form method="post" action="/RWDD2507/public/?page=flaggedposts" class="delete-actions">
>>>>>>> origin/rwdd2507tj11

                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="post_id" value="<?= (int) $post['post_id'] ?>">

                    <a href="/RWDD2507/public/?page=flaggedposts" class="btn btn-ghost">Cancel</a>

                    <button type="submit" class="btn btn-danger">
                        <i class="fa-solid fa-ban"></i>
                        Remove post
                    </button>

                </form>

            </div>

        </main>

    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
