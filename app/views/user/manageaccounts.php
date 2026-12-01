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
| Only the columns the table shows, ordered so the newest ids come last.
*/
$result = mysqli_query($conn,
    "SELECT user_id, username, full_name, email, user_role, status
     FROM users
     ORDER BY user_id ASC");

// One-time message left behind by manageaccount.php after a ban/activate,
// then removed so it does not show again on refresh.
$msg = $_SESSION['account_msg'] ?? '';
unset($_SESSION['account_msg']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Accounts</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/manageaccounts.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/manageaccounts.js" defer></script>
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

                    <?php // Result of the last ban/activate, e.g. "Account updated." ?>
                    <?php if ($msg !== ''): ?>
                        <p class="page-sub"><?= htmlspecialchars($msg) ?></p>
                    <?php endif; ?>
                </div>

                <a href="#" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i>
                    Create Account
                </a>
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
                                // data-status is what manageaccounts.js filters on,
                                // so it must always hold the raw database value.
                                $status = $row['status'];
                                ?>
                                <tr class="data-row" data-status="<?= htmlspecialchars($status) ?>">
                                    <td><?= (int) $row['user_id'] ?></td>
                                    <td><?= htmlspecialchars($row['username']) ?></td>
                                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><?= htmlspecialchars($row['user_role']) ?></td>
                                    <td><?= htmlspecialchars($status) ?></td>
                                    <td>
                                        <?php
                                        /*
                                         * Each row posts to the action file with the account id.
                                         * The button that is shown depends on the current status:
                                         *   banned account  -> Activate
                                         *   anything else   -> Ban
                                         * htmlspecialchars() keeps names, emails and symbols from
                                         * breaking the markup.
                                         */
                                        ?>
                                        <form method="post" action="/RWDD2507/public/?page=manageaccount" class="row-actions">
                                            <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">

                                            <?php if ($status === 'Banned'): ?>
                                                <button type="submit" name="action" value="activate" class="row-btn">Activate</button>
                                            <?php else: ?>
                                                <button type="submit" name="action" value="ban" class="row-btn row-btn-danger">Ban</button>
                                            <?php endif; ?>
                                        </form>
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
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
