<?php
/*
|--------------------------------------------------------------------------
| Create / edit / delete one account
|--------------------------------------------------------------------------
| Every form on Manage Accounts posts here (?page=manageaccount):
|   action=create -> the "Create Account" popup
|   action=update -> the "Edit Account" popup
|   action=delete -> the Delete Account confirmation page
|
| Deleting an account NEVER removes the row from the database. The leader's
| rule is that an account is only switched to status = 'Inactive', so its
| posts, points and badges stay intact and login.php simply refuses it.
|
| Only an admin may run this, and only through a real form post.
*/

require_once __DIR__ . '/../config/conn.php';
require_once __DIR__ . '/loginstreak.php';

// ---- Guard: form post only -------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

// ---- Guard: must be logged in ---------------------------------------------
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// ---- Guard: admins only (roles are stored lowercase in the DB) ------------
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// Values the users table accepts. Anything outside these lists is rejected.
$roles    = ['admin', 'moderator', 'business', 'member'];
$statuses = ['Active', 'Inactive', 'Banned'];

/*
|--------------------------------------------------------------------------
| Small redirect helpers
|--------------------------------------------------------------------------
| Post/Redirect/Get: the browser always finishes on the list page, so a
| refresh does not re-send the form.
*/

// Back to the table with a plain success / info line.
function backToList(string $msg): void
{
    $_SESSION['account_msg'] = $msg;
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

// Back to the table, but reopen the popup with the typed values + errors.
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

/*
|--------------------------------------------------------------------------
| DELETE -> status = 'Inactive'
|--------------------------------------------------------------------------
| Sent by the confirm form on the Delete Account page.
*/
if ($action === 'delete') {

    $id = (int) ($_POST['user_id'] ?? 0);

    if ($id <= 0) {
        backToList('That account was not found.');
    }

    // An admin must not lock themselves out of the system.
    if ($id === (int) $_SESSION['user_id']) {
        backToList('You cannot delete the account you are logged in with.');
    }

    // Only the status column is touched - the row itself stays in the table.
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

// ---- Anything else has to be a create or an edit --------------------------
if ($action !== 'create' && $action !== 'update') {
    backToList('That request was not valid.');
}

$isCreate = ($action === 'create');

/*
|--------------------------------------------------------------------------
| 1. Read and trim what the form sent
|--------------------------------------------------------------------------
| trim() removes stray spaces, (int) turns a missing id into 0.
*/
$id       = $isCreate ? 0 : (int) ($_POST['user_id'] ?? 0);
$username = trim($_POST['username'] ?? '');
$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$mobNum   = trim($_POST['mob_num'] ?? '');
$role     = $_POST['user_role'] ?? '';
$status   = $_POST['status'] ?? '';
$password = $_POST['password'] ?? '';

// Keep the typed values so a rejected form can show them again.
$old = [
    'user_id'   => $id,
    'username'  => $username,
    'full_name' => $fullName,
    'email'     => $email,
    'mob_num'   => $mobNum,
    'user_role' => $role,
    'status'    => $status,
];

// Editing something that is not in the database makes no sense.
if (!$isCreate && $id <= 0) {
    backToList('That account was not found.');
}

/*
|--------------------------------------------------------------------------
| 2. Validate every field
|--------------------------------------------------------------------------
| Every problem is collected, then shown together inside the popup. The
| lengths match the column sizes in gaps_db.sql.
*/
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

// Password: always required when creating, optional when editing
// (blank means "keep the current password").
if ($password !== '' || $isCreate) {
    if ($password === '') {
        $errors[] = 'Password is required for a new account.';
    } elseif (strlen($password) < 6 || strlen($password) > 32) {
        $errors[] = 'Password must be between 6 and 32 characters.';
    }
}

// An admin editing their own row must not deactivate or ban themselves.
if (!$isCreate && $id === (int) $_SESSION['user_id'] && $status !== 'Active') {
    $errors[] = 'You cannot deactivate the account you are logged in with.';
}

/*
|--------------------------------------------------------------------------
| 3. Uniqueness: username and email are one of a kind
|--------------------------------------------------------------------------
| user_id <> ? skips the account being edited, so saving a row without
| changing its username is allowed.
*/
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

// Something is wrong: go back and reopen the same popup with the values.
if ($errors) {
    backToForm($isCreate ? 'create' : 'update', $id, $errors, $old);
}

/*
|--------------------------------------------------------------------------
| 4. Save
|--------------------------------------------------------------------------
| ? placeholders are filled by bind_param, so the values can never be read
| as SQL. An empty mobile number is stored as NULL.
*/
$mobValue = ($mobNum === '') ? null : $mobNum;

// filled in below after a new account is made, used for its login_streak row
$newId = 0;

try {
    if ($isCreate) {
        /*
         * The password column is varchar(32), so a password_hash() value
         * (about 60 chars) does not fit yet. New accounts therefore store
         * the password the same way the seeded rows do; login.php accepts
         * both forms. Widen the column to varchar(255) before switching
         * this to password_hash().
         */
        $stmt = mysqli_prepare($conn,
            "INSERT INTO users (username, password, full_name, email, mob_num, user_role, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssssss",
            $username, $password, $fullName, $email, $mobValue, $role, $status);
    } elseif ($password !== '') {
        // Password was changed: save it together with the other columns.
        $stmt = mysqli_prepare($conn,
            "UPDATE users
             SET username = ?, password = ?, full_name = ?, email = ?,
                 mob_num = ?, user_role = ?, status = ?
             WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "sssssssi",
            $username, $password, $fullName, $email, $mobValue, $role, $status, $id);
    } else {
        // Password left blank: keep the old one.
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
    // Usually a duplicate that slipped past the check above.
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
