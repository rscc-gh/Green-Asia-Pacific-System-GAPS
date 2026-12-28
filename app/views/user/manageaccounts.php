<?php
// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

// this page is only for an admin who is logged in, so the two checks below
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

// this pulls every account with only the columns the table and the edit
// popup need
$result = mysqli_query($conn,
    "SELECT user_id, username, full_name, email, mob_num, user_role, status
     FROM users
     ORDER BY user_id ASC");

// the action file leaves a message here after a create, edit or delete, and
// it is cleared right away so a refresh does not show it twice
$msg = $_SESSION['account_msg'] ?? '';
unset($_SESSION['account_msg']);

// when a form comes back with errors the action file saves what was typed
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
$statuses = ['Active', 'Inactive'];

// the edit popup opens with these values when it has to show an error again
$editOld = $formMode === 'update' ? $formOld : [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Accounts</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <?php // this page's own stylesheet and script, plus the icon font ?>
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/manageaccounts.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/admin-polish.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/admin-polish.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/manageaccounts.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/manageaccounts.js') ?>" defer></script>
    <script src="/RWDD2507/public/assets/js/admin-polish.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/admin-polish.js') ?>" defer></script>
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
                                    data-role="<?= htmlspecialchars($row['user_role']) ?>"
                                    data-search="<?= htmlspecialchars($row['username'] . ' ' . $row['full_name'] . ' ' . $row['email'], ENT_QUOTES) ?>">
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

                                            <?php // the logged in admin cannot delete their own account, so that row has no Delete button ?>
                                            <?php if ((int) $row['user_id'] !== (int) $_SESSION['user_id']): ?>
                                            <a class="row-btn row-btn-danger"
                                                href="/RWDD2507/public/?page=deleteaccount&amp;id=<?= (int) $row['user_id'] ?>">Delete</a>
                                            <?php endif; ?>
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

            <form method="post" action="/RWDD2507/public/?page=manageaccount" class="modal-form">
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

            <form method="post" action="/RWDD2507/public/?page=manageaccount" class="modal-form">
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
