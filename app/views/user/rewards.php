<?php
include __DIR__ . '/../../config/conn.php';
include __DIR__ . '/../../actions/expiry.php';

$query = "SELECT * FROM rewards WHERE status = 'Active' AND quantity > 0 AND (expiry_date >= CURDATE() OR expiry_date IS NULL)";

$rewardResult = mysqli_query($conn, $query);
$rewardCount = mysqli_num_rows($rewardResult);

$isMember = isset($_SESSION['user_id']) && ($_SESSION['user_role'] === "member");
$totalPoints = 0;

if ($isMember) {
    $userId = (int) $_SESSION['user_id'];
    $pointsQuery = "SELECT SUM(points) AS total_points FROM points_ledger WHERE user_id = '{$userId}'";
    $pointsResult = mysqli_query($conn, $pointsQuery);
    $pointsRow = mysqli_fetch_assoc($pointsResult);
    $totalPoints = (int)($pointsRow['total_points'] ?? 0);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rewards</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/rewards.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/rewards.js" defer></script>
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
        <main>

            <!-- Hero -->
            <section class="rewards-hero">
                <div>
                    <h2>Rewards</h2>
                    <p>Turn your green points into real rewards. Pick one you like and redeem it.</p>
                </div>

                <div class="hero-balance">
                    <?php if ($isMember): ?>
                        <span>Your green points</span>
                        <strong><?= $totalPoints ?></strong>
                        <small>Available to spend</small>
                    <?php else: ?>
                        <span>Want to redeem?</span>
                        <small>Log in as a member to use your green points.</small>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Reward Header -->
            <div class="reward-header">

                <h3>
                    Available rewards
                    <small><?= $rewardCount ?> <?= $rewardCount === 1 ? 'reward' : 'rewards' ?></small>
                </h3>

                <div class="view-toggle">
                    <button type="button" data-view="list" title="List View">
                        <i class="fa-solid fa-list"></i>
                    </button>

                    <button type="button" data-view="grid" class="active" title="Grid View">
                        <i class="fa-solid fa-grip"></i>
                    </button>
                </div>

            </div>

            <!-- Rewards -->
            <div class="rewards"
                data-is-member="<?= $isMember ? '1' : '0' ?>"
                data-user-points="<?= $totalPoints ?>">

                <?php if ($rewardCount > 0): ?>

                    <?php
                    while ($reward = mysqli_fetch_assoc($rewardResult)):
                        $cost     = (int) $reward['point_cost'];
                        $qty      = (int) $reward['quantity'];
                        $discount = (int) $reward['discount'];
                        $rebate   = (int) $reward['rebate'];
                        $expiry   = !empty($reward['expiry_date'])
                            ? date('d M Y', strtotime($reward['expiry_date']))
                            : 'No expiry';
                        $canAfford = $totalPoints >= $cost;
                        $progress  = $cost > 0 ? min(100, round($totalPoints / $cost * 100)) : 100;
                    ?>

                        <article class="reward-card">

                            <div class="reward-thumb">
                                <img src="<?= htmlspecialchars($reward['image_path']) ?>"
                                    alt="<?= htmlspecialchars($reward['title']) ?>">
                                <span class="pts-pill"><?= $cost ?> pts</span>
                            </div>

                            <div class="reward-body">

                                <h3><?= htmlspecialchars($reward['title']) ?></h3>

                                <?php if ($discount > 0 || $rebate > 0): ?>
                                    <ul class="reward-tags">
                                        <?php if ($discount > 0): ?>
                                            <li><?= $discount ?>% off</li>
                                        <?php endif; ?>
                                        <?php if ($rebate > 0): ?>
                                            <li>RM <?= $rebate ?> rebate</li>
                                        <?php endif; ?>
                                    </ul>
                                <?php endif; ?>

                                <p class="reward-meta">
                                    <span><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($expiry) ?></span>
                                    <?php if ($qty <= 5): ?>
                                        <span class="low-stock"><i class="fa-solid fa-fire"></i> Only <?= $qty ?> left</span>
                                    <?php else: ?>
                                        <span><i class="fa-solid fa-box-open"></i> <?= $qty ?> available</span>
                                    <?php endif; ?>
                                </p>

                                <?php if ($isMember): ?>
                                    <div class="afford <?= $canAfford ? 'ready' : '' ?>">
                                        <div class="afford-bar"><span style="width: <?= $progress ?>%"></span></div>
                                        <p>
                                            <?= $canAfford
                                                ? 'You have enough points'
                                                : ($cost - $totalPoints) . ' more pts to go' ?>
                                        </p>
                                    </div>
                                <?php endif; ?>

                                <a
                                    href="#"
                                    class="reward-details"
                                    data-id="<?= (int) $reward['reward_id'] ?>"
                                    data-title="<?= htmlspecialchars($reward['title'], ENT_QUOTES) ?>"
                                    data-discount="<?= $discount ?>"
                                    data-rebate="<?= $rebate ?>"
                                    data-terms="<?= htmlspecialchars($reward['terms'] ?? '', ENT_QUOTES) ?>"
                                    data-image="<?= htmlspecialchars($reward['image_path'], ENT_QUOTES) ?>"
                                    data-expiry_date="<?= htmlspecialchars($expiry, ENT_QUOTES) ?>"
                                    data-points="<?= $cost ?>"
                                    data-quantity="<?= $qty ?>">View details</a>

                            </div>

                        </article>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="rewards-empty">
                        <i class="fa-solid fa-gift"></i>
                        <p>No rewards yet. Come back later!</p>
                    </div>

                <?php endif; ?>

            </div>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

    <!-- Rewards Popup -->
    <div class="modal-overlay" id="modal">
        <div class="modal">
            <button type="button" id="closeBtn" aria-label="Close">&times;</button>

            <div class="modal-media">
                <img id="modalImage" src="" alt="">
                <span class="pts-pill"><span id="modalPoints"></span> pts</span>
            </div>

            <div class="modal-content">
                <h3 id="modalTitle"></h3>

                <dl class="modal-facts">
                    <div id="rowDiscount">
                        <dt>Discount</dt>
                        <dd><span id="modalDiscount"></span>%</dd>
                    </div>
                    <div id="rowRebate">
                        <dt>Rebate</dt>
                        <dd>RM <span id="modalRebate"></span></dd>
                    </div>
                    <div>
                        <dt>Expires</dt>
                        <dd id="modalExpiry"></dd>
                    </div>
                    <div>
                        <dt>Available</dt>
                        <dd id="modalQty"></dd>
                    </div>
                </dl>

                <h4 id="termsLabel">Terms</h4>
                <p id="modalTerms"></p>

                <?php if ($isMember): ?>
                    <form method="POST" action="/RWDD2507/public/?page=redeem">
                        <input type="hidden" name="reward_id" id="modalRewardId">
                        <button type="submit" id="redeemBtn">Redeem</button>
                    </form>
                <?php else: ?>
                    <p class="modal-note">Log in as a member to redeem this reward.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        const userPoints = <?= $totalPoints ?>;
    </script>

    <!-- Redemption Popup -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="modal-overlay open" id="messageModal">
            <div class="modal message-box <?= $_SESSION['message_type'] ?? 'success' ?>">
                <h3><?= ($_SESSION['message_type'] ?? 'success') === 'success' ? 'Success' : 'Oops' ?></h3>
                <p><?= htmlspecialchars($_SESSION['message']) ?></p>
                <button type="button" class="message-ok"
                    onclick="document.getElementById('messageModal').classList.remove('open')">
                    OK
                </button>
            </div>
        </div>
        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
    <?php endif; ?>

</body>

</html>