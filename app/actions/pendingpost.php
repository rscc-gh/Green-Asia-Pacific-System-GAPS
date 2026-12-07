<?php
/*
|-------------------------------------------------------
| pending post forms, sent by the Approve and Reject buttons
|-------------------------------------------------------
| only the moderator should send these, the page is theirs
|   approve -> status becomes Active, so the post shows on the Community page
|   reject  -> status becomes Inactive, the photo and caption stay saved for the record
*/

require_once __DIR__ . '/../config/conn.php';

// puts a message in the session then goes back to the queue
function backToPendingPosts($text, $kind = 'ok')
{
    $_SESSION['review_msg'] = $text;
    $_SESSION['review_msg_kind'] = $kind;
    header('Location: /RWDD2507/public/?page=pendingposts');
    exit;
}

// these only make sense from a form, so typing the url does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=pendingposts');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if ($role !== 'moderator') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$task = $_POST['task'] ?? '';
$postId = (int) ($_POST['post_id'] ?? 0);

if ($postId <= 0) {
    backToPendingPosts('Pick a post first.', 'bad');
}

try {
    if ($task === 'approve') {
        // only a waiting one can be approved, so a double click does nothing the second time
        $stmt = mysqli_prepare($conn,
            "UPDATE posts SET status = 'Active' WHERE post_id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "i", $postId);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($changed < 1) {
            backToPendingPosts('That post is not waiting anymore.', 'bad');
        }

        backToPendingPosts('Post approved, it is on the Community page now.');
    }

    if ($task === 'reject') {
        // kept in the table instead of deleted, easier to look back at later
        $stmt = mysqli_prepare($conn,
            "UPDATE posts SET status = 'Inactive' WHERE post_id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "i", $postId);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($changed < 1) {
            backToPendingPosts('That post is not waiting anymore.', 'bad');
        }

        backToPendingPosts('Post rejected, it will not go on the Community page.');
    }

    backToPendingPosts('Nothing to do.', 'bad');
} catch (mysqli_sql_exception $e) {
    error_log('Pending post action failed: ' . $e->getMessage());
    backToPendingPosts('Something went wrong, try again.', 'bad');
}
