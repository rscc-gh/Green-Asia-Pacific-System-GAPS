<?php
/*
pending reward forms, sent by the Approve and Reject buttons
mods only page
approve means status goes Active, so the reward shows on the Rewards page
reject means status goes Inactive, the row stays for the record
*/

require_once __DIR__ . '/../config/conn.php';

// drops a message in the session then sends u back to the queue
function backToPendingRewards($text, $kind = 'ok')
{
    $_SESSION['review_msg'] = $text;
    $_SESSION['review_msg_kind'] = $kind;
    header('Location: /RWDD2507/public/?page=pendingrewards');
    exit;
}

// only works from the form, typing the url does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=pendingrewards');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if ($role !== 'moderator') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$task = $_POST['task'] ?? '';
$rewardId = (int) ($_POST['reward_id'] ?? 0);

if ($rewardId <= 0) {
    backToPendingRewards('Pick a reward first.', 'bad');
}

try {
    if ($task === 'approve') {
        // only a Pending one can be approved, so a double click wont do anything the 2nd time
        $stmt = mysqli_prepare($conn,
            "UPDATE rewards SET status = 'Active' WHERE reward_id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "i", $rewardId);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($changed < 1) {
            backToPendingRewards('That reward is not waiting anymore.', 'bad');
        }

        backToPendingRewards('Reward approved, it is on the Rewards page now.');
    }

    if ($task === 'reject') {
        // kept in the table instead of deleted, easier to check back later
        $stmt = mysqli_prepare($conn,
            "UPDATE rewards SET status = 'Inactive' WHERE reward_id = ? AND status = 'Pending'");
        mysqli_stmt_bind_param($stmt, "i", $rewardId);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($changed < 1) {
            backToPendingRewards('That reward is not waiting anymore.', 'bad');
        }

        backToPendingRewards('Reward rejected, it stays hidden from the Rewards page.');
    }

    backToPendingRewards('Nothing to do.', 'bad');
} catch (mysqli_sql_exception $e) {
    error_log('Pending reward action failed: ' . $e->getMessage());
    backToPendingRewards('Something went wrong, try again.', 'bad');
}
