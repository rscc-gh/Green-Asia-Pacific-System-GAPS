<?php

include __DIR__ . '/../config/conn.php';

$userId = $_SESSION['user_id'];

// Retrieve longest login streak
$stmt = mysqli_prepare($conn, "SELECT longest_streak FROM login_streak WHERE user_id = ?");

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_array($result);

$longestStreak = $row ? (int)$row['longest_streak'] : 0;

mysqli_stmt_close($stmt);

// Retrieve events completed
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM activity_completion WHERE status = 'Complete' AND user_id = ?");

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_array($result);

$eventsCompleted = (int)$row['total'];

mysqli_stmt_close($stmt);

// Retrieve goals completed
include __DIR__ . '/goals.php';

$counts = array_count_values($status);
$goalsCompleted = $counts['Complete'] ?? 0;

// Retrieve badge requirements
$eventsQuery = "SELECT badge_id, events_required FROM badges WHERE events_required > 0 AND goals_required = 0 AND streak_required = 0";
$eventsResult = mysqli_query($conn, $eventsQuery);

$goalsQuery = "SELECT badge_id, goals_required FROM badges WHERE events_required = 0 AND goals_required > 0 AND streak_required = 0";
$goalsResult = mysqli_query($conn, $goalsQuery);

$streakQuery = "SELECT badge_id, streak_required FROM badges WHERE events_required = 0 AND goals_required = 0 AND streak_required > 0";
$streakResult = mysqli_query($conn, $streakQuery);



$earnedBadges = [];

while ($row = mysqli_fetch_assoc($eventsResult)) {
    if ($eventsCompleted >= $row['events_required']) {
        $earnedBadges[] = $row['badge_id'];
    }
}
while ($row = mysqli_fetch_assoc($goalsResult)) {
    if ($goalsCompleted >= $row['goals_required']) {
        $earnedBadges[] = $row['badge_id'];
    }
}
while ($row = mysqli_fetch_assoc($streakResult)) {
    if ($longestStreak >= $row['streak_required']) {
        $earnedBadges[] = $row['badge_id'];
    }
}

$stmt = mysqli_prepare($conn, "INSERT IGNORE INTO member_badges
                               VALUES (?, ?, NOW())");

foreach ($earnedBadges as $badgeId) {
    mysqli_stmt_bind_param($stmt, "ii", $userId, $badgeId);
    mysqli_stmt_execute($stmt);
}

mysqli_stmt_close($stmt);

?>