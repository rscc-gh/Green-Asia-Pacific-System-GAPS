<?php
// this page lists the rewards the logged in user has created.
// the rows come from the database. the search box and the status dropdown
// filter them in the browser, in public/assets/js/myrewardscreated.js.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

include __DIR__ . '/../../actions/expiry.php';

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

// delete reward, sent by the Delete button in the popup on this page.
// the row is not removed, only the status becomes Inactive, so the reward
// leaves the Rewards page but stays in this table for the record.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reward_id'])) {
    $deleteId = (int) $_POST['reward_id'];

    if ($deleteId <= 0) {
        $_SESSION['reward_msg'] = 'Pick a reward first.';
        $_SESSION['reward_msg_kind'] = 'bad';
    } else {
        try {
            // only an Active reward can be deleted means so a double click wont do anything the 2nd time.
            // an admin can delete any reward, a business partner only their own
            if ($role === 'admin') {
                $deleteStmt = mysqli_prepare($conn,
                    "UPDATE rewards SET status = 'Inactive'
                     WHERE reward_id = ? AND status = 'Active'");
                mysqli_stmt_bind_param($deleteStmt, "i", $deleteId);
            } else {
                $deleteStmt = mysqli_prepare($conn,
                    "UPDATE rewards SET status = 'Inactive'
                     WHERE reward_id = ? AND user_id = ? AND status = 'Active'");
                mysqli_stmt_bind_param($deleteStmt, "ii", $deleteId, $userId);
            }
            mysqli_stmt_execute($deleteStmt);
            $changed = mysqli_stmt_affected_rows($deleteStmt);
            mysqli_stmt_close($deleteStmt);

            if ($changed < 1) {
                $_SESSION['reward_msg'] = 'That reward cannot be deleted.';
                $_SESSION['reward_msg_kind'] = 'bad';
            } else {
                $_SESSION['reward_msg'] = 'Reward deleted. It is hidden from the Rewards page now.';
                $_SESSION['reward_msg_kind'] = 'ok';
            }
        } catch (mysqli_sql_exception $e) {
            error_log('Delete reward failed: ' . $e->getMessage());
            $_SESSION['reward_msg'] = 'Something went wrong, try again.';
            $_SESSION['reward_msg_kind'] = 'bad';
        }
    }

    header('Location: /RWDD2507/public/?page=myrewardscreated');
    exit;
}

// admin sees every reward, business partners see only their own, newest first.
// claimed counts the redeemed copies of each reward in the ledger.
$rewardSql = "SELECT r.reward_id, r.title, r.point_cost, r.quantity, r.expiry_date, r.status,
            (SELECT COUNT(*)
             FROM points_ledger pl
             JOIN claimed_rewards cr ON cr.ledger_id = pl.ledger_id
             WHERE pl.reward_id = r.reward_id) AS claimed
     FROM rewards r";

if ($role === 'admin') {
    $stmt = mysqli_prepare($conn, $rewardSql . " ORDER BY r.reward_id DESC");
} else {
    $stmt = mysqli_prepare($conn, $rewardSql . " WHERE r.user_id = ? ORDER BY r.reward_id DESC");
    mysqli_stmt_bind_param($stmt, "i", $userId);
}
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
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/myrewardscreated.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/myrewardscreated.css') ?>">

    <?php // the shared admin polish, loaded for admins only so business pages stay the same ?>
    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/admin-polish.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/admin-polish.css') ?>">
    <script src="/RWDD2507/public/assets/js/admin-polish.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/admin-polish.js') ?>" defer></script>
    <?php endif; ?>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/myrewardscreated.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/myrewardscreated.js') ?>" defer></script>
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

                <button type="button" class="btn btn-primary" id="openCreateReward">
                    <i class="fa-solid fa-plus"></i>
                    Create Reward
                </button>
            </div>

            <?php // message from the last create reward form ?>
            <?php if (isset($_SESSION['reward_msg'])): ?>
                <p class="notice <?= ($_SESSION['reward_msg_kind'] ?? 'ok') === 'bad' ? 'notice-error' : 'notice-ok' ?>">
                    <?= htmlspecialchars($_SESSION['reward_msg']) ?>
                </p>
                <?php unset($_SESSION['reward_msg'], $_SESSION['reward_msg_kind']); ?>
            <?php endif; ?>


            <div class="filter-row">

                <div class="filter-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="rewardSearch" placeholder="Search reward title">
                </div>

                <select id="rewardStatus" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Pending">Pending</option>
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
                                // an active reward past its expiry date shows as Inactive,
                                // so this page only uses Active, Inactive and Pending
                                $statusWord = $row['status'];
                                $expired = $row['expiry_date'] !== null
                                    && $row['expiry_date'] !== ''
                                    && strtotime($row['expiry_date']) < strtotime(date('Y-m-d'));

                                if ($statusWord === 'Active' && $expired) {
                                    $statusWord = 'Inactive';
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

                                            <?php // delete only sets the reward Inactive, so it leaves the Rewards page.
                                                  // the button opens the delete popup on this page ?>
                                            <?php if ($statusWord === 'Active'): ?>
                                            <button type="button" class="row-btn row-btn-danger js-delete-reward"
                                                data-id="<?= (int) $row['reward_id'] ?>"
                                                data-title="<?= htmlspecialchars($row['title'], ENT_QUOTES) ?>">Delete</button>
                                            <?php endif; ?>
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
    // popup used by the Create Reward button. it posts to the createreward
    // action with the picture included, so the form is multipart
    ?>
    <div class="reward-modal-overlay" id="createRewardModal">
        <div class="reward-modal" role="dialog" aria-modal="true" aria-labelledby="createRewardTitle">

            <div class="reward-modal-head">
                <h3 id="createRewardTitle">Create reward</h3>
                <button type="button" class="reward-modal-close" data-reward-close aria-label="Close">&times;</button>
            </div>

            <p class="reward-hint">
                <?= $role === 'business'
                    ? 'Your reward is sent to a moderator first and shows on the Rewards page after it gets approved.'
                    : 'Your reward goes live on the Rewards page right away.' ?>
            </p>

            <form method="post" action="/RWDD2507/public/?page=createreward"
                enctype="multipart/form-data" class="reward-form">

                <div class="reward-grid">

                    <div class="reward-field full">
                        <label for="rewardTitleInput">Title</label>
                        <input type="text" id="rewardTitleInput" name="title" maxlength="32" required
                            placeholder="Free Coffee">
                    </div>

                    <div class="reward-field">
                        <label for="rewardDiscount">Discount (%)</label>
                        <input type="number" id="rewardDiscount" name="discount" min="0" max="100" value="0" required>
                    </div>

                    <div class="reward-field">
                        <label for="rewardRebate">Rebate (RM)</label>
                        <input type="number" id="rewardRebate" name="rebate" min="0" max="9999" value="0" required>
                    </div>

                    <div class="reward-field">
                        <label for="rewardPoints">Points cost</label>
                        <input type="number" id="rewardPoints" name="point_cost" min="1" max="99999" value="100" required>
                    </div>

                    <div class="reward-field">
                        <label for="rewardQuantity">Quantity</label>
                        <input type="number" id="rewardQuantity" name="quantity" min="1" max="9999" value="1" required>
                    </div>

                    <div class="reward-field">
                        <label for="rewardExpiry">Expiry date</label>
                        <input type="date" id="rewardExpiry" name="expiry_date">
                    </div>

                    <div class="reward-field full">
                        <label for="rewardImage">Picture (optional)</label>

                        <?php // the real file input is hidden inside this box, so the
                        // whole box works as the browse button ?>
                        <label class="reward-upload" for="rewardImage">
                            <span class="reward-upload-icon"><i class="fa-regular fa-image"></i></span>
                            <span class="reward-upload-text">
                                <span class="reward-upload-title">Choose a picture</span>
                                <span class="reward-upload-name" id="rewardFileName">No picture chosen. PNG, JPEG or WebP, 2MB max.</span>
                            </span>
                            <img class="reward-upload-preview" id="rewardPreview" alt="" hidden>
                            <input type="file" id="rewardImage" name="image" class="reward-upload-input"
                                accept="image/png,image/jpeg,image/webp">
                        </label>
                    </div>

                    <div class="reward-field full">
                        <label for="rewardTerms">Terms</label>
                        <textarea id="rewardTerms" name="terms" maxlength="255" rows="2"
                            placeholder="Minimum purchase of RM50"></textarea>
                    </div>

                </div>

                <p class="form-hint">The picture, expiry and terms are optional. Leave the expiry empty for no expiry.</p>

                <div class="reward-actions">
                    <button type="button" class="btn btn-ghost" data-reward-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <?= $role === 'business' ? 'Send for approval' : 'Create reward' ?>
                    </button>
                </div>

            </form>

        </div>
    </div>


    <?php
    // popup used by the Delete button in the table. it posts back to this same
    // page, which sets the reward to Inactive and shows the message
    ?>
    <div class="reward-modal-overlay" id="deleteRewardModal">
        <div class="reward-modal delete-modal" role="dialog" aria-modal="true" aria-labelledby="deleteRewardTitle">

            <div class="reward-modal-head">
                <h3 id="deleteRewardTitle">Delete reward</h3>
                <button type="button" class="reward-modal-close" data-delete-close aria-label="Close">&times;</button>
            </div>

            <p class="delete-text">
                Delete <strong id="deleteRewardName"></strong>?
            </p>
            <p class="delete-hint">
                The reward is set to Inactive. It stays in this list, but it will not show on the Rewards page any more.
            </p>

            <form method="post" action="/RWDD2507/public/?page=myrewardscreated" class="reward-form">
                <input type="hidden" name="reward_id" id="deleteRewardId" value="">

                <div class="reward-actions">
                    <button type="button" class="btn btn-ghost" data-delete-close>Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>

        </div>
    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
