<?php
// this file handles the Keep and Remove buttons on the flagged posts page.
// admins and moderators both use the page, so both roles are allowed here.
// keep sets the status back to 'Active', so the item shows on Community again.
// remove sets the status to 'Inactive'. the row stays in the database.

require_once __DIR__ . '/../config/conn.php';

// saves a message for the next page and sends the user back to the queue
function backToFlaggedPosts($text, $kind = 'ok')
{
    $_SESSION['review_msg'] = $text;
    $_SESSION['review_msg_kind'] = $kind;
    header('Location: /RWDD2507/public/?page=flaggedposts');
    exit;
}

// only a form post works. typing the url does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=flaggedposts');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if (!in_array($role, ['admin', 'moderator'], true)) {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$task = $_POST['task'] ?? '';
$kind = $_POST['kind'] ?? '';
$itemId = (int) ($_POST['item_id'] ?? 0);

if ($itemId <= 0) {
    backToFlaggedPosts('Pick a flagged post first.', 'bad');
}

if ($kind !== 'post' && $kind !== 'comment') {
    backToFlaggedPosts('That request was not valid.', 'bad');
}

// the clicked button decides the new status. any other value is refused
$newStatus = [
    'keep' => 'Active',
    'remove' => 'Inactive'
][$task] ?? null;

if ($newStatus === null) {
    backToFlaggedPosts('That request was not valid.', 'bad');
}

// only posts and comments can be flagged. the table and column names are
// picked here, never taken from the form
if ($kind === 'post') {
    $table = 'posts';
    $idColumn = 'post_id';
} else {
    $table = 'comments';
    $idColumn = 'comment_id';
}

try {
    // the row must still be 'Flagged', so an item already handled is left alone
    $stmt = mysqli_prepare($conn,
        "UPDATE $table SET status = ? WHERE $idColumn = ? AND status = 'Flagged'");
    mysqli_stmt_bind_param($stmt, "si", $newStatus, $itemId);
    mysqli_stmt_execute($stmt);
    $changed = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    error_log('Flagged post action failed: ' . $e->getMessage());
    backToFlaggedPosts('Something went wrong, try again.', 'bad');
}

if ($changed < 1) {
    backToFlaggedPosts('That one was already reviewed.', 'bad');
}

if ($task === 'keep') {
    backToFlaggedPosts('Kept. The ' . $kind . ' is back on the Community page.');
}

backToFlaggedPosts('Removed. The ' . $kind . ' is hidden from the Community page now.');
