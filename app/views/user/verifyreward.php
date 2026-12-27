<?php
include __DIR__ . '/../../config/conn.php';

// must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

// only a business partner closes their own reward codes
if ($userRole !== 'business') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

$error = '';
$message = '';

// close or verify a code, the form sends these
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $claimId = (int) ($_POST['claim_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // the code has to belong to one of my rewards
    $ownerQuery = mysqli_prepare($conn,
        "SELECT c.ledger_id FROM claimed_rewards c
            JOIN points_ledger l ON l.ledger_id = c.ledger_id
            JOIN rewards r ON r.reward_id = l.reward_id
        WHERE c.ledger_id = ? AND r.user_id = ?");
    mysqli_stmt_bind_param($ownerQuery, "ii", $claimId, $userId);
    mysqli_stmt_execute($ownerQuery);
    $owned = mysqli_fetch_row(mysqli_stmt_get_result($ownerQuery));
    mysqli_stmt_close($ownerQuery);

    if (!$owned) {
        $error = 'That code is not one of your rewards.';
    } elseif ($action === 'verify') {
        $save = mysqli_prepare($conn,
            "UPDATE claimed_rewards SET status = 'Used', used_date = CURDATE()
             WHERE ledger_id = ?");
        mysqli_stmt_bind_param($save, "i", $claimId);
        mysqli_stmt_execute($save);
        mysqli_stmt_close($save);

        header('Location: /RWDD2507/public/?page=verifyreward&tab=done&done=1');
        exit;
    } elseif ($action === 'close') {
        $save = mysqli_prepare($conn,
            "UPDATE claimed_rewards SET status = 'Closed', used_date = CURDATE()
             WHERE ledger_id = ?");
        mysqli_stmt_bind_param($save, "i", $claimId);
        mysqli_stmt_execute($save);
        mysqli_stmt_close($save);

        header('Location: /RWDD2507/public/?page=verifyreward&tab=done&done=1');
        exit;
    } else {
        $error = 'Pick a code first.';
    }
}

// which tab is open, and which code is shown on the right
$tab = $_GET['tab'] ?? 'open';

if ($tab !== 'done') {
    $tab = 'open';
}

$code = strtoupper(trim($_GET['code'] ?? ''));

// my codes, newest claim first
$claimSql = "SELECT c.ledger_id, c.redeem_code, c.status, c.used_date,
        r.title, r.point_cost, u.full_name, l.date_created
    FROM claimed_rewards c
    JOIN points_ledger l ON l.ledger_id = c.ledger_id
    JOIN rewards r ON r.reward_id = l.reward_id
    JOIN users u ON u.user_id = l.user_id
    WHERE r.user_id = ?";

if ($tab === 'open') {
    $claimSql .= " AND c.status = 'Active'";
} else {
    $claimSql .= " AND c.status <> 'Active'";
}

if ($code !== '') {
    $claimSql .= " AND c.redeem_code = ?";
}

$claimSql .= " ORDER BY l.date_created DESC";

$claims = [];
$claimQuery = mysqli_prepare($conn, $claimSql);

if ($code !== '') {
    mysqli_stmt_bind_param($claimQuery, "is", $userId, $code);
} else {
    mysqli_stmt_bind_param($claimQuery, "i", $userId);
}

mysqli_stmt_execute($claimQuery);
$claimResult = mysqli_stmt_get_result($claimQuery);

while ($row = mysqli_fetch_assoc($claimResult)) {
    $claims[] = $row;
}

mysqli_stmt_close($claimQuery);

// the code on show, from the address or the first in the list
$viewId = (int) ($_GET['view'] ?? 0);
$selected = null;

foreach ($claims as $claim) {
    if ($selected === null && $viewId === 0) {
        $selected = $claim;
    }

    if ((int) $claim['ledger_id'] === $viewId) {
        $selected = $claim;
    }
}

// small numbers for the top row
$openCodes = 0;

foreach ($claims as $claim) {
    if ($claim['status'] === 'Active') {
        $openCodes = $openCodes + 1;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Reward</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/verifyreward.css?v=<?= filemtime(__DIR__ . '/../../../public/assets/css/verifyreward.css') ?>">
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>

    <div class="main-layout">

        <!-- Sidebar -->
        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>

        <!-- Main Body -->
        <main class="verify-page">

            <div class="verify-head">

                <div>
                    <h1>Verify Reward</h1>
                    <p class="verify-sub">Check the code a member shows you, then close the claim.</p>
                </div>

                <a href="/RWDD2507/public/?page=dashboard" class="verify-back">Back to dashboard</a>

            </div>

            <!-- Tabs -->
            <div class="verify-tabs">

                <a href="/RWDD2507/public/?page=verifyreward&tab=open"
                    class="verify-tab <?= $tab === 'open' ? 'is-on' : '' ?>">To verify</a>

                <a href="/RWDD2507/public/?page=verifyreward&tab=done"
                    class="verify-tab <?= $tab === 'done' ? 'is-on' : '' ?>">Closed</a>

            </div>

            <!-- Search -->
            <form method="GET" action="/RWDD2507/public/" class="verify-search">

                <input type="hidden" name="page" value="verifyreward">
                <input type="hidden" name="tab" value="<?= $tab ?>">

                <label for="code">Redeem code</label>

                <input type="text" id="code" name="code" maxlength="8"
                    value="<?= htmlspecialchars($code) ?>" placeholder="For example A1B2C3D4">

                <button type="submit">Find</button>

            </form>

            <?php if ($message !== ''): ?>
                <p class="verify-ok"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>

            <?php if (isset($_GET['done']) && $_GET['done'] === '1'): ?>
                <p class="verify-ok">The claim is closed.</p>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <p class="verify-error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <?php if (count($claims) === 0): ?>

                <p class="verify-empty">
                    <?php if ($code !== ''): ?>
                        No claim matches that code.
                    <?php elseif ($tab === 'open'): ?>
                        No codes are waiting. A code appears here when a member redeems one of your rewards.
                    <?php else: ?>
                        Nothing is closed yet.
                    <?php endif; ?>
                </p>

            <?php else: ?>

                <div class="verify-layout">

                    <!-- Claims -->
                    <div class="claim-list">

                        <?php foreach ($claims as $claim): ?>

                            <?php
                            $isOpen = $claim['status'] === 'Active';
                            $isShown = $selected !== null && (int) $claim['ledger_id'] === (int) $selected['ledger_id'];
                            ?>

                            <a href="/RWDD2507/public/?page=verifyreward&tab=<?= $tab ?>&view=<?= (int) $claim['ledger_id'] ?>"
                                class="claim-card <?= $isShown ? 'is-shown' : '' ?>">

                                <p class="claim-title"><?= htmlspecialchars($claim['title']) ?></p>

                                <p class="claim-member"><?= htmlspecialchars($claim['full_name']) ?></p>

                                <p class="claim-meta">
                                    <?= htmlspecialchars($claim['redeem_code']) ?>
                                    &middot;
                                    <?= date('d M Y', strtotime($claim['date_created'])) ?>
                                </p>

                                <span class="claim-tag <?= $isOpen ? 'is-open' : 'is-done' ?>">
                                    <?= $isOpen ? 'Waiting' : htmlspecialchars($claim['status']) ?>
                                </span>

                            </a>

                        <?php endforeach; ?>

                    </div>

                    <!-- Detail -->
                    <?php if ($selected !== null): ?>

                        <div class="claim-detail">

                            <div class="claim-detail-head">

                                <h2><?= htmlspecialchars($selected['title']) ?></h2>

                                <span class="claim-tag <?= $selected['status'] === 'Active' ? 'is-open' : 'is-done' ?>">
                                    <?= $selected['status'] === 'Active' ? 'Waiting' : htmlspecialchars($selected['status']) ?>
                                </span>

                            </div>

                            <p class="claim-detail-member"><?= htmlspecialchars($selected['full_name']) ?></p>

                            <div class="claim-code-box">

                                <p class="claim-code-label">Redeem code</p>
                                <p class="claim-code"><?= htmlspecialchars($selected['redeem_code']) ?></p>

                            </div>

                            <p class="claim-detail-row">
                                <span>Reward</span>
                                <strong><?= htmlspecialchars($selected['title']) ?></strong>
                            </p>

                            <p class="claim-detail-row">
                                <span>Points paid</span>
                                <strong><?= (int) $selected['point_cost'] ?></strong>
                            </p>

                            <p class="claim-detail-row">
                                <span>Claimed on</span>
                                <strong><?= date('d M Y', strtotime($selected['date_created'])) ?></strong>
                            </p>

                            <?php if ($selected['used_date'] !== null): ?>
                                <p class="claim-detail-row">
                                    <span>Closed on</span>
                                    <strong><?= date('d M Y', strtotime($selected['used_date'])) ?></strong>
                                </p>
                            <?php endif; ?>

                            <?php if ($selected['status'] === 'Active'): ?>

                                <form method="POST" action="/RWDD2507/public/?page=verifyreward"
                                    class="claim-actions">

                                    <input type="hidden" name="claim_id" value="<?= (int) $selected['ledger_id'] ?>">

                                    <button type="submit" name="action" value="close" class="claim-close">Close only</button>

                                    <button type="submit" name="action" value="verify" class="claim-verify">Verify</button>

                                </form>

                                <p class="claim-hint">
                                    Verify means the member used the reward. Close only means the code is
                                    dropped without a use.
                                </p>

                            <?php else: ?>

                                <p class="claim-hint">This claim is already closed.</p>

                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
