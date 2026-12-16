
<?php
include __DIR__ . '/../config/conn.php';

$userId = $_SESSION['user_id'];

// Get total points
$query = "
    SELECT COALESCE(SUM(points), 0) AS total_points
    FROM points_ledger
    WHERE user_id = ?
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

$totalPoints = (int)$row['total_points'];

mysqli_stmt_close($stmt);


// Get transaction history
$query = "
    SELECT
        pl.ledger_id,
        pl.points,
        pl.date_created,
        pl.activity_id,
        pl.reward_id,
        a.title AS activity_title,
        r.title AS reward_title
    FROM points_ledger pl
    LEFT JOIN activities a
        ON pl.activity_id = a.activity_id
    LEFT JOIN rewards r
        ON pl.reward_id = r.reward_id
    WHERE pl.user_id = ?
    ORDER BY pl.date_created DESC, pl.ledger_id DESC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$transactions = [];

while ($row = mysqli_fetch_assoc($result)) {

    // Determine transaction description
    if ($row['activity_id'] !== null) {
        $row['description'] = $row['activity_title'] ?? 'Activity';
    } elseif ($row['reward_id'] !== null) {
        $row['description'] = $row['reward_title']
            ? 'Redeemed: ' . $row['reward_title']
            : 'Reward redemption';
    } else {
        $row['description'] = 'Points adjustment';
    }

    // Group transactions by date
    $date = date('d M Y', strtotime($row['date_created']));

    $transactions[$date][] = $row;
}

mysqli_stmt_close($stmt);
?>
