<?php
// this page lists the activities the logged in user has created.
// the rows come from the database. the search box and the status dropdown
// filter them in the browser, in public/assets/js/myactivitiescreated.js.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

include __DIR__ . '/../../actions/expiry.php';

// nobody is logged in, so send them to the login page
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// only admins and business partners can create activities, so everyone else
// goes back to their dashboard
$role = $_SESSION['user_role'] ?? '';

if ($role !== 'admin' && $role !== 'business') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// my own activities, newest first.
// participants counts the people with any row in activity_completion.
// completions counts only the rows marked 'Complete'.
$stmt = mysqli_prepare($conn,
    "SELECT a.activity_id, a.title, a.points, a.start_date, a.end_date, a.status,
            (SELECT COUNT(DISTINCT ac.user_id)
             FROM activity_completion ac
             WHERE ac.activity_id = a.activity_id) AS participants,
            (SELECT COUNT(*)
             FROM activity_completion ac
             WHERE ac.activity_id = a.activity_id AND ac.status = 'Complete') AS completions
     FROM activities a
     WHERE a.user_id = ?
     ORDER BY a.activity_id DESC");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Activities Created</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/global.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/myactivitiescreated.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/myactivitiescreated.css') ?>">

    <?php // the shared admin polish, loaded for admins only so business pages stay the same ?>
    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/admin-polish.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/admin-polish.css') ?>">
    <script src="/RWDD2507/public/assets/js/admin-polish.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/admin-polish.js') ?>" defer></script>
    <?php endif; ?>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/myactivitiescreated.js?v=<?= @filemtime(__DIR__ . '/../../../public/assets/js/myactivitiescreated.js') ?>" defer></script>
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
                    <h2>My Activities Created</h2>
                    <p class="page-sub">Dashboard &rsaquo; My Activities Created</p>
                </div>

                <button type="button" class="btn btn-primary" id="openCreateActivity">
                    <i class="fa-solid fa-plus"></i>
                    Create Activity
                </button>
            </div>

            <?php // message from the last create activity form ?>
            <?php if (isset($_SESSION['activity_msg'])): ?>
                <p class="notice <?= ($_SESSION['activity_msg_kind'] ?? 'ok') === 'bad' ? 'notice-error' : 'notice-ok' ?>">
                    <?= htmlspecialchars($_SESSION['activity_msg']) ?>
                </p>
                <?php unset($_SESSION['activity_msg'], $_SESSION['activity_msg_kind']); ?>
            <?php endif; ?>


            <div class="filter-row">

                <div class="filter-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="createdSearch" placeholder="Search activity title">
                </div>

                <?php // the values match the activity statuses saved in the database ?>
                <select id="createdStatus" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Pending">Pending</option>
                </select>

                <button type="button" class="btn btn-ghost" id="createdReset">
                    <i class="fa-solid fa-rotate-left"></i>
                    Reset
                </button>

            </div>


            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Activity</th>
                            <th>Points</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Participants</th>
                            <th>Completions</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="createdBody">
                        <?php if (mysqli_num_rows($result) === 0): ?>

                            <?php // nothing created yet, so the table says so ?>
                            <tr class="table-placeholder">
                                <td colspan="9">Activities you create will show up here.</td>
                            </tr>

                        <?php else: ?>

                            <?php // one row per activity. data-status is what the script filters on ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="data-row" data-status="<?= htmlspecialchars($row['status']) ?>">
                                    <td><?= (int) $row['activity_id'] ?></td>
                                    <td><?= htmlspecialchars($row['title']) ?></td>
                                    <td><?= (int) $row['points'] ?></td>
                                    <td><?= date('d M Y', strtotime($row['start_date'])) ?></td>
                                    <td><?= date('d M Y', strtotime($row['end_date'])) ?></td>
                                    <td><?= (int) $row['participants'] ?></td>
                                    <td><?= (int) $row['completions'] ?></td>
                                    <td><?= htmlspecialchars($row['status']) ?></td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="row-btn" href="/RWDD2507/public/?page=activities">View</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                            <?php // the script unhides this line when the filters hide every row ?>
                            <tr class="no-results" hidden>
                                <td colspan="9">No activities match your search.</td>
                            </tr>

                        <?php endif; ?>

                        <?php // done with the rows and the query, so free them ?>
                        <?php mysqli_free_result($result); ?>
                        <?php mysqli_stmt_close($stmt); ?>
                    </tbody>
                </table>
            </div>

            <nav class="pager" aria-label="Activity pages">
                <button type="button" class="pager-btn" aria-label="Previous page">&#8249;</button>
                <button type="button" class="pager-btn is-current">1</button>
                <button type="button" class="pager-btn">2</button>
                <button type="button" class="pager-btn">3</button>
                <button type="button" class="pager-btn" aria-label="Next page">&#8250;</button>
            </nav>

        </main>

    </div>


    <?php
    // popup used by the Create Activity button. it posts to the same activity
    // action the Activities page uses, with task=create and return_to so the
    // message comes back to this page
    ?>
    <div class="activity-modal-overlay" id="createActivityModal">
        <div class="activity-modal" role="dialog" aria-modal="true" aria-labelledby="createActivityTitle">

            <div class="activity-modal-head">
                <h3 id="createActivityTitle">Create activity</h3>
                <button type="button" class="activity-modal-close" data-activity-close aria-label="Close">&times;</button>
            </div>

            <p class="activity-hint">
                <?= $role === 'business'
                    ? 'Your activity is sent to a moderator first and shows on the Activities page after it gets approved.'
                    : 'Your activity goes live on the Activities page right away.' ?>
            </p>

            <form method="post" action="/RWDD2507/public/?page=activity" class="activity-form">
                <input type="hidden" name="task" value="create">
                <input type="hidden" name="return_to" value="myactivitiescreated">

                <div class="activity-grid">

                    <div class="activity-field full">
                        <label for="newTitle">Title</label>
                        <input type="text" id="newTitle" name="title" maxlength="32" required
                            placeholder="Beach cleanup">
                    </div>

                    <div class="activity-field full">
                        <label for="newContent">What will people do</label>
                        <textarea id="newContent" name="content" maxlength="255" rows="3" required
                            placeholder="Pick up litter along the shore from 9am to 12pm"></textarea>
                    </div>

                    <div class="activity-field full">
                        <label for="newPoints">Points</label>
                        <input type="number" id="newPoints" name="points" min="0" max="9999" value="10" required>
                    </div>

                    <div class="activity-field">
                        <label for="newStart">Start date</label>
                        <input type="date" id="newStart" name="start_date" required>
                    </div>

                    <div class="activity-field">
                        <label for="newEnd">End date</label>
                        <input type="date" id="newEnd" name="end_date" required>
                    </div>

                </div>

                <div class="activity-actions">
                    <button type="button" class="btn btn-ghost" data-activity-close>Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <?= $role === 'business' ? 'Send for approval' : 'Create activity' ?>
                    </button>
                </div>

            </form>

        </div>
    </div>


    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
