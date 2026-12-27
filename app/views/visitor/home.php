<?php
/*
|--------------------------------------------------------------------------
| Public landing page (Home)
|--------------------------------------------------------------------------
| This is the only page a visitor sees before signing up, so it pulls real
| numbers and a short preview of what is on offer straight from gaps_db.
| It needs no login - every query below is a read-only public listing.
*/

// Database connection + timezone setup.
include __DIR__ . '/../../config/conn.php';

/*
|--------------------------------------------------------------------------
| 1. Headline numbers
|--------------------------------------------------------------------------
| Three small counts shown in the stat strip next to the hero text. COUNT(*)
| is used with a WHERE so closed activities, out-of-stock rewards and expired
| ones are not advertised on the public page.
*/
$stats = [
    // Activities currently open for joining.
    'activities' => (int) mysqli_fetch_row(mysqli_query(
        $conn,
        "SELECT COUNT(*) FROM activities WHERE status = 'Active'"
    ))[0],

    // Rewards still in stock and not past their expiry date.
    'rewards'    => (int) mysqli_fetch_row(mysqli_query(
        $conn,
        "SELECT COUNT(*) FROM rewards
         WHERE status = 'Active'
           AND quantity > 0
           AND (expiry_date IS NULL OR expiry_date >= CURDATE())"
    ))[0],

    // Achievements a member can unlock.
    'badges'     => (int) mysqli_fetch_row(mysqli_query(
        $conn,
        "SELECT COUNT(*) FROM badges"
    ))[0],
];

/*
|--------------------------------------------------------------------------
| 2. Next few activities
|--------------------------------------------------------------------------
| Only open ones that have not finished yet, soonest first, so the cards
| always look current instead of showing old events.
*/
$activities = mysqli_query(
    $conn,
    "SELECT title, content, points, start_date, end_date
     FROM activities
     WHERE status = 'Active' AND end_date >= NOW()
     ORDER BY start_date ASC
     LIMIT 3"
);

/*
|--------------------------------------------------------------------------
| 3. Rewards on offer
|--------------------------------------------------------------------------
| In stock, still Active, and not expired (expiry_date may be empty, which
| means "no expiry"). Cheapest first so new members see something reachable.
*/
$rewards = mysqli_query(
    $conn,
    "SELECT title, discount, rebate, point_cost, quantity, expiry_date
     FROM rewards
     WHERE status = 'Active'
       AND quantity > 0
       AND (expiry_date IS NULL OR expiry_date >= CURDATE())
     ORDER BY point_cost ASC
     LIMIT 3"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GAPS - Green Asia Pacific System</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/visitor-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/visitor-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/home.css">

    <?php // Icon set, same Font Awesome version the logged-in pages use. 
    ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/visitor-header.php';
    ?>

    <!-- Main Body -->
    <main class="home-main">

        <!-- Hero: the one sentence that explains the site -->
        <section class="hero">
            <div class="home-container hero-inner">

                <div class="hero-copy">
                    <span class="hero-tag">Green Asia Pacific System</span>

                    <h1>
                        Turn everyday green habits into
                        <span class="hero-mark">real rewards</span>
                    </h1>

                    <p class="hero-sub">
                        Join sustainability activities, earn points for taking part,
                        and swap them for discounts, rebates and badges.
                        One account, one planet, one scoreboard.
                    </p>

                    <div class="hero-actions">
                        <a href="/RWDD2507/public/?page=signup" class="home-btn home-btn-primary">
                            Create an account
                        </a>
                        <a href="/RWDD2507/public/?page=login" class="home-btn home-btn-ghost">
                            I already have one
                        </a>
                    </div>
                </div>

                <?php
                /*
                 * Numbers pulled from the database above, inside a card so the
                 * hero has a visual anchor next to the text instead of three
                 * loose boxes.
                 */
                ?>
                <aside class="hero-panel">

                    <span class="hero-panel-tag">
                        <i class="fa-solid fa-leaf"></i>
                        Right now on GAPS
                    </span>

                    <div class="hero-stats">
                        <div class="stat">
                            <strong><?= $stats['activities'] ?></strong>
                            <span>Open activities</span>
                        </div>
                        <div class="stat">
                            <strong><?= $stats['rewards'] ?></strong>
                            <span>Rewards available</span>
                        </div>
                        <div class="stat">
                            <strong><?= $stats['badges'] ?></strong>
                            <span>Badges to unlock</span>
                        </div>
                    </div>

                    <p class="hero-panel-note">Counts update straight from the GAPS database.</p>

                </aside>

            </div>
        </section>

        <!-- How it works: three plain steps, no database needed -->
        <section class="steps">
            <div class="home-container">

                <p class="eyebrow">How it works</p>
                <h2 class="section-title">Three steps, no paperwork</h2>
                <p class="section-sub">Sign up, join an activity, collect points.</p>

                <div class="step-grid">
                    <div class="step-card">
                        <span class="step-num">1</span>
                        <h3>Sign up</h3>
                        <p>Create a free account and get your own profile, points balance and badge shelf.</p>
                    </div>

                    <div class="step-card">
                        <span class="step-num">2</span>
                        <h3>Take part</h3>
                        <p>Browse the activities below, join the ones you like, and let the organiser mark you done.</p>
                    </div>

                    <div class="step-card">
                        <span class="step-num">3</span>
                        <h3>Get rewarded</h3>
                        <p>Completed activities add points. Spend them on rewards, or keep going and unlock badges.</p>
                    </div>
                </div>

            </div>
        </section>

        <!-- Upcoming activities from the database -->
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

                    <!-- Nothing open right now: say so instead of showing an empty grid. -->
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
                                // Content is capped at 255 chars in the DB, but long text
                                // still needs trimming here so all cards stay the same height.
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

        <!-- Rewards on offer from the database -->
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
                                    <?php // Show whichever offer exists; both are 0 for some rewards. 
                                    ?>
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

        <!-- Closing call to action -->
        <section class="cta">
            <div class="home-container cta-inner">
                <h2>Ready to start counting your impact?</h2>
                <p>Free to join. Every activity you complete puts points in your account.</p>
                <a href="/RWDD2507/public/?page=signup" class="home-btn home-btn-light">
                    Sign up now
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>