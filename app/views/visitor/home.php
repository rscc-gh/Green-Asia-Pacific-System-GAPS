<?php
<<<<<<< HEAD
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
=======
/*
|--------------------------------------------------------------------------
| the public home page
|--------------------------------------------------------------------------
| the first page a visitor sees. it reads a few counts and a short preview
| of what is on offer from gaps_db. no login is needed, because every query
| below only reads.
*/

// connect to the database and set the timezone.
include __DIR__ . '/../../config/conn.php';

/*
|--------------------------------------------------------------------------
| 1. the numbers next to the hero text
|--------------------------------------------------------------------------
| three small counts. each one has a WHERE, so closed activities,
| out-of-stock rewards and expired ones are not shown to visitors.
*/
$stats = [
    // activities open to join right now.
    'activities' => (int) mysqli_fetch_row(mysqli_query($conn,
        "SELECT COUNT(*) FROM activities WHERE status = 'Active'"))[0],

    // rewards still in stock and not past their expiry date.
    'rewards'    => (int) mysqli_fetch_row(mysqli_query($conn,
        "SELECT COUNT(*) FROM rewards
         WHERE status = 'Active'
           AND quantity > 0
           AND (expiry_date IS NULL OR expiry_date >= CURDATE())"))[0],

    // badges a member can work towards.
    'badges'     => (int) mysqli_fetch_row(mysqli_query($conn,
        "SELECT COUNT(*) FROM badges"))[0],
];

/*
|--------------------------------------------------------------------------
| 2. the next few activities
|--------------------------------------------------------------------------
| only open ones that have not finished, soonest first, so the cards never
| show an old event.
*/
$activities = mysqli_query($conn,
    "SELECT title, content, points, start_date, end_date
     FROM activities
     WHERE status = 'Active' AND end_date >= NOW()
     ORDER BY start_date ASC
     LIMIT 3");

/*
|--------------------------------------------------------------------------
| 3. rewards on offer
|--------------------------------------------------------------------------
| in stock, still Active, and not expired (an empty expiry_date means it
| never expires). cheapest first, so a new member sees something reachable.
*/
$rewards = mysqli_query($conn,
    "SELECT title, discount, rebate, point_cost, quantity, expiry_date
     FROM rewards
     WHERE status = 'Active'
       AND quantity > 0
       AND (expiry_date IS NULL OR expiry_date >= CURDATE())
     ORDER BY point_cost ASC
     LIMIT 3");
>>>>>>> origin/rwdd2507tj11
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

<<<<<<< HEAD
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/home.css">
=======
    <?php // the icon font, the same version the logged-in pages use ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
>>>>>>> origin/rwdd2507tj11
</head>

<body>

    <!-- Header -->
    <?php include __DIR__ . '/../../layouts/visitor-header.php'; ?>

    <!-- Main Body -->
    <main class="home-page">

<<<<<<< HEAD
        <section class="home-hero">
            <div class="home-hero-container">
=======
        <!-- the top of the page: one line that says what the site does -->
        <section class="hero">
            <div class="home-container hero-inner">
>>>>>>> origin/rwdd2507tj11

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

<<<<<<< HEAD
                <div class="home-hero-panel">
                    <p class="home-panel-label">Right now on GAPS</p>
=======
                <?php
                /*
                 * the counts from above, in a card so the text has a visual
                 * anchor next to it.
                 */
                ?>
                <aside class="hero-panel">
>>>>>>> origin/rwdd2507tj11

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

<<<<<<< HEAD
        <section class="home-section">
            <h2>Who does what</h2>
            <p class="home-lead">Four roles keep the points honest and the rewards coming.</p>
=======
        <!-- how it works: three steps, no database needed -->
        <section class="steps">
            <div class="home-container">
>>>>>>> origin/rwdd2507tj11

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

<<<<<<< HEAD
        <section class="home-closing">
            <h2>Your next green step is one activity away</h2>
            <p>Make an account, pick something nearby and let the points add up.</p>

            <div class="home-closing-actions">
                <a href="/RWDD2507/public/?page=signup" class="home-cta">Create an account</a>
                <a href="/RWDD2507/public/?page=login" class="home-cta home-cta-clear">Log In</a>
=======
        <!-- upcoming activities, read from the database -->
        <section class="showcase">
            <div class="home-container">

                <div class="section-head">
                    <div>
                        <p class="eyebrow">Activities</p>
                        <h2 class="section-title">Upcoming activities</h2>
                        <p class="section-sub">The next three things happening on GAPS.</p>
                    </div>

                    <a href="/RWDD2507/public/?page=login" class="see-all">Log in to join &rsaquo;</a>
                </div>

                <?php if (mysqli_num_rows($activities) === 0): ?>

                    <!-- nothing open right now, so say that -->
                    <p class="empty-note">No activities are open at the moment. Check back soon.</p>

                <?php else: ?>

                    <div class="card-grid">
                        <?php while ($activity = mysqli_fetch_assoc($activities)): ?>
                            <article class="info-card">

                                <span class="card-badge">
                                    <?= (int) $activity['points'] ?> pts
                                </span>

                                <h3><?= htmlspecialchars($activity['title']) ?></h3>

                                <?php
                                // long text is cut short here so every card keeps
                                // about the same height.
                                ?>
                                <p class="card-text"><?= htmlspecialchars($activity['content']) ?></p>

                                <p class="card-meta">
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= date('d M Y', strtotime($activity['start_date'])) ?>
                                    &ndash;
                                    <?= date('d M Y', strtotime($activity['end_date'])) ?>
                                </p>

                            </article>
                        <?php endwhile; ?>
                    </div>

                <?php endif; ?>

                <?php mysqli_free_result($activities); ?>

            </div>
        </section>

        <!-- rewards on offer, read from the database -->
        <section class="showcase showcase-alt">
            <div class="home-container">

                <div class="section-head">
                    <div>
                        <p class="eyebrow">Rewards</p>
                        <h2 class="section-title">Rewards you can earn</h2>
                        <p class="section-sub">What your points are worth.</p>
                    </div>

                    <a href="/RWDD2507/public/?page=login" class="see-all">Log in to redeem &rsaquo;</a>
                </div>

                <?php if (mysqli_num_rows($rewards) === 0): ?>

                    <p class="empty-note">No rewards are available right now.</p>

                <?php else: ?>

                    <div class="card-grid">
                        <?php while ($reward = mysqli_fetch_assoc($rewards)): ?>
                            <article class="info-card">

                                <span class="card-badge">
                                    <?= (int) $reward['point_cost'] ?> pts
                                </span>

                                <h3><?= htmlspecialchars($reward['title']) ?></h3>

                                <p class="card-text">
                                    <?php // show the offer that exists. some rewards have neither. ?>
                                    <?php if ((int) $reward['discount'] > 0): ?>
                                        <?= (int) $reward['discount'] ?>% discount
                                    <?php elseif ((int) $reward['rebate'] > 0): ?>
                                        RM<?= (int) $reward['rebate'] ?> rebate
                                    <?php else: ?>
                                        Member reward
                                    <?php endif; ?>
                                </p>

                                <p class="card-meta">
                                    <i class="fa-solid fa-box"></i>
                                    <?= (int) $reward['quantity'] ?> left
                                    <?php if (!empty($reward['expiry_date'])): ?>
                                        &middot; until <?= date('d M Y', strtotime($reward['expiry_date'])) ?>
                                    <?php endif; ?>
                                </p>

                            </article>
                        <?php endwhile; ?>
                    </div>

                <?php endif; ?>

                <?php mysqli_free_result($rewards); ?>

            </div>
        </section>

        <!-- the last call to action before the footer -->
        <section class="cta">
            <div class="home-container cta-inner">
                <h2>Ready to start counting your impact?</h2>
                <p>Free to join. Every activity you complete puts points in your account.</p>
                <a href="/RWDD2507/public/?page=signup" class="home-btn home-btn-light">
                    Sign up now
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
>>>>>>> origin/rwdd2507tj11
            </div>
        </section>

    </main>

    <!-- Footer -->
    <?php include __DIR__ . '/../../layouts/footer.php'; ?>

</body>

</html>
