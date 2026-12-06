<?php
/*
|-----------------------------------------------------------
| pending activity forms, sent by the Approve and Reject buttons
|-----------------------------------------------------------
| only the moderator should send these, the page is theirs
|   approve -> status becomes Active, so the activity shows on the Activities page
|   reject  -> status becomes Inactive, same as a removed one, the row stays for the record
*/

require_once __DIR__ . '/../config/conn.php';

// puts a message in the session then goes back to the queue
function backToPendingActivities($text, $kind = 'ok')
{
    $_SESSION['review_msg'] = $text;
    $_SESSION['review_msg_kind'] = $kind;
    header('Location: /RWDD2507/public/?page=pendingactivities');
    exit;
}

// these only make sense from a form, so typing the url does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=pendingactivities');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if ($role !== 'moderator') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$task = $_POST['task'] ?? '';
$activityId = (int) ($_POST['activity_id'] ?? 0);

if ($activityId <= 0) {
    backToPendingActivities('Pick an activity first.', 'bad');
}

try {
    if ($task === 'approve') {
        // only a waiting one can be approved, so a double click does nothing the second time
        $stmt = mysqli_prepare($conn,
            "UPDATE activities SET status = 'Active' WHERE activity_id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "i", $activityId);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($changed < 1) {
            backToPendingActivities('That activity is not waiting anymore.', 'bad');
        }

        backToPendingActivities('Activity approved, it is on the Activities page now.');
    }

    if ($task === 'reject') {
        // not deleted, just closed, so the business partner keeps the record of what they sent
        $stmt = mysqli_prepare($conn,
            "UPDATE activities SET status = 'Inactive' WHERE activity_id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "i", $activityId);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($changed < 1) {
            backToPendingActivities('That activity is not waiting anymore.', 'bad');
        }

        backToPendingActivities('Activity rejected, it stays hidden from the Activities page.');
    }

    backToPendingActivities('Nothing to do.', 'bad');
} catch (mysqli_sql_exception $e) {
    error_log('Pending activity action failed: ' . $e->getMessage());
    backToPendingActivities('Something went wrong, try again.', 'bad');
}
