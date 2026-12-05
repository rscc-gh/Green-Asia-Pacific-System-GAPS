<?php
// Database connection + timezone setup.
include __DIR__ . '/../../config/conn.php';

/*
|--------------------------------------------------------------------------
| GUARD: only a logged-in admin may open this page
|--------------------------------------------------------------------------
| $_SESSION is filled by app/actions/login.php, and public/index.php
| already starts the session before any page is loaded.
*/

// No session user id = nobody is logged in, so send them to the login page.
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// The database stores roles in lowercase, so compare against 'admin'.
// A member who types the URL straight in lands back on their dashboard.
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

/*
|--------------------------------------------------------------------------
| DATA: load every account
|--------------------------------------------------------------------------
| Only the columns the table and the Edit popup need.
*/
$result = mysqli_query($conn,
    "SELECT user_id, username, full_name, email, mob_num, user_role, status
     FROM users
     ORDER BY user_id ASC");

// One-time message left behind by manageaccount.php (created / updated /
// deleted, or an error), then removed so it does not show again on refresh.
$msg = $_SESSION['account_msg'] ?? '';
unset($_SESSION['account_msg']);

/*
|--------------------------------------------------------------------------
| Reopening a popup after a rejected create / edit
|--------------------------------------------------------------------------
| manageaccount.php stores what was typed plus the errors, so the admin does
| not have to fill the whole popup in again.
*/
$form       = $_SESSION['account_form'] ?? null;
unset($_SESSION['account_form']);

$formMode   = $form['mode'] ?? '';       // 'create', 'update' or ''
$formUserId = (int) ($form['user_id'] ?? 0);
$formErrors = $form['errors'] ?? [];
$formOld    = $form['old'] ?? [];

// Values the users table accepts, used to build the dropdowns / selects.
$roles    = ['admin', 'moderator', 'business', 'member'];
$statuses = ['Active', 'Inactive', 'Banned'];

// Values the Edit popup opens with when it has to show an error again.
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

    <?php // ?v=<modified time> forces the browser to pick up a changed popup style. ?>
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/manageaccounts.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/manageaccounts.css') ?>">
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

                    <?php // Result of the last create / edit / delete. ?>
                    <?php if ($msg !== ''): ?>
                        <p class="page-sub"><?= htmlspecialchars($msg) ?></p>
                    <?php endif; ?>
                </div>

                <?php
                /*
                 * Create Account opens the #createModal popup below instead of
                 * going to another page, so it is a <button> and not a link.
                 */
                ?>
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

                            <?php // Empty database: keep the placeholder row so the table is not blank. ?>
                            <tr class="table-placeholder">
                                <td colspan="7">No accounts found.</td>
                            </tr>

                        <?php else: ?>

                            <?php // One row per account, printed straight from the database. ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <?php
                                // data-status / data-role are what manageaccounts.js
                                // filters on, so they always hold the raw DB value.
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
                                        /*
                                         * Edit opens the #editModal popup. The row's current
                                         * values travel in data-* attributes so the JavaScript
                                         * can fill the form without asking the server again.
                                         *
                                         * Delete is a real link to its own confirmation page.
                                         * PHP still checks the admin guard there, and the
                                         * actual "deletion" only sets status to Inactive.
                                         */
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

                        <?php // Free the result set now that all rows have been printed. ?>
                        <?php mysqli_free_result($result); ?>
                    </tbody>
                </table>
            </div>

        </main>

    </div>


    <?php
    /*
    |--------------------------------------------------------------------------
    | POPUP 1: Create Account
    |--------------------------------------------------------------------------
    | A form that posts to the manageaccount action with action=create.
    | "open" is added by PHP only when this exact popup has errors to show.
    */
    ?>
    <div class="modal-overlay<?= $formMode === 'create' ? ' open' : '' ?>" id="createModal">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="createTitle">

            <div class="modal-head">
                <h3 id="createTitle">Create account</h3>
                <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
            </div>

            <form method="post" action="/RWDD2507/public/?page=manageaccount" class="modal-form">
                <input type="hidden" name="action" value="create">

                <?php // Errors collected by manageaccount.php, one line each. ?>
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
    /*
    |--------------------------------------------------------------------------
    | POPUP 2: Edit Account
    |--------------------------------------------------------------------------
    | Same idea, action=update. JavaScript fills the fields from the row that
    | was clicked; PHP pre-fills them only when a rejected edit comes back.
    */
    ?>
    <div class="modal-overlay<?= $formMode === 'update' ? ' open' : '' ?>" id="editModal">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="editTitle">

            <div class="modal-head">
                <h3 id="editTitle">Edit <span data-edit-name></span></h3>
                <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
            </div>

            <form method="post" action="/RWDD2507/public/?page=manageaccount" class="modal-form">
                <input type="hidden" name="action" value="update">

                <?php // Which row is being edited; JavaScript rewrites this value. ?>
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
