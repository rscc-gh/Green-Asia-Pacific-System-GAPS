<?php
include __DIR__ . '/../../config/conn.php';

$currentUserId = $_SESSION['user_id'] ?? null;

// Escape output
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Aggregate positive points and calculate ranking.
// RANK() gives members with equal points the same rank.
$rankedQuery = "
    SELECT
        u.user_id,
        u.full_name,
        COALESCE(p.total_points, 0) AS total_points,
        ROW_NUMBER() OVER (
            ORDER BY
            COALESCE(p.total_points, 0) DESC,
            u.full_name ASC
        ) AS user_rank
    FROM users u
    LEFT JOIN (
        SELECT
            user_id,
            SUM(points) AS total_points
        FROM points_ledger
        WHERE points > 0
        GROUP BY user_id
    ) p ON u.user_id = p.user_id
    WHERE u.user_role = 'member' AND u.status = 'Active'
";

// Fetch top 10
$leaderboard = [];

$sql = "
    SELECT *
    FROM ($rankedQuery) AS rankings
    ORDER BY total_points DESC, full_name ASC
    LIMIT 10
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $leaderboard[] = $row;
    }
}

// Fetch current user's ranking
$currentUser = null;

if ($currentUserId !== null) {
    $sql = "
        SELECT *
        FROM ($rankedQuery) AS rankings
        WHERE user_id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $currentUserId);
    $stmt->execute();

    $result = $stmt->get_result();
    $currentUser = $result->fetch_assoc();

    $stmt->close();
}

// Organise podium positions
$first = $leaderboard[0] ?? null;
$second = $leaderboard[1] ?? null;
$third = $leaderboard[2] ?? null;

$remainingMembers = array_slice($leaderboard, 3);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboard</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/leaderboard.css">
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

            <div class="leaderboard-container">

                <!-- Page Heading -->
                <div class="page-heading">
                    <div>
                        <h1>Leaderboard</h1>
                        <p>See who's making the biggest impact in our community.</p>
                    </div>
                </div>

                <!-- Top 3 Podium -->
                <section class="podium-section">

                    <div class="podium">

                        <!-- Second Place -->
                        <?php if ($second): ?>
                            <div class="podium-item second-place">

                                <div class="podium-medal silver">
                                    <span>2</span>
                                </div>

                                <div class="podium-card">
                                    <h3><?= e($second['full_name']) ?></h3>
                                    <p><?= number_format($second['total_points']) ?> points</p>
                                </div>

                                <div class="podium-base second-base">
                                    <span>2nd</span>
                                </div>

                            </div>
                        <?php endif; ?>

                        <!-- First Place -->
                        <?php if ($first): ?>
                            <div class="podium-item first-place">

                                <div class="podium-medal gold">
                                    <span>1</span>
                                </div>

                                <div class="podium-card">
                                    <h3><?= e($first['full_name']) ?></h3>
                                    <p><?= number_format($first['total_points']) ?> points</p>
                                </div>

                                <div class="podium-base first-base">
                                    <span>1st</span>
                                </div>

                            </div>
                        <?php endif; ?>

                        <!-- Third Place -->
                        <?php if ($third): ?>
                            <div class="podium-item third-place">

                                <div class="podium-medal bronze">
                                    <span>3</span>
                                </div>

                                <div class="podium-card">
                                    <h3><?= e($third['full_name']) ?></h3>
                                    <p><?= number_format($third['total_points']) ?> points</p>
                                </div>

                                <div class="podium-base third-base">
                                    <span>3rd</span>
                                </div>

                            </div>
                        <?php endif; ?>

                    </div>

                    <?php if (count($leaderboard) === 0): ?>
                        <p class="empty-message">No leaderboard rankings available yet.</p>
                    <?php endif; ?>

                </section>

                <!-- Rankings 4 - 10 -->
                <section class="ranking-section">

                    <div class="section-heading">
                        <div>
                            <h2>Top 10 Members</h2>
                            <p>Our community's highest point earners.</p>
                        </div>
                        <span class="ranking-count">
                            <?= count($leaderboard) ?> members
                        </span>
                    </div>

                    <?php if (!empty($remainingMembers)): ?>

                        <div class="ranking-list">

                            <?php foreach ($remainingMembers as $member): ?>

                                <?php
                                $isCurrentUser = (
                                    $currentUserId !== null &&
                                    (int)$member['user_id'] === (int)$currentUserId
                                );
                                ?>

                                <div class="ranking-row <?= $isCurrentUser ? 'current-user-row' : '' ?>">

                                    <div class="ranking-number">
                                        <?= $member['user_rank'] ?>
                                    </div>

                                    <div class="ranking-name">
                                        <h3>
                                            <?= e($member['full_name']) ?>

                                            <?php if ($isCurrentUser): ?>
                                                <span class="you-label">YOU</span>
                                            <?php endif; ?>

                                        </h3>
                                    </div>

                                    <div class="ranking-points">
                                        <?= number_format($member['total_points']) ?>
                                        <span>pts</span>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php elseif (count($leaderboard) > 0): ?>

                        <p class="empty-message">
                            You're looking at the top three! There are no other ranked members yet.
                        </p>

                    <?php endif; ?>

                </section>

                <!-- Current User Ranking -->
                <?php if ($currentUser): ?>

                    <section class="my-ranking">

                        <div class="my-ranking-info">
                            <span class="my-ranking-label">YOUR RANKING</span>
                            <h2>Keep up the great work!</h2>
                            <p>Every action counts. Keep earning points and climbing the leaderboard.</p>
                        </div>

                        <div class="my-ranking-stats">

                            <div class="my-rank">
                                <span>YOUR RANK</span>
                                <strong>#<?= number_format($currentUser['user_rank']) ?></strong>
                            </div>

                            <div class="my-points">
                                <span>TOTAL POINTS EARNED</span>
                                <strong><?= number_format($currentUser['total_points']) ?></strong>
                            </div>

                        </div>

                    </section>

                <?php endif; ?>

            </div>

        </main>

    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>