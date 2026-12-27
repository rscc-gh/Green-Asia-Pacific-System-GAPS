<?php
/*
|-------------------------------------------------------
| activity forms, sent by the buttons on the Activities page
|-----------------------------------------------------
| one file for the 4 buttons there, $_POST['task'] says which one was clicked
|   create -> admin and business can add an activity
|   join   -> member joins an activity
|   cancel -> member takes their join back
|   remove -> admin and moderator close an activity (status becomes Inactive)
| business punya posts start as Pending, a moderator approves them later on
*/

require_once __DIR__ . '/../config/conn.php';

// puts a message in the session then goes back to the page that shows it
function backToActivities($text, $kind = 'ok', $page = 'activities')
{
    $_SESSION['activity_msg'] = $text;
    $_SESSION['activity_msg_kind'] = $kind;
    header('Location: /RWDD2507/public/?page=' . $page);
    exit;
}

// these only make sense from a form, so typing the url does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=activities');
    exit;
}

$role = $_SESSION['user_role'] ?? '';
$myId = (int) ($_SESSION['user_id'] ?? 0);
$task = $_POST['task'] ?? '';
$activityId = (int) ($_POST['activity_id'] ?? 0);

// the create popup on My Activities Created sends return_to, so its messages
// go back to that page instead of the Activities page
$returnPage = (($role === 'admin' || $role === 'business')
    && ($_POST['return_to'] ?? '') === 'myactivitiescreated')
    ? 'myactivitiescreated' : 'activities';

if ($myId <= 0) {
    backToActivities('Log in first before using this page.', 'bad');
}

try {
    switch ($task) {

        case 'create':
            // the button is hidden for other roles but the form can still be sent, so check again
            if ($role !== 'admin' && $role !== 'business') {
                backToActivities('You are not allowed to create activities.', 'bad', $returnPage);
            }

            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $points = (int) ($_POST['points'] ?? 0);
            $start = $_POST['start_date'] ?? '';
            $end = $_POST['end_date'] ?? '';

            if ($title === '' || $content === '') {
                backToActivities('Title and description cannot be empty.', 'bad', $returnPage);
            }
            if (mb_strlen($title) > 32) {
                backToActivities('Title can only be 32 characters.', 'bad', $returnPage);
            }
            if (mb_strlen($content) > 255) {
                backToActivities('Description can only be 255 characters.', 'bad', $returnPage);
            }
            if ($points < 0) {
                backToActivities('Points cannot be negative.', 'bad', $returnPage);
            }
            if ($start === '' || $end === '' || $end < $start) {
                backToActivities('Check the dates, the end date cannot be before the start.', 'bad', $returnPage);
            }

            // admin activities are live right away, business ones wait for a moderator
            $status = ($role === 'admin') ? 'Active' : 'Pending';

            try {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO activities (user_id, title, content, points, start_date, end_date, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ississs", $myId, $title, $content, $points, $start, $end, $status);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } catch (mysqli_sql_exception $e) {
                error_log('Create activity failed: ' . $e->getMessage());
                backToActivities('Something went wrong, try again.', 'bad', $returnPage);
            }

            if ($status === 'Pending') {
                backToActivities('Activity sent in, a moderator will check it before it goes up.', 'ok', $returnPage);
            }
            backToActivities('Activity created.', 'ok', $returnPage);
            break;

        case 'join':
            if ($role !== 'member') {
                backToActivities('Only members can join activities.', 'bad');
            }
            if ($activityId <= 0) {
                backToActivities('Pick an activity first.', 'bad');
            }

            $stmt = mysqli_prepare($conn,
                "SELECT status, end_date FROM activities WHERE activity_id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "i", $activityId);
            mysqli_stmt_execute($stmt);
            $activityRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$activityRow || $activityRow['status'] !== 'Active') {
                backToActivities('That activity is not open anymore.', 'bad');
            }
            if ($activityRow['end_date'] < date('Y-m-d H:i:s')) {
                backToActivities('That activity already ended.', 'bad');
            }

            // already in? then dont add a second row, the table's key would block it anyway
            $stmt = mysqli_prepare($conn,
                "SELECT 1 FROM activity_completion WHERE user_id = ? AND activity_id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "ii", $myId, $activityId);
            mysqli_stmt_execute($stmt);
            $alreadyIn = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if ($alreadyIn) {
                backToActivities('You already joined this activity.', 'bad');
            }

            // image_path is NOT NULL and unique in this table, the real picture comes later when they send proof
            $placeholder = 'join-' . $myId . '-' . $activityId;

            $stmt = mysqli_prepare($conn,
                "INSERT INTO activity_completion (user_id, activity_id, content, image_path, date_joined, status)
                 VALUES (?, ?, '', ?, NOW(), 'Joined')");
            mysqli_stmt_bind_param($stmt, "iis", $myId, $activityId, $placeholder);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            backToActivities('You joined the activity.');
            break;

        case 'cancel':
            if ($role !== 'member') {
                backToActivities('Only members can leave an activity.', 'bad');
            }

            // only half done ones can be dropped, a finished activity stays on their record
            $stmt = mysqli_prepare($conn,
                "DELETE FROM activity_completion
                 WHERE user_id = ? AND activity_id = ? AND status = 'Joined'");
            mysqli_stmt_bind_param($stmt, "ii", $myId, $activityId);
            mysqli_stmt_execute($stmt);
            $dropped = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($dropped < 1) {
                backToActivities('You are not in this activity.', 'bad');
            }
            backToActivities('You left the activity.');
            break;

        case 'remove':
            if ($role !== 'admin' && $role !== 'moderator') {
                backToActivities('Only admin and moderators can remove activities.', 'bad');
            }
            if ($activityId <= 0) {
                backToActivities('Pick an activity first.', 'bad');
            }

            // not a real delete, the row is only closed so joined members keep their history
            $stmt = mysqli_prepare($conn,
                "UPDATE activities SET status = 'Inactive' WHERE activity_id = ? AND status = 'Active'");
            mysqli_stmt_bind_param($stmt, "i", $activityId);
            mysqli_stmt_execute($stmt);
            $closed = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($closed < 1) {
                backToActivities('That activity is already gone.', 'bad');
            }
            backToActivities('Activity removed.');
            break;

        default:
            backToActivities('Nothing to do.', 'bad');
    }
} catch (mysqli_sql_exception $e) {
    error_log('Activity action failed: ' . $e->getMessage());
    backToActivities('Something went wrong, try again.', 'bad');
}
