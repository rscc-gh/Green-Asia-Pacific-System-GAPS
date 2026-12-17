<?php
/*completion forms, from the Approve and Reject buttons
mods only can see and use this page
approve means status goes Complete and the activity points go into points_ledger
reject  means status goes back to Joined, no points for that one
*/

require_once __DIR__ . '/../config/conn.php';

// drops a message in the session then sends u back to the queue
function backToCompletions($text, $kind = 'ok')
{
    $_SESSION['review_msg'] = $text;
    $_SESSION['review_msg_kind'] = $kind;
    header('Location: /RWDD2507/public/?page=activitycompletion');
    exit;
}

// only works from the form, typing the url does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=activitycompletion');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if ($role !== 'moderator') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$task = $_POST['task'] ?? '';
$userId = (int) ($_POST['user_id'] ?? 0);
$activityId = (int) ($_POST['activity_id'] ?? 0);

if ($userId <= 0 || $activityId <= 0) {
    backToCompletions('Pick a completion first.', 'bad');
}

try {
    if ($task === 'reject') {
        // doesnt delete it, the row stays in the table with Joined on it
        $stmt = mysqli_prepare($conn,
            "UPDATE activity_completion SET status = 'Joined'
             WHERE user_id = ? AND activity_id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "ii", $userId, $activityId);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($changed < 1) {
            backToCompletions('That completion was already reviewed.', 'bad');
        }

        backToCompletions('Completion rejected, no points were given.');
    }

    if ($task === 'approve') {
        // status change and ledger row must both happen, so wrap them in 1 transaction
        mysqli_begin_transaction($conn);

        try {
            // locks the row and reads the activity points at the same time
            $stmt = mysqli_prepare($conn,
                "SELECT a.points
                 FROM activity_completion c
                 JOIN activities a ON a.activity_id = c.activity_id
                 WHERE c.user_id = ? AND c.activity_id = ? AND c.status = 'Pending'
                 FOR UPDATE");
            mysqli_stmt_bind_param($stmt, "ii", $userId, $activityId);
            mysqli_stmt_execute($stmt);
            $lockedRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$lockedRow) {
                mysqli_rollback($conn);
                backToCompletions('That completion is not waiting anymore.', 'bad');
            }

            $points = (int) $lockedRow['points'];

            // marks it Complete first, affected_rows tells us if someone else already did it
            $stmt = mysqli_prepare($conn,
                "UPDATE activity_completion SET status = 'Complete'
                 WHERE user_id = ? AND activity_id = ? AND status = 'Pending'");
            mysqli_stmt_bind_param($stmt, "ii", $userId, $activityId);
            mysqli_stmt_execute($stmt);
            $changed = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($changed < 1) {
                mysqli_rollback($conn);
                backToCompletions('That completion is not waiting anymore.', 'bad');
            }

            // points show up on My Points and the leaderboard coz they come from here
            $stmt = mysqli_prepare($conn,
                "INSERT INTO points_ledger (user_id, activity_id, reward_id, points, date_created)
                 VALUES (?, ?, NULL, ?, NOW())");
            mysqli_stmt_bind_param($stmt, "iii", $userId, $activityId, $points);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            throw $e;
        }

        backToCompletions('Completion approved, the points were given.');
    }

    backToCompletions('Nothing to do.', 'bad');
} catch (mysqli_sql_exception $e) {
    error_log('Completion action failed: ' . $e->getMessage());
    backToCompletions('Something went wrong, try again.', 'bad');
}
