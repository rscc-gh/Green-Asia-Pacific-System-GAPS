<?php
/*removed tj code btw and add mine cuz dia punya wasnt working
keep or remove one flagged post or comment
admins and mods share this page so both can send the form
keep bring it back to Active, so the post or comment shows on Community again
remove makes it Inactive, the row stays in the db
*/

require_once __DIR__ . '/../config/conn.php';

// drops a message in the session then sends u back to the queue
function backToFlaggedPosts($text, $kind = 'ok')
{
    $_SESSION['review_msg'] = $text;
    $_SESSION['review_msg_kind'] = $kind;
    header('Location: /RWDD2507/public/?page=flaggedposts');
    exit;
}

// only works from the form, typing the url does nothing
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

// works out the new status from which button was clicked, anything else gets refused
$newStatus = [
    'keep' => 'Active',
    'remove' => 'Inactive'
][$task] ?? null;

if ($newStatus === null) {
    backToFlaggedPosts('That request was not valid.', 'bad');
}

// only these 2 tables exist, the names are picked here and never come from the form
if ($kind === 'post') {
    $table = 'posts';
    $idColumn = 'post_id';
} else {
    $table = 'comments';
    $idColumn = 'comment_id';
}

try {
    // also checks its still Flagged, so a row someone already handled is left alone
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
