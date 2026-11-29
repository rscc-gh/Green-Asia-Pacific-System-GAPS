<?php
/*
|--------------------------------------------------------------------------
| Ban / Activate one account
|--------------------------------------------------------------------------
| Reached through ?page=manageaccount from the buttons on Manage Accounts.
| Accounts are never really deleted - the admins only change `status`,
| which is also what login.php checks before letting someone in.
*/

require_once __DIR__ . '/../config/conn.php';

// Only a real form post may run this file. Anyone opening the URL
// directly in the browser gets sent back to the list instead.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

// Nobody logged in: send them to log in first.
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// Same guard as the page itself: admins only (roles are lowercase in the DB).
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// Read the two values the row sent. (int) turns anything odd into 0.
$id     = (int) ($_POST['user_id'] ?? 0);
$action = $_POST['action'] ?? '';

// Translate the button into the database value it means.
// Anything other than these two words is rejected.
$newStatus = '';
if ($action === 'ban') {
    $newStatus = 'Banned';
} elseif ($action === 'activate') {
    $newStatus = 'Active';
}

if ($id <= 0 || $newStatus === '') {
    $_SESSION['account_msg'] = 'That request was not valid.';
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

// Safety net: an admin must not lock themselves out.
if ($id === (int) $_SESSION['user_id']) {
    $_SESSION['account_msg'] = 'You cannot change the status of your own account.';
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

/*
|--------------------------------------------------------------------------
| The actual update
|--------------------------------------------------------------------------
| "?" placeholders are filled by bind_param below, so the values can never
| be injected as SQL. "si" means: string (status), integer (user_id).
*/
$stmt = mysqli_prepare($conn, "UPDATE users SET status = ? WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "si", $newStatus, $id);
mysqli_stmt_execute($stmt);

// affected_rows is 0 when the account already had that status.
$_SESSION['account_msg'] = mysqli_stmt_affected_rows($stmt) > 0
    ? 'Account updated.'
    : 'Nothing changed.';

mysqli_stmt_close($stmt);

// Back to the list (Post/Redirect/Get, so refreshing does not re-send the form).
header('Location: /RWDD2507/public/?page=manageaccounts');
exit;
