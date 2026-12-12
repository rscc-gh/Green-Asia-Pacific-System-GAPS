<?php
// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

<<<<<<< HEAD
// this page is only for an admin who is logged in, so the two checks below
=======
// this page is for a logged-in admin only. the two checks below
>>>>>>> origin/rwdd2507tj11
// send everyone else away before any data is loaded

// no user id in the session means nobody is logged in, so go to login
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// roles are saved in lowercase, so a member who types this url straight in
// just goes back to their dashboard
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

<<<<<<< HEAD
=======
// ---- the forms on this page post back to here ----
// create, edit and delete all send their form to this same page, so the code
// below runs first and then redirects, and a refresh never sends it twice.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // the roles and statuses the users table accepts. anything else is refused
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

    // delete does not remove the row. it only sets the status to inactive,
    // and this is what the confirm form on the delete account page sends
    if ($action === 'delete') {

        $id = (int) ($_POST['user_id'] ?? 0);

        if ($id <= 0) {
            backToList('That account was not found.');
        }

        // an admin must not lock themselves out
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

    // checks every field and gathers all the problems, then shows them together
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
        $changed = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
    } catch (mysqli_sql_exception $e) {
        // usually a duplicate that slipped past the check above
        backToList('The account could not be saved. Please check the details and try again.');
    }

    if ($isCreate) {
        backToList('Account created.');
    }

    backToList($changed > 0 ? 'Account updated.' : 'Nothing changed.');
}

>>>>>>> origin/rwdd2507tj11
// this pulls every account with only the columns the table and the edit
// popup need
$result = mysqli_query($conn,
    "SELECT user_id, username, full_name, email, mob_num, user_role, status
     FROM users
     ORDER BY user_id ASC");

<<<<<<< HEAD
// the action file leaves a message here after a create, edit or delete, and
=======
// this page leaves a message here after a create, edit or delete, and
>>>>>>> origin/rwdd2507tj11
// it is cleared right away so a refresh does not show it twice
$msg = $_SESSION['account_msg'] ?? '';
unset($_SESSION['account_msg']);

<<<<<<< HEAD
// when a form comes back with errors the action file saves what was typed
=======
// when a form comes back with errors it saves what was typed
>>>>>>> origin/rwdd2507tj11
// plus the errors, so this reopens the same popup with them instead of an
// empty one
$form       = $_SESSION['account_form'] ?? null;
unset($_SESSION['account_form']);

$formMode   = $form['mode'] ?? '';       // create, update or empty
$formUserId = (int) ($form['user_id'] ?? 0);
$formErrors = $form['errors'] ?? [];
$formOld    = $form['old'] ?? [];

// the only roles and statuses the users table accepts, used to fill the dropdowns
$roles    = ['admin', 'moderator', 'business', 'member'];
$statuses = ['Active', 'Inactive', 'Banned'];

<<<<<<< HEAD
// the edit popup opens with these values when it has to show an error again
=======
// the edit popup uses these values when it has to show an error again
>>>>>>> origin/rwdd2507tj11
$editOld = $formMode === 'update' ? $formOld : [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Accounts</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <?php // this page's own stylesheet and script, plus the icon font ?>
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/manageaccounts.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/manageaccounts.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/manageaccounts.js') ?>" defer></script>
</head>

<body>


    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>


    <div class="main-layout">


        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>


        <main class="page-main">

            <div class="page-head">
                <div>
                    <h2>Manage Accounts</h2>
                    <p class="page-sub">Admin &rsaquo; Manage Accounts</p>

                    <?php // message from the last create, edit or delete ?>
                    <?php if ($msg !== ''): ?>
                        <p class="page-sub"><?= htmlspecialchars($msg) ?></p>
                    <?php endif; ?>
                </div>

                <?php // this opens the create popup below, so it is a button and not a link ?>
                <button type="button" class="btn btn-primary" id="openCreate">
                    <i class="fa-solid fa-plus"></i>
                    Create Account
                </button>
            </div>


            <div class="filter-row">

                <div class="filter-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="accountSearch" placeholder="Search username, name or email">
                </div>

                <select id="roleFilter" aria-label="Filter by role">
                    <option value="">All roles</option>
                    <option value="admin">Admin</option>
                    <option value="moderator">Moderator</option>
                    <option value="business">Business</option>
                    <option value="member">Member</option>
                </select>

                <select id="statusFilter" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Banned">Banned</option>
                </select>

            </div>


            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="accountsBody">
                        <?php if (mysqli_num_rows($result) === 0): ?>

                            <?php // no accounts yet, so the table says so instead of staying blank ?>
                            <tr class="table-placeholder">
                                <td colspan="7">No accounts found.</td>
                            </tr>

                        <?php else: ?>

                            <?php // one row per account, printed straight from the database ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <?php
                                // data-status and data-role are what the script filters on,
                                // so they hold the raw value from the database
                                $status = $row['status'];
                                ?>
                                <tr class="data-row"
                                    data-status="<?= htmlspecialchars($status) ?>"
                                    data-role="<?= htmlspecialchars($row['user_role']) ?>">
                                    <td><?= (int) $row['user_id'] ?></td>
                                    <td><?= htmlspecialchars($row['username']) ?></td>
                                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><?= htmlspecialchars($row['user_role']) ?></td>
                                    <td><?= htmlspecialchars($status) ?></td>
                                    <td>
                                        <?php
                                        // edit fills the popup from the data-* values on the
                                        // button, so nothing is fetched again. delete goes to its
                                        // own confirmation page, and even there the account is
                                        // only set to inactive, never removed
                                        ?>
                                        <div class="row-actions">
                                            <button type="button" class="row-btn js-edit"
                                                data-id="<?= (int) $row['user_id'] ?>"
                                                data-username="<?= htmlspecialchars($row['username']) ?>"
                                                data-full-name="<?= htmlspecialchars($row['full_name']) ?>"
                                                data-email="<?= htmlspecialchars($row['email']) ?>"
                                                data-mob-num="<?= htmlspecialchars($row['mob_num'] ?? '') ?>"
                                                data-role="<?= htmlspecialchars($row['user_role']) ?>"
                                                data-status="<?= htmlspecialchars($status) ?>">Edit</button>

                                            <a class="row-btn row-btn-danger"
                                                href="/RWDD2507/public/?page=deleteaccount&amp;id=<?= (int) $row['user_id'] ?>">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                        <?php endif; ?>

                        <?php // done with the rows, so free them ?>
                        <?php mysqli_free_result($result); ?>
                    </tbody>
                </table>
            </div>

        </main>

    </div>


    <?php
    // popup 1: create an account. it posts to the manageaccount action with
    // action=create, and "open" is added only when php has errors to show
    // in this same popup
    ?>
    <div class="modal-overlay<?= $formMode === 'create' ? ' open' : '' ?>" id="createModal">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="createTitle">

            <div class="modal-head">
                <h3 id="createTitle">Create account</h3>
                <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
            </div>

            <form method="post" action="/RWDD2507/public/?page=manageaccounts" class="modal-form">
                <input type="hidden" name="action" value="create">

                <?php // the errors for this form, one per line ?>
                <?php if ($formMode === 'create' && $formErrors): ?>
                    <ul class="form-errors">
                        <?php foreach ($formErrors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="form-grid">

                    <div class="form-field">
                        <label for="createUsername">Username</label>
                        <input type="text" id="createUsername" name="username" maxlength="32" required
                            value="<?= $formMode === 'create' ? htmlspecialchars($formOld['username'] ?? '') : '' ?>">
                    </div>

                    <div class="form-field">
                        <label for="createRole">Role</label>
                        <select id="createRole" name="user_role">
                            <?php foreach ($roles as $roleOption): ?>
                                <option value="<?= htmlspecialchars($roleOption) ?>"
                                    <?= ($formMode === 'create' ? ($formOld['user_role'] ?? 'member') : 'member') === $roleOption ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($roleOption)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field full">
                        <label for="createFullName">Full name</label>
                        <input type="text" id="createFullName" name="full_name" maxlength="64" required
                            value="<?= $formMode === 'create' ? htmlspecialchars($formOld['full_name'] ?? '') : '' ?>">
                    </div>

                    <div class="form-field full">
                        <label for="createEmail">Email</label>
                        <input type="email" id="createEmail" name="email" maxlength="32" required
                            value="<?= $formMode === 'create' ? htmlspecialchars($formOld['email'] ?? '') : '' ?>">
                    </div>

                    <div class="form-field">
                        <label for="createMobNum">Mobile number</label>
                        <input type="text" id="createMobNum" name="mob_num" maxlength="16"
                            value="<?= $formMode === 'create' ? htmlspecialchars($formOld['mob_num'] ?? '') : '' ?>">
                    </div>

                    <div class="form-field">
                        <label for="createStatus">Status</label>
                        <select id="createStatus" name="status">
                            <?php foreach ($statuses as $statusOption): ?>
                                <option value="<?= htmlspecialchars($statusOption) ?>"
                                    <?= ($formMode === 'create' ? ($formOld['status'] ?? 'Active') : 'Active') === $statusOption ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($statusOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field full">
                        <label for="createPassword">Password</label>
                        <input type="password" id="createPassword" name="password" maxlength="32" required
                            autocomplete="new-password">
                        <p class="form-hint">6 to 32 characters. The new user can change it later.</p>
                    </div>

                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Create account</button>
                </div>
            </form>

        </div>
    </div>


    <?php
    // popup 2: edit an account, action=update. the script fills the fields
    // from the row that was clicked, and php only pre-fills them when a
    // rejected edit comes back
    ?>
    <div class="modal-overlay<?= $formMode === 'update' ? ' open' : '' ?>" id="editModal">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="editTitle">

            <div class="modal-head">
                <h3 id="editTitle">Edit <span data-edit-name></span></h3>
                <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
            </div>

            <form method="post" action="/RWDD2507/public/?page=manageaccounts" class="modal-form">
                <input type="hidden" name="action" value="update">

                <?php // which row is being edited, the script rewrites this value ?>
                <input type="hidden" name="user_id" value="<?= (int) ($editOld['user_id'] ?? 0) ?>">

                <?php if ($formMode === 'update' && $formErrors): ?>
                    <ul class="form-errors">
                        <?php foreach ($formErrors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="form-grid">

                    <div class="form-field">
                        <label for="editUsername">Username</label>
                        <input type="text" id="editUsername" name="username" maxlength="32" required
                            value="<?= htmlspecialchars($editOld['username'] ?? '') ?>">
                    </div>

                    <div class="form-field">
                        <label for="editRole">Role</label>
                        <select id="editRole" name="user_role">
                            <?php foreach ($roles as $roleOption): ?>
                                <option value="<?= htmlspecialchars($roleOption) ?>"
                                    <?= ($editOld['user_role'] ?? 'member') === $roleOption ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($roleOption)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field full">
                        <label for="editFullName">Full name</label>
                        <input type="text" id="editFullName" name="full_name" maxlength="64" required
                            value="<?= htmlspecialchars($editOld['full_name'] ?? '') ?>">
                    </div>

                    <div class="form-field full">
                        <label for="editEmail">Email</label>
                        <input type="email" id="editEmail" name="email" maxlength="32" required
                            value="<?= htmlspecialchars($editOld['email'] ?? '') ?>">
                    </div>

                    <div class="form-field">
                        <label for="editMobNum">Mobile number</label>
                        <input type="text" id="editMobNum" name="mob_num" maxlength="16"
                            value="<?= htmlspecialchars($editOld['mob_num'] ?? '') ?>">
                    </div>

                    <div class="form-field">
                        <label for="editStatus">Status</label>
                        <select id="editStatus" name="status">
                            <?php foreach ($statuses as $statusOption): ?>
                                <option value="<?= htmlspecialchars($statusOption) ?>"
                                    <?= ($editOld['status'] ?? 'Active') === $statusOption ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($statusOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field full">
                        <label for="editPassword">New password</label>
                        <input type="password" id="editPassword" name="password" maxlength="32"
                            autocomplete="new-password">
                        <p class="form-hint">Leave blank to keep the current password.</p>
                    </div>

                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>

        </div>
    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
