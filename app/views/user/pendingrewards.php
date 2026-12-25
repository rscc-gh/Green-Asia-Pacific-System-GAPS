<?php
include __DIR__ . '/../../config/conn.php';

// moderator eonly page everyone tak boleh see
if (!isset($_SESSION['user_id'])) {
    header('Location: /RWDD2507/public/?page=login');
    exit;
}

$role = $_SESSION['user_role'] ?? '';

if ($role !== 'moderator') {
    header('Location: /RWDD2507/public/?page=dashboard');
    exit;
}

// rewards from business partners sit here till a mod checks them
$rewardQuery = "SELECT r.reward_id, r.title, r.discount, r.rebate, r.terms, r.expiry_date,
        r.image_path, r.point_cost, r.quantity, r.status, u.full_name, u.user_role
    FROM rewards r
    JOIN users u ON u.user_id = r.user_id
    WHERE r.status = 'Pending'
    ORDER BY r.reward_id ASC";

$rewardResult = mysqli_query($conn, $rewardQuery);
$pendingRows = mysqli_fetch_all($rewardResult, MYSQLI_ASSOC);

// clicking a card adds its id to the url, so the page doesnt need any js
$selectedId = (int) ($_GET['id'] ?? 0);
$selected = null;

foreach ($pendingRows as $rowCheck) {
    if ((int) $rowCheck['reward_id'] === $selectedId) {
        $selected = $rowCheck;
    }
}

// nothing picked yet so just open the first one for them
if ($selected === null && count($pendingRows) > 0) {
    $selected = $pendingRows[0];
}

$roleWords = [
    'admin' => 'Admin',
    'moderator' => 'Moderator',
    'business' => 'Business partner',
    'member' => 'Member'
];

// numbers for the green strip
$waitingCount = count($pendingRows);
$partnerNames = [];
$vouchersLeft = 0;

foreach ($pendingRows as $countRow) {
    $partnerNames[$countRow['full_name']] = true;
    $vouchersLeft += (int) $countRow['quantity'];
}

$partnerCount = count($partnerNames);

// looks for the voucher pic in public first, then in the vouchers folder
$rewardImageUrl = function ($imagePath) {
    $pathIn = ltrim(str_replace('\\', '/', trim((string) $imagePath)), '/');

    if ($pathIn === '') {
        return '';
    }

    if (file_exists(__DIR__ . '/../../../public/' . $pathIn)) {
        return '/RWDD2507/public/' . $pathIn;
    }

    $fileName = basename($pathIn);

    if (file_exists(__DIR__ . '/../../../public/uploads/vouchers/' . $fileName)) {
        return '/RWDD2507/public/uploads/vouchers/' . $fileName;
    }

    return '';
};

$rewardImage = '';
$expiryLine = 'No expiry date';
$offerLine = 'Voucher';

if ($selected !== null) {
    $rewardImage = $rewardImageUrl($selected['image_path']);

    if (!empty($selected['expiry_date'])) {
        $expiryLine = 'Expires ' . date('d M Y', strtotime($selected['expiry_date']));
    }

    if ((int) $selected['discount'] > 0) {
        $offerLine = $selected['discount'] . '% discount';
    } elseif ((int) $selected['rebate'] > 0) {
        $offerLine = 'RM' . $selected['rebate'] . ' rebate';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Rewards</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/pendingreview.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/user-header.php';
    ?>

    <!-- Main Layout + Sidebar -->
    <div class="main-layout">

        <!-- Sidebar -->
        <?php
        include __DIR__ . '/../../layouts/sidebar.php';
        ?>

        <!-- Main Body -->
        <main class="page-main">

            <!-- Heading -->
            <div class="review-head">
                <div>
                    <h2>Pending Rewards</h2>
                    <p class="page-sub">Home &rsaquo; Pending Rewards</p>
                </div>
            </div>

            <!-- Message after approve or reject -->
            <?php if (isset($_SESSION['review_msg'])): ?>
                <div class="review-flash <?= ($_SESSION['review_msg_kind'] ?? 'ok') === 'bad' ? 'is-bad' : 'is-ok' ?>">
                    <i class="fa-solid <?= ($_SESSION['review_msg_kind'] ?? 'ok') === 'bad' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i>
                    <?= htmlspecialchars($_SESSION['review_msg']) ?>
                </div>
                <?php unset($_SESSION['review_msg'], $_SESSION['review_msg_kind']); ?>
            <?php endif; ?>

            <!-- Green intro strip -->
            <section class="review-strip">
                <div class="strip-text">
                    <span class="strip-tag">Moderator queue</span>
                    <h3>Rewards waiting for a look</h3>
                    <p>Business partners send rewards in, and they only show on the Rewards page after you approve them.</p>
                </div>

                <div class="strip-stats">
                    <div class="strip-stat">
                        <strong><?= $waitingCount ?></strong>
                        <span>Waiting</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $partnerCount ?></strong>
                        <span>Partners</span>
                    </div>
                    <div class="strip-stat">
                        <strong><?= $vouchersLeft ?></strong>
                        <span>Vouchers</span>
                    </div>
                </div>
            </section>

            <?php if ($waitingCount > 0): ?>

                <div class="review-layout">

                    <!-- List on the left -->
                    <div class="review-list">

                        <?php foreach ($pendingRows as $row): ?>

                            <?php
                            $isOpen = $selected !== null && (int) $row['reward_id'] === (int) $selected['reward_id'];
                            $cardImage = $rewardImageUrl($row['image_path']);
                            ?>

                            <a href="/RWDD2507/public/?page=pendingrewards&amp;id=<?= (int) $row['reward_id'] ?>"
                                class="review-item <?= $isOpen ? 'is-active' : '' ?>">

                                <?php if ($cardImage !== ''): ?>
                                    <img class="review-item-thumb" src="<?= htmlspecialchars($cardImage) ?>" alt="">
                                <?php else: ?>
                                    <span class="review-item-icon">
                                        <i class="fa-solid fa-ticket"></i>
                                    </span>
                                <?php endif; ?>

                                <div class="review-item-body">
                                    <h3><?= htmlspecialchars($row['title']) ?></h3>
                                    <span class="review-item-organiser"><?= htmlspecialchars($row['full_name']) ?></span>
                                </div>

                                <span class="review-item-side">
                                    <span class="review-item-points"><?= (int) $row['point_cost'] ?> pts</span>
                                    <span class="review-item-date"><?= (int) $row['quantity'] ?> left</span>
                                </span>

                            </a>

                        <?php endforeach; ?>

                    </div>

                    <!-- Details on the right -->
                    <section class="review-panel">

                        <?php if ($rewardImage !== ''): ?>
                            <div class="review-panel-media has-photo">
                                <img src="<?= htmlspecialchars($rewardImage) ?>"
                                    alt="Picture for <?= htmlspecialchars($selected['title']) ?>">
                            </div>
                        <?php else: ?>
                            <div class="review-panel-media">
                                <i class="fa-solid fa-ticket"></i>
                                <span>No picture for this reward</span>
                            </div>
                        <?php endif; ?>

                        <div class="review-panel-top">
                            <h3><?= htmlspecialchars($selected['title']) ?></h3>
                            <span class="state is-pending">Pending</span>
                        </div>

                        <p class="review-panel-organiser">
                            By <?= htmlspecialchars($selected['full_name']) ?>
                            <span>(<?= $roleWords[$selected['user_role']] ?? 'Business partner' ?>)</span>
                        </p>

                        <ul class="review-facts">
                            <li><i class="fa-solid fa-star"></i><?= (int) $selected['point_cost'] ?> points</li>
                            <li><i class="fa-solid fa-gift"></i><?= (int) $selected['quantity'] ?> available</li>
                            <li><i class="fa-solid fa-tag"></i><?= htmlspecialchars($offerLine) ?></li>
                            <li><i class="fa-regular fa-calendar"></i><?= htmlspecialchars($expiryLine) ?></li>
                        </ul>

                        <div class="review-terms">
                            <span class="review-terms-label">Terms</span>
                            <p>
                                <?= trim((string) $selected['terms']) !== ''
                                    ? htmlspecialchars($selected['terms'])
                                    : 'No terms written for this reward.' ?>
                            </p>
                        </div>

                        <div class="review-actions">

                            <form method="POST" action="/RWDD2507/public/?page=pendingreward"
                                onsubmit="return confirm('Reject this reward? It will stay hidden from the Rewards page.');">
                                <input type="hidden" name="task" value="reject">
                                <input type="hidden" name="reward_id" value="<?= (int) $selected['reward_id'] ?>">
                                <button type="submit" class="btn btn-reject">Reject</button>
                            </form>

                            <form method="POST" action="/RWDD2507/public/?page=pendingreward">
                                <input type="hidden" name="task" value="approve">
                                <input type="hidden" name="reward_id" value="<?= (int) $selected['reward_id'] ?>">
                                <button type="submit" class="btn btn-primary">Approve</button>
                            </form>

                        </div>

                    </section>

                </div>

            <?php else: ?>

                <p class="review-empty">
                    <i class="fa-regular fa-circle-check"></i>
                    Nothing is waiting right now. New business rewards will show up here.
                </p>

            <?php endif; ?>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
