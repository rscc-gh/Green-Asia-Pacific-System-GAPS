<?php

include __DIR__ . '/../config/conn.php';

$userId = $_SESSION['user_id'];

$goals = [
    // Create Posts
    "Create 5 active posts",
    "Create 10 active posts",
    "Create 15 active posts",
    "Create 20 active posts",
    "Create 25 active posts",

    // Create Comments
    "Create 5 active comments",
    "Create 10 active comments",
    "Create 15 active comments",
    "Create 20 active comments",
    "Create 25 active comments",

    // Redeem Rewards
    "Redeem 5 total rewards",
    "Redeem 10 total rewards",
    "Redeem 15 total rewards",
    "Redeem 20 total rewards",
    "Redeem 25 total rewards",

    // Spend Points
    "Spend 500 points",
    "Spend 1000 points",
    "Spend 1500 points",
    "Spend 2000 points",
    "Spend 2500 points",

    // Accumulate Points
    "Accumulate 250 points without spending",
    "Accumulate 500 points without spending",
    "Accumulate 750 points without spending",
    "Accumulate 1000 points without spending",
    "Accumulate 1500 points without spending",
];

$postRequirements = [5, 10, 15, 20, 25,];
$commentRequirements = [5, 10, 15, 20, 25,];
$redeemRequirements = [5, 10, 15, 20, 25,];
$spendRequirements = [500, 1000, 1500, 2000, 2500,];
$accumulateRequirements = [250, 500, 750, 1000, 1500,];

$requirements = [
    $postRequirements,
    $commentRequirements,
    $redeemRequirements,
    $spendRequirements,
    $accumulateRequirements,
];

$status = array_fill(0, count($goals), "Incomplete");

// Count Active Posts
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM posts 
                               WHERE user_id = ? AND status = 'Active'");

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $totalPosts);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Count Active Comments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM comments 
                               WHERE user_id = ? AND status = 'Active'");

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $totalComments);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Count Redeemed Rewards
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM points_ledger 
                               WHERE user_id = ? AND reward_id IS NOT NULL");

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $totalRewards);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Count Spent Points
$stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(ABS(points)), 0) FROM points_ledger 
                               WHERE user_id = ? AND points < 0");

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $totalSpent);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Count Accumulated Points
$stmt = mysqli_prepare($conn, "SELECT points FROM points_ledger
                               WHERE user_id = ?
                               ORDER BY date_created ASC, ledger_id ASC");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$currentAccumulated = 0;
$totalAccumulated = 0;

while ($row = mysqli_fetch_assoc($result)) {

    if ($row['points'] > 0) {

        $currentAccumulated += $row['points'];

        if ($currentAccumulated > $totalAccumulated) {
            $totalAccumulated = $currentAccumulated;
        }
    } else if ($row['points'] < 0) {

        $currentAccumulated = 0;
    }
}

mysqli_stmt_close($stmt);

// Check Goals
$offset = 0;
for ($i = 0; $i < count($requirements); $i++) {
    
    $total = 0;
    
    switch ($i) {
        case 0:
            $total = $totalPosts;
            break;
        case 1:
            $total = $totalComments;
            break;
        case 2:
            $total = $totalRewards;
            break;
        case 3:
            $total = $totalSpent;
            break;
        case 4:
            $total = $totalAccumulated;
            break;
    }
    
    $index = -1;
    foreach ($requirements[$i] as $j => $req) {
        if ($total >= $req) {
            $index = $j;
        }
    }
    
    // Mark goal completion
    for ($k = 0; $k <= $index; $k++) {
        $status[$offset + $k] = "Complete";
    }
    
    // Move offset to next goal type
    $offset += count($requirements[$i]);
}

?>