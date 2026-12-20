<?php
// this page lists the activities the logged in user has created.
// the rows come from the database. the search box and the status dropdown
// filter them in the browser, in public/assets/js/myactivitiescreated.js.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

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
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/myactivitiescreated.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/myactivitiescreated.js" defer></script>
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

                <a href="#" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i>
                    Create Activity
                </a>
            </div>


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
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
