<?php
include __DIR__ . '/../../config/conn.php';

// must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];
$fullName = $_SESSION['full_name'];

// only members and business partners share posts
$canPost = $userRole === 'member' || $userRole === 'business';

$error = '';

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

// sort options, only these are allowed
$sort = $_GET['sort'] ?? 'newest';

if ($sort === 'oldest') {
    $orderBy = 'p.post_id ASC';
} elseif ($sort === 'comments') {
    $orderBy = 'comment_count DESC, p.post_id DESC';
} else {
    $sort = 'newest';
    $orderBy = 'p.post_id DESC';
}

// handle the comment form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'post' && !$canPost) {

        $error = 'Cannot make posts.';
    } elseif ($action === 'post') {

        $content = trim($_POST['content'] ?? '');
        $upload = $_FILES['post_image'] ?? null;

        if (!$upload || $upload['name'] === '' || $upload['error'] === UPLOAD_ERR_NO_FILE) {
            $error = 'Choose a photo for your post.';
        } elseif ($upload['error'] !== UPLOAD_ERR_OK) {
            $error = 'The photo did not upload. Please try again.';
        } elseif ($upload['size'] > 2 * 1024 * 1024) {
            $error = 'The photo must be 2MB or smaller.';
        } else {
            // jpeg and png only
            $info = @getimagesize($upload['tmp_name']);
            $mime = $info['mime'] ?? '';
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

            if (!isset($types[$mime])) {
                $error = 'Only JPEG or PNG photos are allowed.';
            } elseif (strlen($content) > 255) {
                $error = 'Your caption is too long, keep it under 255 characters.';
            } else {
                $fileName = uniqid('post_') . '.' . $types[$mime];
                $folder = __DIR__ . '/../../../public/uploads/posts/';

                // make the folder if it isnt there yet
                if (!is_dir($folder)) {
                    mkdir($folder, 0777, true);
                }

                if (move_uploaded_file($upload['tmp_name'], $folder . $fileName)) {
                    $insert = mysqli_prepare(
                        $conn,
                        "INSERT INTO posts (user_id, image_path, content, date_created, status)
                         VALUES (?, ?, ?, NOW(), 'Pending')"
                    );
                    mysqli_stmt_bind_param($insert, "iss", $userId, $fileName, $content);

                    if (mysqli_stmt_execute($insert)) {
                        mysqli_stmt_close($insert);
                        header('Location: /RWDD2507/public/?page=community&sort=' . $sort);
                        exit;
                    }

                    mysqli_stmt_close($insert);
                    $error = 'Your post could not be saved. Please try again.';
                } else {
                    $error = 'The photo could not be saved on the server.';
                }
            }
        }
    }

    if ($action === 'flag') {

        $postId = (int) ($_POST['post_id'] ?? 0);
        $commentId = (int) ($_POST['comment_id'] ?? 0);

        if (!$canPost) {
            $error = 'Only members and business partners can flag posts and comments.';
        } elseif ($commentId > 0) {
            $flag = mysqli_prepare(
                $conn,
                "UPDATE comments SET status = 'Flagged'
                 WHERE comment_id = ? AND status = 'Active' AND user_id <> ?"
            );
            mysqli_stmt_bind_param($flag, "ii", $commentId, $userId);
            mysqli_stmt_execute($flag);
            $changed = mysqli_stmt_affected_rows($flag);
            mysqli_stmt_close($flag);

            if ($changed < 1) {
                $error = 'That comment cannot be flagged.';
            } else {
                header('Location: /RWDD2507/public/?page=community&sort=' . $sort . '&msg=flagged');
                exit;
            }
        } else {
            $flag = mysqli_prepare(
                $conn,
                "UPDATE posts SET status = 'Flagged'
                 WHERE post_id = ? AND status = 'Active' AND user_id <> ?"
            );
            mysqli_stmt_bind_param($flag, "ii", $postId, $userId);
            mysqli_stmt_execute($flag);
            $changed = mysqli_stmt_affected_rows($flag);
            mysqli_stmt_close($flag);

            if ($changed < 1) {
                $error = 'That post cannot be flagged.';
            } else {
                header('Location: /RWDD2507/public/?page=community&sort=' . $sort . '&msg=flagged');
                exit;
            }
        }
    }

    if ($action === 'remove') {

        $postId = (int) ($_POST['post_id'] ?? 0);
        $commentId = (int) ($_POST['comment_id'] ?? 0);

        if ($userRole !== 'admin' && $userRole !== 'moderator') {
            $error = 'Only admins and moderators can remove posts and comments.';
        } elseif ($commentId > 0) {
            $remove = mysqli_prepare(
                $conn,
                "UPDATE comments SET status = 'Inactive'
                 WHERE comment_id = ? AND status IN ('Active', 'Flagged')"
            );
            mysqli_stmt_bind_param($remove, "i", $commentId);
            mysqli_stmt_execute($remove);
            $changed = mysqli_stmt_affected_rows($remove);
            mysqli_stmt_close($remove);

            if ($changed < 1) {
                $error = 'That comment is already removed.';
            } else {
                header('Location: /RWDD2507/public/?page=community&sort=' . $sort . '&msg=removed');
                exit;
            }
        } else {
            $remove = mysqli_prepare(
                $conn,
                "UPDATE posts SET status = 'Inactive'
                 WHERE post_id = ? AND status IN ('Active', 'Flagged')"
            );
            mysqli_stmt_bind_param($remove, "i", $postId);
            mysqli_stmt_execute($remove);
            $changed = mysqli_stmt_affected_rows($remove);
            mysqli_stmt_close($remove);

            if ($changed < 1) {
                $error = 'That post is already removed.';
            } else {
                header('Location: /RWDD2507/public/?page=community&sort=' . $sort . '&msg=removed');
                exit;
            }
        }
    }

    if ($action === 'comment') {

        $postId = (int) ($_POST['post_id'] ?? 0);
        $content = trim($_POST['comment'] ?? '');

        if ($content === '') {
            $error = 'Write something before sending your comment.';
        } elseif (strlen($content) > 255) {
            $error = 'Your comment is too long, keep it under 255 characters.';
        } else {
            $exists = mysqli_query($conn, "SELECT status FROM posts WHERE post_id = $postId");
            $postRow = $exists ? mysqli_fetch_assoc($exists) : null;

            if (!$postRow) {
                $error = 'That post no longer exists.';
            } elseif ($postRow['status'] !== 'Active') {
                $error = 'You can comment once a moderator approves the post.';
            } else {
                $insert = mysqli_prepare(
                    $conn,
                    "INSERT INTO comments (user_id, post_id, content, date_created, status)
                     VALUES (?, ?, ?, NOW(), 'Active')"
                );
                mysqli_stmt_bind_param($insert, "iis", $userId, $postId, $content);

                if (mysqli_stmt_execute($insert)) {
                    mysqli_stmt_close($insert);
                    header('Location: /RWDD2507/public/?page=community&sort=' . $sort);
                    exit;
                }

                mysqli_stmt_close($insert);
                $error = 'Your comment could not be saved. Please try again.';
            }
        }
    }
}

// approved posts, plus your own pending ones
$feedQuery = "SELECT p.post_id, p.user_id, p.content, p.image_path, p.date_created, p.status,
        u.full_name, u.user_role,
        (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.post_id AND c.status IN ('Active', 'Flagged')) AS comment_count
    FROM posts p
    JOIN users u ON p.user_id = u.user_id
    WHERE p.status IN ('Active', 'Flagged') OR (p.user_id = $userId AND p.status = 'Pending')
    ORDER BY $orderBy";

$feed = mysqli_query($conn, $feedQuery);

// counts for the side column
$totalPosts = countRows($conn, "SELECT COUNT(*) FROM posts WHERE status = 'Active'");
$waitingPosts = countRows($conn, "SELECT COUNT(*) FROM posts WHERE status = 'Pending'");
$myPosts = countRows($conn, "SELECT COUNT(*) FROM posts WHERE user_id = $userId");
$myComments = countRows($conn, "SELECT COUNT(*) FROM comments WHERE user_id = $userId AND status IN ('Active', 'Flagged')");

// role names to show on the page
$roleNames = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business Partner',
    'member' => 'Member'
];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/community.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/community.css') ?>">

    <script src="/RWDD2507/public/assets/js/community.js?v=<?= filemtime(__DIR__ . '/../../../public/assets/js/community.js') ?>" defer></script>
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>

    <!-- Main Layout/ Sidebar -->
    <div class="main-layout">

        <!-- Sidebar -->
        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>

        <!-- Main Body -->
        <main class="community-page">

            <!-- Page Head -->
            <div class="community-head">

                <div>
                    <h1>Community Posts</h1>
                    <p class="community-sub">Photos and updates shared by members and business partners.</p>
                </div>

            </div>

            <?php if ($error !== ''): ?>
                <p class="community-error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <?php if (($_GET['msg'] ?? '') === 'flagged'): ?>
                <p class="community-ok">Your report was sent to a moderator.</p>
            <?php endif; ?>

            <?php if (($_GET['msg'] ?? '') === 'removed'): ?>
                <p class="community-ok">The post was removed from the community.</p>
            <?php endif; ?>

            <div class="community-layout">

                <div class="community-feed">

                    <!-- New Post -->
                    <?php if ($canPost): ?>
                        <form class="post-form" method="POST"
                            action="/RWDD2507/public/?page=community"
                            enctype="multipart/form-data">

                            <input type="hidden" name="action" value="post">

                            <h3>Share something</h3>

                            <p class="post-form-hint">
                                Your post goes to a moderator first. It shows here for everyone once it is approved.
                            </p>

                            <label class="post-form-label" for="post_image">Photo (JPEG or PNG, up to 2MB)</label>
                            <input type="file" name="post_image" id="post_image" accept="image/jpeg,image/png" required>

                            <label class="post-form-label" for="content">Caption</label>
                            <textarea name="content" id="content" rows="3" maxlength="255"
                                placeholder="Say something..."></textarea>

                            <p class="char-count" id="captionCount">0 / 255</p>

                            <button type="submit" class="post-form-button">Post</button>

                        </form>
                    <?php else: ?>
                        <p class="post-form-hint">
                            Only members and business partners can post.
                        </p>
                    <?php endif; ?>

                    <!-- Sort and Search -->
                    <div class="feed-tools">

                        <form method="GET" action="/RWDD2507/public/" class="community-sort">

                            <input type="hidden" name="page" value="community">

                            <label for="sort">Sort by</label>

                            <select name="sort" id="sort">
                                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
                                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                                <option value="comments" <?= $sort === 'comments' ? 'selected' : '' ?>>Most comments</option>
                            </select>

                            <button type="submit">Apply</button>

                        </form>

                        <div class="post-search-wrap">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="postSearch" class="post-search"
                                placeholder="Search posts by name or words">
                        </div>

                    </div>

                    <!-- Posts -->
                    <?php if ($feed && mysqli_num_rows($feed) > 0): ?>

                        <?php $postTotal = mysqli_num_rows($feed); ?>
                        <?php $postIndex = 0; ?>

                        <div class="post-list" id="postList">

                            <?php while ($post = mysqli_fetch_assoc($feed)): ?>

                                <?php
                                $postIndex = $postIndex + 1;
                                $isHiddenPost = $postIndex > 3;
                                $postId = (int) $post['post_id'];
                                $imageFile = __DIR__ . '/../../../public/uploads/posts/' . $post['image_path'];
                                ?>

                                <div class="post-card<?= $isHiddenPost ? ' post-extra' : '' ?>" id="post-<?= $postId ?>" <?= $isHiddenPost ? ' hidden' : '' ?>>

                                    <div class="post-head">

                                        <form method="POST"
                                            action="/RWDD2507/public/?page=profile"
                                            class="profile-link-form">

                                            <input type="hidden" name="user_id"
                                                value="<?= (int)$post['user_id'] ?>">

                                            <button type="submit" class="profile-avatar-button">
                                                <div class="post-avatar">
                                                    <?= htmlspecialchars(strtoupper(substr($post['full_name'], 0, 1))) ?>
                                                </div>
                                            </button>
                                        </form>

                                        <div class="post-identity">
                                            <form method="POST"
                                                action="/RWDD2507/public/?page=profile"
                                                class="profile-link-form">

                                                <input type="hidden" name="user_id"
                                                    value="<?= (int)$post['user_id'] ?>">

                                                <button type="submit" class="profile-name-button">
                                                    <?= htmlspecialchars($post['full_name']) ?>
                                                </button>
                                            </form>
                                            <p class="post-meta">
                                                <?= htmlspecialchars($roleNames[$post['user_role']] ?? 'Member') ?>
                                                &middot;
                                                <?= date('d M Y', strtotime($post['date_created'])) ?>
                                            </p>
                                        </div>

                                        <div class="post-head-side">

                                            <?php if ($post['status'] === 'Pending'): ?>
                                                <span class="post-status">Waiting for approval</span>
                                            <?php endif; ?>

                                            <?php if ($post['status'] === 'Flagged'): ?>
                                                <span class="post-status post-status-flag">Flagged</span>
                                            <?php endif; ?>

                                            <?php if ($canPost && $post['status'] === 'Active' && (int) $post['user_id'] !== $userId): ?>
                                                <div class="post-menu">
                                                    <button type="button" class="post-menu-toggle" aria-label="More options" aria-expanded="false">
                                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                                    </button>
                                                    <div class="post-menu-list">
                                                        <button type="button" class="post-menu-item post-btn-flag"
                                                            data-action="flag" data-post="<?= $postId ?>"
                                                            data-title="Flag this post?"
                                                            data-text="A moderator will check this post. It stays visible on Community until then."
                                                            data-submit="Flag post">Flag post</button>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (($userRole === 'admin' || $userRole === 'moderator') && $post['status'] !== 'Pending'): ?>
                                                <button type="button" class="post-btn post-btn-remove"
                                                    data-action="remove" data-post="<?= $postId ?>"
                                                    data-title="Remove this post?"
                                                    data-text="It will be hidden from the Community page for everyone."
                                                    data-submit="Remove post">Remove</button>
                                            <?php endif; ?>

                                        </div>

                                    </div>

                                    <p class="post-text">
                                        <?= $post['content'] !== '' ? htmlspecialchars($post['content']) : 'Shared a photo with the community.' ?>
                                    </p>

                                    <?php if (file_exists($imageFile)): ?>
                                        <img class="post-media"
                                            src="/RWDD2507/public/uploads/posts/<?= htmlspecialchars($post['image_path']) ?>"
                                            data-full="/RWDD2507/public/uploads/posts/<?= htmlspecialchars($post['image_path']) ?>"
                                            data-caption="<?= htmlspecialchars($post['content']) ?>"
                                            alt="Photo shared by <?= htmlspecialchars($post['full_name']) ?>">
                                    <?php else: ?>
                                        <div class="post-media post-media-empty"><span>Photo</span></div>
                                    <?php endif; ?>

                                    <div class="post-foot">
                                        <span><?= (int) $post['comment_count'] ?> comment<?= (int) $post['comment_count'] === 1 ? '' : 's' ?></span>
                                    </div>

                                    <div class="post-comments">

                                        <?php
                                        $commentQuery = "SELECT c.comment_id, c.user_id, c.content, c.date_created, c.status, u.full_name
                                            FROM comments c JOIN users u ON c.user_id = u.user_id
                                            WHERE c.post_id = $postId AND c.status IN ('Active', 'Flagged')
                                            ORDER BY c.comment_id ASC";
                                        $commentResult = mysqli_query($conn, $commentQuery);
                                        ?>

                                        <?php
                                        $commentTotal = $commentResult ? mysqli_num_rows($commentResult) : 0;
                                        $commentIndex = 0;
                                        ?>

                                        <?php if ($commentTotal > 0): ?>

                                            <div class="comment-list">

                                                <?php while ($comment = mysqli_fetch_assoc($commentResult)): ?>
                                                    <?php
                                                    $commentIndex = $commentIndex + 1;
                                                    $isExtra = $commentIndex > 5;
                                                    ?>
                                                    <div class="comment<?= $isExtra ? ' comment-extra' : '' ?>" id="comment-<?= (int) $comment['comment_id'] ?>" <?= $isExtra ? ' hidden' : '' ?>>
                                                        <form method="POST"
                                                            action="/RWDD2507/public/?page=profile"
                                                            class="profile-link-form">

                                                            <input type="hidden" name="user_id"
                                                                value="<?= (int)$comment['user_id'] ?>">

                                                            <button type="submit" class="comment-profile-button">
                                                                <?= htmlspecialchars($comment['full_name']) ?>
                                                            </button>
                                                        </form>
                                                        <span class="comment-text"><?= htmlspecialchars($comment['content']) ?></span>
                                                        <span class="comment-date"><?= date('d M Y, H:i', strtotime($comment['date_created'])) ?></span>

                                                        <?php if ($comment['status'] === 'Flagged'): ?>
                                                            <span class="post-status post-status-flag post-status-sm">Flagged</span>
                                                        <?php endif; ?>

                                                        <?php if ($userRole === 'admin' || $userRole === 'moderator'): ?>

                                                            <div class="post-menu comment-menu">
                                                                <button type="button" class="post-menu-toggle" aria-label="Comment options" aria-expanded="false">
                                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                                </button>
                                                                <div class="post-menu-list">
                                                                    <button type="button" class="post-menu-item post-menu-item-remove"
                                                                        data-action="remove" data-comment="<?= (int) $comment['comment_id'] ?>"
                                                                        data-title="Remove this comment?"
                                                                        data-text="The comment will be hidden on Community for everyone."
                                                                        data-submit="Remove comment">Remove comment</button>
                                                                </div>
                                                            </div>

                                                        <?php elseif ($canPost && $comment['status'] === 'Active' && (int) $comment['user_id'] !== $userId): ?>

                                                            <div class="post-menu comment-menu">
                                                                <button type="button" class="post-menu-toggle" aria-label="Comment options" aria-expanded="false">
                                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                                </button>
                                                                <div class="post-menu-list">
                                                                    <button type="button" class="post-menu-item post-btn-flag"
                                                                        data-action="flag" data-comment="<?= (int) $comment['comment_id'] ?>"
                                                                        data-title="Flag this comment?"
                                                                        data-text="A moderator will check this comment. It stays visible on Community until then."
                                                                        data-submit="Flag comment">Flag comment</button>
                                                                </div>
                                                            </div>

                                                        <?php endif; ?>
                                                    </div>
                                                <?php endwhile; ?>

                                            </div>

                                            <?php if ($commentTotal > 5): ?>
                                                <button type="button" class="comment-more">View more comments</button>
                                            <?php endif; ?>

                                        <?php else: ?>

                                            <p class="comment-empty">No comments yet.</p>

                                        <?php endif; ?>

                                        <?php if ($post['status'] === 'Active' || $post['status'] === 'Flagged'): ?>
                                            <form class="comment-form" method="POST"
                                                action="/RWDD2507/public/?page=community&amp;sort=<?= $sort ?>">

                                                <input type="hidden" name="action" value="comment">
                                                <input type="hidden" name="post_id" value="<?= $postId ?>">

                                                <input type="text" name="comment" maxlength="255"
                                                    placeholder="Write a comment" required>

                                                <span class="char-count">0 / 255</span>

                                                <button type="submit">Send</button>

                                            </form>
                                        <?php else: ?>
                                            <p class="comment-empty">
                                                Comments open once a moderator approves this post.
                                            </p>
                                        <?php endif; ?>

                                    </div>

                                </div>

                            <?php endwhile; ?>

                        </div>

                        <?php if ($postTotal > 3): ?>
                            <button type="button" class="post-more" id="postMore">View more posts</button>
                        <?php endif; ?>

                        <p class="post-empty" id="postSearchEmpty" hidden>No posts match that search.</p>

                    <?php else: ?>

                        <p class="post-empty">No posts yet. Be the first to share something with the community.</p>

                    <?php endif; ?>

                </div>

                <!-- Side Column -->
                <aside class="community-side">

                    <!-- At a glance -->
                    <section class="side-card side-card-green">

                        <h3 class="side-title">Community at a glance</h3>

                        <p class="side-stat">
                            <span>Approved posts</span>
                            <strong><?= $totalPosts ?></strong>
                        </p>

                        <?php if ($userRole === 'moderator'): ?>
                            <p class="side-stat">
                                <span>Waiting for approval</span>
                                <strong><?= $waitingPosts ?></strong>
                            </p>
                        <?php endif; ?>

                        <p class="side-stat">
                            <span>Your posts</span>
                            <strong><?= $myPosts ?></strong>
                        </p>

                        <p class="side-stat">
                            <span>Your comments</span>
                            <strong><?= $myComments ?></strong>
                        </p>

                    </section>

                    <!-- Posting rules -->
                    <section class="side-card">

                        <h3 class="side-title">How posting works</h3>

                        <p class="side-text">
                            Every post needs a photo. Your caption is optional but helps other members
                            understand what you shared.
                        </p>

                        <p class="side-text">
                            Posts are checked by a moderator before they show for everyone else.
                            Comments appear straight away.
                        </p>

                    </section>

                </aside>

            </div>

        </main>

        <!-- Confirm Popup -->
        <div class="confirm-modal" id="confirmModal">
            <div class="confirm-box">

                <div class="confirm-head">
                    <h3 id="confirmTitle">Flag this post?</h3>
                    <p class="confirm-text" id="confirmText"></p>
                </div>

                <form method="POST" action="/RWDD2507/public/?page=community&amp;sort=<?= $sort ?>">

                    <input type="hidden" name="action" id="confirmAction" value="">
                    <input type="hidden" name="post_id" id="confirmPostId" value="">
                    <input type="hidden" name="comment_id" id="confirmCommentId" value="0">

                    <div class="confirm-buttons">
                        <button type="button" class="confirm-cancel" id="confirmCancel">Cancel</button>
                        <button type="submit" class="confirm-submit" id="confirmSubmit">Flag post</button>
                    </div>

                </form>

            </div>
        </div>

        <!-- Photo Popup -->
        <div class="photo-modal" id="photoModal">
            <div class="photo-modal-box">
                <button type="button" class="photo-modal-close" id="photoModalClose">Close</button>
                <img id="photoModalImage" src="" alt="Community photo">
                <p class="photo-modal-text" id="photoModalText"></p>
            </div>
        </div>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>