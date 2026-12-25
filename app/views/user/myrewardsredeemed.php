<?php
include __DIR__ . '/../../config/conn.php';
include __DIR__ . '/../../actions/expiry.php';

$userId = $_SESSION['user_id'];

// Fetch all claimed rewards belonging to the current member
$query = "
    SELECT
        r.reward_id,
        r.title,
        r.discount,
        r.rebate,
        r.terms,
        r.expiry_date,
        r.image_path,
        r.point_cost,

        pl.ledger_id,
        pl.points,
        pl.date_created,

        cr.redeem_code,
        cr.status AS claim_status,
        cr.used_date

    FROM points_ledger pl

    INNER JOIN claimed_rewards cr
        ON pl.ledger_id = cr.ledger_id

    INNER JOIN rewards r
        ON pl.reward_id = r.reward_id

    WHERE pl.user_id = ?
      AND pl.reward_id IS NOT NULL

      AND (
          r.expiry_date IS NULL
          OR r.expiry_date >= CURDATE()
      )

      AND (
          (
              cr.status = 'Active'
              AND r.status = 'Active'
          )
          OR cr.status = 'Used'
      )

    ORDER BY pl.date_created DESC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$availableRewards = [];
$usedRewards = [];

while ($row = mysqli_fetch_assoc($result)) {

    if ($row['claim_status'] === 'Active') {
        $availableRewards[] = $row;
    } elseif ($row['claim_status'] === 'Used') {
        $usedRewards[] = $row;
    }
}

mysqli_stmt_close($stmt);
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Redeemed Rewards</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/myrewardsredeemed.css">

    <!-- Added: Font Awesome for the copy icon (remove if your header already loads it) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <script src="/RWDD2507/public/assets/js/myrewardsredeemed.js" defer></script>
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

            <!-- Page Heading (green banner) -->
            <div class="my-rewards-header">

                <div>
                    <h2>My Rewards</h2>
                    <p>Show your code at checkout to use a reward.</p>
                </div>

                <!-- Count box, shows how many rewards are ready to use -->
                <div class="header-count">
                    <span>Ready to use</span>
                    <strong><?= count($availableRewards) ?></strong>
                    <small><?= count($usedRewards) ?> already used</small>
                </div>

            </div>

            <!-- Tabs -->
            <div class="reward-tabs">

                <button type="button"
                    class="tab-btn active"
                    data-tab="available">
                    Available
                    <span class="tab-count"><?= count($availableRewards) ?></span>
                </button>

                <button type="button"
                    class="tab-btn"
                    data-tab="used">
                    Used
                    <span class="tab-count"><?= count($usedRewards) ?></span>
                </button>

            </div>


            <!-- AVAILABLE REWARDS -->
            <div class="my-rewards-container active" id="available">

                <?php if (count($availableRewards) > 0): ?>

                    <div class="my-rewards-grid">

                        <?php foreach ($availableRewards as $reward): ?>

                            <?php
                            // Show the expiry date in a friendly format
                            $expiry = $reward['expiry_date']
                                ? date('d M Y', strtotime($reward['expiry_date']))
                                : 'No expiry';
                            ?>

                            <div class="my-reward-card">

                                <!-- Image + points pill -->
                                <div class="reward-thumb">
                                    <img
                                        src="<?= htmlspecialchars($reward['image_path']) ?>"
                                        alt="<?= htmlspecialchars($reward['title']) ?>">
                                    <span class="pts-pill"><?= (int)$reward['point_cost'] ?> pts</span>
                                </div>

                                <div class="reward-body">

                                    <h3>
                                        <?= htmlspecialchars($reward['title']) ?>
                                    </h3>

                                    <span class="status-chip">Available</span>

                                    <p class="reward-expiry">Expires: <?= $expiry ?></p>

                                    <a href="#"
                                        class="my-reward-details"

                                        data-title="<?= htmlspecialchars($reward['title'], ENT_QUOTES) ?>"
                                        data-discount="<?= (int)$reward['discount'] ?>"
                                        data-rebate="<?= htmlspecialchars($reward['rebate'], ENT_QUOTES) ?>"
                                        data-points="<?= (int)$reward['point_cost'] ?>"
                                        data-expiry="<?= $expiry ?>"
                                        data-terms="<?= htmlspecialchars($reward['terms'] ?? '', ENT_QUOTES) ?>"
                                        data-image="<?= htmlspecialchars($reward['image_path'], ENT_QUOTES) ?>"
                                        data-code="<?= htmlspecialchars($reward['redeem_code'], ENT_QUOTES) ?>"
                                        data-status="Available">

                                        View details

                                    </a>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="empty-rewards">
                        You have no available rewards yet.
                    </p>

                <?php endif; ?>

            </div>


            <!-- USED REWARDS -->
            <div class="my-rewards-container" id="used">

                <?php if (count($usedRewards) > 0): ?>

                    <div class="my-rewards-grid">

                        <?php foreach ($usedRewards as $reward): ?>

                            <?php
                            // Show the expiry date in a friendly format
                            $expiry = $reward['expiry_date']
                                ? date('d M Y', strtotime($reward['expiry_date']))
                                : 'No expiry';
                            ?>

                            <div class="my-reward-card used-card">

                                <!-- Image + points pill -->
                                <div class="reward-thumb">
                                    <img
                                        src="<?= htmlspecialchars($reward['image_path']) ?>"
                                        alt="<?= htmlspecialchars($reward['title']) ?>">
                                    <span class="pts-pill"><?= (int)$reward['point_cost'] ?> pts</span>
                                </div>

                                <div class="reward-body">

                                    <h3>
                                        <?= htmlspecialchars($reward['title']) ?>
                                    </h3>

                                    <span class="status-chip">Used</span>

                                    <p class="reward-expiry">Expires: <?= $expiry ?></p>

                                    <a href="#"
                                        class="my-reward-details"

                                        data-title="<?= htmlspecialchars($reward['title'], ENT_QUOTES) ?>"
                                        data-discount="<?= (int)$reward['discount'] ?>"
                                        data-rebate="<?= htmlspecialchars($reward['rebate'], ENT_QUOTES) ?>"
                                        data-points="<?= (int)$reward['point_cost'] ?>"
                                        data-expiry="<?= $expiry ?>"
                                        data-terms="<?= htmlspecialchars($reward['terms'] ?? '', ENT_QUOTES) ?>"
                                        data-image="<?= htmlspecialchars($reward['image_path'], ENT_QUOTES) ?>"
                                        data-code=""
                                        data-status="Used">

                                        View details

                                    </a>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="empty-rewards">
                        You have no used rewards yet.
                    </p>

                <?php endif; ?>

            </div>

        </main>


    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>


    <!-- My Reward Details Popup (same as before) -->
    <div class="modal-overlay" id="myRewardModal">

        <div class="modal">

            <button type="button" id="closeMyRewardBtn">
                &times;
            </button>

            <img id="myModalImage" src="" alt="">

            <h3 id="myModalTitle"></h3>

            <p>
                Discount:
                <span id="myModalDiscount"></span>%
            </p>

            <p>
                Rebate: RM
                <span id="myModalRebate"></span>
            </p>

            <p>
                Points needed:
                <span id="myModalPoints"></span>
            </p>

            <p>
                Expires:
                <span id="myModalExpiry"></span>
            </p>

            <p id="myModalTerms"></p>


            <!-- Redemption Code -->
            <div id="redemptionCodeSection">

                <h4>Redemption Code</h4>

                <div class="redemption-code">

                    <span id="myModalCode"></span>

                    <button type="button" id="copyCodeBtn"
                        title="Copy redemption code">

                        <i class="fa-regular fa-copy"></i>

                    </button>

                </div>

            </div>

        </div>

    </div>


</body>

</html>