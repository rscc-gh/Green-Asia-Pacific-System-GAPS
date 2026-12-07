<?php
/*
|--------------------------------------------------------------------------
| login streak, one row per user in login_streak
|--------------------------------------------------------------------------
| table is login_streak(user_id pk, current_streak, longest_streak, last_login)
| this is not a page right?? so I didnt add a case in index.php ya, just 2 functions the other files include
| createLoginStreak() makes the row for a new account
| addLoginDay() runs on login and moves the streak along
| use by signup.php, manageaccount.php (admin create) and login.php
*/

// makes the streak row for an account that doesnt have one yet, $loggedIn true means they are signed in already (signup) so today counts as day 1, admin create pass false so it starts at 0 and their first real login becomes day 1
function createLoginStreak($conn, $userId, $loggedIn = false)
{
    $userId = (int) $userId;
    if ($userId <= 0) {
        return;
    }

    $current   = $loggedIn ? 1 : 0;
    $longest   = $loggedIn ? 1 : 0;
    $lastLogin = $loggedIn ? date('Y-m-d') : null;

    // insert ignore, user_id is the PK so calling this twice just skips instead of making a second row or wiping a streak thats already there
    $stmt = mysqli_prepare($conn,
        "INSERT IGNORE INTO login_streak (user_id, current_streak, longest_streak, last_login)
         VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iiis", $userId, $current, $longest, $lastLogin);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// counts one login for this user, no row yet means make one (accounts from before this feature) / already logged in today means nothing changes / yesterday means +1 / 2+ days means back to 1 / longest_streak only ever goes up
function addLoginDay($conn, $userId)
{
    $userId = (int) $userId;
    if ($userId <= 0) {
        return;
    }

    $today = new DateTimeImmutable(date('Y-m-d'));

    $stmt = mysqli_prepare($conn,
        "SELECT current_streak, longest_streak, last_login
         FROM login_streak WHERE user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        createLoginStreak($conn, $userId, true);
        return;
    }

    // Days since their last login, null means the column was never filled in
    $daysSince = null;
    if (!empty($row['last_login'])) {
        $lastLogin = new DateTimeImmutable($row['last_login']);
        // a date in the future (clock or timezone got changed) counts as today
        $daysSince = $lastLogin <= $today ? (int) $lastLogin->diff($today)->days : 0;
    }

    if ($daysSince === 0) {
        return;   // already counted today
    }

    $current = (int) $row['current_streak'];
    $longest = (int) $row['longest_streak'];

    if ($daysSince === 1) {
        $current++;       // logged in yesterday so the run keeps going
    } else {
        $current = 1;     // first login ever or a day was missed
    }

    if ($current > $longest) {
        $longest = $current;   // longest never goes down
    }

    $stmt = mysqli_prepare($conn,
        "UPDATE login_streak
         SET current_streak = ?, longest_streak = ?, last_login = ?
         WHERE user_id = ?");
    $todayStr = $today->format('Y-m-d');
    mysqli_stmt_bind_param($stmt, "iisi", $current, $longest, $todayStr, $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}
