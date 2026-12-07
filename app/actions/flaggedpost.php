<?php
// approve or remove one flagged post.
//
// the approve button in the table posts here, and so does the confirm button
// on the remove post page.
//
// nothing is ever deleted. the same rule as accounts applies:
//   Flagged -> Active    approve, the post shows again
//   Flagged -> Removed   take down, the row stays in the database
//
// admins and moderators can both do this.

require_once __DIR__ . '/../config/conn.php';

// only a real form post is allowed here, so a plain link does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=flaggedposts');
    exit;
}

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

// sends the browser back to the queue with a message, so a refresh never
// repeats the change. the page reads that message and clears it
function backToFlaggedPosts(string $msg): void
{
    $_SESSION['flagged_msg'] = $msg;
    header('Location: /RWDD2507/public/?page=flaggedposts');
    exit;
}

$action = $_POST['action'] ?? '';
$postId = (int) ($_POST['post_id'] ?? 0);

// a post id is needed for both actions
if ($postId <= 0) {
    backToFlaggedPosts('That post was not found.');
}

// works out the new status from the action, and anything else is refused
$newStatus = [
    'approve' => 'Active',
    'remove'  => 'Removed',
][$action] ?? null;

if ($newStatus === null) {
    backToFlaggedPosts('That request was not valid.');
}

// makes the change. the where clause also asks for 'Flagged', so a post that
// someone else already handled is left alone, and affected_rows says whether
// anything actually changed
try {
    $stmt = mysqli_prepare($conn,
        "UPDATE posts SET status = ? WHERE post_id = ? AND status = 'Flagged'");
    mysqli_stmt_bind_param($stmt, "si", $newStatus, $postId);
    mysqli_stmt_execute($stmt);
    $changed = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    backToFlaggedPosts('The post could not be updated. Please try again.');
}

if (!$changed) {
    backToFlaggedPosts('That post was already reviewed.');
}

backToFlaggedPosts($action === 'approve'
    ? 'Post #' . $postId . ' approved. It is visible again.'
    : 'Post #' . $postId . ' removed. Its status is now Removed.');
