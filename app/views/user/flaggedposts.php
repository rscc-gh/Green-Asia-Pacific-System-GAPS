<?php
// the moderation queue: every post with status 'Flagged'.
//
// nothing here deletes a post row. approve sets the status back to 'Active'
// and remove sets it to 'Removed', the same rule the leader uses for accounts:
// change the status, never delete the row.
//
// the search box is a normal get form, so the words stay in the url and
// survive a refresh or a shared link.
//
// admins and moderators can both open this page, so the guard takes either.

// connects to the database and sets its timezone
include __DIR__ . '/../../config/conn.php';

// nobody is logged in, so send them to the login page
if (empty($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

// admins and moderators only. roles are saved in lowercase, so everyone else
// goes back to their dashboard
if (!in_array($_SESSION['user_role'] ?? '', ['admin', 'moderator'], true)) {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// reads the search words. trim() drops stray spaces, and the value only
// reaches the database through a prepared statement, so it cannot be read
// as sql
$search = trim($_GET['q'] ?? '');

// the message left behind by the action file after an approve or remove
$notice = $_SESSION['flagged_msg'] ?? '';
unset($_SESSION['flagged_msg']);

// the queue itself. only posts marked 'Flagged' are shown, and a join brings
// in the author so the table can show a name instead of an id. the limit
// stops a runaway queue from drawing an endless page
$sql = "SELECT p.post_id, p.content, p.date_created, p.status,
               u.username, u.full_name
        FROM posts p
        JOIN users u ON u.user_id = p.user_id
        WHERE p.status = 'Flagged'";

if ($search !== '') {
    // one like pattern for the author's name and one for the post text
    $sql .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR p.content LIKE ?)";
}

// newest first, because a fresh report is the one to look at
$sql .= " ORDER BY p.date_created DESC LIMIT 100";

$stmt = mysqli_prepare($conn, $sql);

if ($search !== '') {
    $like = '%' . $search . '%';
    mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
}

mysqli_stmt_execute($stmt);
$posts = mysqli_stmt_get_result($stmt);

// how many rows the table is holding, for the line under the title
$flaggedCount = mysqli_num_rows($posts);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flagged Posts</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/flaggedposts.css">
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
                    <h2>Flagged Posts</h2>
                    <p class="page-sub">
                        <?= $flaggedCount ?>
                        <?= $flaggedCount === 1 ? 'post is' : 'posts are' ?>
                        waiting for review
                        <?= $search !== '' ? ' (filtered)' : '' ?>
                    </p>
                </div>

                <a href="/RWDD2507/public/?page=allstatistics" class="btn btn-ghost">
                    <i class="fa-solid fa-chart-simple"></i>
                    All Statistics
                </a>
            </div>


            <?php if ($notice !== ''): ?>
                <?php // the result of the last approve or remove ?>
                <p class="notice notice-ok"><?= htmlspecialchars($notice) ?></p>
            <?php endif; ?>


            <?php // a plain get search. the hidden page field keeps the router here, so the form comes back to this page with the words in the url ?>
            <form class="filter-row" method="get" action="/RWDD2507/public/">

                <input type="hidden" name="page" value="flaggedposts">

                <div class="filter-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search author or post text" aria-label="Search flagged posts">
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-filter"></i>
                    Search
                </button>

                <?php if ($search !== ''): ?>
                    <a href="/RWDD2507/public/?page=flaggedposts" class="btn btn-ghost">
                        <i class="fa-solid fa-rotate-left"></i>
                        Reset
                    </a>
                <?php endif; ?>

            </form>


            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Author</th>
                            <th>Post</th>
                            <th>Posted</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($flaggedCount === 0): ?>

                            <?php // nothing waiting, or nothing matched the search ?>
                            <tr class="table-placeholder">
                                <td colspan="6">
                                    <?= $search === ''
                                        ? 'No posts are flagged right now.'
                                        : 'No flagged posts match that search.' ?>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php while ($post = mysqli_fetch_assoc($posts)): ?>
                                <tr>
                                    <td><?= (int) $post['post_id'] ?></td>

                                    <td>
                                        <span class="cell-title"><?= htmlspecialchars($post['username']) ?></span>
                                        <?php if (trim((string) $post['full_name']) !== ''): ?>
                                            <span class="cell-sub"><?= htmlspecialchars($post['full_name']) ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="cell-post">
                                        <?php
                                        // a post can be a photo with no text at all
                                        $content = trim((string) $post['content']);
                                        echo $content === ''
                                            ? '<em>No text (image post)</em>'
                                            : htmlspecialchars($content);
                                        ?>
                                    </td>

                                    <td><?= date('d M Y', strtotime($post['date_created'])) ?></td>

                                    <td><span class="badge badge-flagged"><?= htmlspecialchars($post['status']) ?></span></td>

                                    <td>
                                        <div class="row-actions">

                                            <?php // approve is a one button form post, so the change happens on the server and a refresh can never repeat it ?>
                                            <form method="post" action="/RWDD2507/public/?page=flaggedpost">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="post_id" value="<?= (int) $post['post_id'] ?>">
                                                <button type="submit" class="row-btn row-btn-approve">
                                                    <i class="fa-solid fa-check"></i>
                                                    Approve
                                                </button>
                                            </form>

                                            <?php // remove asks first, so this is a link to the confirmation page ?>
                                            <a href="/RWDD2507/public/?page=removepost&id=<?= (int) $post['post_id'] ?>"
                                               class="row-btn row-btn-danger">
                                                <i class="fa-solid fa-ban"></i>
                                                Remove
                                            </a>

                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                        <?php endif; ?>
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

<?php
// done with the rows, so free them
mysqli_free_result($posts);
?>
