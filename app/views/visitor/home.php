<?php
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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GAPS - Green Asia Pacific System</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/visitor-header.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/home.css">

    <?php // the icon font, the same version the logged-in pages use ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body>

    <!-- Header -->
    <?php
    include __DIR__ . '/../../layouts/visitor-header.php';
    ?>

    <!-- Main Body -->
    <main class="home-main">

        <!-- the top of the page: one line that says what the site does -->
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
                 * the counts from above, in a card so the text has a visual
                 * anchor next to it.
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

        <!-- how it works: three steps, no database needed -->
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
            </div>
        </section>

    </main>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>
