<?php

include __DIR__ . '/../config/conn.php';

// Retrieve longest login streak
$stmt = mysqli_prepare($conn, "SELECT longest_streak FROM login_streak WHERE user_id = ?");

mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_array($result);

$longestStreak = $row ? (int)$row['longest_streak'] : 0;

mysqli_stmt_close($stmt);

// Retrieve events completed
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM activity_completion WHERE status = 'Complete' AND user_id = ?");

mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_array($result);

$eventsCompleted = (int)$row['total'];

mysqli_stmt_close($stmt);

// Retrieve goals completed

// Posts/Comments made (still active)
// Rewards redeemed (all)
// Points Collected (total)
// Points Spent (total)
// Points Accumulated (at a certain time) ???

?>