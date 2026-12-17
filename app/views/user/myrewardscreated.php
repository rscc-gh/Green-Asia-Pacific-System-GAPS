<?php
// this page lists the rewards the logged in user has created.
// the rows come from the database. the search box and the status dropdown
// filter them in the browser, in public/assets/js/myrewardscreated.js.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

// nobody is logged in, so send them to the login page
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// only admins and business partners can create rewards, so everyone else
// goes back to their dashboard
$role = $_SESSION['user_role'] ?? '';

if ($role !== 'admin' && $role !== 'business') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// my own rewards, newest first.
// claimed counts the redeemed copies of each reward in the ledger.
$stmt = mysqli_prepare($conn,
    "SELECT r.reward_id, r.title, r.point_cost, r.quantity, r.expiry_date, r.status,
            (SELECT COUNT(*)
             FROM points_ledger pl
             JOIN claimed_rewards cr ON cr.ledger_id = pl.ledger_id
             WHERE pl.reward_id = r.reward_id) AS claimed
     FROM rewards r
     WHERE r.user_id = ?
     ORDER BY r.reward_id DESC");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Rewards Created</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/myrewardscreated.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/myrewardscreated.js" defer></script>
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
                    <h2>My Rewards Created</h2>
                    <p class="page-sub">Dashboard &rsaquo; My Rewards Created</p>
                </div>

                <a href="#" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i>
                    Create Reward
                </a>
            </div>


            <div class="filter-row">

                <div class="filter-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="rewardSearch" placeholder="Search reward title">
                </div>

                <select id="rewardStatus" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Expired">Expired</option>
                </select>

                <button type="button" class="btn btn-ghost" id="rewardReset">
                    <i class="fa-solid fa-rotate-left"></i>
                    Reset
                </button>

            </div>


            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Reward</th>
                            <th>Points Cost</th>
                            <th>Quantity Left</th>
                            <th>Claimed</th>
                            <th>Expiry</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="rewardBody">
                        <?php if (mysqli_num_rows($result) === 0): ?>

                            <?php // nothing created yet, so the table says so ?>
                            <tr class="table-placeholder">
                                <td colspan="8">Rewards you create will show up here.</td>
                            </tr>

                        <?php else: ?>

                            <?php // one row per reward. data-status is what the script filters on ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <?php
                                // an active reward past its expiry date shows as Expired,
                                // so it matches the dropdown and the rewards page
                                $statusWord = $row['status'];
                                $expired = $row['expiry_date'] !== null
                                    && $row['expiry_date'] !== ''
                                    && strtotime($row['expiry_date']) < strtotime(date('Y-m-d'));

                                if ($statusWord === 'Active' && $expired) {
                                    $statusWord = 'Expired';
                                }
                                ?>
                                <tr class="data-row" data-status="<?= htmlspecialchars($statusWord) ?>">
                                    <td><?= (int) $row['reward_id'] ?></td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td><?= (int) $row['point_cost'] ?></td>
                                    <td><?= (int) $row['quantity'] ?></td>
                                    <td><?= (int) $row['claimed'] ?></td>
                                    <td>
                                        <?= $row['expiry_date'] ? date('d M Y', strtotime($row['expiry_date'])) : 'No expiry' ?>
                                    </td>
                                    <td><?= htmlspecialchars($statusWord) ?></td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="row-btn" href="/RWDD2507/public/?page=rewards">View</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                            <?php // the script unhides this line when the filters hide every row ?>
                            <tr class="no-results" hidden>
                                <td colspan="8">No rewards match your search.</td>
                            </tr>

                        <?php endif; ?>

                        <?php // done with the rows and the query, so free them ?>
                        <?php mysqli_free_result($result); ?>
                        <?php mysqli_stmt_close($stmt); ?>
                    </tbody>
                </table>
            </div>


            <nav class="pager" aria-label="Reward pages">
                <button type="button" class="pager-btn" aria-label="Previous page">&#8249;</button>
                <button type="button" class="pager-btn is-current">1</button>
                <button type="button" class="pager-btn">2</button>
                <button type="button" class="pager-btn">3</button>
                <button type="button" class="pager-btn" aria-label="Next page">&#8250;</button>
            </nav>

        </main>

    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
