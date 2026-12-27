<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Points</title>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/global.css">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/user-header.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/user-header.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/footer.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="/RWDD2507/public/assets/css/sidebar.css?v=<?= @filemtime(__DIR__ . '/../../../public/assets/css/sidebar.css') ?>">

    <script src="/RWDD2507/public/assets/js/sidebar.js" defer></script>

    <link rel="stylesheet" href="/RWDD2507/public/assets/css/mypoints.css">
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

            <?php
            // Retrieve points balance and transaction history
            include __DIR__ . '/../../actions/mypoints.php';
            ?>

            <div class="mypoints-page">

                <!-- Page heading -->
                <div class="mypoints-header">
                    <h2>My Points</h2>
                </div>

                <!-- Total points -->
                <div class="points-balance">
                    <div class="points-circle">
                        <div class="points-value">
                            <?= number_format($totalPoints) ?>
                            <span>pts</span>
                        </div>
                    </div>
                </div>

                <!-- Transaction history -->
                <div class="transactions-container">

                    <?php if (empty($transactions)): ?>

                        <p class="empty-transactions">
                            You have no transactions yet.
                        </p>

                    <?php else: ?>

                        <?php foreach ($transactions as $date => $dateTransactions): ?>

                            <div class="transaction-date-group">

                                <div class="transaction-date">
                                    <?= htmlspecialchars($date) ?>
                                </div>

                                <?php foreach ($dateTransactions as $transaction): ?>

                                    <?php
                                    $isEarned = (int)$transaction['points'] > 0;
                                    ?>

                                    <div class="transaction-row <?= $isEarned ? 'earned' : 'deducted' ?>">

                                        <span class="transaction-description">
                                            <?= htmlspecialchars($transaction['description']) ?>
                                        </span>

                                        <span class="transaction-points">
                                            <?= $isEarned ? '+' : '' ?>
                                            <?= number_format((int)$transaction['points']) ?> pts
                                        </span>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </div>

        </main>


    </div>

    <!-- Footer -->
    <?php
    include __DIR__ . '/../../layouts/footer.php';
    ?>

</body>

</html>