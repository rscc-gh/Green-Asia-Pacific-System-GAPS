<?php
include __DIR__ . '/../../config/conn.php';

// numbers for the landing page
$memberCount = 0;
$memberResult = mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE user_role = 'member' AND status = 'Active'");
if ($memberResult) {
    $memberRow = mysqli_fetch_row($memberResult);
    $memberCount = (int) $memberRow[0];
}

$partnerCount = 0;
$partnerResult = mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE user_role = 'business' AND status = 'Active'");
if ($partnerResult) {
    $partnerRow = mysqli_fetch_row($partnerResult);
    $partnerCount = (int) $partnerRow[0];
}

$activityCount = 0;
$pointsOnOffer = 0;
$activityResult = mysqli_query($conn, "SELECT COUNT(*), COALESCE(SUM(points), 0) FROM activities WHERE status = 'Active'");
if ($activityResult) {
    $activityRow = mysqli_fetch_row($activityResult);
    $activityCount = (int) $activityRow[0];
    $pointsOnOffer = (int) $activityRow[1];
}

$rewardCount = 0;
$rewardResult = mysqli_query($conn, "SELECT COUNT(*) FROM rewards WHERE status = 'Active' AND quantity > 0");
if ($rewardResult) {
    $rewardRow = mysqli_fetch_row($rewardResult);
    $rewardCount = (int) $rewardRow[0];
}

// a few of each to show as samples
$showActivities = mysqli_query($conn, "SELECT a.title, a.points, u.full_name FROM activities a JOIN users u ON u.user_id = a.user_id WHERE a.status = 'Active' ORDER BY a.points DESC LIMIT 3");

$showRewards = mysqli_query($conn, "SELECT r.title, r.point_cost, u.full_name FROM rewards r JOIN users u ON u.user_id = r.user_id WHERE r.status = 'Active' AND r.quantity > 0 ORDER BY r.point_cost ASC LIMIT 3");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/visitor-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/home.css">
</head>

<body>

    <!-- Header -->
    <?php include __DIR__ . '/../../layouts/visitor-header.php'; ?>

    <!-- Main Body -->
    <main class="home-page">

        <section class="home-hero">
            <div class="home-hero-container">

                <div class="home-hero-text">
                    <h1>Green habits, real rewards</h1>
                    <p class="home-hero-line">
                        Join a green activity posted by a local business partner, hand in your proof,
                        and collect green points you can swap for their rewards.
                    </p>

                    <div class="home-hero-actions">
                        <a href="/RWDD2507/public/?page=signup" class="home-cta">Sign Up</a>
                        <a href="/RWDD2507/public/?page=login" class="home-cta home-cta-secondary">Log In</a>
                    </div>

                    <p class="home-hero-note">Free to join. One account covers members and business partners.</p>
                </div>

                <div class="home-hero-panel">
                    <p class="home-panel-label">Right now on GAPS</p>

                    <div class="home-panel-row">
                        <span class="home-panel-value"><?= $activityCount ?></span>
                        <span class="home-panel-text">activities open to join</span>
                    </div>

                    <div class="home-panel-row">
                        <span class="home-panel-value"><?= number_format($pointsOnOffer) ?></span>
                        <span class="home-panel-text">green points up for grabs</span>
                    </div>

                    <div class="home-panel-row">
                        <span class="home-panel-value"><?= $rewardCount ?></span>
                        <span class="home-panel-text">rewards waiting to be claimed</span>
                    </div>

                    <div class="home-panel-row">
                        <span class="home-panel-value"><?= $memberCount ?></span>
                        <span class="home-panel-text">green members on board</span>
                    </div>

                    <div class="home-panel-row">
                        <span class="home-panel-value"><?= $partnerCount ?></span>
                        <span class="home-panel-text">business partners sharing activities</span>
                    </div>

                </div>

            </div>
        </section>

        <section class="home-section">
            <h2>Activities you can start with</h2>
            <p class="home-lead">
                Business partners post these. Every one is checked by a moderator once you send in your proof.
            </p>

            <div class="home-cards">

                <?php if ($showActivities && mysqli_num_rows($showActivities) > 0) { ?>
                    <?php while ($activity = mysqli_fetch_assoc($showActivities)) { ?>
                        <div class="home-card">
                            <p class="home-card-tag"><?= htmlspecialchars($activity['full_name']) ?></p>
                            <h3><?= htmlspecialchars($activity['title']) ?></h3>
                            <p class="home-card-points"><?= (int) $activity['points'] ?> green points</p>
                        </div>
                    <?php } ?>
                <?php } else { ?>
                    <div class="home-card">
                        <h3>No activities yet</h3>
                        <p class="home-card-points">Partners are still adding them. Sign up and check back soon.</p>
                    </div>
                <?php } ?>

            </div>

            <a href="/RWDD2507/public/?page=signup" class="home-text-link">Sign up to see the full list</a>
        </section>

        <section class="home-section home-section-alt">
            <h2>Rewards on the shelf</h2>
            <p class="home-lead">
                Points come straight from the partners, so what you claim is something they actually offer.
            </p>

            <div class="home-cards">

                <?php if ($showRewards && mysqli_num_rows($showRewards) > 0) { ?>
                    <?php while ($reward = mysqli_fetch_assoc($showRewards)) { ?>
                        <div class="home-card">
                            <p class="home-card-tag"><?= htmlspecialchars($reward['full_name']) ?></p>
                            <h3><?= htmlspecialchars($reward['title']) ?></h3>
                            <p class="home-card-points"><?= (int) $reward['point_cost'] ?> points to redeem</p>
                        </div>
                    <?php } ?>
                <?php } else { ?>
                    <div class="home-card">
                        <h3>No rewards yet</h3>
                        <p class="home-card-points">Partners are still adding them. Sign up and check back soon.</p>
                    </div>
                <?php } ?>

            </div>
        </section>

        <section class="home-section">
            <h2>Who does what</h2>
            <p class="home-lead">Four roles keep the points honest and the rewards coming.</p>

            <div class="home-roles">

                <div class="home-role">
                    <h3>Member</h3>
                    <p>Joins activities, submits proof and spends the points on rewards.</p>
                </div>

                <div class="home-role">
                    <h3>Business partner</h3>
                    <p>Posts activities and rewards, then checks the codes members bring in.</p>
                </div>

                <div class="home-role">
                    <h3>Moderator</h3>
                    <p>Reviews the proof, approves the points and keeps the community feed clean.</p>
                </div>

                <div class="home-role">
                    <h3>Admin</h3>
                    <p>Manages the accounts and the overall numbers behind the system.</p>
                </div>

            </div>
        </section>

        <section class="home-closing">
            <h2>Your next green step is one activity away</h2>
            <p>Make an account, pick something nearby and let the points add up.</p>

            <div class="home-closing-actions">
                <a href="/RWDD2507/public/?page=signup" class="home-cta">Create an account</a>
                <a href="/RWDD2507/public/?page=login" class="home-cta home-cta-clear">Log In</a>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <?php include __DIR__ . '/../../layouts/footer.php'; ?>

</body>

</html>
