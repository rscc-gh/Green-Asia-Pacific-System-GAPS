<?php
<<<<<<< HEAD
// the confirmation page for deleting an account, opened from manage accounts.
//
// deleting does not remove anything. the row is only switched to status
// 'Inactive', so its posts, points and badges stay and login refuses it.
=======
// the confirmation page for deleting an account. it opens from manage accounts.
//
// deleting does not remove anything. the row is only switched to status
// 'Inactive', so its posts, points and badges stay, and login refuses it.
>>>>>>> origin/rwdd2507tj11
// this page exists so an admin has to confirm first.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

// nobody is logged in, so send them to the login page
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// admins only, so everyone else goes back to their dashboard
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// the id comes from the url, and (int) turns anything odd into 0
$id = (int) ($_GET['id'] ?? 0);

// an admin must not deactivate themselves
if ($id > 0 && $id === (int) $_SESSION['user_id']) {
    $_SESSION['account_msg'] = 'You cannot delete the account you are logged in with.';
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}

// loads the account that is about to be deactivated
$stmt = mysqli_prepare($conn,
    "SELECT user_id, username, full_name, email, user_role, status
     FROM users WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// unknown id, so back to the list instead of a broken page
if (!$account) {
    $_SESSION['account_msg'] = 'That account was not found.';
    header('Location: /RWDD2507/public/?page=manageaccounts');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Account</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/manageaccounts.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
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
                    <h2>Delete Account</h2>
                    <p class="page-sub">Admin &rsaquo; Manage Accounts &rsaquo; Delete</p>
                </div>
            </div>

            <div class="delete-card">

                <h3>Are you sure you want to delete this account?</h3>

                <?php // the account details, so the admin deletes the right one ?>
                <dl class="delete-list">
                    <div>
                        <dt>ID</dt>
                        <dd><?= (int) $account['user_id'] ?></dd>
                    </div>
                    <div>
                        <dt>Username</dt>
                        <dd><?= htmlspecialchars($account['username']) ?></dd>
                    </div>
                    <div>
                        <dt>Full name</dt>
                        <dd><?= htmlspecialchars($account['full_name']) ?></dd>
                    </div>
                    <div>
                        <dt>Email</dt>
                        <dd><?= htmlspecialchars($account['email']) ?></dd>
                    </div>
                    <div>
                        <dt>Role</dt>
                        <dd><?= htmlspecialchars($account['user_role']) ?></dd>
                    </div>
                    <div>
                        <dt>Current status</dt>
                        <dd><?= htmlspecialchars($account['status']) ?></dd>
                    </div>
                </dl>

                <?php if ($account['status'] === 'Inactive'): ?>
                    <?php // already inactive, so the page just says so ?>
                    <p class="delete-note">This account is already inactive.</p>
                <?php endif; ?>

                <?php
<<<<<<< HEAD
                // this posts to the same action file as create and edit, and
=======
                // this posts to the same page as create and edit, and
>>>>>>> origin/rwdd2507tj11
                // action=delete only sets the status to inactive
                ?>
                <div class="delete-actions">
                    <form method="post" action="/RWDD2507/public/?page=manageaccounts">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?= (int) $account['user_id'] ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="fa-solid fa-trash"></i>
                            Delete account
                        </button>
                    </form>
                </div>

            </div>

        </main>

    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
