<?php
// every form on manage accounts posts here:
//   action=create -> the create account popup
//   action=update -> the edit account popup
//   action=delete -> the delete account confirmation page
//
// deleting never removes the row. the leader's rule is that an account is
// only switched to status 'Inactive', so its posts, points and badges stay
// and login simply refuses it.
//
// only an admin may run this, and only through a real form post.

require_once __DIR__ . '/../config/conn.php';
require_once __DIR__ . '/loginstreak.php';

// only a real form post is allowed here, so a plain link does nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

// nobody is logged in, so send them to the login page
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// admins only. roles are saved in lowercase, so everyone else goes back to
// their dashboard
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// the only roles and statuses the users table accepts, anything else is refused
$roles    = ['admin', 'moderator', 'business', 'member'];
$statuses = ['Active', 'Inactive', 'Banned'];

// these two send the browser back to the list page, so a refresh never sends
// the same form twice

// back to the table with a plain message
function backToList(string $msg): void
{
    $_SESSION['account_msg'] = $msg;
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

// back to the table, but reopen the popup with what was typed and the errors
function backToForm(string $mode, int $userId, array $errors, array $old): void
{
    $_SESSION['account_form'] = [
        'mode'    => $mode,
        'user_id' => $userId,
        'errors'  => $errors,
        'old'     => $old,
    ];
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

$action = $_POST['action'] ?? '';
$changed = false;

// delete only sets the status to inactive. this is what the confirm form on
// the delete account page sends
if ($action === 'delete') {

    $id = (int) ($_POST['user_id'] ?? 0);

    if ($id <= 0) {
        backToList('That account was not found.');
    }

    // an admin must not lock themselves out of the system
    if ($id === (int) $_SESSION['user_id']) {
        backToList('You cannot delete the account you are logged in with.');
    }

    // only the status column changes, the row itself stays in the table
    try {
        $stmt = mysqli_prepare($conn, "UPDATE users SET status = 'Inactive' WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $changed = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        backToList('The account could not be deleted. Please try again.');
    }

    backToList($changed
        ? 'Account deleted. Its status is now Inactive.'
        : 'That account was already inactive.');
}

// anything else has to be a create or an edit
if ($action !== 'create' && $action !== 'update') {
    backToList('That request was not valid.');
}

$isCreate = ($action === 'create');

// reads what the form sent. trim() drops stray spaces and (int) turns a
// missing id into 0
$id       = $isCreate ? 0 : (int) ($_POST['user_id'] ?? 0);
$username = trim($_POST['username'] ?? '');
$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$mobNum   = trim($_POST['mob_num'] ?? '');
$role     = $_POST['user_role'] ?? '';
$status   = $_POST['status'] ?? '';
$password = $_POST['password'] ?? '';

// keeps the typed values, so a rejected form can show them again
$old = [
    'user_id'   => $id,
    'username'  => $username,
    'full_name' => $fullName,
    'email'     => $email,
    'mob_num'   => $mobNum,
    'user_role' => $role,
    'status'    => $status,
];

// editing a row that is not in the database makes no sense
if (!$isCreate && $id <= 0) {
    backToList('That account was not found.');
}

// checks every field and collects all the problems, then shows them together
// in the popup. the lengths match the column sizes in the database
$errors = [];

if ($username === '') {
    $errors[] = 'Username is required.';
} elseif (strlen($username) < 3 || strlen($username) > 32) {
    $errors[] = 'Username must be between 3 and 32 characters.';
}

if ($fullName === '') {
    $errors[] = 'Full name is required.';
} elseif (strlen($fullName) > 64) {
    $errors[] = 'Full name must be 64 characters or fewer.';
}

if ($email === '') {
    $errors[] = 'Email is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Enter a valid email address.';
} elseif (strlen($email) > 32) {
    $errors[] = 'Email must be 32 characters or fewer.';
}

if ($mobNum !== '' && strlen($mobNum) > 16) {
    $errors[] = 'Mobile number must be 16 characters or fewer.';
}

if (!in_array($role, $roles, true)) {
    $errors[] = 'Choose a valid role.';
}

if (!in_array($status, $statuses, true)) {
    $errors[] = 'Choose a valid status.';
}

// a password is always needed for a new account, but when editing a blank
// one means keep the current password
if ($password !== '' || $isCreate) {
    if ($password === '') {
        $errors[] = 'Password is required for a new account.';
    } elseif (strlen($password) < 6 || strlen($password) > 32) {
        $errors[] = 'Password must be between 6 and 32 characters.';
    }
}

// an admin editing their own row must not deactivate or ban themselves
if (!$isCreate && $id === (int) $_SESSION['user_id'] && $status !== 'Active') {
    $errors[] = 'You cannot deactivate the account you are logged in with.';
}

// a username and an email can only be used once. user_id <> ? skips the
// account being edited, so saving a row without changing its username works
try {
    $stmt = mysqli_prepare($conn,
        "SELECT user_id FROM users WHERE username = ? AND user_id <> ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "si", $username, $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        $errors[] = 'That username is already taken.';
    }
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn,
        "SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "si", $email, $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        $errors[] = 'That email is already used by another account.';
    }
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    $errors[] = 'The account could not be checked. Please try again.';
}

// something is wrong, so go back and reopen the same popup with the values
if ($errors) {
    backToForm($isCreate ? 'create' : 'update', $id, $errors, $old);
}

// saves the row. the ? placeholders are filled by bind_param, so the values
// can never be read as sql, and an empty mobile number is saved as null
$mobValue = ($mobNum === '') ? null : $mobNum;

// filled in below after a new account is made, used for its login_streak row
$newId = 0;

try {
    if ($isCreate) {
        // the password column is varchar(32) and a password_hash() value is
        // about 60 characters, so it does not fit yet. new accounts save the
        // password the way the seeded rows do, and login accepts both. widen
        // the column to varchar(255) before switching to password_hash()
        $stmt = mysqli_prepare($conn,
            "INSERT INTO users (username, password, full_name, email, mob_num, user_role, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssssss",
            $username, $password, $fullName, $email, $mobValue, $role, $status);
    } elseif ($password !== '') {
        // a new password was typed, so save it with the other columns
        $stmt = mysqli_prepare($conn,
            "UPDATE users
             SET username = ?, password = ?, full_name = ?, email = ?,
                 mob_num = ?, user_role = ?, status = ?
             WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "sssssssi",
            $username, $password, $fullName, $email, $mobValue, $role, $status, $id);
    } else {
        // password left blank, so keep the old one
        $stmt = mysqli_prepare($conn,
            "UPDATE users
             SET username = ?, full_name = ?, email = ?,
                 mob_num = ?, user_role = ?, status = ?
             WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "ssssssi",
            $username, $fullName, $email, $mobValue, $role, $status, $id);
    }

    mysqli_stmt_execute($stmt);
    // grab the new id while the statement is still open
    if ($isCreate) {
        $newId = (int) mysqli_insert_id($conn);
    }

    $changed = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    // usually a duplicate that slipped past the check above
    backToList('The account could not be saved. Please check the details and try again.');
}

if ($isCreate) {
    // admin made this account and isnt the one logging in, so the streak starts at 0 and login.php starts counting on their first real login
    if ($newId > 0) {
        try {
            createLoginStreak($conn, $newId, false);
        } catch (mysqli_sql_exception $e) {
            // account is saved either way, login.php makes the row later
            error_log('Login streak failed for user ' . $newId . ': ' . $e->getMessage());
        }
    }

    backToList('Account created.');
}

backToList($changed > 0 ? 'Account updated.' : 'Nothing changed.');
